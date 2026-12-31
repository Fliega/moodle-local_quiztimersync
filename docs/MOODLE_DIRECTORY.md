# Listing for the Moodle plugins directory

## Name

Quiz timer sync: live extra time in quiz attempts

## Short summary

Extra time during a running Moodle quiz: when a teacher adds a user or group override, the countdown on the student's page changes by itself, without a reload. For online exams and accommodations, Moodle 4.5 to 5.3.

## Description

A laptop freezes twenty minutes into the exam. You restart it, give the student ten more minutes with a user override, and walk back to your desk. A minute later the hand goes up again: the clock still shows the old time.

That is how Moodle works. It calculates the time when a page of the quiz is opened, and the page does not ask again. The student has the ten minutes, but cannot see them, and nobody likes to press reload in the middle of an exam.

Quiz timer sync closes this gap. It is a small plugin for sites that run timed quizzes. The open quiz page asks Moodle every 15 seconds how much time is left and corrects its countdown. Teachers go on using the user and group overrides of the quiz. There is no new page and no new button for anybody.

**What happens in the room**

You add the override at 10:40. By about 10:40 and 15 seconds the student's clock has jumped from 19 minutes to 29. The student keeps writing. It works the same way for a whole group after a network problem, and also when you take time away. If you remove the time limit, the clock disappears and the quiz is no longer handed in at the old end time.

There is no message on the student's screen that the time has changed. Tell them, so that the jump does not surprise anybody.

**Will it slow down a big exam?**

Every open quiz page sends one small request per interval. With 1000 students and 15 seconds that makes about 67 requests per second. If this worries you, choose a longer interval: with 60 seconds it is about 17. If the server does not answer, the page waits twice as long before it asks again, and the student can carry on.

I tried it with 233 open attempts, and with a server that was slow, silent or refusing. I have not tried it in Firefox or Safari, or on phones, so do a practice quiz first if your students use those.

**Where the clock does not change**

- on the summary page before handing in
- on a page that was opened without a countdown; the next page has one
- in the Moodle app
- in a browser without JavaScript

**Installing it**

Install the plugin and run the upgrade. It is on straight away, for every quiz on the site. To change the interval or switch it off, go to Site administration > Plugins > Local plugins > Quiz timer sync. To see it work, open a practice quiz as a student in one browser and add an override as a teacher in another.

It needs no other plugin and has no permissions to set up. A student can only ask for the time of their own attempt.

**Personal data**

The plugin stores nothing and contacts no other server. It does not calculate the time itself either; it passes on what the quiz says.

## Picture

The header drawing of the README, as a still PNG in the ratio 2:1.

## Tags

quiz timer, extra time, quiz override, online exam, accommodations, time extension, countdown, accessibility

## Links

- Source code: https://github.com/Fliega/moodle-local_quiztimersync
- Documentation: https://github.com/Fliega/moodle-local_quiztimersync#readme
- Issue tracker: https://github.com/Fliega/moodle-local_quiztimersync/issues
