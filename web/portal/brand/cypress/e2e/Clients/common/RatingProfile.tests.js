import RatingProfiles from '../../../fixtures/Provider/RatingProfile/getCollection.json';
import postItem from '../../../fixtures/Provider/RatingProfile/postItem.json';
import simulateCallItem from '../../../fixtures/Provider/RatingProfile/postSimulateCall.json';
import simulateCallUnauthorizedDestinationItem from '../../../fixtures/Provider/RatingProfile/postSimulateCallUnauthorizedDestination.json';
import updateItem from '../../../fixtures/Provider/RatingProfile/putItem.json';

export const postProfile = () => {
  cy.usePactIntercept(
    {
      method: 'POST',
      url: '**/api/brand/rating_profiles*',
      response: postItem.response,
    },
    'postRatingProfile'
  );

  cy.contains('Add').click();
  cy.get('header').should('contain', 'New');

  const { activationTime, ratingPlanGroup } = postItem.request;
  const fixedActivationTime = activationTime.replace(' ', 'T');

  cy.fillTheForm({
    activationTime: fixedActivationTime,
    ratingPlanGroup: ratingPlanGroup,
  });

  cy.usePactWait('postRatingProfile')
    .its('response.statusCode')
    .should('eq', 201);
};

export const putProfile = () => {
  const ratingProfile = RatingProfiles.body[0];
  cy.intercept('GET', '**/api/brand/rating_profiles/1', {
    ...ratingProfile,
  }).as('getRatingProfile-1');

  cy.intercept('PUT', '**/api/brand/rating_profiles/1', {
    ...updateItem.response,
  }).as('putRatingProfile-1');

  cy.get('table [data-testid="EditIcon"]').first().click();

  const { activationTime, ratingPlanGroup } = updateItem.request;
  const fixedActivationTime = activationTime.replace(' ', 'T');

  cy.fillTheForm({
    activationTime: fixedActivationTime,
    ratingPlanGroup: ratingPlanGroup,
  });

  cy.usePactWait('putRatingProfile-1')
    .its('response.statusCode')
    .should('eq', 200);
};

export const deleteProfile = () => {
  cy.intercept('DELETE', '**/api/brand/rating_profiles/1', {
    statusCode: 204,
  }).as('deleteRatingProfile-1');

  cy.get('table [data-testid="DeleteIcon"]').first().click();

  cy.get('[role="dialog"]')
    .filter(':visible')
    .contains('Yes, delete it')
    .click();

  cy.usePactWait(['deleteRatingProfile-1'])
    .its('response.statusCode')
    .should('eq', 204);

  cy.get('header').should('contain', 'Rating Profiles');
};

const openSimulateCall = (routingTagIds) => {
  cy.intercept('GET', '**/api/brand/companies/1?*', {
    body: { routingTagIds },
  }).as('getCompanyRoutingTags');

  cy.get('.list-content-header [data-testid="MoreHorizIcon"]').first().click();
  cy.contains('Simulate call').click();
  cy.get('[role="dialog"]').contains('Simulate call');

  cy.contains('Phone number')
    .siblings('.input-field')
    .clear()
    .type(simulateCallItem.request.number);

  cy.contains('Duration (seconds)')
    .siblings('.input-field')
    .clear()
    .type(simulateCallItem.request.duration);
};

const fillSimulateCall = (response, alias) => {
  cy.usePactIntercept(
    {
      method: 'POST',
      url: '**/api/brand/rating_profiles/1/simulate_call',
      response,
    },
    alias
  );

  cy.intercept('POST', '**/api/brand/rating_profiles/2/simulate_call', {
    statusCode: 500,
  }).as('postSimulateCall-2');

  openSimulateCall([]);

  cy.wait('@getCompanyRoutingTags');
  cy.get('[role="dialog"] .autocomplete').should('not.exist');

  cy.get('[role="dialog"] button').contains('Accept').click();
};

export const simulateCall = () => {
  fillSimulateCall(simulateCallItem.response, 'postSimulateCall');

  cy.usePactWait(['postSimulateCall'])
    .its('response.statusCode')
    .should('eq', 200);

  cy.get('[role="dialog"] table tbody tr')
    .should('have.length', 1)
    .and('contain', simulateCallItem.response.body.plan);

  cy.get('@postSimulateCall-2.all').should('have.length', 0);
};

export const simulateCallUnauthorizedDestination = () => {
  fillSimulateCall(
    simulateCallUnauthorizedDestinationItem.response,
    'postSimulateCallUnauthorizedDestination'
  );

  cy.usePactWait(['postSimulateCallUnauthorizedDestination'])
    .its('response.statusCode')
    .should('eq', 400);

  cy.get('[role="dialog"]')
    .should(
      'contain',
      'The active rating plan does not allow calling this destination'
    )
    .and('not.contain', 'UNAUTHORIZED_DESTINATION');
};

export const simulateCallWithRoutingTag = () => {
  cy.usePactIntercept(
    {
      method: 'POST',
      url: '**/api/brand/rating_profiles/1/simulate_call',
      response: simulateCallItem.response,
    },
    'postSimulateCallWithRoutingTag'
  );

  openSimulateCall([1]);

  cy.get('[role="dialog"] .autocomplete input').click();
  cy.get('[role="option"]').contains('TagName').click();

  cy.get('[role="dialog"] button').contains('Accept').click();

  cy.usePactWait(['postSimulateCallWithRoutingTag'])
    .its('request.body')
    .should('contain', 'routingTag=1');

  cy.get('[role="dialog"] table tbody tr')
    .should('have.length', 1)
    .and('contain', simulateCallItem.response.body.plan);
};
