# Contributing

Bug reports, proposals and pull requests are welcome. Everyone taking part follows the
[code of conduct](CODE_OF_CONDUCT.md).

## Reporting problems and proposing changes

Use the [issue forms](https://github.com/Fliega/moodle-local_quiztimersync/issues/new/choose). For larger changes, open an issue before writing code, so the approach can be
agreed first. Security problems are reported privately, see [SECURITY.md](SECURITY.md).

## Pull requests

1. Fork the repository and create a branch from `main`, named `fix/<topic>` or `feature/<topic>`.
2. Limit the change to one topic.
3. Follow the [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle). Add language strings to
   `lang/en/local_quiztimersync.php`, in alphabetical order.
4. Add or update PHPUnit or Behat tests for the changed behaviour.
5. After changes in `amd/src`, rebuild `amd/build` from the Moodle root with
   `npx grunt amd --root=local/quiztimersync`.
6. Update `CHANGELOG.md`, and `UPGRADING.md` for changes to an API or the database.
7. Open a pull request against `main`. Describe what it changes and how it was tested.

GitHub Actions checks each pull request with `moodle-plugin-ci`: coding style, PHPDoc, JavaScript build, PHPUnit and
Behat, on Moodle 4.5 to 5.3 with PostgreSQL and MariaDB. The check `ci-result` has to pass before a merge.

The maintainer merges pull requests as squash commits.

## Running the tests

| Tests | Command |
|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite local_quiztimersync_testsuite` in the Moodle root |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@local_quiztimersync` in the Moodle root |
| JavaScript tests | `node --test 'tests/js/*.test.mjs'` in the folder of the plugin, Node 22.15 or newer |

## Test plan

The [test plan](docs/TEST_PLAN.md) lists the test data, the automatic tests and the cases to go through by hand. A change that adds
or fixes something adds or changes a case there.

## License

Contributions are accepted under the GNU General Public License v3 or later, the license of this project.
