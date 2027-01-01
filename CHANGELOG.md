# Changelog

## 1.0.3 (2027-01-01)

- Extra time given in the last seconds of an attempt left the countdown red and its button "Hide" switched off. Both are back to normal now.
- When an answer of a slow server arrived while the attempt was being submitted at the end of the time, the page submitted a second time, and
  the student could see an error about an attempt that is already closed.
- A very large poll interval, more than 24 days, made each browser send requests without a pause. The interval is now one hour at most.

## 1.0.2 (2026-12-26)

- When the login of a student ended during an attempt, the request for the time replaced the attempt with the login page, and text that was
  not saved yet was lost. The attempt now stays on the screen, and the quiz shows its own message about the connection.
- A request that the server never answers is given up after 60 seconds. Before, the countdown did not follow changes any more until the page
  was loaded again.

## 1.0.1

- An override that removes the time limit, or moves the closing time so far that Moodle shows no countdown, now ends the
  countdown in the browser. Before, the old countdown went on and submitted the attempt when it reached zero.
- The countdown no longer runs several update loops after a change.
- The supported Moodle versions, 4.5 to 5.3, are declared.
- PHPUnit and Behat tests, and a check of every change against the supported Moodle versions.

## 1.0.0

First release.

- Time added through user or group overrides appears on the quiz timer during an attempt, without a page reload.
- Settings to switch the synchronisation off and to change the polling interval.
