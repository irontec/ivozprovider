import DashboardItem from '../../fixtures/My/Dashboard/getDashboard.json';
import ProfileItem from '../../fixtures/My/Profile/getProfile.json';

describe('Dashboard', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard');
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', 'administration_portal/brand');
  });

  it('contains Brand information', () => {
    cy.get('[data-testid=information] .title').should(
      'contain',
      'Brand information'
    );

    const { name, nif, postalCode, sipDomain, maxCalls } =
      DashboardItem.body.brand;

    [name, nif, postalCode, sipDomain, maxCalls].forEach((value, index) => {
      cy.get('[data-testid=information] .row .value')
        .eq(index)
        .should('have.text', value);
    });
  });

  it('can go to ddis', () => {
    cy.get('[data-testid=kpi-ddis] .footer a').click();

    cy.contains('DDIs');
  });

  it('can go to carriers', () => {
    cy.get('[data-testid=kpi-carriers] .footer a').click();

    cy.contains('Carriers');
  });

  it('shows the registered devices', () => {
    cy.get('[data-testid=devices] .center')
      .should('contain', '4')
      .and('contain', 'of 14');
  });

  it('counts clients by type', () => {
    cy.get('[data-testid=clients-by-type] .column').should('have.length', 4);
  });

  it('contains Last added clients', () => {
    cy.get('[data-testid=latest] .title').should(
      'contain',
      'Last added clients'
    );

    const tableHead = ['Name', 'Type', 'SIP domain', 'Max calls'];
    tableHead.forEach((th, index) => {
      cy.get('[data-testid=latest] thead th')
        .eq(index)
        .should('contain.text', th);
    });

    DashboardItem.body.recentActivity.forEach((row, index) => {
      cy.get('[data-testid=latest] tbody tr')
        .eq(index)
        .within(() => {
          cy.get('td').eq(0).should('contain.text', row.name);
          cy.get('td').eq(1).should('contain.text', row.type);
          cy.get('td').eq(2).should('contain.text', row.domainUsers);
          cy.get('td').eq(3).should('contain.text', row.maxCalls);
        });
    });
  });
});

describe('Dashboard for an administrator without read access', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashboard-restricted');
    cy.intercept('GET', '**/api/brand/my/profile', {
      ...ProfileItem,
      body: { ...ProfileItem.body, restricted: true, acls: [] },
    });
    cy.before();
  });

  it('neither shows nor requests what it cannot read', () => {
    cy.get('[data-testid=information]').should('exist');
    cy.get('[data-testid=kpi-active-calls]').should('not.exist');
    cy.get('[data-testid=devices]').should('not.exist');

    cy.get('@getMyActiveCalls.all').should('have.length', 0);
    cy.get('@getRegistrationSummary.all').should('have.length', 0);
  });
});
