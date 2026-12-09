describe('in Language', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Language');
    cy.before();

    cy.get('.title').should('contain', 'Brand information');
  });

  ///////////////////////
  // Modify Spanish Language
  ///////////////////////
  it('can modify Spanish Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Español').click();
    cy.get('.title').should('contain', 'Información de marca');
  });

  ///////////////////////
  // Modify Catalan Language
  ///////////////////////
  it('can modify Catalan Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Català').click();
    cy.get('.title').should('contain', 'Información de marca');
  });

  ///////////////////////
  // Modify Italian Language
  ///////////////////////
  it('can modify Italian Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Italiano').click();
    cy.get('.title').should('contain', 'Brand information');
  });
});
