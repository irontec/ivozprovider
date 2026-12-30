describe('in Language', () => {
  beforeEach(() => {
    cy.prepareGenericPactInterceptors('Language');
    cy.before();
    cy.get('.title').should('contain', 'Operator information');
  });

  ///////////////////////
  // Modify Spanish Language
  ///////////////////////
  it('can modify Spanish Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Español').click();
    cy.get('.title').should('contain', 'Información de operador');
  });

  ///////////////////////
  // Modify Catalan Language
  ///////////////////////
  it('can modify Catalan Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Català').click();
    cy.get('.title').should('contain', 'Información de operador');
  });

  ///////////////////////
  // Modify Italian Language
  ///////////////////////
  it('can modify Italian Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Italiano').click();
    cy.get('.title').should('contain', 'Operator information');
  });

  ///////////////////////
  // Modify Euskera Language
  ///////////////////////
  it('can modify Euskera Language', () => {
    cy.get('.language-toggle').click();
    cy.contains('.language-option', 'Euskera').click();
    cy.get('.title').should('contain', 'Operadore informazioa');
  });
});
