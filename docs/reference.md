# Quiz Timer Sync: reference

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
| Release | 1.0.3 (stable) |
| Dependencies | None |

## Configuration

*Site administration > Plugins > Local plugins > Quiz timer sync*

| Setting | Default | Purpose |
| --- | --- | --- |
| Enable live timer sync | On | Loads the synchronisation on quiz attempt pages |
| Poll interval (seconds) | 15 | Time between two requests of a browser. Values from 1 to 4 are raised to 5, values above 3600 count as 3600; 0 or an empty value means 15 |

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
- A time limit that is removed completely in the last seconds, after the last request of the page, comes too late: the old
  countdown ends and submits the attempt. Extra time given in the last seconds is safe, because the server then keeps the
  attempt open.
- Only the attempt page is covered. The summary page before submission is not updated.
- No message tells the learner that the time has changed.
- JavaScript is required. Attempts in the Moodle app are not covered.
