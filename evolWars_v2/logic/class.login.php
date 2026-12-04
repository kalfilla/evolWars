<?php
class cLogin
{
	public function __construct(private userDAO $users) {}

	public function authenticate(string $username, string $digest): ?userM
	{
		$user = $this->users->findByLogin($username);
		if ($user === null) return null;
		$stored = $user->getPass();
		$valid = preg_match('/^[a-f0-9]{32}$/iD', $stored)
			? hash_equals(strtolower($stored), strtolower($digest))
			: password_verify(strtolower($digest), $stored);
		return $valid ? $user : null;
	}
}
