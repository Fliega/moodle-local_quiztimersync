# Listing for the Moodle plugins directory

## Name

Quiz timer sync: live extra time in quiz attempts

## Short summary

Extra time for a running Moodle quiz: when a teacher adds a user or group override, the countdown of the student changes during the attempt, without a page reload. For exams and accommodations on Moodle 4.5 to 5.3.

## Description

An exam has started, and a student with an approved time extension is missing the override. Or the network fails for ten minutes and a whole group should get the time back. The teacher adds the override, but the clock in the browser still shows the old time, because Moodle works it out when a page of the attempt is loaded. Students see the wrong time, worry and raise their hands, and somebody has to ask them to reload the page.

With this plugin, the open attempt page asks the server at a fixed interval how much time is left and corrects its countdown.

### What changes for the people in the exam

- Students see added time on the clock of the page they are working on. They keep writing and do nothing.
- Teachers use the user and group overrides of the quiz as before. There is no new page and no new button.
- Shortened time arrives in the same way.
- If an override removes the time limit, the countdown disappears and no longer submits the attempt at the old end time.

It applies to every quiz on the site. Nothing has to be set in the individual quiz.

### How the time is worked out

The plugin does not calculate anything itself. It asks the quiz module, which applies overrides, time limit and closing time as it does when a page is loaded. Attempts, overrides, answers and quiz settings are not changed by the plugin.

If a request fails, for example because the wireless network drops out, the browser waits for twice the interval and tries again. The requests stop when the attempt is finished.

### Planning for large exams

Each open attempt page sends one small request per interval. With 1000 students and the default of 15 seconds, that is about 67 requests per second. For very large exams, choose a longer interval. The countdown then takes a little longer to change. The shortest possible interval is 5 seconds.

### Permissions and data protection

There are no roles or capabilities to configure. The request needs a login and access to the quiz, and the server answers only for an attempt of the person who asks. Who may add an override is still decided by the permissions of the quiz.

The plugin has no database tables, stores no personal data and contacts no other server. It declares this through the Moodle Privacy API.

### Setting it up

1. Install the plugin and complete the upgrade. It is active straight away.
2. Open Site administration > Plugins > Local plugins > Quiz timer sync if you want to change the poll interval or switch the function off.
3. Test it with a practice quiz: start an attempt as a student, add a user override as a teacher, and watch the clock.

### What it does not do

- The new time appears after the next request, by default within about 15 seconds.
- Students get no message that their time has changed. Tell them if it matters.
- An attempt page that was opened without a countdown gets one only when the next page is loaded.
- The summary page before submission is not updated, and neither are attempts in the Moodle App.
- JavaScript has to be available in the browser.

It needs no other plugin and works with all databases that Moodle supports.

## Tags

quiz timer, extra time, quiz override, online exam, accommodations, time extension, countdown, accessibility

## Links

- Source code: https://github.com/Fliega/moodle-local_quiztimersync
- Documentation: https://github.com/Fliega/moodle-local_quiztimersync#readme
- Issue tracker: https://github.com/Fliega/moodle-local_quiztimersync/issues
