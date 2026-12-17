Feature: Simulate Call rating plan group
  In order to simulate call rating plan group
  As a brand admin
  I need to be able to simulate them through the API.

  @createSchema
  Scenario: Simulate a call for rating plan groups
    Given I add Company Authorization header
     When I add "Content-Type" header equal to "application/x-www-form-urlencoded"
      And I add "Accept" header equal to "application/json"
     When I send a "POST" request to "/rating_profiles/1/simulate_call" with parameters:
      | key      | value   |
      | number   | +342654 |
      | duration | 20      |
     Then the response status code should be 400
      And the JSON should be like:
      """
      {
          "detail": "No active pricing plan",
          "*": "~"
      }
      """
