<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/*
 * @author Samuel Pearce <samuel.pearce@open.ac.uk>
 */

class UserService
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Returns an array of matching items.
     *
     * @return User[]
     */
    public function findBy(string $username): array
    {
        return $this->repository->findBy(['username' => $username]);
    }

    /**
     * Adds a new user.
     *
     * @return User The managed persisted object
     */
    public function add(User $user): User
    {
        $plainPassword = $user->getPlainPassword();
        if (($user->getPassword() === '' || $user->getPassword() === '0') && $plainPassword !== null && $plainPassword !== '') {
            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            $user->clearPlainPassword();
        }
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /**
     * Creates and persists a new user.
     *
     * @param list<string> $roles
     * @return User The managed persisted object
     */
    public function create(string $username, string $email, string $unhashedPassword, array $roles = ['ROLE_USER']): User
    {
        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        if (!in_array('ROLE_USER', $roles, true)) {
            $roles[] = 'ROLE_USER';
        }
        $user->setRoles($roles);

        $password = $this->passwordHasher->hashPassword($user, $unhashedPassword);
        $user->setPassword($password);
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function promote(string $username, string $role): void
    {
        $user = $this->repository->findOneBy(['username' => $username]);
        if ($user === null) {
            throw new \InvalidArgumentException(sprintf('User "%s" not found.', $username));
        }

        $roles = $user->getRoles();
        if (!in_array($role, $roles, true)) {
            $roles[] = $role;
        }
        $user->setRoles($roles);
        $this->em->persist($user);
        $this->em->flush();
    }
}
