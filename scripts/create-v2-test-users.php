<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../evolWars_v2/includes/global/global_variables.php';
require_once __DIR__ . '/../evolWars_v2/bd/connection.php';

if (global_variables::$bd_servidor !== 'postgres'
    || global_variables::$bd_bbdd !== 'evolwars_legacy'
    || global_variables::$bd_schema !== 'legacy_v2') {
    fwrite(STDERR, "Ejecuta este script contra PostgreSQL del Dev Container.\n");
    exit(1);
}

$levels = ['test_user_05' => 5, 'test_admin_03' => 3, 'test_superadmin_00' => 0];
$path = '/tmp/evolwars-v2-test-users.json';
umask(0077);
$file = fopen($path, 'c+');
if ($file === false || !flock($file, LOCK_EX) || !chmod($path, 0600)) {
    fwrite(STDERR, "No se pudo asegurar el archivo local de credenciales.\n");
    exit(1);
}

try {
    $connection = databaseConnection();
    $stored = stream_get_contents($file);
    if ($stored === '') {
        $passwords = [];
        foreach ($levels as $login => $level) {
            $passwords[$login] = bin2hex(random_bytes(7));
        }
        $json = json_encode($passwords, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
        if (fwrite($file, $json) !== strlen($json) || !fflush($file)) {
            throw new RuntimeException('No se pudieron guardar las credenciales locales.');
        }
    } else {
        $passwords = json_decode($stored, true, flags: JSON_THROW_ON_ERROR);
    }

    $connection->beginTransaction();
    $insert = $connection->prepare(
        'INSERT INTO ew_users (users_login, users_password, users_nick, users_level, "users_isAdmin")
         VALUES (?, ?, ?, ?, ?) ON CONFLICT (users_login) DO NOTHING'
    );
    $find = $connection->prepare(
        'SELECT users_password, users_level, "users_isAdmin", users_baja
         FROM ew_users WHERE users_login = ?'
    );
    foreach ($levels as $login => $level) {
        $password = $passwords[$login] ?? '';
        if (!is_string($password) || !preg_match('/\A[0-9a-f]{14}\z/', $password)) {
            throw new RuntimeException("Falta una contraseña válida para $login en el archivo local.");
        }
        $admin = (int) ($level !== 5);
        $digest = md5($password);
        $insert->execute([$login, password_hash($digest, PASSWORD_DEFAULT), $login, $level, $admin]);
        $find->execute([$login]);
        $account = $find->fetch();
        if (!$account || (int) $account['users_level'] !== $level
            || (int) $account['users_isAdmin'] !== $admin || (int) $account['users_baja'] !== 0
            || !password_verify($digest, $account['users_password'])) {
            throw new RuntimeException("La cuenta $login ya existe con otros datos. Revisa la cuenta local.");
        }
    }
    $connection->commit();
    echo "Cuentas v2 disponibles: " . implode(', ', array_keys($levels)) . "\n";
} catch (PDOException $error) {
    fwrite(STDERR, "No se pudieron preparar las cuentas. Comprueba PostgreSQL y las migraciones.\n");
    exit(1);
} catch (RuntimeException | JsonException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
