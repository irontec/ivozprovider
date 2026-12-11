import MyStatus from '../../fixtures/My/Status/getStatus.json';

describe('Header Avatar Menu', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Header');
    cy.before();
  });

  const openAvatarMenu = () => {
    cy.get('.account').first().click();
  };

  it('shows About and Logout options', () => {
    openAvatarMenu();
    cy.contains('About').should('be.visible');
    cy.contains('Logout').should('be.visible');
  });

  it('does not show QR code when gsQRCode is false', () => {
    openAvatarMenu();
    cy.get('canvas').should('not.exist');
    cy.contains('Terminal Status').should('be.visible');
    cy.contains(MyStatus.body.userAgent).should('be.visible');
  });

  it('shows the QR code and terminal status when gsQRCode is true', () => {
    cy.intercept('GET', '**/api/user/my/status*', {
      ...MyStatus,
      body: { ...MyStatus.body, gsQRCode: true },
    }).as('getStatusWithQr');
    cy.reload();
    cy.wait('@getStatusWithQr');

    openAvatarMenu();
    cy.get('canvas').should('be.visible');
    cy.contains('Terminal Status').should('be.visible');
    cy.contains(MyStatus.body.userAgent).should('be.visible');
  });

  it('opens About dialog on click', () => {
    openAvatarMenu();
    cy.contains('About').click();
    cy.get('[role="dialog"]').should('be.visible');
    cy.get('[role="dialog"]').contains('Version').should('be.visible');
  });

  it('closes About dialog on Accept', () => {
    openAvatarMenu();
    cy.contains('About').click();
    cy.contains('button', /accept/i).click();
    cy.get('[role="dialog"]').should('not.exist');
  });
});
