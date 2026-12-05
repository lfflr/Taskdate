<?php
declare(strict_types=1);

namespace OCA\TaskDate\Controller;

use OCA\TaskDate\Settings\Personal;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUserSession;

final class EventCalendarController extends Controller {
    public function __construct(
        IRequest $request,
        private IConfig $config,
        private IUserSession $session,
        private Personal $settings,
    ) {
        parent::__construct('taskdate', $request);
    }

    #[NoAdminRequired]
    public function save(string $calendar = ''): JSONResponse {
        $userId = $this->session->getUser()?->getUID();
        if ($userId === null) {
            return new JSONResponse([], Http::STATUS_UNAUTHORIZED);
        }
        if ($calendar === '') {
            $this->config->deleteUserValue($userId, 'taskdate', 'event_calendar');
        } elseif (isset($this->settings->writableCalendars($userId)[$calendar])) {
            $this->config->setUserValue($userId, 'taskdate', 'event_calendar', $calendar);
        } else {
            return new JSONResponse([], Http::STATUS_BAD_REQUEST);
        }
        return new JSONResponse([]);
    }
}
