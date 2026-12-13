<?php

namespace Wexample\SymfonyWalletDs\Controller\Api\Account;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Type;
use Wexample\SymfonyApi\Api\Attribute\QueryOption\CustomQueryOption;
use Wexample\SymfonyApi\Api\Attribute\QueryOption\LengthQueryOption;
use Wexample\SymfonyApi\Api\Attribute\QueryOption\PageQueryOption;
use Wexample\SymfonyApi\Api\Attribute\QueryOption\SearchQueryOption;
use Wexample\SymfonyApi\Api\Attribute\QueryOption\SortQueryOption;
use Wexample\SymfonyApi\Api\Class\ApiResponse;
use Wexample\SymfonyApi\Api\Controller\AbstractApiController;
use Wexample\SymfonyHelpers\Controller\AbstractController;
use Wexample\SymfonyHelpers\Helper\RoleHelper;
use Wexample\SymfonyHelpers\Helper\VariableHelper;
use Wexample\SymfonyWallet\Service\CredentialPresenter;
use Wexample\SymfonyWallet\Service\CredentialUsageService;
use Wexample\SymfonyWalletDs\Controller\Pages\Account\CredentialController as PagesCredentialController;
use Wexample\SymfonyWalletDs\Service\AccountCredentialService;
use Wexample\SymfonyWalletDs\Service\CredentialActionsService;

/**
 * The signed-in account's own credentials, on the session, in the shape the
 * platform's are read in (CredentialPresenter), never their secrets: the
 * `account` endpoint of `_api/credential/`, which credential-table reads.
 * Their tests go through the platform's endpoints, which let the account
 * holding one through (CredentialVoter).
 */
#[Route(path: '_api/credential/', name: 'api_credential_')]
#[IsGranted(RoleHelper::ROLE_USER)]
class CredentialController extends AbstractApiController
{
    final public const string ROUTE_ACCOUNT = 'account';

    #[Route(path: self::ROUTE_ACCOUNT, name: self::ROUTE_ACCOUNT, methods: AbstractController::ROUTE_OPTIONS_METHOD_ONLY_GET, options: AbstractController::ROUTE_OPTIONS_ONLY_EXPOSE)]
    #[PageQueryOption]
    #[LengthQueryOption]
    #[SearchQueryOption]
    #[SortQueryOption(allowed: ['title', 'type', 'checkedAt'], default: 'title')]
    #[CustomQueryOption(key: 'type', constraint: new Type(type: VariableHelper::VARIABLE_TYPE_STRING))]
    public function account(
        Request $request,
        AccountCredentialService $accountCredentials,
        CredentialPresenter $presenter,
        CredentialUsageService $usageService,
        CredentialActionsService $actionsService,
    ): ApiResponse {
        $builder = $accountCredentials->createQueryBuilder('credential');

        if ($search = trim((string) self::getQueryOptionValue($request, VariableHelper::SEARCH, ''))) {
            $builder
                ->andWhere('LOWER(credential.title) LIKE :search OR LOWER(credential.type) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($search).'%');
        }

        // Several types joined by commas, as the platform's list reads them.
        if ($types = array_filter(explode(',', (string) $request->query->get('type', '')))) {
            $builder->andWhere('credential.type IN (:types)')->setParameter('types', array_values($types));
        }

        return self::apiResponseQueryPage(
            $request,
            $builder,
            function (array $credentials) use ($presenter, $usageService, $actionsService): array {
                $usages = $usageService->countUsages($credentials);

                return $presenter->presentCollection($credentials, [
                    'usages' => $usages,
                    'actions' => $actionsService->build($credentials, $usages, PagesCredentialController::PREFIX),
                ]);
            },
        );
    }
}
