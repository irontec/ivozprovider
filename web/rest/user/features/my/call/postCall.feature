Feature: Click2call
  In order to call from outside my terminal
  As a user
  I need to be able to originate calls through the API.

  @createSchema @userApiContext
  Scenario: Originate a call
    Given the user "alice@democompany.com" has the extension "101"
      And I add User Authorization header
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {
          "destination": "+34600123123"
      }
      """
     Then the response status code should be 200
      And the response should be in JSON
      And the header "Content-Type" should be equal to "application/json"
      And the JSON should be valid according to this schema:
      """
      {
          "type": "object",
          "required": ["iden"],
          "additionalProperties": false,
          "properties": {
              "iden": {
                  "type": "string",
                  "pattern": "^[A-Za-z0-9]{16}$"
              }
          }
      }
      """

  @createSchema @userApiContext
  Scenario: Reject an invalid destination
    Given the user "alice@democompany.com" has the extension "101"
      And I add User Authorization header
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {
          "destination": "600 123 123"
      }
      """
     Then the response status code should be 400

  @createSchema @userApiContext
  Scenario: Reject a request without destination
    Given the user "alice@democompany.com" has the extension "101"
      And I add User Authorization header
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {}
      """
     Then the response status code should be 400

  @createSchema @userApiContext
  Scenario: A disabled user cannot originate calls
    Given I add User Authorization header for "dana@democompany.com"
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {
          "destination": "600123123"
      }
      """
     Then the response status code should be 401

  @createSchema @userApiContext
  Scenario: Click2call must be enabled in the company
    Given the user "alice@democompany.com" has the extension "101"
      And the company of "alice@democompany.com" does not have the "click2call" feature
      And I add User Authorization header
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {
          "destination": "600123123"
      }
      """
     Then the response status code should be 403

  @createSchema @userApiContext
  Scenario: The user needs an extension
    Given I add User Authorization header
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {
          "destination": "600123123"
      }
      """
     Then the response status code should be 403

  @createSchema @userApiContext
  Scenario: The user needs a terminal
    Given I add User Authorization header for "joe@democompany.com"
     When I add "Content-Type" header equal to "application/json"
      And I add "Accept" header equal to "application/json"
      And I send a "POST" request to "my/call" with body:
      """
      {
          "destination": "600123123"
      }
      """
     Then the response status code should be 403
