import editProfile from '../../fixtures/Profile/put.json';

export const putMyAccount = () => {
  cy.usePactIntercept(
    {
      method: 'PUT',
      url: `**/api/user/my/profile`,
      response: editProfile.response,
    },
    'editProfile'
  );

  const { name, lastname, email } = editProfile.request;
  cy.fillTheForm({ name, lastname, email });

  cy.get('div[role="alert"]')
    .find('div')
    .eq(1)
    .should('contain.text', 'Entity sucessfully updated');
};

export const generateStrongPassword = () => {
  const strongPassword =
    /^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{12,}$/;

  cy.get('input[name="changePassword"]').check();

  cy.get('[aria-label="Generate new secure password"]').click();

  cy.get('input[name="pass"]')
    .invoke('val')
    .should('match', strongPassword)
    .then((password) => {
      cy.get('input[name="repeatPass"]').should('have.value', password);
    });
};
