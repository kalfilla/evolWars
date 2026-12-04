<?php
// Bootstrap access to the recovered v2 database without a default password.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 2 || trim($argv[1]) === '' || strlen($argv[1]) > 15) {
    fwrite(STDERR, "Uso: php scripts/create-v2-user.php LOGIN (max. 15 caracteres)\n");
    exit(1);
}
fwrite(STDERR, "Password (1-15 caracteres, limite del formulario original): ");
$interactive = stream_isatty(STDIN);
if ($interactive) {
    system('stty -echo');
}
try {
    $password = rtrim(fgets(STDIN) ?: '', "\r\n");
} finally {
    if ($interactive) {
        system('stty echo');
    }
    fwrite(STDERR, "\n");
}
if ($password === '' || strlen($password) > 15) {
    fwrite(STDERR, "La longitud debe estar entre 1 y 15 caracteres.\n");
    exit(1);
}
chdir(__DIR__ . '/../evolWars_v2');
require_once 'includes/global/global_functions.php';
try {
    $con = databaseConnection();
    $statement = $con->prepare(
        'INSERT INTO ew_users (users_login, users_password, users_nick, users_level, "users_isAdmin") VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute(
        [$argv[1], password_hash(md5($password), PASSWORD_DEFAULT), $argv[1], 0, 1]
    );
    echo "Usuario v2 creado. Accede en http://localhost:8082\n";
} catch (PDOException $error) {
    fwrite(STDERR, $error->getCode() === '23505'
        ? "Ese login ya existe.\n"
        : "No se pudo crear el usuario; comprueba la conexion PostgreSQL y las migraciones.\n");
    exit(1);
}
