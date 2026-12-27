@local @local_quiztimersync @javascript
Feature: Changed time limits reach a running quiz attempt
  In order to use the time I have been given
  As a student
  I need the countdown to follow overrides without reloading the page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | sophie   | Sophie    | Wagner   |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user   | course | role    |
      | sophie | C1     | student |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext   |
      | Test questions   | truefalse | TF1  | First question |
    And the following "activities" exist:
      | activity | name   | course | idnumber | timelimit |
      | quiz     | Quiz 1 | C1     | quiz1    | 600       |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | TF1      | 1    |
    And the following config values are set as admin:
      | interval | 5 | local_quiztimersync |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "sophie"
    And I press "Attempt quiz"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    And I should see "0:09:" in the "#quiz-time-left" "css_element"

  Scenario: The countdown follows an override without a page reload
    When the following "mod_quiz > user overrides" exist:
      | quiz   | user   | timelimit |
      | Quiz 1 | sophie | 7200      |
    And I wait "8" seconds
    Then I should see "1:59:" in the "#quiz-time-left" "css_element"

  Scenario: The countdown goes when an override removes the time limit
    When the following "mod_quiz > user overrides" exist:
      | quiz   | user   | timelimit |
      | Quiz 1 | sophie | 0         |
    And I wait "8" seconds
    Then "#quiz-timer-wrapper" "css_element" should not be visible
    And I should see "First question"

  Scenario: The attempt stays open when the login ends
    When the login of "sophie" has ended during the attempt with quiz timer sync
    And I wait "8" seconds
    Then I should see "First question"

  Scenario: The countdown keeps the login of a student who stays on one page
    When the login of "sophie" was unused for "30" minutes during the attempt with quiz timer sync
    And I wait "8" seconds
    Then the login of "sophie" should have been extended by quiz timer sync
