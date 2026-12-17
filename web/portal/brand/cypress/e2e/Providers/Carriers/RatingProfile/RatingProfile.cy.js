import RatingProfiles from '../../../../fixtures/Provider/RatingProfile/getCollection.json';
import { simulateCall } from '../../../Clients/common/RatingProfile.tests';

describe('in Carrier Rating Profiles', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Carriers-Rating-Profiles');
    cy.before();

    cy.get('svg[data-testid="PrecisionManufacturingIcon"]').first().click();
    cy.contains('Carriers').click();
    // First carrier does not calculate costs, so it has no rating profiles
    cy.get('td button svg[data-testid="MoreHorizIcon"]').eq(1).click();
    cy.get('li.MuiMenuItem-root').contains('Rating Profiles').click();

    cy.get('header').should('contain', 'Rating Profiles');

    cy.get('table').should('contain', RatingProfiles.body[0].ratingPlanGroup);
  });

  it('simulate call', simulateCall);
});
