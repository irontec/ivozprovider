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

const openSimulateCall = () => {
  cy.get('[data-testid="MoreHorizIcon"]').first().click();
  cy.get('li.MuiMenuItem-root').contains('Simulate call').click();

  cy.get('[role="dialog"] input').first().clear().type('+342654');
  cy.get('[role="dialog"] input').eq(1).clear().type('20');
  cy.get('[role="dialog"] button').contains('Accept').click();
};

export const simulateCallSingleLine = () => {
  cy.intercept('POST', '**/api/brand/rating_profiles/1/simulate_call', {
    statusCode: 200,
    body: simulatedCall,
  }).as('simulateCall-1');

  cy.intercept('POST', '**/api/brand/rating_profiles/2/simulate_call', {
    statusCode: 200,
    body: simulatedCall,
  }).as('simulateCall-2');

  openSimulateCall();

  cy.wait('@simulateCall-1');

  cy.get('[role="dialog"] table tbody tr').should('have.length', 1);
  cy.get('[role="dialog"] table').should('contain', 'Something');
  cy.get('@simulateCall-2.all').should('have.length', 0);
};

export const simulateCallUnauthorizedDestination = () => {
  cy.intercept('POST', '**/api/brand/rating_profiles/1/simulate_call', {
    statusCode: 400,
    body: {
      detail:
        'Active pricing plan does not allow to call introduced phone number',
    },
  }).as('simulateCall-1');

  openSimulateCall();

  cy.wait('@simulateCall-1');

  cy.get('[role="dialog"]').should(
    'contain',
    'The active rating plan does not allow calls to this destination'
  );
};
