<?php
declare(strict_types=1);

namespace OCA\TaskDate\Settings;

use OCP\AppFramework\Http\TemplateResponse;
use OCP\Calendar\ICalendarIsShared;
use OCP\Calendar\ICalendarIsWritable;
use OCP\Calendar\IManager;
use OCP\IConfig;
use OCP\IUserSession;
use OCP\Settings\ISettings;

final class Personal implements ISettings {
    public function __construct(
        private IConfig $config,
        private IUserSession $session,
        private IManager $calendars,
    ) {
    }

    public function getForm(): TemplateResponse {
        $userId = $this->session->getUser()?->getUID();
        if ($userId === null) {
            return new TemplateResponse('taskdate', 'personal', ['calendars' => [], 'selected' => '']);
        }
        return new TemplateResponse('taskdate', 'personal', [
            'calendars' => $this->writableCalendars($userId),
            'selected' => $this->config->getUserValue($userId, 'taskdate', 'event_calendar', ''),
        ]);
    }

    /** @return array<string, string> */
    public function writableCalendars(string $userId): array {
        $options = [];
        foreach ($this->calendars->getCalendarsForPrincipal('principals/users/' . $userId) as $calendar) {
            if ($calendar instanceof ICalendarIsWritable && $calendar->isWritable() && !$calendar->isDeleted()
                && $calendar instanceof ICalendarIsShared && !$calendar->isShared()) {
                $options[$calendar->getUri()] = $calendar->getDisplayName() ?? $calendar->getUri();
            }
        }
        asort($options, SORT_NATURAL | SORT_FLAG_CASE);
        return $options;
    }

    public function getSection(): string {
        return 'availability';
    }

    public function getPriority(): int {
        return 40;
    }
}
