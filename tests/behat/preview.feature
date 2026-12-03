@qtype @qtype_electrolab
Feature: Preview an ElectroLab circuit question
  As a teacher
  In order to verify my ElectroLab circuit questions work for students
  I need to preview them

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype    | name         | template |
      | Test questions   | electrolab | electrolab-001 | divider  |

  Scenario: Preview an ElectroLab question renders its prompt and container
    When I am on the "electrolab-001" "core_question > preview" page logged in as teacher
    Then I should see "Choose R2 so that the voltmeter reads 2.5 V."
    And ".qtype-electrolab-mount" "css_element" should exist

  @javascript
  Scenario: Preview an ElectroLab question renders the interactive workspace
    When I am on the "electrolab-001" "core_question > preview" page logged in as teacher
    Then I should see "Choose R2 so that the voltmeter reads 2.5 V."
    And ".electrolab-workspace" "css_element" should exist
    And ".electrolab-svg" "css_element" should exist
