<?php

namespace App\Service\Account;

use App\Entity\User;
use App\Repository\SellerRepository;

/** The signed-in user as JSON, with roles and the seller shop (if any), so the UI can show the right menus. */
final class UserPresenter
{
    public function __construct(private readonly SellerRepository $sellers)
    {
    }

    public function present(User $user): array
    {
        $seller = $this->sellers->findOneByUser($user);

        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'displayName' => $user->getDisplayName(),
            'memberSince' => $user->getCreatedAt()->format('Y-m-d'),
            'roles' => $user->getRoles(),
            'isAdmin' => $user->isAdmin(),
            'seller' => null !== $seller ? ['slug' => $seller->getSlug(), 'name' => $seller->getName(), 'verified' => $seller->isVerified()] : null,
        ];
    }
}
