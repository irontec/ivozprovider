describe('RatingProfiles', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('RatingProfiles');
    cy.before();

    cy.contains('Billing').click();
    cy.contains('Rating profiles').click();

    cy.get('header').should('contain', 'Rating profiles');
    cy.get('[data-testid="CurrencyExchangeIcon"]').first().click();

    cy.get('[role="dialog"]').contains('Simulate call');
  });

  it('has disabled buttons', () => {
    cy.usePactIntercept(
      {
        method: 'POST',
        url: '**/api/client/rating_profiles/1/simulate_call',
        response: {
          body: {
            plan: 'Something',
            callDate: '2023-01-24 10:51:44',
            duration: 20,
            patternName: 'Dest3 (+346)',
            connectionCharge: 0,
            intervalStart: '0',
            rate: 0.0025,
            ratePeriod: 1,
            totalCost: 0.15,
            currencySymbol: '€',
          },
          statusCode: 201,
        },
      },
      'postSimulateCall'
    );

    cy.get(`[role="dialog"] input`)
      .first()
      .clear()
      .type('+342654', { delay: 1 });
    cy.get(`[role="dialog"] input`).eq(1).clear().type(20, { delay: 1 });

    cy.get('[role="dialog"] button').contains('Accept').first().click();

    cy.usePactWait('postSimulateCall');

    cy.get('[role="dialog"] table').contains('Something');
  });
});

describe('RatingProfiles simulate call with a failing profile', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('RatingProfiles');
    cy.intercept('GET', '**/api/client/rating_profiles?*', {
      statusCode: 200,
      body: [
        {
          activationTime: '2018-02-02 21:20:20',
          id: 1,
          ratingPlanGroup: 1,
          routingTag: 1,
        },
        {
          activationTime: '2018-03-02 21:20:20',
          id: 2,
          ratingPlanGroup: 1,
          routingTag: null,
        },
      ],
    });
    cy.before();

    cy.contains('Billing').click();
    cy.contains('Rating profiles').click();

    cy.get('header').should('contain', 'Rating profiles');
    cy.get('[data-testid="CurrencyExchangeIcon"]').first().click();
  });

  it('shows the results and the errors', () => {
    cy.intercept('POST', '**/api/client/rating_profiles/1/simulate_call', {
      statusCode: 200,
      body: {
        plan: 'Something',
        callDate: '2023-01-24 10:51:44',
        duration: 20,
        patternName: 'Dest3 (+346)',
        connectionCharge: 0,
        intervalStart: '0',
        rate: 0.0025,
        ratePeriod: 1,
        totalCost: 0.15,
        currencySymbol: '€',
      },
    }).as('simulateCall-1');

    cy.intercept('POST', '**/api/client/rating_profiles/2/simulate_call', {
      statusCode: 400,
      body: { detail: 'Destination rate not found' },
    }).as('simulateCall-2');

    cy.get('[role="dialog"] input').first().clear().type('+342654');
    cy.get('[role="dialog"] input').eq(1).clear().type('20');
    cy.get('[role="dialog"] button').contains('Accept').click();

    cy.wait(['@simulateCall-1', '@simulateCall-2']);

    cy.get('[role="dialog"] table').should('contain', 'Something');
    cy.get('[role="dialog"]').should('contain', 'Destination rate not found');
  });
});
