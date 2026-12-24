import DashboardItem from '../../fixtures/My/Dashboard/getWholesaleDashboard.json';
import { CLIENT_TYPE } from '../../support/commands/prepareGenericPactInterceptors';

describe('Dashboard Wholesale', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard-Wholesale', {
      clientType: CLIENT_TYPE.Wholesale,
    });
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', '/client/wholesale/');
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

  it('can go to Active Calls', () => {
    cy.get('[data-testid=kpi-active-calls] a').click();

    cy.contains('Active call');
  });

  it('contains last calls', () => {
    cy.get('[data-testid=latest] .title').should('contain', 'Last Calls');

    const tableHead = ['Date', 'Caller', 'Callee', 'Duration'];
    tableHead.forEach((th, index) => {
      cy.get('[data-testid=latest] table thead th')
        .eq(index)
        .should('contain.text', th);
    });

    const latestBillableCalls = DashboardItem.body.latestBillableCalls;

    latestBillableCalls.forEach((call, index) => {
      cy.get('[data-testid=latest] table tbody tr')
        .eq(index)
        .within(() => {
          cy.get('td').eq(0).should('contain.text', call.date);
          cy.get('td').eq(1).should('contain.text', call.caller);
          cy.get('td').eq(2).should('contain.text', call.callee);
          cy.get('td').eq(3).should('contain.text', call.duration);
        });
    });
  });
});
