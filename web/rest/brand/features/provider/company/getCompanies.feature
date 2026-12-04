Feature: Retrieve companies
  In order to manage company
  As a brand admin
  I need to be able to retrieve them through the API.

  @createSchema
  Scenario: Retrieve the company json list
    Given I add Brand Authorization header
     When I add "Accept" header equal to "application/json"
      And I send a "GET" request to "companies"
     Then the response status code should be 200
      And the response should be in JSON
      And the header "Content-Type" should be equal to "application/json; charset=utf-8"
      And the JSON should be equal to:
      """
      [
          {
              "type": "vpbx",
              "name": "DemoCompany",
              "domainUsers": "127.0.0.1",
              "maxDailyUsage": 2,
              "currentDayUsage": 1,
              "billingMethod": "prepaid",
              "balance": 1.2,
              "id": 1,
              "invoicing": {
                  "nif": "12345678A"
              },
              "outgoingDdi": null,
              "corporation": 1,
              "applicationServerSet": 1,
              "mediaRelaySet": 0,
              "domainName": "127.0.0.1",
              "featureIds": [
                  1,
                  2,
                  3,
                  4,
                  5,
                  10,
                  11
              ],
              "geoIpAllowedCountries": [],
              "routingTagIds": [],
              "codecIds": []
          },
          {
              "type": "vpbx",
              "name": "Irontec Test Company",
              "domainUsers": "test.irontec.com",
              "maxDailyUsage": 1000000,
              "currentDayUsage": 0,
              "billingMethod": "postpaid",
              "balance": 0,
              "id": 2,
              "invoicing": {
                  "nif": "12345678-Z"
              },
              "outgoingDdi": null,
              "corporation": 1,
              "applicationServerSet": 1,
              "mediaRelaySet": 0,
              "domainName": "test.irontec.com",
              "featureIds": [],
              "geoIpAllowedCountries": [],
              "routingTagIds": [],
              "codecIds": []
          },
          {
              "type": "residential",
              "name": "Residential Company",
              "domainUsers": null,
              "maxDailyUsage": 1000000,
              "currentDayUsage": 0,
              "billingMethod": "postpaid",
              "balance": 0,
              "id": 4,
              "invoicing": {
                  "nif": "12345679-Z"
              },
              "outgoingDdi": null,
              "corporation": null,
              "applicationServerSet": 1,
              "mediaRelaySet": 0,
              "domainName": "retail.irontec.com",
              "featureIds": [],
              "geoIpAllowedCountries": [],
              "routingTagIds": [],
              "codecIds": []
          },
          {
              "type": "retail",
              "name": "Retail Company",
              "domainUsers": null,
              "maxDailyUsage": 1000000,
              "currentDayUsage": 0,
              "billingMethod": "postpaid",
              "balance": 0,
              "id": 3,
              "invoicing": {
                  "nif": "12345679-Z"
              },
              "outgoingDdi": null,
              "corporation": null,
              "applicationServerSet": 1,
              "mediaRelaySet": 0,
              "domainName": "retail.irontec.com",
              "featureIds": [],
              "geoIpAllowedCountries": [],
              "routingTagIds": [
                  1
              ],
              "codecIds": []
          },
          {
              "type": "vpbx",
              "name": "Unassigned Test Company",
              "domainUsers": "unassigned.irontec.com",
              "maxDailyUsage": 1000000,
              "currentDayUsage": 0,
              "billingMethod": "postpaid",
              "balance": 0,
              "id": 7,
              "invoicing": {
                  "nif": "12345677-Z"
              },
              "outgoingDdi": null,
              "corporation": 1,
              "applicationServerSet": 1,
              "mediaRelaySet": 0,
              "domainName": "trunks.ivozprovider.local",
              "featureIds": [],
              "geoIpAllowedCountries": [],
              "routingTagIds": [],
              "codecIds": []
          },
          {
              "type": "wholesale",
              "name": "Wholesale Company",
              "domainUsers": "wholesale.irontec.com",
              "maxDailyUsage": 1000000,
              "currentDayUsage": 0,
              "billingMethod": "postpaid",
              "balance": 0,
              "id": 5,
              "invoicing": {
                  "nif": "12345689-Z"
              },
              "outgoingDdi": null,
              "corporation": null,
              "applicationServerSet": 0,
              "mediaRelaySet": 0,
              "domainName": null,
              "featureIds": [],
              "geoIpAllowedCountries": [],
              "routingTagIds": [],
              "codecIds": []
          }
      ]
      """

  Scenario: Retrieve certain company json
    Given I add Brand Authorization header
     When I add "Accept" header equal to "application/json"
      And I send a "GET" request to "companies/1"
     Then the response status code should be 200
      And the response should be in JSON
      And the header "Content-Type" should be equal to "application/json; charset=utf-8"
      And the JSON should be equal to:
      """
      {
          "type": "vpbx",
          "name": "DemoCompany",
          "domainUsers": "127.0.0.1",
          "maxCalls": 0,
          "maxDailyUsage": 2,
          "currentDayUsage": 1,
          "maxDailyUsageEmail": "no-replay@domain.net",
          "ipfilter": false,
          "onDemandRecord": 0,
          "allowRecordingRemoval": true,
          "onDemandRecordCode": "",
          "onDemandRecordEmail": "disabled",
          "onDemandRecordEmailAddress": null,
          "externallyextraopts": "",
          "billingMethod": "prepaid",
          "balance": 1.2,
          "showInvoices": true,
          "id": 1,
          "invoicing": {
              "nif": "12345678A",
              "postalAddress": "Company Address",
              "postalCode": "54321",
              "town": "Company Town",
              "province": "Company Province",
              "countryName": "Company Country"
          },
          "language": {
              "iden": "es",
              "id": 1,
              "name": {
                  "en": "es",
                  "es": "es",
                  "ca": "es",
                  "it": "es",
                  "eu": "es"
              }
          },
          "defaultTimezone": {
              "tz": "Europe/Madrid",
              "comment": "mainland",
              "id": 145,
              "label": {
                  "en": "en",
                  "es": "es",
                  "ca": "ca",
                  "it": "it",
                  "eu": "eu"
              },
              "country": 68
          },
          "country": {
              "code": "ES",
              "countryCode": "+34",
              "id": 68,
              "name": {
                  "en": "Spain",
                  "es": "España",
                  "ca": "España",
                  "it": "Spagna",
                  "eu": "Spagna"
              },
              "zone": {
                  "en": "Europe",
                  "es": "Europa",
                  "ca": "Europa",
                  "it": "Europe",
                  "eu": "Europa"
              }
          },
          "currency": null,
          "transformationRuleSet": {
              "description": "Brand 1 transformation for Spain",
              "internationalCode": "00",
              "trunkPrefix": "",
              "areaCode": "",
              "nationalLen": 9,
              "generateRules": false,
              "id": 1,
              "name": {
                  "en": "Brand 1 transformation for Spain",
                  "es": "Marca 1 tansformacion para España",
                  "ca": "Marca 1 tansformacion para España",
                  "it": "Brand 1 transformation for Spain",
                  "eu": "Brand 1 transformation for Spain"
              },
              "country": 68,
              "editable": true
          },
          "outgoingDdi": null,
          "outgoingDdiRule": null,
          "voicemailNotificationTemplate": {
              "name": "Voicemail notification",
              "type": "voicemail",
              "id": 1
          },
          "onDemandRecordNotificationTemplate": null,
          "faxNotificationTemplate": null,
          "invoiceNotificationTemplate": null,
          "callCsvNotificationTemplate": null,
          "maxDailyUsageNotificationTemplate": {
              "name": "CallCsv notification",
              "type": "callCsv",
              "id": 2
          },
          "accessCredentialNotificationTemplate": {
              "name": "Access Credentials",
              "type": "accessCredentials",
              "id": 5
          },
          "corporation": {
              "name": "Irontec Test Corporation",
              "description": "Irontec Test Desc Corporation",
              "id": 1
          },
          "applicationServerSet": {
              "name": "BlueApSet",
              "distributeMethod": "hash",
              "description": "An Application Server Set",
              "id": 1,
              "applicationServers": null
          },
          "mediaRelaySet": {
              "name": "Default",
              "description": "Default media relay set",
              "id": 0
          },
          "location": {
              "name": "testLocation",
              "description": "Test Location description",
              "id": 1,
              "company": 1
          },
          "domainName": "127.0.0.1",
          "featureIds": [
              1,
              2,
              3,
              4,
              5,
              10,
              11
          ],
          "geoIpAllowedCountries": [],
          "routingTagIds": [],
          "codecIds": []
      }
      """
