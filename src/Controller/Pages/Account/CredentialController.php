<?php

namespace Wexample\SymfonyWalletDs\Controller\Pages\Account;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Wexample\SymfonyForms\Attribute\EntityFormProcessor;
use Wexample\SymfonyForms\Service\FormProcessor\Notification;
use Wexample\SymfonyHelpers\Attribute\RouteDescription;
use Wexample\SymfonyHelpers\Helper\RoleHelper;
use Wexample\SymfonyLoader\Controller\AbstractPagesController;
use Wexample\SymfonyWallet\Entity\AbstractCredential;
use Wexample\SymfonyWallet\Service\CredentialCheckService;
use Wexample\SymfonyWallet\Service\CredentialTypeRegistry;
use Wexample\SymfonyWallet\Service\CredentialUsageService;
use Wexample\SymfonyWalletDs\Service\AccountCredentialService;
use Wexample\SymfonyWalletDs\Service\CredentialActionsService;
use Wexample\SymfonyWalletDs\Service\FormProcessor\AccountCredentialFormProcessor;
use Wexample\SymfonyWalletDs\Service\FormProcessor\DataResolver\AccountCredentialFormDataResolver;
use Wexample\SymfonyWalletDs\Traits\SymfonyWalletDsBundleClassTrait;

/**
 * The signed-in account's own credentials — a mailbox's password, say —:
 * listed, added by type, set, tested and removed by that account alone,
 * with no administrator's role. Another's, or the platform's, are not found
 * here; an application whose credentials no account holds
 * (OwnedCredentialInterface) answers 404.
 */
#[Route(path: '/account/credentials/', name: self::ROUTE_PREFIX)]
#[IsGranted(RoleHelper::ROLE_USER)]
final class CredentialController extends AbstractPagesController
{
    use SymfonyWalletDsBundleClassTrait;

    /** The set's prefix (CredentialActionsService): `account_credential_<action>`. */
    final public const string PREFIX = 'account_';
    final public const string ROUTE_PREFIX = self::PREFIX.'credential_';
    final public const string ROUTE_INDEX = 'index';
    final public const string ROUTE_INDEX_NAME = self::ROUTE_PREFIX.self::ROUTE_INDEX;

    private const string TRANSLATION_DOMAIN = 'WexampleSymfonyWalletDsBundle.pages.account.credential.index::';

    #[RouteDescription('The credentials of the signed-in account, with their last test, to search, sort and act on.')]
    #[Route(path: '', name: self::ROUTE_INDEX)]
    public function index(AccountCredentialService $accountCredentials, CredentialTypeRegistry $typeRegistry): Response
    {
        if (! $accountCredentials->isEnabled()) {
            throw $this->createNotFoundException();
        }

        return $this->renderPage(self::ROUTE_INDEX, [
            'credential_types' => $typeRegistry->getChoices(),
        ]);
    }

    /** A new credential of the account, of the type chosen in the list's menu. */
    #[EntityFormProcessor(AccountCredentialFormProcessor::class, AbstractCredential::class, formArgumentName: 'credentialForm', formDataResolverClass: AccountCredentialFormDataResolver::class)]
    #[RouteDescription('Adds a credential of the type given to the signed-in account.')]
    #[Route(path: 'create/{type}', name: CredentialActionsService::ACTION_CREATE)]
    public function create(FormInterface $credentialForm, CredentialTypeRegistry $typeRegistry): Response
    {
        /** @var AbstractCredential $credential */
        $credential = $credentialForm->getData();

        return $this->renderPage('create', [
            'form_create' => $credentialForm->createView(),
            'type_title' => $typeRegistry->getLabel((string) $credential->getType()),
        ]);
    }

    #[EntityFormProcessor(AccountCredentialFormProcessor::class, AbstractCredential::class, formArgumentName: 'credentialForm', formDataResolverClass: AccountCredentialFormDataResolver::class)]
    #[RouteDescription('Edits one of the signed-in account\'s credentials: its title and its parameters.')]
    #[Route(path: '{id}/edit', name: CredentialActionsService::ACTION_EDIT, requirements: ['id' => Requirement::UUID])]
    public function edit(FormInterface $credentialForm, CredentialTypeRegistry $typeRegistry): Response
    {
        /** @var AbstractCredential $credential */
        $credential = $credentialForm->getData();

        return $this->renderPage('edit', [
            'form_edit' => $credentialForm->createView(),
            'credential' => $credential,
            'type_title' => $typeRegistry->getLabel((string) $credential->getType()),
        ]);
    }

    /** Its test asked; the list says how it went once it is answered. */
    #[Route(path: '{id}/check', name: CredentialActionsService::ACTION_CHECK, requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    public function check(
        string $id,
        Request $request,
        AccountCredentialService $accountCredentials,
        CredentialCheckService $checkService,
        TranslatorInterface $translator,
    ): RedirectResponse {
        $this->assertCsrf($request, CredentialActionsService::ACTION_CHECK);
        $credential = $accountCredentials->find($id);
        $checkService->ask($credential);
        $this->notify($translator, Notification::TYPE_SUCCESS, 'check.asked', ['%title%' => $credential->getTitle()]);

        return $this->redirectToRoute(self::ROUTE_INDEX_NAME);
    }

    /** Removes one of its credentials nothing names, then back to the list. */
    #[Route(path: '{id}/delete', name: CredentialActionsService::ACTION_DELETE, requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    public function delete(
        string $id,
        Request $request,
        AccountCredentialService $accountCredentials,
        CredentialUsageService $usageService,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): RedirectResponse {
        $this->assertCsrf($request, CredentialActionsService::ACTION_DELETE);
        $credential = $accountCredentials->find($id);

        if ($usageService->isUsed($credential)) {
            $this->notify($translator, Notification::TYPE_WARNING, 'delete.kept', ['%title%' => $credential->getTitle()]);
        } else {
            $entityManager->remove($credential);
            $entityManager->flush();
            $this->notify($translator, Notification::TYPE_SUCCESS, 'delete.done', ['%title%' => $credential->getTitle()]);
        }

        return $this->redirectToRoute(self::ROUTE_INDEX_NAME);
    }

    private function assertCsrf(Request $request, string $action): void
    {
        if (! $this->isCsrfTokenValid(CredentialActionsService::getName(self::PREFIX, $action), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
    }

    /** Said in a toast on the page the redirect reaches, once. */
    private function notify(TranslatorInterface $translator, string $type, string $key, array $parameters): void
    {
        $this->addFlash($type, (new Notification($translator->trans(self::TRANSLATION_DOMAIN.$key, $parameters), $type))->toArray());
    }
}
