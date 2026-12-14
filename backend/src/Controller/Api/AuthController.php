<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Http\ApiException;
use App\Http\JsonBody;
use App\Repository\ApiTokenRepository;
use App\Repository\UserRepository;
use App\Security\TokenIssuer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly TokenIssuer $tokens,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $data = JsonBody::from($request);
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $displayName = trim((string) ($data['displayName'] ?? ''));

        $this->validate([
            'email' => [$email, [new Assert\NotBlank(message: 'Please enter your email.'), new Assert\Email(message: 'Please enter a valid email.'), new Assert\Length(max: 180)]],
            'password' => [$password, [new Assert\Length(min: 8, max: 72, minMessage: 'Password must be at least 8 characters.'), new Assert\Regex('/\d/', message: 'Password must contain at least one number.'), new Assert\Regex('/[a-zA-Z]/', message: 'Password must contain at least one letter.')]],
            'displayName' => [$displayName, [new Assert\NotBlank(message: 'Please enter your name.'), new Assert\Length(min: 2, max: 40)]],
        ]);

        if (null !== $this->users->findOneByEmail($email)) {
            throw new ApiException(409, 'email_taken', 'An account with this email already exists.', ['fields' => ['email' => 'An account with this email already exists.']]);
        }

        $user = new User($email, $displayName);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();

        return new JsonResponse(['token' => $this->tokens->issue($user), 'user' => self::user($user)], 201);
    }

    #[Route('/login', methods: ['POST'])]
    public function login(Request $request, #[Autowire(service: 'limiter.login')] RateLimiterFactory $loginLimiter): JsonResponse
    {
        $data = JsonBody::from($request);
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        // Max 10 tries per minute for the same email from the same IP.
        $limit = $loginLimiter->create($request->getClientIp().'|'.$email)->consume();
        if (!$limit->isAccepted()) {
            throw new ApiException(429, 'too_many_attempts', 'Too many sign-in attempts. Please wait a minute and try again.');
        }

        $user = '' !== $email ? $this->users->findOneByEmail($email) : null;
        if (null === $user || !$this->hasher->isPasswordValid($user, $password)) {
            // Same message for "no such user" and "wrong password", so emails cannot be guessed.
            throw new ApiException(401, 'invalid_credentials', 'Wrong email or password.');
        }

        return new JsonResponse(['token' => $this->tokens->issue($user), 'user' => self::user($user)]);
    }

    #[Route('/logout', methods: ['POST'])]
    public function logout(Request $request, ApiTokenRepository $tokens): JsonResponse
    {
        $plain = substr((string) $request->headers->get('Authorization'), 7);
        if ('' !== $plain && null !== $token = $tokens->findOneByPlainToken($plain)) {
            $this->em->remove($token);
            $this->em->flush();
        }

        return new JsonResponse(['ok' => true]);
    }

    #[Route('/me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['user' => self::user($user)]);
    }

    public static function user(User $user): array
    {
        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'displayName' => $user->getDisplayName(),
            'memberSince' => $user->getCreatedAt()->format('Y-m-d'),
        ];
    }

    /** @param array<string, array{0: mixed, 1: list<\Symfony\Component\Validator\Constraint>}> $fields */
    private function validate(array $fields): void
    {
        $errors = [];
        foreach ($fields as $name => [$value, $constraints]) {
            $violations = $this->validator->validate($value, $constraints);
            if (\count($violations) > 0) {
                $errors[$name] = (string) $violations[0]->getMessage();
            }
        }
        if ([] !== $errors) {
            throw ApiException::validation($errors);
        }
    }
}
