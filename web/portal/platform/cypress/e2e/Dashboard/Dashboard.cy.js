import DashboardItem from '../../fixtures/My/Dashboard/getDashboard.json';
import ProfileItem from '../../fixtures/My/Profile/getProfile.json';

describe('Dashboard', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashobard');
    cy.before();

    cy.get('a.footnote')
      .should('have.attr', 'href')
      .and('include', 'administration_portal/platform');
  });

  it('contains Operator information', () => {
    cy.get('[data-testid=information] .title').should(
      'contain',
      'Operator information'
    );

    Object.values(DashboardItem.body.admin).forEach((value, index) => {
      cy.get('[data-testid=information] .row .value')
        .eq(index)
        .should('have.text', value);
    });
  });

  it('can go to brands', () => {
    cy.get('[data-testid=kpi-brands] .footer a').click();

    cy.contains('Brands');
  });

  it('cannot go to clients nor users', () => {
    cy.get('[data-testid=kpi-clients] a').should('not.exist');
    cy.get('[data-testid=kpi-users] a').should('not.exist');
  });

  it('shows the averages', () => {
    const { brandNumber, clientNumber, userNumber, vpbxNumber } =
      DashboardItem.body;

    cy.get('[data-testid=averages] .value')
      .eq(0)
      .should('have.text', String(Math.round(clientNumber / brandNumber)));
    cy.get('[data-testid=averages] .value')
      .eq(1)
      .should('have.text', String(Math.round(userNumber / vpbxNumber)));
  });

  it('counts clients by type', () => {
    cy.get('[data-testid=clients-by-type] .column')
      .should('have.length', 4)
      .first()
      .should('contain', 'Virtual PBXs')
      .and('contain', DashboardItem.body.vpbxNumber);
  });

  it('contains Last added brands', () => {
    cy.get('[data-testid=latest] .title').should(
      'contain',
      'Last added brands'
    );

    const tableHead = ['Name', 'TIN', 'SIP domain', 'Max Calls'];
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
          cy.get('td').eq(1).should('contain.text', row.nif);
          cy.get('td').eq(2).should('contain.text', row.sipDomain);
          cy.get('td').eq(3).should('contain.text', row.maxCalls);
        });
    });
  });
});

describe('Dashboard for an administrator without read access', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Dashboard-restricted');
    cy.intercept('GET', '**/api/platform/my/profile', {
      ...ProfileItem,
      body: { ...ProfileItem.body, restricted: true, acls: [] },
    });
    cy.before();
  });

  it('neither shows nor requests what it cannot read', () => {
    cy.get('[data-testid=information]').should('exist');
    cy.get('[data-testid=kpi-active-calls]').should('not.exist');
    cy.get('[data-testid=calls-by-direction]').should('not.exist');

    cy.get('@getMyActiveCalls.all').should('have.length', 0);
  });
});
