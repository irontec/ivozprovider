import CarriersCollection from '../../../fixtures/Provider/Carriers/getCollection.json';
import CarrierItem from '../../../fixtures/Provider/Carriers/getItem.json';
import { simulateCallSingleLine } from '../../Clients/common/SimulateCall.tests';
import { postCarrier, putCarrier } from './Carriers.tests';

describe('in Carriers', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Carriers');
    cy.before();

    cy.get('svg[data-testid="PrecisionManufacturingIcon"]').first().click();
    cy.contains('Carriers').click();

    cy.get('header').should('contain', 'Carriers');

    cy.get('table').should('contain', CarriersCollection.body[0].name);
  });

  ///////////////////////
  // POST
  ///////////////////////
  it('add Carrier', postCarrier);

  ///////////////////////////////
  // PUT
  ///////////////////////////////
  it('edit Carrier', putCarrier);

  ///////////////////////////////
  // RATING PROFILES
  ///////////////////////////////
  it('simulate call from a carrier', () => {
    cy.intercept('GET', '**/api/brand/carriers/1', { ...CarrierItem });

    cy.get('td button svg[data-testid="MoreHorizIcon"]').eq(1).click();
    cy.get('li.MuiMenuItem-root').contains('Rating Profiles').click();
    cy.get('header').should('contain', 'Rating Profiles');

    simulateCallSingleLine();
  });
});
