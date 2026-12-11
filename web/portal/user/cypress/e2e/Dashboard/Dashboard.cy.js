import CallHistroryCollection from '../../fixtures/My/Calls/getCallHistory.json';
import DashboardItem from '../../fixtures/My/Dashboard/getDashboard.json';

describe('Dashboard', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard');
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', 'user_portal');
  });

  it('contains User Information', () => {
    cy.get('[data-testid=information] .title').should(
      'contain',
      'User information'
    );

    Object.values(DashboardItem.body).forEach((value) => {
      cy.get('[data-testid=information]').should('contain', value);
    });
  });

  it('can go to Call forward settings', () => {
    cy.get('[data-testid=kpi-call-forwards] .footer a').click();

    cy.contains('Call forward settings');
  });

  it('can go to Inbound calls', () => {
    cy.get('[data-testid=kpi-inbound] .footer a').click();

    cy.contains('Calls');
  });

  it('can go to Outbound calls', () => {
    cy.get('[data-testid=kpi-outbound] .footer a').click();

    cy.contains('Calls');
  });

  it('contains Last Calls', () => {
    cy.get('[data-testid=latest] .title').should('contain', 'Last Calls');

    const tableHead = ['Date', 'Caller', 'Callee', 'Duration'];
    tableHead.forEach((th, index) => {
      cy.get('[data-testid=latest] thead th')
        .eq(index)
        .should('contain.text', th);
    });

    CallHistroryCollection.body.forEach((row, index) => {
      cy.get('[data-testid=latest] tbody tr')
        .eq(index)
        .within(() => {
          cy.get('td').eq(0).should('contain.text', row.startTime);
          cy.get('td').eq(1).should('contain.text', row.caller);
          cy.get('td').eq(2).should('contain.text', row.callee);
          cy.get('td').eq(3).should('contain.text', row.duration);
        });
    });
  });
});
