<?php

namespace App\Security;

use App\Entity\ApiToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/** Creates sign-in tokens. The plain token is returned once; only its hash is saved. */
final class TokenIssuer
{
    private const TTL = '+30 days';

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function issue(User $user): string
    {
        $plain = bin2hex(random_bytes(32));
        $this->em->persist(new ApiToken($user, hash('sha256', $plain), new \DateTimeImmutable(self::TTL)));
        $this->em->flush();

        return $plain;
    }
}
