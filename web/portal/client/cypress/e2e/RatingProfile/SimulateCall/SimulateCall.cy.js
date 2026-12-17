import RatingProfileCollection from '../../../fixtures/RatingProfiles/getCollection.json';
import simulateCall from '../../../fixtures/RatingProfiles/postSimulateCall.json';
import simulateCallUnauthorizedDestination from '../../../fixtures/RatingProfiles/postSimulateCallUnauthorizedDestination.json';

describe('RatingProfiles', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('RatingProfiles');

    const [ratingProfile] = RatingProfileCollection.body;
    cy.intercept('GET', '**/api/client/rating_profiles?*', {
      ...RatingProfileCollection,
      body: [ratingProfile, { ...ratingProfile, id: 2 }],
    }).as('getRatingProfiles');

    cy.intercept('POST', '**/api/client/rating_profiles/2/simulate_call', {
      statusCode: 500,
    }).as('postSimulateCall-2');

    cy.before();

    cy.contains('Billing').click();
    cy.contains('Rating profiles').click();

    cy.get('header').should('contain', 'Rating profiles');
    cy.get('[data-testid="CurrencyExchangeIcon"]').first().click();

    cy.get('[role="dialog"]').contains('Simulate call');

    cy.get(`[role="dialog"] input`)
      .first()
      .clear()
      .type(simulateCall.request.number, { delay: 1 });
    cy.get(`[role="dialog"] input`)
      .eq(1)
      .clear()
      .type(simulateCall.request.duration, { delay: 1 });
  });

  it('simulates a call with the active plan in a single line', () => {
    cy.usePactIntercept(
      {
        method: 'POST',
        url: '**/api/client/rating_profiles/1/simulate_call',
        response: simulateCall.response,
      },
      'postSimulateCall'
    );

    cy.get('[role="dialog"] button').contains('Accept').first().click();

    cy.usePactWait('postSimulateCall')
      .its('response.statusCode')
      .should('eq', 200);

    cy.get('[role="dialog"] table tbody tr')
      .should('have.length', 1)
      .and('contain', simulateCall.response.body.plan);

    cy.get('@postSimulateCall-2.all').should('have.length', 0);
  });

  it('simulates a call to an unauthorized destination', () => {
    cy.usePactIntercept(
      {
        method: 'POST',
        url: '**/api/client/rating_profiles/1/simulate_call',
        response: simulateCallUnauthorizedDestination.response,
      },
      'postSimulateCallUnauthorizedDestination'
    );

    cy.get('[role="dialog"] button').contains('Accept').first().click();

    cy.usePactWait('postSimulateCallUnauthorizedDestination')
      .its('response.statusCode')
      .should('eq', 400);

    cy.get('[role="dialog"]')
      .should(
        'contain',
        'The active rating plan does not allow calling this destination'
      )
      .and('not.contain', 'UNAUTHORIZED_DESTINATION');
  });

  it('simulates a call with a routing tag', () => {
    cy.usePactIntercept(
      {
        method: 'POST',
        url: '**/api/client/rating_profiles/1/simulate_call',
        response: simulateCall.response,
      },
      'postSimulateCallWithRoutingTag'
    );

    cy.get('[role="dialog"] .autocomplete input').click();
    cy.get('[role="option"]').contains('TagName').click();

    cy.get('[role="dialog"] button').contains('Accept').first().click();

    cy.usePactWait('postSimulateCallWithRoutingTag')
      .its('request.body')
      .should('contain', 'routingTag=1');

    cy.get('[role="dialog"] table tbody tr')
      .should('have.length', 1)
      .and('contain', simulateCall.response.body.plan);
  });
});

describe('RatingProfiles without routing tags', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('RatingProfiles');

    cy.intercept('GET', '**/api/client/routing_tags?_itemsPerPage=200*', {
      body: [],
    }).as('getRoutingTagChoices');

    cy.before();

    cy.contains('Billing').click();
    cy.contains('Rating profiles').click();
  });

  it('hides the routing tag selector', () => {
    cy.get('[data-testid="CurrencyExchangeIcon"]').first().click();
    cy.get('[role="dialog"]').contains('Simulate call');

    cy.wait('@getRoutingTagChoices');
    cy.get('[role="dialog"] .autocomplete').should('not.exist');
  });
});
