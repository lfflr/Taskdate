<?php
declare(strict_types=1);

namespace OCA\TaskDate\Sabre;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use OCP\IConfig;
use OCP\Server as Nextcloud;
use Psr\Log\LoggerInterface;
use Sabre\CalDAV\Calendar;
use Sabre\DAV\Exception\Conflict;
use Sabre\DAV\Exception\NotFound;
use Sabre\DAV\IFile;
use Sabre\DAV\Server;
use Sabre\DAVACL\Plugin as AclPlugin;
use Sabre\HTTP\RequestInterface;
use Sabre\HTTP\ResponseInterface;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Reader;

final class TaskEventMirror {
    private const SOURCE = 'X-TASKDATE-SOURCE';

    public function __construct(
        private Server $server,
        private Closure $timezone,
        private ?Closure $targetCalendar = null,
    ) {
    }

    public function afterWrite(RequestInterface $request, ResponseInterface $response): void {
        if (!in_array($response->getStatus(), [200, 201, 204], true)
            || preg_match('~^(calendars/([^/]+)/[^/]+)/([^/]+\.ics)$~i', $request->getPath(), $path) !== 1) {
            return;
        }
        $acl = $this->server->getPlugin('acl');
        $principal = 'principals/users/' . $path[2];
        if (!$acl instanceof AclPlugin || $acl->getCurrentUserPrincipal() !== $principal) {
            return;
        }

        try {
            $target = $this->targetCalendar === null
                ? Nextcloud::get(IConfig::class)->getUserValue($path[2], 'taskdate', 'event_calendar', '')
                : ($this->targetCalendar)($path[2]);
            if ($target === '' || $target === '.' || $target === '..' || str_contains($target, '/')) {
                return;
            }
            $sourceCalendar = $this->server->tree->getNodeForPath($path[1]);
            $targetPath = 'calendars/' . $path[2] . '/' . $target;
            $destination = $this->server->tree->getNodeForPath($targetPath);
            // Restrict mirroring to calendars owned by the authenticated user.
            if (!$sourceCalendar instanceof Calendar || $sourceCalendar->getOwner() !== $principal
                || !$destination instanceof Calendar || $destination->getOwner() !== $principal) {
                return;
            }

            for ($attempt = 1; $attempt <= 3; $attempt++) {
                // Read the committed version, then check for writes that raced the mirror.
                $source = $this->find($sourceCalendar, $path[3]);
                $etag = $source?->getETag();
                try {
                    $this->reconcile($this->read($source), $destination, $targetPath, hash('sha256', $path[0]), $acl);
                } catch (Conflict|NotFound $conflict) {
                    if ($attempt === 3) {
                        throw $conflict;
                    }
                    continue;
                }
                if ($etag === $this->find($sourceCalendar, $path[3])?->getETag()) {
                    return;
                }
            }
            throw new \RuntimeException('The source task kept changing during calendar reconciliation');
        } catch (\Throwable $error) {
            // The task is already saved. A mirror failure must not report that the task write failed.
            Nextcloud::get(LoggerInterface::class)->warning('Could not reconcile TaskDate calendar event', ['exception' => $error]);
        }
    }

    private function reconcile(?VCalendar $source, Calendar $destination, string $targetPath, string $key, AclPlugin $acl): void {
        if ($source !== null && count($source->select('VTODO')) === 0) {
            return;
        }
        $uid = 'taskdate-' . $key;
        $name = $uid . '.ics';
        $eventPath = $targetPath . '/' . $name;
        $existing = $this->read($this->find($destination, $name));
        $event = $existing?->VEVENT;
        if ($existing !== null && (count($existing->select('VEVENT')) !== 1
            || (string)$event->UID !== $uid || (string)$event->{self::SOURCE} !== $key)) {
            return;
        }

        $projection = $source === null ? null : $this->eventData($source);
        if ($projection === null) {
            if ($event !== null && $acl->checkPrivileges($targetPath, '{DAV:}unbind', AclPlugin::R_PARENT, false)
                && $this->server->emit('beforeUnbind', [$eventPath])) {
                $this->server->tree->delete($eventPath);
                $this->server->emit('afterUnbind', [$eventPath]);
            }
            return;
        }
        [$summary, $start, $end] = $projection;
        if ($event !== null && (string)$event->SUMMARY === $summary
            && (string)$event->DTSTART === $start && (string)$event->DTEND === $end) {
            return;
        }

        $entry = new VCalendar();
        $entry->add('VEVENT', [
            'UID' => $uid,
            'DTSTAMP' => gmdate('Ymd\THis\Z'),
            'SUMMARY' => $summary,
            'DTSTART' => $start,
            'DTEND' => $end,
            'TRANSP' => 'TRANSPARENT',
            'CLASS' => 'PRIVATE',
            self::SOURCE => $key,
        ]);
        if ($event === null && $acl->checkPrivileges($targetPath, '{DAV:}bind', AclPlugin::R_PARENT, false)) {
            $this->server->createFile($eventPath, $entry->serialize());
        } elseif ($event !== null && $acl->checkPrivileges($eventPath, '{DAV:}write-content', AclPlugin::R_PARENT, false)) {
            $this->server->updateFile($eventPath, $entry->serialize());
        }
    }

    private function find(Calendar $calendar, string $name): ?IFile {
        try {
            $node = $calendar->getChild($name);
            return $node instanceof IFile ? $node : null;
        } catch (NotFound) {
            return null;
        }
    }

    private function read(?IFile $file): ?VCalendar {
        if ($file === null) {
            return null;
        }
        $data = $file->get();
        $calendar = Reader::read(is_resource($data) ? stream_get_contents($data) : $data);
        if (!$calendar instanceof VCalendar) {
            throw new \UnexpectedValueException('Expected calendar data');
        }
        return $calendar;
    }

    private function eventData(VCalendar $calendar): ?array {
        if (count($calendar->select('VTODO')) !== 1 || count($calendar->select('VEVENT')) !== 0) {
            return null;
        }
        $task = $calendar->VTODO;
        $status = strtoupper((string)$task->STATUS);
        if (!isset($task->SUMMARY, $task->DUE) || $task->DUE->getValueType() !== 'DATE-TIME'
            || isset($task->COMPLETED) || in_array($status, ['COMPLETED', 'CANCELLED'], true)
            || isset($task->RRULE) || isset($task->RDATE) || isset($task->{'RECURRENCE-ID'})) {
            return null;
        }

        $utc = new DateTimeZone('UTC');
        $start = DateTimeImmutable::createFromInterface($task->DUE->getDateTime(($this->timezone)()))->setTimezone($utc);
        return [(string)$task->SUMMARY, $start->format('Ymd\THis\Z'), $start->modify('+15 minutes')->format('Ymd\THis\Z')];
    }
}
