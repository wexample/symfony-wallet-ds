<?php

namespace Wexample\SymfonyWalletDs\Service\FormProcessor;

use Symfony\Component\Form\FormInterface;
use Wexample\SymfonyHelpers\Helper\RoleHelper;
use Wexample\SymfonyWalletDs\Controller\Pages\Account\CredentialController;

/**
 * An account's own credential, saved as the platform's are
 * (CredentialFormProcessor: its parameters from their fields, a secret left
 * empty kept), by that account — the credential read through
 * AccountCredentialFormDataResolver, which finds none of another's —; then
 * back to the account's credentials.
 */
class AccountCredentialFormProcessor extends CredentialFormProcessor
{
    // Not the platform's administrators (CredentialFormProcessor): the
    // account holding it, which its resolver alone finds.
    public function getRequiredRoles(): array
    {
        return [RoleHelper::ROLE_USER];
    }

    protected function afterSave(object $entity, FormInterface $form): void
    {
        parent::afterSave($entity, $form);

        $this->redirectToRoute(CredentialController::ROUTE_INDEX_NAME);
    }
}
