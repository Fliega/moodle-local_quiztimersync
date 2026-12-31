# Listing for the Moodle Marketplace

## Name

Quiz timer sync: live extra time in quiz attempts

## Short summary

Extra time during a running Moodle quiz: when a teacher adds a user or group override, the countdown on the student's page changes by itself, without a reload. For online exams and accommodations, Moodle 4.5 to 5.3.

## Description

`Local plugin [local/quiztimersync]`

You give a student ten more minutes, and the clock on their screen changes by itself. Quiz timer sync works in every timed quiz of your site, with the normal user and group overrides. No other plugin is needed.

**Highlights**

- **Extra time at once**: the countdown changes within about 15 seconds, without a reload
- **Single students or groups**: for one person with a frozen laptop, or for a whole room
- **Less time too**: a shorter limit is shown in the same way
- **No limit any more**: the clock disappears, and the quiz is not handed in at the old time
- **Nothing to learn**: no new page and no new button for teachers or students
- **Large exams**: you choose how often the page asks, so that the server has less to do
- **Server slow or away**: the page waits and asks again, and the student goes on writing

*Limits: Students get no message that the time has changed, so tell them. Not yet tried in Firefox, Safari or on phones.*

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. Quiz Timer Sync. Ten more minutes. No reload. The teacher adds ten minutes, and within about 15 seconds the countdown of the student changes to 29:45.
2. Quiz page of a student during a timed exam. The clock at the top shows 19 minutes and 16 seconds left, and the answer about a ladder is half written.
3. Override form of the quiz for the same student. The teacher sets the time limit to 70 minutes and notes that the laptop had to be restarted.
4. The same quiz page a moment later without a reload. The clock now shows 29 minutes and 3 seconds, and the student has gone on writing the answer.
5. List of the user overrides of the exam with four students. Each has a longer time limit, from 1 hour 10 minutes to 1 hour 30 minutes, set with the normal quiz page.
6. Settings of Quiz timer sync for the administrator: a box to switch it on or off, and the interval at which the quiz page asks for the time, here 15 seconds.

## Tags

quiz timer, extra time, quiz override, online exam, accommodations, time extension, countdown, accessibility

## Links

- Source code: https://github.com/Fliega/moodle-local_quiztimersync
- Documentation: https://github.com/Fliega/moodle-local_quiztimersync#readme
- Issue tracker: https://github.com/Fliega/moodle-local_quiztimersync/issues
