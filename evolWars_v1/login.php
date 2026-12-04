<?php
/*
AUTOR: Hr0d1C (Pr0xNT4@hotmail.com)
FECHA: 14/05/06
NOMBRE DEL SCRIPT: LOGIN.PHP
FUNCIÓN: COMPRUEBA QUE EL USUARIO Y LA CONTRASEÑA SON VÁLIDAS Y LE PERMITE O DENIEGA EL ACCESO
*/

//Control de sesion
include "sesion.php";
$pdo = $GLOBALS['pdo'];

//SI ENVIA EL FORMULARIO DE LOGIN COMPARAMOS LAS CONTRASEÑAS
if (isset($_POST['login'])) {
    $userInput = filter_input(INPUT_POST, 'user', FILTER_UNSAFE_RAW);
    $passwordInput = filter_input(INPUT_POST, 'pass', FILTER_UNSAFE_RAW);
    if (is_string($userInput) && $userInput !== '' && is_string($passwordInput) && $passwordInput !== '') {
        $user = strtolower(trim($userInput));
        //Pasamos el login a minusculas
        $pass = $passwordInput;
        $statement = $pdo->prepare('SELECT "pass", "level", "apodo", "equipo" FROM ew_users WHERE "user" = :user');
        $statement->execute(['user' => $user]);
        $login = $statement->fetch();
        if (is_array($login)) {
            //Si las contraseñas coinciden, se concede acceso, sino se deniega
            //Ciframos el pass con MD5
            $bdpass = (string) $login['pass'];
            if (hash_equals($bdpass, md5($pass))) {
                $_SESSION['user'] = $user;
                $_SESSION['level'] = (int) $login['level'];
                $_SESSION['acceso'] = TRUE;
                $_SESSION['nick'] = (string) $login['apodo'];
                $_SESSION['equipo'] = (string) $login['equipo'];
            } else {
                unset($_SESSION['user']);
                $_SESSION['acceso'] = FALSE;
            }
        }
        if (!empty($_SESSION['acceso'])) redirigir('evolwars.php');
        ?>
        <link href="css/estilo.css" rel="stylesheet" type="text/css">
        <?php
        if (@$_SESSION['acceso'] == FALSE) {
            print("<p align=center><font color=red>Error: Datos incorrectos</font></p>");
        ?>
            <p align="center"><a class="link_verde" onMouseOver="this.className='link_verde2'" onMouseOut="this.className='link_verde'" href="index.php">Regresar</a></p>
        <?php
        } else {
            print("<p align=center><font color=red>Es necesario especificar 'Usuario' y 'Clave'</font></p>");
        ?>
            <p align="center"><a class="link_verde" onMouseOver="this.className='link_verde2'" onMouseOut="this.className='link_verde'" href="index.php">Regresar</a></p>
<?php
        }
    }
}

//Si se ha validado, entra a la pantalla de bienvenida
if (@$_SESSION['acceso'] == TRUE) redirigir("evolwars.php");
?>
