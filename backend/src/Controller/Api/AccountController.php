<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Http\ApiException;
use App\Http\FieldValidator;
use App\Http\JsonBody;
use App\Service\Account\UserPresenter;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

/** "My account": profile, a few numbers, name and password change. */
#[Route('/api/account')]
final class AccountController
{
    public function __construct(
        private readonly UserPresenter $users,
        private readonly EntityManagerInterface $em,
        private readonly FieldValidator $validator,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function show(#[CurrentUser] User $user, Connection $db): JsonResponse
    {
        $stats = $db->fetchAssociative(
            "SELECT
                (SELECT COUNT(*) FROM purchase_order WHERE user_id = :u AND status IN ('paid', 'refunded')) AS orders,
                (SELECT COUNT(*) FROM product_key k JOIN order_item oi ON oi.id = k.order_item_id
                    JOIN purchase_order po ON po.id = oi.order_id WHERE po.user_id = :u AND k.status = 'sold') AS keys_owned,
                (SELECT COALESCE(SUM(total_cents - refunded_cents), 0) FROM purchase_order WHERE user_id = :u AND status IN ('paid', 'refunded')) AS spent_cents,
                (SELECT COALESCE(SUM(refunded_cents), 0) FROM purchase_order WHERE user_id = :u) AS refunded_cents",
            ['u' => $user->getId()],
        );

        return new JsonResponse([
            'user' => $this->users->present($user),
            'stats' => [
                'orders' => (int) $stats['orders'],
                'keysOwned' => (int) $stats['keys_owned'],
                'spentCents' => (int) $stats['spent_cents'],
                'refundedCents' => (int) $stats['refunded_cents'],
            ],
        ]);
    }

    #[Route('', methods: ['PATCH'])]
    public function update(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $name = trim((string) (JsonBody::from($request)['displayName'] ?? ''));
        $this->validator->validate([
            'displayName' => [$name, [new Assert\NotBlank(message: 'Please enter your name.'), new Assert\Length(min: 2, max: 40)]],
        ]);
        $user->setDisplayName($name);
        $this->em->flush();

        return new JsonResponse(['user' => $this->users->present($user)]);
    }

    /** Changes the password and signs out all other devices (their tokens are deleted). */
    #[Route('/password', methods: ['POST'])]
    public function changePassword(Request $request, #[CurrentUser] User $user, UserPasswordHasherInterface $hasher): JsonResponse
    {
        $data = JsonBody::from($request);
        $current = (string) ($data['currentPassword'] ?? '');
        $new = (string) ($data['newPassword'] ?? '');

        if (!$hasher->isPasswordValid($user, $current)) {
            throw ApiException::validation(['currentPassword' => 'Your current password is not correct.']);
        }
        $this->validator->validate([
            'newPassword' => [$new, [
                new Assert\Length(min: 8, max: 72, minMessage: 'Password must be at least 8 characters.'),
                new Assert\Regex('/\d/', message: 'Password must contain at least one number.'),
                new Assert\Regex('/[a-zA-Z]/', message: 'Password must contain at least one letter.'),
                new Assert\NotEqualTo($current, message: 'The new password must be different.'),
            ]],
        ]);

        $user->setPassword($hasher->hashPassword($user, $new));
        $currentHash = hash('sha256', substr((string) $request->headers->get('Authorization'), 7));
        $this->em->createQuery('DELETE FROM App\Entity\ApiToken t WHERE t.user = :user AND t.tokenHash <> :current')
            ->setParameter('user', $user)
            ->setParameter('current', $currentHash)
            ->execute();
        $this->em->flush();

        return new JsonResponse(['ok' => true]);
    }
}
