<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
$pdo = $GLOBALS['pdo'];
$proteccionUser = (string) ($_SESSION['user'] ?? '');
$editableFields = ['apodo', 'nombre', 'apellidos', 'nacimiento', 'localidad', 'email', 'web', 'steamid', 'rango', 'descripcion'];

if (isset($_POST['edit'])) {
    $edit = filter_input(INPUT_POST, 'user', FILTER_UNSAFE_RAW);
    if (!is_string($edit) || trim($edit) === '') {
        http_response_code(400);
        exit('Has de introducir el nombre del usuario.');
    }
    $statement = $pdo->prepare('SELECT "user", apodo, nombre, apellidos, nacimiento, localidad, email, web, steamid, rango, descripcion FROM ew_users WHERE "user" = :user');
    $statement->execute(['user' => $edit]);
    $member = $statement->fetch();
    if (!$member) {
        http_response_code(404);
        exit('Miembro no encontrado');
    }
    if (isset($_POST['editar'])) {
        if ((int) ($_SESSION['level'] ?? 3) > 1) {
            http_response_code(403);
            exit('No tienes permisos para editar miembros.');
        }
        $updates = [];
        $parameters = ['user' => $edit];
        foreach ($editableFields as $field) {
            if (isset($_POST[$field]) && is_string($_POST[$field])) {
                $updates[] = $field . ' = :' . $field;
                $parameters[$field] = trim($_POST[$field]);
            }
        }
        if ($updates !== []) {
            $statement = $pdo->prepare('UPDATE ew_users SET ' . implode(', ', $updates) . ' WHERE "user" = :user');
            $statement->execute($parameters);
        }
        header('Location: members.php');
        exit;
    }
    ?>
    <!doctype html><html lang="es"><head><meta charset="UTF-8"><title>Editar miembro</title><link href="css/estilo.css" rel="stylesheet"></head><body>
    <form action="members.php" method="post"><input type="hidden" name="edit" value="1"><input type="hidden" name="user" value="<?= htmlspecialchars($edit, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <?php foreach ($editableFields as $field): $value = (string) ($member[$field] ?? ''); ?>
      <label><?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?> <input name="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="255"></label><br>
    <?php endforeach; ?><button name="editar" value="1">Guardar</button></form></body></html>
    <?php
    exit;
}

$show = filter_input(INPUT_GET, 'show', FILTER_UNSAFE_RAW);
if (is_string($show) && $show !== '') {
    $statement = $pdo->prepare('SELECT "user", apodo, nombre, apellidos, nacimiento, localidad, email, web, steamid, equipo, rango, descripcion FROM ew_users WHERE "user" = :user');
    $statement->execute(['user' => $show]);
    $member = $statement->fetch();
    if (!$member) {
        http_response_code(404);
        exit('Miembro no encontrado');
    }
    ?><!doctype html><html lang="es"><head><meta charset="UTF-8"><title>Miembro</title><link href="css/estilo.css" rel="stylesheet"></head><body><table>
    <?php foreach ($member as $field => $value): ?><tr><th><?= htmlspecialchars((string) $field, ENT_QUOTES, 'UTF-8') ?></th><td><?= nl2br(htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></td></tr><?php endforeach; ?>
    </table></body></html><?php
    exit;
}

$members = $pdo->query('SELECT "user", apodo FROM ew_users ORDER BY "user"')->fetchAll();
?><!doctype html><html lang="es"><head><meta charset="UTF-8"><title>Roster</title><link href="css/estilo.css" rel="stylesheet"></head><body>
<table align="center"><thead><tr><th colspan="3">ROSTER</th></tr></thead><tbody>
<?php foreach ($members as $member): $user = (string) $member['user']; ?><tr><td><?= htmlspecialchars((string) ($member['apodo'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars($user, ENT_QUOTES, 'UTF-8') ?>)</td><td><a href="cuenta.php?show=<?= rawurlencode($user) ?>">Ver</a></td><?php if ((int) ($_SESSION['level'] ?? 3) <= 1): ?><td><a href="members.php?edit=1&amp;user=<?= rawurlencode($user) ?>&amp;usuario=<?= rawurlencode($proteccionUser) ?>">Editar</a></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table><table width="100%"><tr><td align="right"><a href="evolA.txt">Roster A-Team</a></td><td align="left"><a href="evolB.txt">Roster B.BoyZ</a></td></tr></table>
<?php include __DIR__ . '/footer_inicial.php'; include __DIR__ . '/footer.php'; ?></body></html>
