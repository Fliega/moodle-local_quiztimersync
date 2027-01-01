<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Quiz Timer Sync. Ten more minutes. No reload. The teacher adds ten minutes, and within about 15 seconds the countdown of the student changes to 29:45."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-local_quiztimersync/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/TEST_PLAN.md"><img src="docs/images/button-test.svg" width="158" alt="Test it yourself"></a>
</p>

A student's laptop froze, so you give them ten more minutes in Moodle. Their countdown does not know about it until they
reload the page, and nobody in an exam wants to press reload. With this plugin the countdown corrects itself.

<table>
<tr>
<td width="50%" valign="top">

### It does

- update the countdown for user and group overrides
- take time away as well as add it
- hide the countdown when the limit is removed
- work in every quiz, as soon as it is installed

</td>
<td width="50%" valign="top">

### It does not

- tell the student that the time has changed
- add a countdown to a page loaded without one
- cover the summary page or the Moodle app
- store anything, or calculate time itself

</td>
</tr>
</table>

**Install** (Moodle 4.5 to 5.3; from 5.1 the folder is `public/local/quiztimersync`)

```sh
git clone https://github.com/Fliega/moodle-local_quiztimersync.git local/quiztimersync
php admin/cli/upgrade.php
```

<details>
<summary><b>Will it slow down my exam?</b> 1000 students cause about 67 requests per second.</summary>

<br>

Each open attempt sends one request per interval. You can change the interval, or switch the plugin off, under
*Site administration > Plugins > Local plugins > Quiz timer sync*.

| Interval | Requests per second, 1000 students | Extra time shows after |
|---|---|---|
| 5 s (shortest) | 200 | about 5 s |
| 15 s (default) | 67 | about 15 s |
| 60 s | 17 | about 1 min |

When a request fails, the browser waits twice the interval before it asks again.

</details>

## Quality

<details>
<summary>Tried with 233 open attempts and a server that hung, refused and answered 503. Not tried on Firefox, Safari or phones.</summary>

<br>

| What | How much (version 1.0.3; the rows marked * were measured with 1.0.2) |
|---|---|
| Unit tests | 32 tests with 98 checks, Moodle 4.5 and 5.3, each with PostgreSQL and MariaDB |
| Browser tests | 7 scenarios with 122 steps in Chrome, Moodle 4.5 and 5.3 |
| JavaScript tests | 18 tests, also with a server that refuses, hangs or has ended the login |
| Trial exam * | 233 open attempts, four students in separate browsers |
| Outages * | server silent, refusing, answering 503, taking 8 seconds per answer; browser offline; login ended |
| Load * | 15 database reads per request, the same with 6 and with 300 questions |

Firefox, Safari and real phones were not part of the trial exam. Try it on your own site first; the
[test plan](docs/TEST_PLAN.md) shows how.

</details>

---

[Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | GPL v3 or later, by [Fliega](http://fliega.com), no warranty
