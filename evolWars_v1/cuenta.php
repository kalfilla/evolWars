<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
acceso();
$pdo = $GLOBALS['pdo'];
$user = (string) ($_SESSION['user'] ?? '');
$requestedUser = filter_input(INPUT_GET, 'show', FILTER_UNSAFE_RAW);
$targetUser = is_string($requestedUser) && $requestedUser !== '' ? $requestedUser : $user;
$isSelf = hash_equals($user, $targetUser);
$canEdit = $isSelf || (int) ($_SESSION['level'] ?? 3) <= 1;
$fields = ['apodo','nombre','apellidos','nacimiento','localidad','provincia','email','telefono','web','steamid','equipo','rango','descripcion','imagen'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upuser'])) {
    if (!$isSelf && (int) ($_SESSION['level'] ?? 3) > 1) { http_response_code(403); exit('No autorizado.'); }
    $updates = [];
    $params = ['user' => $targetUser];
    foreach ($fields as $field) {
        if (isset($_POST[$field]) && is_string($_POST[$field])) {
            $updates[] = $field . ' = :' . $field;
            $params[$field] = trim($_POST[$field]);
        }
    }
    if (isset($_POST['level']) && (int) ($_SESSION['level'] ?? 3) <= 1) {
        $level = filter_var($_POST['level'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 3]]);
        if ($level !== false) { $updates[] = 'level = :level'; $params['level'] = $level; }
    }
    $password = $_POST['password'] ?? null;
    if (is_string($password) && $password !== '' && $password !== 'ev0lution') { $updates[] = '"pass" = :pass'; $params['pass'] = md5($password); }
    if ($updates !== []) {
        $statement = $pdo->prepare('UPDATE ew_users SET ' . implode(', ', $updates) . ' WHERE "user" = :user');
        $statement->execute($params);
    }
    header('Location: cuenta.php' . ($isSelf ? '' : '?show=' . rawurlencode($targetUser)));
    exit;
}
$statement = $pdo->prepare('SELECT "user", "pass", level, apodo, nombre, apellidos, nacimiento, localidad, provincia, email, telefono, web, steamid, equipo, rango, descripcion, imagen FROM ew_users WHERE "user" = :user');
$statement->execute(['user' => $targetUser]);
$profile = $statement->fetch();
if (!$profile) { http_response_code(404); exit('Miembro no encontrado.'); }
$teamOptions = $pdo->query("SELECT DISTINCT equipo FROM ew_users WHERE equipo <> '' ORDER BY equipo")->fetchAll(PDO::FETCH_COLUMN);
$rankOptions = $pdo->query("SELECT DISTINCT rango FROM ew_users WHERE rango <> '' ORDER BY rango")->fetchAll(PDO::FETCH_COLUMN);
function h(mixed $value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?><!doctype html><html lang="es"><head><meta charset="UTF-8"><title>Cuenta de <?= h($targetUser) ?></title><link href="css/estilo.css" rel="stylesheet"></head><body>
<h1>Cuenta de <?= h($profile['apodo']) ?></h1><p><a href="members.php">Roster</a> | <a href="evolwars.php">Wars</a> | <a href="logout.php">Desconectar</a></p>
<?php if ($canEdit): ?><form method="post"><input type="hidden" name="upuser" value="1">
<?php foreach ($fields as $field): ?><label><?= h(ucfirst($field)) ?> <input name="<?= h($field) ?>" value="<?= h($profile[$field] ?? '') ?>" maxlength="255"></label><br><?php endforeach; ?>
<?php if ((int) ($_SESSION['level'] ?? 3) <= 1): ?><label>Nivel <select name="level"><?php foreach ([0=>'Super-Admin',1=>'Administrador',2=>'War Arranger',3=>'Miembro'] as $value=>$label): ?><option value="<?= $value ?>" <?= (int)$profile['level']===$value?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label><br><?php endif; ?>
<label>Nueva contraseña <input type="password" name="password" autocomplete="new-password"></label><button type="submit">Guardar</button></form>
<?php else: ?><dl><?php foreach ($fields as $field): ?><dt><?= h($field) ?></dt><dd><?= nl2br(h($profile[$field] ?? '')) ?></dd><?php endforeach; ?></dl><?php endif; ?></body></html>
