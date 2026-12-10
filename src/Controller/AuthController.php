<?php

namespace App\Controller;

use App\Domain\{Dates, Input, Representation};
use App\Entity\{Membership, RefreshToken, User};
use App\Security\GoogleIdentity;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private JWTTokenManagerInterface $jwt,
    ) {}

    #[Route('/api/auth/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = Input::body($request);
        Input::only($data, ['username', 'password', 'remember', 'rememberMe']);
        $username = Input::text($data['username'] ?? null, 'username', 100);
        $password = Input::text($data['password'] ?? null, 'password', 72);
        $remember = Input::boolean($data['remember'] ?? $data['rememberMe'] ?? false, 'remember');
        $user = $this->em->getRepository(User::class)->findOneBy(['username' => $username]);
        if (strlen($password) > 72 || !$user || !$user->active || !$user->password || !$this->hasher->isPasswordValid($user, $password)) {
            throw new UnauthorizedHttpException('Bearer', 'The username or password is incorrect.');
        }
        if ($this->hasher->needsRehash($user)) {
            $user->password = $this->hasher->hashPassword($user, $password);
        }

        $response = $this->tokens($user, $remember);
        $this->em->flush();
        return $response;
    }

    #[Route('/api/auth/google', methods: ['POST'])]
    public function google(Request $request, GoogleIdentity $google): JsonResponse
    {
        $data = Input::body($request);
        Input::only($data, ['idToken', 'remember', 'rememberMe']);
        $remember = Input::boolean($data['remember'] ?? $data['rememberMe'] ?? false, 'remember');
        $subject = $google->subject(Input::text($data['idToken'] ?? null, 'idToken', 8192));
        $user = $this->em->getRepository(User::class)->findOneBy(['googleSubject' => $subject, 'active' => true]);
        if (!$user) {
            throw new UnauthorizedHttpException('Bearer', 'This identity is not linked to an active account.');
        }

        $response = $this->tokens($user, $remember);
        $this->em->flush();
        return $response;
    }

    #[Route('/api/auth/refresh', methods: ['POST'])]
    #[Route('/api/auth/logout', defaults: ['logout' => true], methods: ['POST'])]
    public function refresh(Request $request, bool $logout = false): Response
    {
        $data = Input::body($request);
        Input::only($data, ['refreshToken']);
        if ($logout && !isset($data['refreshToken'])) {
            return new Response(null, 204);
        }
        $digest = hash('sha256', Input::text($data['refreshToken'] ?? null, 'refreshToken', 64, 64));
        return $this->em->wrapInTransaction(function () use ($digest, $logout): Response {
            $token = $this->em->createQuery(
                'SELECT t FROM App\Entity\RefreshToken t WHERE t.digest = :digest'
            )->setParameter('digest', $digest)->setLockMode(LockMode::PESSIMISTIC_WRITE)->getOneOrNullResult();
            if ($logout) {
                if ($token) {
                    $this->em->remove($token);
                }
                return new Response(null, 204);
            }
            if (!$token || $token->expiresAt <= Dates::now() || !$token->user->active) {
                throw new UnauthorizedHttpException('Bearer', 'This session can no longer be refreshed.');
            }

            $this->em->remove($token);
            return $this->tokens($token->user, true, $token->expiresAt);
        });
    }

    #[Route('/api/auth/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        return $this->json($this->profile($this->getUser()));
    }

    private function profile(User $user): array
    {
        $memberships = $this->em->getRepository(Membership::class)->findBy(['user' => $user, 'state' => 'active']);

        return Representation::of($user, true) + [
            'role' => $user->globalRole,
            'memberships' => array_map(static fn (Membership $membership) => [
                'teamId' => $membership->team?->id, 'squadId' => $membership->squad?->id, 'role' => $membership->role,
            ], $memberships),
        ];
    }

    private function tokens(User $user, bool $remember, ?\DateTimeImmutable $expires = null): JsonResponse
    {
        $body = ['accessToken' => $this->jwt->create($user), 'tokenType' => 'Bearer', 'expiresIn' => 900, 'user' => $this->profile($user)];
        if ($remember) {
            $plain = bin2hex(random_bytes(32));
            $token = new RefreshToken();
            $token->user = $user;
            $token->digest = hash('sha256', $plain);
            $token->expiresAt = $expires ?? Dates::now()->modify('+30 days');
            $this->em->persist($token);
            $body['refreshToken'] = $plain;
        }

        return $this->json($body, 200, ['Cache-Control' => 'no-store']);
    }
}
