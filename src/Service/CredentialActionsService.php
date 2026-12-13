<?php

namespace Wexample\SymfonyWalletDs\Service;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Wexample\SymfonyWallet\Entity\AbstractCredential;

/**
 * The actions a credential's row offers in a list — test it, remove it when
 * nothing names it, edit it in a panel —, for one set of credentials: the
 * platform's (no prefix), an account's (`account_`), or one an application
 * scopes its own way (`project_`, with its route parameters). Each set
 * routes them as `<prefix>credential_<action>`, and names its CSRF tokens
 * the same.
 */
final readonly class CredentialActionsService
{
    public const string ACTION_CHECK = 'check';
    public const string ACTION_CREATE = 'create';
    public const string ACTION_DELETE = 'delete';
    public const string ACTION_EDIT = 'edit';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    /**
     * @param iterable<AbstractCredential> $credentials
     * @param array<string, int> $usages By credential id (CredentialUsageService)
     * @param array<string, string> $routeParameters Those of the set's routes beside `id`
     *
     * @return array<string, list<array<string, mixed>>> By credential id
     */
    public function build(iterable $credentials, array $usages, string $prefix = '', array $routeParameters = []): array
    {
        $actions = [];

        foreach ($credentials as $credential) {
            $id = (string) $credential->getId();
            $parameters = $routeParameters + ['id' => $id];

            $actions[$id] = [[
                'href' => $this->urlGenerator->generate(self::getName($prefix, self::ACTION_CHECK), $parameters),
                'method' => 'post',
                'token' => $this->csrfTokenManager->getToken(self::getName($prefix, self::ACTION_CHECK))->getValue(),
                'icon' => 'ph:bold/plugs-connected',
                'label' => 'Test',
            ]];

            // Named somewhere, it stays.
            if (0 === ($usages[$id] ?? 0)) {
                $actions[$id][] = [
                    'href' => $this->urlGenerator->generate(self::getName($prefix, self::ACTION_DELETE), $parameters),
                    'method' => 'post',
                    'token' => $this->csrfTokenManager->getToken(self::getName($prefix, self::ACTION_DELETE))->getValue(),
                    'icon' => 'ph:bold/trash',
                    'label' => 'Delete',
                    'confirm' => [
                        'title' => 'Delete '.$credential->getTitle(),
                        'message' => 'Its parameters are lost; nothing uses it.',
                        'accept' => 'Delete',
                    ],
                ];
            }

            $actions[$id][] = [
                'href' => $this->urlGenerator->generate(self::getName($prefix, self::ACTION_EDIT), $parameters),
                'target' => 'panel',
                'icon' => 'ph:bold/pencil-simple',
                'label' => 'Edit',
            ];
        }

        return $actions;
    }

    /** The route, and CSRF token, of an action in a set: `account_credential_check`. */
    public static function getName(string $prefix, string $action): string
    {
        return $prefix.'credential_'.$action;
    }
}
