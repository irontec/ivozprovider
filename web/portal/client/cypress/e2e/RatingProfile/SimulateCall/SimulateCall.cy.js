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

describe('RatingProfiles simulate call with several profiles', () => {
  const simulatedCall = {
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
  };

  beforeEach(() => {
    cy.prepareGenericPactInterceptors('RatingProfiles');
    cy.intercept('GET', '**/api/client/rating_profiles?*', {
      statusCode: 200,
      body: [
        {
          activationTime: '2018-02-02 21:20:20',
          id: 1,
          ratingPlanGroup: 1,
          routingTag: null,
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

    cy.get('[role="dialog"] input').first().clear().type('+342654');
    cy.get('[role="dialog"] input').eq(1).clear().type('20');
  });

  it('shows a single line', () => {
    cy.intercept('POST', '**/api/client/rating_profiles/1/simulate_call', {
      statusCode: 200,
      body: simulatedCall,
    }).as('simulateCall-1');
    cy.intercept('POST', '**/api/client/rating_profiles/2/simulate_call', {
      statusCode: 200,
      body: simulatedCall,
    }).as('simulateCall-2');

    cy.get('[role="dialog"] button').contains('Accept').click();
    cy.wait('@simulateCall-1');

    cy.get('[role="dialog"] table tbody tr').should('have.length', 1);
    cy.get('[role="dialog"] table').should('contain', 'Something');
    cy.get('@simulateCall-2.all').should('have.length', 0);
  });

  it('shows a readable message for a not allowed destination', () => {
    cy.intercept('POST', '**/api/client/rating_profiles/1/simulate_call', {
      statusCode: 400,
      body: {
        detail:
          'Active pricing plan does not allow to call introduced phone number',
      },
    }).as('simulateCall-1');

    cy.get('[role="dialog"] button').contains('Accept').click();
    cy.wait('@simulateCall-1');

    cy.get('[role="dialog"]').should(
      'contain',
      'The active rating plan does not allow calls to this destination'
    );
  });
});
