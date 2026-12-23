# Changelog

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
