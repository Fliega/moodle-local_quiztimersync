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

  Scenario: Extra time in the last seconds takes the warning back
    Given the following "mod_quiz > user overrides" exist:
      | quiz   | user   | timelimit |
      | Quiz 1 | sophie | 90        |
    And I reload the page
    And I should see "0:01:" in the "#quiz-time-left" "css_element"
    And the "disabled" attribute of "#toggle-timer" "css_element" should be set
    When the time limit of "sophie" in "Quiz 1" is changed to "690" seconds during the attempt with quiz timer sync
    And I wait "8" seconds
    Then I should see "0:1" in the "#quiz-time-left" "css_element"
    And the "disabled" attribute of "#toggle-timer" "css_element" should not be set
    And I press "Hide"
    And "#quiz-time-left" "css_element" should not be visible

  Scenario: A group gets extra time, and the last answer is still counted
    Given the following "groups" exist:
      | name             | course | idnumber |
      | Lab "B" & extra  | C1     | LABB     |
    And the following "group members" exist:
      | user   | group |
      | sophie | LABB  |
    When the following "mod_quiz > group overrides" exist:
      | quiz   | group | timelimit |
      | Quiz 1 | LABB  | 3000      |
    And I wait "8" seconds
    Then I should see "0:49:" in the "#quiz-time-left" "css_element"
    And I click on "True" "radio" in the "First question" "question"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Finished" in the "Status" "table_row"

  Scenario: Time taken away ends the attempt at the new time with the answer on the page
    Given I click on "True" "radio" in the "First question" "question"
    When the time limit of "sophie" in "Quiz 1" is changed to "1" seconds during the attempt with quiz timer sync
    And I wait "10" seconds
    Then I should see "Finished" in the "Status" "table_row"
    And I should see "Mark 1.00 out of 1.00" in the "First question" "question"
