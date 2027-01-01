<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_quiztimersync\external;

use mod_quiz\quiz_attempt;

#[\PHPUnit\Framework\Attributes\CoversClass(get_time_left::class)]
/**
 * Tests for the web service that returns the time left.
 *
 * @package    local_quiztimersync
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_quiztimersync\external\get_time_left
 */
final class get_time_left_test extends \advanced_testcase {
    /** @var \stdClass Course of the quiz. */
    private \stdClass $course;

    /** @var \stdClass Learner with the attempt. */
    private \stdClass $student;

    /**
     * Creates a quiz with one question and an attempt of a learner, who is logged in afterwards.
     *
     * @param array $settings Quiz settings.
     * @return array{0: \stdClass, 1: int} Quiz and attempt id.
     */
    private function start_attempt(array $settings = []): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $quiz = $generator->create_module('quiz', $settings + ['course' => $this->course->id, 'grade' => 100, 'sumgrades' => 1]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        $question = $questions->create_question('truefalse', null, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        \mod_quiz\quiz_settings::create((int)$quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();

        $this->setUser($this->student);
        $attempt = $generator->get_plugin_generator('mod_quiz')->create_attempt((int)$quiz->id, (int)$this->student->id);
        $this->setUser($this->student);
        return [$quiz, (int)$attempt->id];
    }

    /**
     * Calls the function and cleans its result as a web service request does.
     *
     * @param int $attemptid Attempt id.
     * @return array
     */
    private function time_left(int $attemptid): array {
        return get_time_left::clean_returnvalue(get_time_left::execute_returns(), get_time_left::execute($attemptid));
    }

    /**
     * Checks a number of seconds, with room for a slow test run.
     *
     * @param int $expected Expected seconds.
     * @param array $result Result of the function.
     */
    private function assert_time_left(int $expected, array $result): void {
        $this->assertFalse($result['finished']);
        $this->assertLessThanOrEqual($expected, $result['timeleft']);
        $this->assertGreaterThan($expected - 60, $result['timeleft']);
    }

    /**
     * Learners get the time left on their own attempt.
     */
    public function test_own_attempt(): void {
        [, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->assert_time_left(600, $this->time_left($attemptid));
    }

    /**
     * Without a time limit there is nothing to count down.
     */
    public function test_no_time_limit(): void {
        [, $attemptid] = $this->start_attempt();
        $this->assertSame(['timeleft' => -1, 'finished' => false], $this->time_left($attemptid));
    }

    /**
     * An override for the learner counts for an attempt that is already running.
     */
    public function test_user_override(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'userid' => $this->student->id, 'timelimit' => 7200]);
        $this->setUser($this->student);
        $this->assert_time_left(7200, $this->time_left($attemptid));
    }

    /**
     * An override counts for the members of its group only.
     */
    public function test_group_override(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $group = $generator->create_group(['courseid' => $this->course->id]);
        $generator->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'groupid' => $group->id, 'timelimit' => 3600]);
        $this->setUser($this->student);
        $this->assert_time_left(600, $this->time_left($attemptid));

        $generator->create_group_member(['groupid' => $group->id, 'userid' => $this->student->id]);
        $this->assert_time_left(3600, $this->time_left($attemptid));
    }

    /**
     * An override that removes the time limit ends the countdown.
     */
    public function test_override_removes_limit(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id, 'userid' => $this->student->id, 'timelimit' => 0]);
        $this->setUser($this->student);
        $this->assertSame(['timeleft' => -1, 'finished' => false], $this->time_left($attemptid));
    }

    /**
     * An attempt that is no longer in progress is reported as finished.
     */
    public function test_finished_attempt(): void {
        global $DB;
        [, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::FINISHED, ['id' => $attemptid]);
        $this->assertSame(['timeleft' => -1, 'finished' => true], $this->time_left($attemptid));
    }

    /**
     * Nobody can ask for the attempt of another person, not even a teacher.
     *
     * @dataProvider other_roles
     * @param string $role Role of the person who asks.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('other_roles')]
    public function test_attempt_of_another_user(string $role): void {
        [, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $role));
        $this->expectExceptionMessage(get_string('notyourattempt', 'local_quiztimersync'));
        get_time_left::execute($attemptid);
    }

    /**
     * Roles of people who do not own the attempt.
     *
     * @return array
     */
    public static function other_roles(): array {
        return ['learner' => ['student'], 'teacher' => ['editingteacher']];
    }

    /**
     * Creates an override as somebody with the right to do so, and returns to the learner.
     *
     * @param \stdClass $quiz Quiz.
     * @param array $values Values of the override.
     */
    private function override(\stdClass $quiz, array $values): void {
        $this->setAdminUser();
        \mod_quiz\quiz_settings::create((int)$quiz->id)->get_override_manager()->save_override($values);
        $this->setUser($this->student);
    }

    /**
     * Creates a group with the learner in it.
     *
     * @return int Group id.
     */
    private function group_of_student(): int {
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $this->student->id]);
        return (int)$group->id;
    }

    /**
     * With several overrides the rules of the quiz decide: the person before the groups, and the longest time of the groups.
     */
    public function test_several_overrides(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->override($quiz, ['groupid' => $this->group_of_student(), 'timelimit' => 2400]);
        $this->override($quiz, ['groupid' => $this->group_of_student(), 'timelimit' => 3600]);
        $this->assert_time_left(3600, $this->time_left($attemptid));

        $this->override($quiz, ['userid' => $this->student->id, 'timelimit' => 1200]);
        $this->assert_time_left(1200, $this->time_left($attemptid));
    }

    /**
     * Somebody who leaves the group with extra time during the attempt loses the extra time.
     */
    public function test_leaving_the_group(): void {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $groupid = $this->group_of_student();
        $this->override($quiz, ['groupid' => $groupid, 'timelimit' => 3600]);
        groups_remove_member($groupid, $this->student->id);
        $this->assert_time_left(600, $this->time_left($attemptid));
    }

    /**
     * The closing time ends the attempt before the time limit does, and an override moves it for one learner.
     */
    public function test_closing_time(): void {
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => HOURSECS, 'timeclose' => time() + 1200]);
        $this->assert_time_left(1200, $this->time_left($attemptid));

        $this->override($quiz, ['userid' => $this->student->id, 'timeclose' => time() + 2400]);
        $this->assert_time_left(2400, $this->time_left($attemptid));

        // Moodle shows a closing time only during the last hour.
        [$quiz, $attemptid] = $this->start_attempt(['timeclose' => time() + 1200]);
        $this->override($quiz, ['userid' => $this->student->id, 'timeclose' => time() + DAYSECS]);
        $this->assertSame(['timeleft' => -1, 'finished' => false], $this->time_left($attemptid));
    }

    /**
     * A new time limit in the settings of the quiz counts for attempts that are already running.
     */
    public function test_changed_settings(): void {
        global $DB;
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $DB->set_field('quiz', 'timelimit', 1800, ['id' => $quiz->id]);
        $this->assert_time_left(1800, $this->time_left($attemptid));
    }

    /**
     * After the end there are zero seconds left. A negative number would read as "no countdown" in the browser.
     */
    public function test_time_is_over(): void {
        global $DB;
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $DB->set_field('quiz_attempts', 'timestart', time() - 700, ['id' => $attemptid]);
        $this->assertSame(['timeleft' => 0, 'finished' => false], $this->time_left($attemptid));

        $this->override($quiz, ['userid' => $this->student->id, 'timelimit' => 1300]);
        $this->assert_time_left(600, $this->time_left($attemptid));
    }

    /**
     * An attempt that waits for its submission has no countdown on the attempt page, even if time is added now.
     */
    public function test_overdue_attempt(): void {
        global $DB;
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600, 'overduehandling' => 'graceperiod', 'graceperiod' => 600]);
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::OVERDUE, ['id' => $attemptid]);
        $this->override($quiz, ['userid' => $this->student->id, 'timelimit' => 7200]);
        $this->assertSame(['timeleft' => -1, 'finished' => true], $this->time_left($attemptid));
    }

    /**
     * A teacher who tries the quiz has a countdown too.
     */
    public function test_preview_of_a_teacher(): void {
        [$quiz] = $this->start_attempt(['timelimit' => 600]);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $preview = $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_attempt((int)$quiz->id, (int)$teacher->id);
        $this->setUser($teacher);
        $this->assert_time_left(600, $this->time_left((int)$preview->id));
    }

    /**
     * Learners who lose access to the course or the quiz during the attempt get no time any more.
     *
     * @dataProvider lost_access
     * @param string $reason What happened.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('lost_access')]
    public function test_lost_access(string $reason): void {
        global $DB;
        [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
        $this->assert_time_left(600, $this->time_left($attemptid));
        $this->setAdminUser();
        if ($reason === 'suspended') {
            $enrolment = $DB->get_record('user_enrolments', ['userid' => $this->student->id], '*', MUST_EXIST);
            $instance = $DB->get_record('enrol', ['id' => $enrolment->enrolid], '*', MUST_EXIST);
            enrol_get_plugin('manual')->update_user_enrol($instance, $this->student->id, ENROL_USER_SUSPENDED);
        } else {
            set_coursemodule_visible($quiz->cmid, 0);
        }
        // A new request, in which Moodle does not remember the last check.
        $this->setUser($DB->get_record('user', ['id' => $this->student->id]));
        $this->expectException(\require_login_exception::class);
        get_time_left::execute($attemptid);
    }

    /**
     * Ways to lose access.
     *
     * @return array
     */
    public static function lost_access(): array {
        return ['enrolment suspended' => ['suspended'], 'quiz hidden' => ['hidden']];
    }

    /**
     * Numbers without an attempt are refused.
     *
     * @dataProvider unknown_attempts
     * @param int $attemptid Attempt id.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unknown_attempts')]
    public function test_unknown_attempt(int $attemptid): void {
        $this->start_attempt(['timelimit' => 600]);
        $this->expectException(\dml_missing_record_exception::class);
        get_time_left::execute($attemptid);
    }

    /**
     * Numbers without an attempt.
     *
     * @return array
     */
    public static function unknown_attempts(): array {
        return ['zero' => [0], 'negative' => [-1], 'too large' => [2147483647]];
    }

    /**
     * The browser may call the function, and only with a login.
     */
    public function test_declaration(): void {
        $function = \core_external\external_api::external_function_info('local_quiztimersync_get_time_left');
        $this->assertTrue((bool)$function->allowed_from_ajax);
        $this->assertTrue((bool)$function->loginrequired);
        $this->assertSame('read', $function->type);
    }

    /**
     * One request costs a few database reads, however long the exam is: hundreds of learners ask every few seconds.
     */
    public function test_reads_do_not_grow_with_questions(): void {
        global $DB;
        $reads = [];
        foreach ([1, 25] as $number) {
            [$quiz, $attemptid] = $this->start_attempt(['timelimit' => 600]);
            if ($number > 1) {
                $this->setAdminUser();
                $questions = $this->getDataGenerator()->get_plugin_generator('core_question');
                $category = $questions->create_question_category();
                for ($i = 1; $i < $number; $i++) {
                    $question = $questions->create_question('truefalse', null, ['category' => $category->id]);
                    quiz_add_quiz_question($question->id, $quiz);
                }
                $attempts = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
                $DB->set_field('quiz_attempts', 'state', quiz_attempt::FINISHED, ['id' => $attemptid]);
                $this->setUser($this->student);
                $attemptid = (int)$attempts->create_attempt((int)$quiz->id, (int)$this->student->id)->id;
                $this->setUser($this->student);
            }
            $this->time_left($attemptid);
            $before = $DB->perf_get_reads();
            $this->time_left($attemptid);
            $reads[] = $DB->perf_get_reads() - $before;
        }
        $this->assertSame($reads[0], $reads[1]);
        $this->assertLessThanOrEqual(20, $reads[1]);
    }
}
