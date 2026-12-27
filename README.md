# Quiz Timer Sync for Moodle

A local plugin that updates the countdown of a running quiz attempt when a teacher changes the available time through a
user or group override. Learners do not have to reload the page.

[![CI](https://github.com/Fliega/moodle-local_quiztimersync/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-local_quiztimersync/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-local_quiztimersync)](https://github.com/Fliega/moodle-local_quiztimersync/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Compatibility](#compatibility) · [Installation](#installation) ·
[Configuration](#configuration) · [Known limitations](#known-limitations) · [Changelog](CHANGELOG.md) ·
[Support](SUPPORT.md)

## Overview

Moodle calculates the remaining time of a quiz attempt when an attempt page is loaded. When a teacher grants extra time
through an override while a learner is working on a page, the countdown in the browser does not know about it yet.

Quiz Timer Sync asks the server for the remaining time at a fixed interval while an attempt page is open and passes the
answer to the quiz timer of Moodle. The calculation stays in the quiz module: overrides, time limit and closing time are
applied as they are when a page is loaded. The plugin does not change attempts, overrides or quiz settings.

## Features

- Extra time from user and group overrides appears in the running countdown
- Shortened time is applied in the same way
- The countdown disappears when an override removes the time limit
- Works for all quizzes of the site, without settings in the individual quiz
- Site settings to switch the synchronisation off and to change the polling interval
- No database tables and no scheduled tasks

## How it works

1. On the attempt page of a quiz (`mod-quiz-attempt`), the plugin loads a small JavaScript module.
2. After one interval, by default 15 seconds, the browser calls the web service function
   `local_quiztimersync_get_time_left` with the id of the attempt.
3. The server loads the attempt with the overrides of the learner and returns the seconds left. The browser sets the
   countdown to this value, or hides it if there is no limit any more, and schedules the next request.
4. If a request fails, for example because of a network interruption, the browser tries again after twice the interval.
5. Polling stops when the attempt is no longer in progress.

## Compatibility

| | |
| --- | --- |
| Component | `local_quiztimersync` |
| Install path | `local/quiztimersync` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | All databases supported by Moodle. The plugin has no tables or queries of its own. |
| Release | 1.0.2 (stable) |
| Dependencies | None |

## Quality

| What | How much (version 1.0.2) |
|---|---|
| Unit tests | 8 tests with 21 checks, Moodle 4.5 and 5.3, PostgreSQL and MariaDB |
| Browser tests | 4 scenarios with 61 steps in Chrome |
| Trial exam | 233 open attempts, four students in separate browsers, user and group overrides, longer, shorter and without a limit |
| Outages during the trial | server silent, refusing, answering 503, needing 8 seconds for each answer, browser offline, and logins that ended |
| Load | 15 database reads for one request, the same with 6 and with 300 questions |

Moodle 5.0 to 5.2 are checked by the automatic tests of the repository only. Not tested: Firefox and Safari in the
trial exam, and real phones. These numbers do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md)
says how to repeat the tests.

## Installation

1. Copy the plugin to `local/quiztimersync` (`public/local/quiztimersync` in Moodle 5.1 and later), or clone it:

   ```sh
   git clone https://github.com/Fliega/moodle-local_quiztimersync.git local/quiztimersync
   ```

2. Open *Site administration > Notifications* and complete the installation.

The synchronisation is active after the installation.

## Configuration

*Site administration > Plugins > Local plugins > Quiz timer sync*

| Setting | Default | Purpose |
| --- | --- | --- |
| Enable live timer sync | On | Loads the synchronisation on quiz attempt pages |
| Poll interval (seconds) | 15 | Time between two requests of a browser. Values from 1 to 4 are raised to 5; 0 or an empty value means 15 |

Every open attempt page sends one request per interval. As a planning figure, 1000 simultaneous attempts at 15 seconds
cause about 67 requests per second. A longer interval reduces the load and delays the update of the countdown.

## Web services

| Function | Type | Purpose |
| --- | --- | --- |
| `local_quiztimersync_get_time_left` | Read, AJAX | Returns `timeleft` (seconds, or -1 without a countdown) and `finished` for one attempt |

## Security and privacy

- The function requires a login and access to the quiz, and it answers only for attempts of the current user.
- The plugin defines no capabilities.
- No personal data is stored and nothing is sent to external services. The Privacy API is implemented accordingly.

## Known limitations

- A change becomes visible after the next request, by default within about 15 seconds. It is not pushed to the browser.
- The plugin updates an existing countdown. If the page was loaded without one, because the quiz had no time limit at that
  moment or Moodle does not show the closing time yet, a countdown appears only after the next page load.
- Only the attempt page is covered. The summary page before submission is not updated.
- No message tells the learner that the time has changed.
- JavaScript is required. Attempts in the Moodle app are not covered.

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or later](LICENSE).
Provided without warranty; use at your own risk.
