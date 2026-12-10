<?php

namespace App\Feature\Auth\Application;

use Google\AccessToken\Verify;
use Symfony\Component\HttpKernel\Exception\{ServiceUnavailableHttpException, UnauthorizedHttpException};

/** Verifies Google identity tokens and maps their claims to local accounts. */
final class GoogleIdentity
{
    public function __construct(private string $clientId, private Verify $verifier) {}

    public function subject(string $token): string
    {
        if ($this->clientId === '') {
            throw new ServiceUnavailableHttpException(null, 'Google sign-in is not configured.');
        }

        try {
            $claims = $this->verifier->verifyIdToken($token, $this->clientId);
        } catch (\Exception) {
            $claims = false;
        }
        if (!$claims || !in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            || ($claims['aud'] ?? null) !== $this->clientId
            || (isset($claims['azp']) && $claims['azp'] !== $this->clientId)
            || !is_string($claims['sub'] ?? null) || $claims['sub'] === ''
            || ($claims['exp'] ?? 0) <= time()) {
            throw new UnauthorizedHttpException('Bearer', 'The Google identity token is invalid.');
        }

        return $claims['sub'];
    }
}
