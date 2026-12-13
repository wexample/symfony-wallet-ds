<?php

namespace Wexample\SymfonyWalletDs\Service\FormProcessor\DataResolver;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;
use Wexample\SymfonyForms\Service\FormProcessor\FormProcessorDataResolverInterface;
use Wexample\SymfonyWallet\Entity\AbstractCredential;
use Wexample\SymfonyWalletDs\Service\AccountCredentialService;

/**
 * The credential an account's form edits: one of its own, by the route's
 * `id` — another's not found —, or a new one of the route's `type`, its own,
 * its kind deciding the form's fields.
 */
#[AutoconfigureTag('wexample.symfony_forms.form_processor_data_resolver')]
final readonly class AccountCredentialFormDataResolver implements FormProcessorDataResolverInterface
{
    public function __construct(
        private AccountCredentialService $accountCredentials,
    ) {
    }

    public function resolve(Request $request, array $options = []): AbstractCredential
    {
        if ($id = $request->attributes->get('id')) {
            return $this->accountCredentials->find((string) $id);
        }

        return $this->accountCredentials->create((string) $request->attributes->get('type'));
    }
}
