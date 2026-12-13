## The platform's credentials

`/credentials/` (`credential_index`), for `ROLE_ADMIN`: the credentials no account holds (`AbstractCredential::isInternal`), listed from `_api/credential/list`, added by type, edited in a panel, tested, and removed when nothing names them.

## An account's own

`/account/credentials/` (`account_credential_index`), for any signed-in account: the credentials it holds, when the application's entity implements symfony-wallet's `OwnedCredentialInterface` — otherwise every page answers 404. Read from `_api/credential/account`; created as the account's own; another's not found. The application links it where its accounts look, their own menu:

```twig
{ icon: 'ph:bold/key', label: 'WexampleSymfonyWalletDsBundle.pages.account.credential.index::page_title' | trans, href: path('account_credential_index') }
```

A test asked from the edit page goes through `_api/credential/check/{id}`, which lets through whoever manages the credential (symfony-wallet's `CredentialVoter`): the account holding it, an administrator for any other.

## Another set of credentials

An application scoping credentials its own way — a project's — draws them with the same table, from an endpoint of its own under `_api/credential/`:

```twig
{{ vue(render_pass, '@WexampleSymfonyWalletDsBundle/components/credential-table', { endpoint: 'project', types: credential_types, filters: { project: project.id ~ '' } }) }}
```

Its rows' actions come from `CredentialActionsService::build()`, given the set's prefix and route parameters: each set routes them as `<prefix>credential_<action>` — `check`, `delete`, `edit` — and names its CSRF tokens the same.

```php
$actionsService->build($credentials, $usages, 'project_', ['project' => (string) $project->getId()]);
```
