import DashboardItem from '../../fixtures/My/Dashboard/getResidentialDashboard.json';
import { CLIENT_TYPE } from '../../support/commands/prepareGenericPactInterceptors';

describe('Dashboard Residential', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard-Residential', {
      clientType: CLIENT_TYPE.Residential,
    });
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', '/client/residential/');
  });

  it('contains Client Information', () => {
    cy.get('[data-testid=information] .title').should(
      'contain',
      'Client information'
    );

    Object.values(DashboardItem.body.client).forEach((value, index) => {
      cy.get('[data-testid=information] .row .value')
        .eq(index)
        .should('have.text', value);
    });
  });

  it('can go to Residential devices', () => {
    cy.get('[data-testid=kpi-residential-devices] a').click();

    cy.contains('Residential Devices');
  });

  it('can go to voicemails', () => {
    cy.get('[data-testid=kpi-voicemails] a').click();

    cy.contains('Voicemails');
  });

  it('can go to ddis', () => {
    cy.get('[data-testid=kpi-ddis] a').click();

    cy.contains('DDIs');
  });

  it('contains last added residential devices', () => {
    cy.get('[data-testid=latest] .title').should(
      'contain',
      'Last added Residential Devices'
    );

    // Check the table headers
    const tableHead = ['Name', 'Description', 'Outgoing DDI'];
    tableHead.forEach((th, index) => {
      cy.get('[data-testid=latest] table thead th')
        .eq(index)
        .should('contain.text', th);
    });

    const latestResidentialDevices =
      DashboardItem.body.latestResidentialDevices;

    latestResidentialDevices.forEach((account, index) => {
      cy.get('[data-testid=latest] table tbody tr')
        .eq(index)
        .within(() => {
          cy.get('td').eq(0).should('contain.text', account.name);
          cy.get('td').eq(1).should('contain.text', account.description);
          cy.get('td').eq(2).should('contain.text', account.outgoingDdi);
        });
    });
  });
});
