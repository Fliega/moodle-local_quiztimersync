# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Database: ______  Browser: ______

## Setup

- A test site with Moodle 4.5 to 5.3 and debugging on DEVELOPER. Never use a site with real exams.
- *Site administration > Plugins > Local plugins > Quiz timer sync*: **Enable live timer sync** on, **Poll interval** 5 seconds. The
  default of 15 seconds works too, but every step takes longer.
- Two browsers or one normal and one private window: one for the student, one for the teacher.
- For the outage cases: the network tab of the browser tools (offline, throttling), and a way to stop the web server.

## Test data

From the Moodle root (inside `public` in Moodle 5.1 and later):

```bash
php local/quiztimersync/tests/fixtures/seed_exam.php --password=<choose one> --students=30 --attempts=20
```

| What | Content |
|---|---|
| Course | `Exam hall "Spring" & co`, separate groups `Lab 1`, `Lab "B" & co`, `Lab 3` to `Lab 6` |
| Timer test | 6 questions, 30 minutes, 20 open attempts |
| Grace test | 4 questions, 5 minutes, then 10 minutes to submit |
| Long paper | 40 questions (`--questions=300` for the large one), 2 hours |
| People | `teacher…`, `tutor…` (non-editing, only `Lab 1`), `nogroup…`, students `s1x…`, `s2x…`; the script prints the ending |

Student number 6 is in `Lab 1`, number 1 in `Lab "B" & co`.

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite local_quiztimersync_testsuite` | no failures |
| One test | `vendor/bin/phpunit --filter get_time_left` | no failures |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@local_quiztimersync` | 7 scenarios pass |
| JavaScript tests | `node --test 'tests/js/*.test.mjs'` in the folder of the plugin, with Node 22.15 or newer; no Moodle needed | no failures |
| Coding style | `moodle-plugin-ci phpcs --max-warnings 0 local/quiztimersync` | no output |
| JavaScript build | `npx grunt amd --root=local/quiztimersync` | no warnings, `amd/build` unchanged |

## Short round (about 15 minutes)

- [ ] TP-01 Start *Timer test* as `s1x…`. The countdown starts below 30 minutes.
- [ ] TP-02 Add a user override of 60 minutes as the teacher. Within 10 seconds the student sees about 59 minutes, without a reload.
- [ ] TP-03 Change the override to 20 minutes. The countdown goes down to the new limit.
- [ ] TP-04 Delete the override. The countdown returns to the 30 minutes of the quiz.
- [ ] TP-05 Add a group override of 50 minutes for `Lab "B" & co`. It reaches `s1x…`, and `s6x…` keeps 30 minutes.
- [ ] TP-06 Type an answer, change the time once more and wait. The typed text is still there.
- [ ] TP-07 Submit the attempt. No request to `local_quiztimersync_get_time_left` follows on the review page.
- [ ] TP-08 The browser console shows no error during TP-01 to TP-07.
- [ ] TP-09 Switch the plugin off. A new attempt page sends no requests, and the countdown of Moodle works as usual.
- [ ] TP-10 A student opens the plugin settings by address: refused.

## Extra time

- [ ] TP-20 Override with time limit 0 (no limit): the countdown disappears and the attempt is not submitted when the old time is
  over. *Behat*
- [ ] TP-21 After TP-20, set a limit of 15 minutes: the countdown is back with the right time.
- [ ] TP-22 User override of 40 minutes and group override of 50 minutes for the same student: the user override counts.
- [ ] TP-23 Quiz with a closing time in 20 minutes and a limit of 60 minutes: the countdown shows 20 minutes. Move the closing time
  for this student by an hour: the countdown follows.
- [ ] TP-24 Change the time limit in the quiz settings while attempts are open: all open pages follow.
- [ ] TP-25 The limit is set to a value that has already passed by a few seconds: the attempt is submitted at once, with the answers
  that were saved.
- [ ] TP-26 The limit is set to a value that passed more than a minute ago: Moodle rejects the late submission, and the answers saved
  before count. This is the rule of the quiz, not of this plugin.
- [ ] TP-27 *Grace test*, let the 5 minutes run out: the attempt becomes overdue, and the summary page shows the time to submit.
  Extra time given now does not reopen the attempt; the student can still submit it.
- [ ] TP-28 Two tabs of the same attempt: both show the new time.
- [ ] TP-29 Preview as the teacher: the countdown follows an override for the teacher.
- [ ] TP-30 Let the countdown run below 15 seconds, so that it turns red and its **Hide** button is grey. Give 10 more minutes before it
  ends: the countdown is back in its normal colour, the button works, and the attempt goes on. *Behat*
- [ ] TP-31 Take a student out of the group that has extra time: the countdown goes back to the time of the quiz. If that time is already
  over, the attempt is submitted with the saved answers. *PHPUnit, Behat*
- [ ] TP-32 Set the clock of the student's computer ten minutes back, then ten minutes ahead, during the attempt. After the next request
  the countdown shows the time of the server again. *JavaScript*
- [ ] TP-33 Set **Poll interval** to 9999999 and open an attempt: the browser asks once an hour and does not send request after request.
  Set the interval back. *PHPUnit*

## Refused access

- [ ] TP-40 Call the function for the attempt of somebody else, in the browser console as a student:
  `require(['core/ajax'], a => a.call([{methodname: 'local_quiztimersync_get_time_left', args: {attemptid: 1}}])[0].then(console.log, console.log))`.
  The answer is an error, without a time. *PHPUnit*
- [ ] TP-41 The same with an attempt id that does not exist, with 0 and with a negative number: an error each time.
- [ ] TP-42 A student whose enrolment was suspended during the attempt gets no time any more. *PHPUnit*
- [ ] TP-43 Hide the quiz while a student works on it: the function answers with an error, and the page of the student keeps its last
  countdown and the typed text. *PHPUnit*

## Outages

- [ ] TP-50 The login ends during the attempt (log the student out in *Browse list of users > Sessions*, or delete the row in the
  table `sessions`) while an answer is typed but not saved. The page stays, the text stays, and the quiz shows its own warning about
  the connection. *Behat*
- [ ] TP-51 The student stays on one page for longer than the session timeout of the site (set it to 5 minutes for the test, autosave
  off). The student is still logged in afterwards. *Behat*
- [ ] TP-52 The browser is offline for a minute while the teacher adds time. After the return, the new time appears within two
  intervals.
- [ ] TP-53 The server does not answer at all (hold requests in a proxy). After 60 seconds the request is given up, and the countdown
  follows again once the server is back.
- [ ] TP-54 The server answers with 503: as TP-52.
- [ ] TP-55 Every answer takes 8 seconds: the new time appears, and never more than one request waits.
- [ ] TP-56 Close the laptop for five minutes and open it again: the countdown is right after the next request.
- [ ] TP-57 Delay the answers of the server by several seconds and let the countdown reach zero: the attempt is submitted once, and the
  student sees the review page or the summary, not the message that the attempt is already closed. *JavaScript*
- [ ] TP-58 Stop the web server one minute before the end of an attempt and start it again after the end. The page submits as Moodle does
  without this plugin, and the answers saved before count.

## Beside other plugins

- [ ] TP-60 With another plugin that writes overrides of the quiz, for example an exam dashboard: time given there appears in the
  countdown.
- [ ] TP-61 With [Shield](https://github.com/Fliega/moodle-quizaccess_shield): countdown and extra time as in the short round.
- [ ] TP-62 On a site with none of them: the short round passes.

## Real test

About once per release, on a site that resembles the real one: seed 200 students and 200 open attempts, one quiz with 300 questions.

1. Open attempts as four students in separate browsers, two of them in the group that gets extra time.
2. Work through TP-02 to TP-05 and TP-20, TP-21 while the students answer questions.
3. Cause the outages TP-50 to TP-55 one after the other.
4. Measure one request: database reads and time, in a quiz with 6 and in one with 300 questions.
5. All students submit.

Figures from version 1.0.2 on 26 December 2026: Moodle 5.3, PostgreSQL 18, Chrome 156, all on one development machine. They serve as a
comparison. A busy server gives other times, but the number of reads and writes should stay about the same.

| What | Measured | Limit for a pass |
|---|---|---|
| One request in a quiz with 6 and with 300 questions | 15 database reads each | 20, the same for both |
| New time in the open page, interval of 5 seconds | within 13 s | two intervals and 5 s |
| New time after the browser was offline for a minute | 1 s after the connection was back | two intervals |
| Four open attempts beside 233 others | all submitted, no error in the console | the same |

## Tracing a bug

- **The time does not change:** is `quiz-time-left` on the page? A page that was loaded without a countdown gets one only after a
  reload. In the network tab, look at the answer of `local_quiztimersync_get_time_left`: `timeleft` is what the server calculates.
- **The server gives the wrong time:** compare with *Overrides* of the quiz. A user override goes before group overrides; of several
  group overrides, the longest time counts.
- **No requests:** check the setting, `purge caches`, and the page type `mod-quiz-attempt` in the body tag.
- **A bug report needs:** Moodle and plugin version, quiz settings for timing, the overrides, the answers of the request above, and the
  browser console.
