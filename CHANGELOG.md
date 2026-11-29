# Changelog

## [Unreleased]

- Nextcloud Tasks browser, external CalDAV clients and final App Store release acceptance remain pending.

## 0.2.3

- Switch to the declaratively registered SabreDAV integration, using Nextcloud's normal CalDAV storage path instead of internal DAV backend writes.
- Recognize date and time expressions in task titles and clean the consumed time from the title.
- Keep manually chosen or removed due dates unchanged, including during subsequent saves.
- Use the authenticated user's timezone for relative dates, with safeguards at daylight-saving transitions.
- Avoid modifying recurring, completed, cancelled, explicitly time-zoned or otherwise unsupported task structures.
- Add automated Nextcloud 35 CalDAV integration tests for permissions, calendar sharing, ETag preconditions, user timezones and task lifecycles.
- Restrict declared compatibility to Nextcloud 35 pending further testing.

## 0.2.2

- Extend compact date and time parsing and update task-title cleanup.
- Improve calendar event processing and safeguards against duplicate automatic updates.
