@paygw @paygw_mpago @javascript
Feature: Set up Mercado Pago in a payment account
  In order to take course payments through Mercado Pago
  As an administrator
  I save the secret keys once, and they are never shown again

  Background:
    Given the following "core_payment > payment accounts" exist:
      | name     |
      | Account1 |
    And the following config values are set as admin:
      | paygw_plugins_sortorder | paypal,mpago |
    And I log in as "admin"
    And I navigate to "Payments > Payment accounts" in site administration
    And I click on "Mercado Pago" "link" in the "Account1" "table_row"

  @accessibility
  Scenario: Saved secrets stay hidden and are kept when the fields are left empty
    Given the page should meet accessibility standards
    When I set the following fields to these values:
      | Access token | APP_USR-1234567890123456-behat |
      | Enable       | 1                              |
    And I press "Save changes"
    And I click on "Mercado Pago" "link" in the "Account1" "table_row"
    Then the field "Access token" matches value ""
    And I press "Save changes"
    And I should see "Mercado Pago" in the "Account1" "table_row"
    And I should not see "Enter the access token of your Mercado Pago application"

  Scenario: A key of the wrong kind is refused with a reason
    When I set the following fields to these values:
      | Access token | short |
      | Enable       | 1     |
    And I press "Save changes"
    Then I should see "Enter the access token of your Mercado Pago application"
