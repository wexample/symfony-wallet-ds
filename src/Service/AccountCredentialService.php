<?php

namespace Wexample\SymfonyWalletDs\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;
use Wexample\SymfonyWallet\Entity\AbstractCredential;
use Wexample\SymfonyWallet\Interface\OwnedCredentialInterface;
use Wexample\SymfonyWallet\Service\CredentialTypeRegistry;

/**
 * The credentials of the signed-in account — those it holds
 * (OwnedCredentialInterface) —, for its own pages: found among its own
 * alone, created as its own. An application whose credentials no account
 * holds has none: every page of them answers 404.
 */
final readonly class AccountCredentialService
{
    /**
     * @param class-string<AbstractCredential>|null $credentialClass
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private CredentialTypeRegistry $typeRegistry,
        private ?string $credentialClass,
    ) {
    }

    /** Whether accounts hold credentials of their own here. */
    public function isEnabled(): bool
    {
        return null !== $this->credentialClass && is_a($this->credentialClass, OwnedCredentialInterface::class, true);
    }

    /** One of the account's, by its id; another's, or none, not found. */
    public function find(string $id): AbstractCredential
    {
        $credential = $this->isEnabled() ? $this->entityManager->getRepository($this->credentialClass)->findOneBy([
            'id' => $id,
            'owner' => $this->getAccount(),
        ]) : null;

        return $credential ?? throw new NotFoundHttpException('No credential '.$id);
    }

    /** A new one of a declared type, the account's own, not saved. */
    public function create(string $type): AbstractCredential
    {
        if (! $this->isEnabled() || ! $this->typeRegistry->has($type)) {
            throw new NotFoundHttpException('No credential of kind '.$type);
        }

        /** @var AbstractCredential&OwnedCredentialInterface $credential */
        $credential = new $this->credentialClass();
        $credential->setType($type);
        $credential->setOwner($this->getAccount());

        return $credential;
    }

    /** The account's credentials, to list. */
    public function createQueryBuilder(string $alias): QueryBuilder
    {
        if (! $this->isEnabled()) {
            throw new NotFoundHttpException('No credentials of an account here');
        }

        return $this->entityManager->getRepository($this->credentialClass)->createQueryBuilder($alias)
            ->andWhere($alias.'.owner = :owner')
            ->setParameter('owner', $this->getAccount());
    }

    private function getAccount(): UserEntityInterface
    {
        $user = $this->security->getUser();

        return $user instanceof UserEntityInterface ? $user : throw new NotFoundHttpException('No account signed in');
    }
}
