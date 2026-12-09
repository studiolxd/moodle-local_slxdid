@local @local_slxdid
Feature: Validate and normalise the DNI/NIE of the users
  In order to identify every learner reliably
  As a site administrator
  I need DNI/NIE values to be validated on signup and stored in a normalised form

  Background:
    Given the following "custom profile fields" exist:
      | datatype | shortname  | name    | signup |
      | text     | nationalid | DNI/NIE | 1      |
    And the following config values are set as admin:
      | registerauth   | email |
      | passwordpolicy | 0     |
    And the following config values are set as admin:
      | fieldshortname | nationalid | local_slxdid |
      | allowpadding   | 1          | local_slxdid |

  Scenario: Signup rejects an invalid DNI/NIE and stores a valid one normalised
    Given I visit "/login/signup.php"
    And I set the following fields to these values:
      | Username      | learner1             |
      | Password      | learner1             |
      | Email address | learner1@example.com |
      | Email (again) | learner1@example.com |
      | First name    | Learner              |
      | Last name     | One                  |
      | DNI/NIE       | 12345678A            |
    When I press "Create my new account"
    Then I should see "The DNI/NIE is not valid. Check the numbers and the letter."
    And I set the following fields to these values:
      | Password | learner1     |
      | DNI/NIE  | 12.345.678-z |
    And I press "Create my new account"
    And I should see "An email should have been sent to your address at learner1@example.com"
    And I log in as "admin"
    And I am on the "learner1" "user > profile" page
    And I should see "12345678Z"
    And I should not see "12.345.678-z"

  Scenario: Signup rejects a DNI/NIE already registered in another format
    Given the following "users" exist:
      | username | firstname | lastname | email                | profile_field_nationalid |
      | learner1 | Learner   | One      | learner1@example.com | X1234567L                |
    And I visit "/login/signup.php"
    And I set the following fields to these values:
      | Username      | learner2             |
      | Password      | learner2             |
      | Email address | learner2@example.com |
      | Email (again) | learner2@example.com |
      | First name    | Learner              |
      | Last name     | Two                  |
      | DNI/NIE       | x-1234567-l          |
    When I press "Create my new account"
    Then I should see "This DNI/NIE is already registered."

  Scenario: Editing a profile stores the DNI/NIE normalised
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | learner1 | Learner   | One      | learner1@example.com |
    And I log in as "admin"
    And I am on the "learner1" "user > editing" page
    When I set the field "DNI/NIE" to "1234567-l"
    And I press "Update profile"
    And I am on the "learner1" "user > profile" page
    Then I should see "01234567L"

  Scenario: Administrators can configure the profile field and the padding of short DNIs
    Given I log in as "admin"
    When I navigate to "Plugins > Local plugins > DNI/NIE validation" in site administration
    Then the field "Profile field shortname" matches value "nationalid"
    And the field "Accept DNIs with fewer than 8 digits" matches value "1"
