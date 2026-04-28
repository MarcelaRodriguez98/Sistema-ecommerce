<?php
session_start(); // 🔥 SOLUCIÓN PRINCIPAL

error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../config/conexion.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($email !== "" && $password !== "") {

        $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {

            $dbPassword = trim($usuario["password"]);
            $rol = strtolower(trim($usuario["rol"]));

            if ($password === $dbPassword || password_verify($password, $dbPassword)) {
                session_regenerate_id(true);
                $_SESSION = [];
                $_SESSION["id"] = (int)$usuario["id"];
                $_SESSION["nombre"] = (string)$usuario["nombre"];
                $_SESSION["rol"] = $rol;
                $_SESSION["foto_perfil"] = (string)($usuario["foto_perfil"] ?? '');

                
                if ($rol === 'administrador') {
                    header("Location: /KorePrime/admin/dashboard.php");
                    exit;

                } elseif ($rol === "vendedor") {
                    header("Location: /KorePrime/vendedores/productos_vendedor.php");
                    exit;

                } elseif ($rol === "cliente") {
                    header("Location: /KorePrime/cliente/catalogo_cliente.php");
                    exit;

                } else {
                    $mensaje = "Rol no válido";
                }

            } else {
                $mensaje = "Contraseña incorrecta";
            }

        } else {
            $mensaje = "Usuario no encontrado";
        }

    } else {
        $mensaje = "Complete todos los campos";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>

    <!-- CSS -->
    <link rel="stylesheet" href="/KorePrime/css/login.css?v=6">
     <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>

<body>

<!-- HEADER -->
<?php
$activeMenu = 'login';
require_once __DIR__ . '/../includes/public_header.php';
?>

<img src="/KorePrime/uploads/fondo-login.png" class="body-img" alt="fondo">
<div class="overlay"></div>

<form class="form-login" method="POST" action="login.php" autocomplete="off">

    <h2 class="titulo-login">Bienvenido</h2>
    <p class="subtitulo">Ingresa para continuar</p>

    <!-- MENSAJE DE ÉXITO -->
    <?php if (isset($_GET['success'])): ?>
        <div style="
            background:#d4edda;
            color:#155724;
            padding:10px;
            border-radius:5px;
            text-align:center;
            margin-bottom:10px;">
            Contraseña actualizada correctamente
        </div>
    <?php endif; ?>

    <!-- MENSAJES DE ERROR -->
    <?php if ($mensaje): ?>
        <p style="color:red; text-align:center;"><?php echo $mensaje; ?></p>
    <?php endif; ?>

    <!-- CAMPOS FALSOS -->
    <input type="text" name="fakeuser" style="display:none">
    <input type="password" name="fakepass" style="display:none">

    <!-- CAMPOS REALES -->
    <input class="input-login" type="email" name="email" placeholder="Correo electrónico" required>

    <input class="input-login" type="password" name="password" placeholder="Contraseña" required>

    <button class="btn-login" type="submit">Iniciar sesión</button>

    <div class="extra">
        <p>No tienes cuenta? <a href="/KorePrime/cliente/registro.php">Regístrate</a></p>
        <p><a href="/KorePrime/forgot_password.php">Olvidaste tu contraseña</a></p>
    </div>

</form>
<?php require_once __DIR__ . '/../includes/public_footer.php'; ?>
<?php require_once __DIR__ . '/../includes/public_menu_script.php'; ?>
</body>
</html>
