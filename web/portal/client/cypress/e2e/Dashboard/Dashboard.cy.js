import DashboardItem from '../../fixtures/My/Dashboard/getDashboard.json';
import ProfileItem from '../../fixtures/My/Profile/getProfile.json';

describe('Dashboard', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard');
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', '/client/vpbx/');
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
    cy.get('[data-testid=kpi-users] a').click();

    cy.contains('Users');
  });

  it('can go to extensions', () => {
    cy.get('[data-testid=kpi-extensions] a').click();

    cy.contains('Extensions');
  });

  it('can go to ddis', () => {
    cy.get('[data-testid=kpi-ddis] a').click();

    cy.contains('DDIs');
  });

  it('contains last added users', () => {
    cy.get('[data-testid=latest] .title').should('contain', 'Last added users');

    // Check the table headers
    const tableHead = ['Name', 'Last Name', 'Extension', 'Outgoing DDI'];
    tableHead.forEach((th, index) => {
      cy.get('[data-testid=latest] table thead th')
        .eq(index)
        .should('contain.text', th);
    });

    const latestUsers = DashboardItem.body.latestUsers;

    latestUsers.forEach((user, index) => {
      // Check the table body for specific row contents
      cy.get('[data-testid=latest] table tbody tr')
        .eq(index) // First row
        .within(() => {
          cy.get('td').eq(0).should('contain.text', user.name);
          cy.get('td').eq(1).should('contain.text', user.lastName);
          cy.get('td').eq(2).should('contain.text', user.extension);
          cy.get('td').eq(3).should('contain.text', user.outgoingDdi);
        });
    });
  });

  it('shows the direction of the active calls', () => {
    cy.get('[data-testid=kpi-active-calls]').should(
      'contain',
      '1 outbound · 1 inbound'
    );
  });

  it('shows the channel usage', () => {
    cy.get('[data-testid=channel-usage] .title').should(
      'contain',
      'Channel usage, last 24 hours'
    );
    cy.get('[data-testid=channel-usage]')
      .should('contain', 'Max usage')
      .and('not.contain', '[object Object]');
  });
});

describe('Dashboard for an administrator without read access', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashboard-restricted');
    cy.intercept('GET', '**/api/client/my/profile', {
      ...ProfileItem,
      body: { ...ProfileItem.body, restricted: true, acls: [] },
    });
    cy.before();
  });

  it('neither shows nor requests what it cannot read', () => {
    cy.get('[data-testid=information]').should('exist');
    cy.get('[data-testid=channel-usage]').should('not.exist');
    cy.get('[data-testid=kpi-active-calls]').should('not.exist');

    cy.get('@getChannelUsages.all').should('have.length', 0);
    cy.get('@getMyActiveCalls.all').should('have.length', 0);
  });
});
