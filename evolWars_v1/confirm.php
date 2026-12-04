<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
acceso();
if ((int) ($_SESSION['level'] ?? 3) > 1) {
    redirigir('index.php');
}
$pdo = $GLOBALS['pdo'];
require_once __DIR__ . '/compl/class.phpmailer.php';
$pending = $pdo->query('SELECT id, tipo, dificultad, fecha, rival, server, equipo, comentarios FROM ew_war WHERE aceptado = 0 AND fecha >= CURRENT_TIMESTAMP ORDER BY fecha')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $confirm = $pdo->prepare('UPDATE ew_war SET aceptado = 1 WHERE id = :id AND aceptado = 0');
    $selectedWars = $_POST['wars'] ?? array_filter($_POST, static fn (mixed $value, string|int $key): bool => str_starts_with((string) $key, 'selector'), ARRAY_FILTER_USE_BOTH);
    foreach ($selectedWars as $candidate) {
        $id = filter_var($candidate, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            continue;
        }
        $confirm->execute(['id' => $id]);
        if ($confirm->rowCount() > 0) {
            $warStatement = $pdo->prepare('SELECT tipo, fecha, rival, server, mapa, comentarios, equipo FROM ew_war WHERE id = :id');
            $warStatement->execute(['id' => $id]);
            $war = $warStatement->fetch();
            if (is_array($war)) {
                $recipients = $pdo->prepare('SELECT email FROM ew_users WHERE email <> \'\' AND equipo = :team');
                $recipients->execute(['team' => $war['equipo']]);
                $subject = $war['tipo'] === 'Entreno' ? 'Nuevo entreno añadido' : 'Nuevo partido oficial añadido';
                $message = '<!doctype html><html lang="es"><head><meta charset="UTF-8"></head><body><h1>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h1><p>'
                    . htmlspecialchars((string) $war['fecha'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' · '
                    . htmlspecialchars((string) $war['rival'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p><p>Servidor: '
                    . htmlspecialchars((string) $war['server'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' · Mapa: '
                    . htmlspecialchars((string) $war['mapa'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p><p>'
                    . nl2br(htmlspecialchars((string) $war['comentarios'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p></body></html>';
                foreach ($recipients->fetchAll(PDO::FETCH_COLUMN) as $email) {
                    if (!is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        continue;
                    }
                    $mail = new PHPMailer();
                    $mail->CharSet = 'UTF-8';
                    $mail->From = 'wars@natural-evolution.com';
                    $mail->FromName = 'natural-evolUTION Team';
                    $mail->Subject = '[evolWARS] ' . $subject;
                    $mail->Body = $message;
                    $mail->AltBody = strip_tags(str_replace(['</p>', '<br>'], "\n", $message));
                    $mail->AddAddress(strtolower($email));
                    $mail->IsHTML(true);
                    $mail->Send();
                }
            }
        }
    }
    redirigir('confirm.php');
}
?><!doctype html><html lang="es"><head><meta charset="UTF-8"><title>Confirmar wars</title><link href="css/estilo.css" rel="stylesheet"></head><body>
<form method="post"><table><thead><tr><th></th><th>ID</th><th>Tipo</th><th>Dificultad</th><th>Fecha</th><th>Rival</th><th>Server</th><th>Equipo</th><th>Comentarios</th></tr></thead><tbody>
<?php foreach ($pending as $index => $war): ?><tr><td><input type="checkbox" name="selector<?= (int) $index ?>" value="<?= (int) $war['id'] ?>"></td><?php foreach (['id','tipo','dificultad','fecha','rival','server','equipo','comentarios'] as $field): ?><td><?= htmlspecialchars((string) ($war[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table><button type="submit" name="confirm" value="1">Confirmar</button></form></body></html>
