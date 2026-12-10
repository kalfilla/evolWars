<?php

namespace App\Feature\Auth\Controller;

use App\Core\DateTime\Dates;
use App\Core\Api\Input;
use App\Core\Api\Representation;
use App\Feature\Teams\Entity\Membership;
use App\Feature\Auth\Entity\PasswordReset;
use App\Feature\Auth\Entity\EmailVerification;
use App\Feature\Auth\Entity\RefreshToken;
use App\Feature\Users\Entity\User;
use App\Feature\Auth\Application\GoogleIdentity;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Exposes login, Google sign-in, token refresh, and password recovery endpoints. */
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

    #[Route('/api/auth/password-reset', methods: ['POST'])]
    public function requestPasswordReset(Request $request, MailerInterface $mailer): JsonResponse
    {
        $data = Input::body($request);
        Input::only($data, ['email']);
        $email = strtolower(Input::text($data['email'] ?? null, 'email', 254));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email, 'active' => true]);
            if ($user && $user->password !== null) {
                foreach ($this->em->getRepository(PasswordReset::class)->findBy(['user' => $user]) as $old) {
                    $this->em->remove($old);
                }
                $plain = bin2hex(random_bytes(32));
                $reset = new PasswordReset();
                $reset->user = $user;
                $reset->tokenDigest = hash('sha256', $plain);
                $reset->createdAt = Dates::now();
                $reset->expiresAt = Dates::now()->modify('+30 minutes');
                $this->em->persist($reset);
                $this->em->flush();

                $base = rtrim((string) ($_ENV['APP_PUBLIC_URL'] ?? 'http://localhost:8080'), '/');
                $link = $base.'/reset-password?token='.rawurlencode($plain);
                $mailer->send((new Email())
                    ->from((string) ($_ENV['MAILER_FROM'] ?? 'no-reply@evolwars.invalid'))
                    ->to($user->email)
                    ->subject('Restablecer contraseña de evolWars')
                    ->text("Se ha solicitado restablecer la contraseña de tu cuenta. Abre este enlace antes de 30 minutos:\n\n$link\n\nSi no lo solicitaste, ignora este mensaje."));
            }
        }

        return $this->json(['message' => 'Si existe una cuenta asociada, recibirá instrucciones para restablecer la contraseña.'], 202, ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/auth/password-reset/confirm', methods: ['POST'])]
    public function confirmPasswordReset(Request $request): JsonResponse
    {
        $data = Input::body($request);
        Input::only($data, ['token', 'password']);
        $token = Input::text($data['token'] ?? null, 'token', 64, 64);
        $password = Input::text($data['password'] ?? null, 'password', 72, 12);
        if (strlen($password) > 72) {
            throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('The password cannot exceed 72 bytes.');
        }
        return $this->em->wrapInTransaction(function () use ($token, $password): JsonResponse {
            $reset = $this->em->getRepository(PasswordReset::class)->findOneBy(['tokenDigest' => hash('sha256', $token)]);
            if (!$reset || $reset->expiresAt <= Dates::now() || !$reset->user->active) {
                throw new UnauthorizedHttpException('Bearer', 'The password reset link is invalid or has expired.');
            }
            $user = $reset->user;
            $user->password = $this->hasher->hashPassword($user, $password);
            foreach ($this->em->getRepository(PasswordReset::class)->findBy(['user' => $user]) as $old) {
                $this->em->remove($old);
            }
            foreach ($this->em->getRepository(RefreshToken::class)->findBy(['user' => $user]) as $refresh) {
                $this->em->remove($refresh);
            }
            $this->em->flush();
            return $this->json(['message' => 'La contraseña se ha restablecido.'], 200, ['Cache-Control' => 'no-store']);
        });
    }

    /** Consume a single-use token only if the account still has the address it was issued for. */
    #[Route('/api/auth/email-verification/confirm', methods: ['POST'])]
    public function confirmEmailVerification(Request $request): JsonResponse
    {
        $data = Input::body($request);
        Input::only($data, ['token']);
        $token = Input::text($data['token'] ?? null, 'token', 64, 64);
        return $this->em->wrapInTransaction(function () use ($token): JsonResponse {
            $verification = $this->em->getRepository(EmailVerification::class)
                ->findOneBy(['tokenDigest' => hash('sha256', $token)]);
            if (!$verification || $verification->expiresAt <= Dates::now()
                || $verification->user->email !== $verification->email) {
                throw new UnauthorizedHttpException('Bearer', 'The email verification link is invalid or has expired.');
            }
            $verification->user->emailVerified = true;
            $this->em->remove($verification);
            $this->em->flush();
            return $this->json(['message' => 'La dirección de correo se ha verificado.'], 200, ['Cache-Control' => 'no-store']);
        });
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
                'SELECT t FROM App\Feature\Auth\Entity\RefreshToken t WHERE t.digest = :digest'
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
