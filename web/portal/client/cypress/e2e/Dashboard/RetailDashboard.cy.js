import DashboardItem from '../../fixtures/My/Dashboard/getDashboard.json';
import { CLIENT_TYPE } from '../../support/commands/prepareGenericPactInterceptors';

describe('Dashboard Retail', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard-Retail', {
      clientType: CLIENT_TYPE.Retail,
    });
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', '/client/retail/');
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

  it('can go to users', () => {
    cy.get('[data-testid=kpi-retail-accounts] a').click();

    cy.contains('Retail Accounts');
  });

  it('can go to ddis', () => {
    cy.get('[data-testid=kpi-ddis] a').click();

    cy.contains('DDIs');
  });

  it('can go to active calls', () => {
    cy.get('[data-testid=kpi-active-calls] a').click();

    cy.contains('Active call');
  });

  it('contains last added retail accounts', () => {
    cy.get('[data-testid=latest] .title').should(
      'contain',
      'Last added Retail Accounts'
    );

    // Check the table headers
    const tableHead = ['Name', 'Description', 'Outgoing DDI'];
    tableHead.forEach((th, index) => {
      cy.get('[data-testid=latest] table thead th')
        .eq(index)
        .should('contain.text', th);
    });

    const latestRetailAccounts = DashboardItem.body.latestRetailAccounts;

    latestRetailAccounts.forEach((account, index) => {
      // Check the table body for specific row contents
      cy.get('[data-testid=latest] table tbody tr')
        .eq(index) // First row
        .within(() => {
          cy.get('td').eq(0).should('contain.text', account.name);
          cy.get('td').eq(1).should('contain.text', account.description);
          cy.get('td').eq(2).should('contain.text', account.outgoingDdi);
        });
    });
  });
});
