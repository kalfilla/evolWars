<?php
function requestText(array $request, string $key, string $default = ''): string
{
	$value = $request[$key] ?? $default;
	if (!is_string($value)) throw new InvalidArgumentException('Invalid field: '.$key);
	return trim($value);
}

function requestDate(array $request, string $key): ?int
{
	$value = requestText($request, $key);
	if ($value === '') return null;
	$date = strtotime($value);
	if ($date === false) throw new InvalidArgumentException('Invalid date.');
	return $date;
}

function userFromRequest(array $request, ?userM $existing = null, bool $canSetLevel = true): userM
{
	$user = $existing === null ? new userM() : clone $existing;
	$fields = ['login' => 'Login', 'email' => 'Email', 'nick' => 'Nick', 'nombre' => 'Nombre',
		'apellido1' => 'Apellido1', 'apellido2' => 'Apellido2', 'comunidad' => 'Comunidad',
		'provincia' => 'Provincia', 'poblacion' => 'Poblacion', 'nacimiento' => 'Nacimiento'];
	foreach ($fields as $field => $accessor) {
		$user->{'set'.$accessor}(requestText($request, '_'.$field, $user->{'get'.$accessor}()));
	}
	if (isset($request['_location_id']) && $request['_location_id'] !== '') {
		require_once 'bd/masters/dao.master.php';
		$id = filter_var($request['_location_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
		$path = $id > 0 ? (new MasterDAO(databaseConnection()))->path($id) : [];
		if ($id === false || ($id !== 0 && !isset($path['country']))) {
			throw new InvalidArgumentException('Invalid location.');
		}
		$user->setLocationId($id ?: null);
		$user->setComunidad('');
		$user->setProvincia('');
		$user->setPoblacion('');
	}
	$password = $request['_pwd'] ?? '';
	if (!is_string($password)) throw new InvalidArgumentException('Invalid password.');
	$digest = requestText($request, '_passwordMD5');
	if ($digest === '' && $password !== '') $digest = md5($password);
	if ($digest !== '') {
		if (!preg_match('/^[a-f0-9]{32}$/iD', $digest)) throw new InvalidArgumentException('Invalid password.');
		$user->setPass(password_hash(strtolower($digest), PASSWORD_DEFAULT));
	}
	if ($canSetLevel) {
		$level = filter_var($request['_level'] ?? $user->getLevel(), FILTER_VALIDATE_INT);
		if ($level === false || $level < 0 || !($level === $user->getLevel() || $level === 0 || $level === 3 || $level >= 5)) {
			throw new InvalidArgumentException('Invalid user level.');
		}
		$user->setLevel($level);
		if (array_key_exists('_squad', $request)) {
			$squadId = filter_var($request['_squad'], FILTER_VALIDATE_INT);
			if ($squadId === false || $squadId < -1) throw new InvalidArgumentException('Invalid squad.');
			$user->setSquad($squadId > 0 ? $squadId : null);
		}
	}
	if ($user->getLogin() === '' || $user->getPass() === '') throw new InvalidArgumentException('Username and password are required.');
	return $user;
}
