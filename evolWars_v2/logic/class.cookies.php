<?php
class cCookies
{
	public function __construct(private userDAO $users) {}

	public function remember(userM $user): bool
	{
		$token = bin2hex(random_bytes(32));
		$this->users->setCookie($user->getId(), hash('sha256', $token));
		return $this->sendCookie($token, time() + 432000);
	}

	public function restore(string $token): ?userM
	{
		if (!preg_match('/^[a-f0-9]{32}(?:[a-f0-9]{32})?$/D', $token)) return null;
		return $this->users->findByCookie(strlen($token) === 32 ? $token : hash('sha256', $token));
	}

	public function clear(): bool
	{
		return $this->sendCookie('', time() - 3600);
	}

	private function sendCookie(string $token, int $expiry): bool
	{
		return setcookie('EWCCC', $token, [
			'expires' => $expiry, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
			'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
		]);
	}
}
