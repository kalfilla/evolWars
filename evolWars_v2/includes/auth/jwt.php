<?php
final class Jwt
{
	private const HEADER = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9';
	private const ACCESS_SECONDS = 900;
	private const SESSION_SECONDS = 604800;

	public static function enabled(): bool
	{
		return strlen((string)getenv('EVOLWARS_JWT_SECRET')) >= 32;
	}

	private static function encode(string $value): string
	{
		return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
	}

	private static function signature(string $value): string
	{
		return self::encode(hash_hmac('sha256', $value, (string)getenv('EVOLWARS_JWT_SECRET'), true));
	}

	private static function stamp(userM $user): string
	{
		return self::signature('credentials:'.$user->getPass().':'.$user->getDeactivatedAt());
	}

	private static function token(userM $user, string $type, int $expiry, int $deadline): string
	{
		$payload = self::encode(json_encode([
			'iss' => 'evolWars-v2', 'sub' => (string)$user->getId(), 'type' => $type,
			'iat' => time(), 'exp' => $expiry, 'deadline' => $deadline, 'ver' => self::stamp($user),
		], JSON_THROW_ON_ERROR));
		$message = self::HEADER.'.'.$payload;
		return $message.'.'.self::signature($message);
	}

	public static function pair(userM $user, ?int $deadline = null): array
	{
		$deadline ??= time() + self::SESSION_SECONDS;
		$expiry = min(time() + self::ACCESS_SECONDS, $deadline);
		return [
			'token_type' => 'Bearer', 'expires_at' => $expiry,
			'access_token' => self::token($user, 'access', $expiry, $deadline),
			'refresh_token' => self::token($user, 'refresh', $deadline, $deadline),
			'refresh_expires_at' => $deadline,
		];
	}

	public static function authenticate(string $token, string $type): ?array
	{
		if (!self::enabled() || strlen($token) > 2048) return null;
		$parts = explode('.', $token);
		if (count($parts) !== 3 || $parts[0] !== self::HEADER) return null;
		if (!hash_equals(self::signature($parts[0].'.'.$parts[1]), $parts[2])) return null;
		$decoded = base64_decode(strtr($parts[1], '-_', '+/'), true);
		$claims = $decoded === false ? null : json_decode($decoded, true);
		if (!is_array($claims) || ($claims['iss'] ?? null) !== 'evolWars-v2' || ($claims['type'] ?? null) !== $type
			|| !is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
			|| !is_int($claims['deadline'] ?? null) || $claims['deadline'] < $claims['exp']
			|| !is_string($claims['ver'] ?? null)) return null;
		$id = filter_var($claims['sub'] ?? null, FILTER_VALIDATE_INT);
		$user = $id > 0 ? (new userDAO(databaseConnection()))->find($id) : null;
		if ($user === null || $user->isDeleted() || !hash_equals(self::stamp($user), $claims['ver'])) return null;
		return [$user, $claims['deadline']];
	}
}
