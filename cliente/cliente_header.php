<?php
if (!isset($_SESSION)) {
    session_start();
}
if (!isset($_SESSION['rol']) || strtolower(trim($_SESSION['rol'])) !== 'cliente') {
    header("Location: /KorePrime/public/login.php");
    exit;
}
require_once __DIR__ . "/../config/conexion.php";

$usuario_id = $_SESSION['id'] ?? null;
if (!$usuario_id) {
    header("Location: /KorePrime/public/login.php");
    exit;
}

$fotoPerfilSrc = '';
$stmtFoto = $conexion->prepare('SELECT foto_perfil FROM usuarios WHERE id = :id LIMIT 1');
$stmtFoto->bindParam(':id', $usuario_id, PDO::PARAM_INT);
$stmtFoto->execute();
$fotoPerfil = (string)($stmtFoto->fetchColumn() ?? '');
$_SESSION['foto_perfil'] = $fotoPerfil;
if ($fotoPerfil !== '') {
    $fotoPerfilSrc = strpos($fotoPerfil, '/') === 0
        ? $fotoPerfil
        : '/KorePrime/' . ltrim($fotoPerfil, '/');
}

$pageTitle = $pageTitle ?? 'Panel cliente';
$extraStyles = $extraStyles ?? [];
$currentFile = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KorePrime - <?= htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="/KorePrime/css/cliente.css">
    <?php foreach ($extraStyles as $style): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($style); ?>">
    <?php endforeach; ?>
    <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>
<body class="cliente-page">
<div class="cliente-layout">
    <aside class="cliente-sidebar" id="clienteSidebar">
        <div class="sidebar-logo">
            <a href="/KorePrime/cliente/catalogo_cliente.php" aria-label="Ir al catálogo">
                <img src="/KorePrime/uploads/logo_empresa.jpg" alt="Logo KorePrime">
            </a>
        </div>
        <nav class="sidebar-menu">
            <a class="<?= $currentFile === 'catalogo_cliente.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/catalogo_cliente.php">🏠 Catálogo</a>
            <a class="<?= $currentFile === 'carrito_cliente.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/carrito_cliente.php">🛒 Carrito</a>
            <a class="<?= $currentFile === 'favoritos_cliente.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/favoritos_cliente.php">❤️ Favoritos</a>
            <a class="<?= $currentFile === 'metodos_pago.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/metodos_pago.php">💳 Métodos de pago</a>
            <a class="<?= $currentFile === 'historial_compra.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/historial_compra.php">📦 Historial de compras</a>
            <a class="<?= $currentFile === 'direcciones.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/direcciones.php">📍 Direcciones</a>
            <a class="<?= $currentFile === 'configuracion_cliente.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/configuracion_cliente.php">⚙️ Configuración</a>
            <a class="<?= $currentFile === 'autorizacion_datos.php' ? 'active' : ''; ?>" href="/KorePrime/cliente/autorizacion_datos.php">📝 Autorización datos</a>
            <a class="logout-link" href="/KorePrime/public/login.php">🚪Cerrar sesión</a>
        </nav>
    </aside>

    <div class="cliente-sidebar-backdrop" data-sidebar-close="true" aria-hidden="true"></div>

    <div class="cliente-main">
        <header class="cliente-topbar">
            <div class="topbar-left">
                <button
                    type="button"
                    class="cliente-sidebar-toggle"
                    aria-label="Abrir menu"
                    aria-controls="clienteSidebar"
                    aria-expanded="false"
                >☰</button>
                <h1><?= htmlspecialchars($pageTitle); ?></h1>
            </div>
            <div class="topbar-right">
                <div class="user-menu">
                    <button type="button" class="user-card user-menu-toggle" aria-expanded="false">
                        <?php if ($fotoPerfilSrc): ?>
                            <img src="<?= htmlspecialchars($fotoPerfilSrc); ?>" alt="Foto de perfil" class="user-avatar">
                        <?php else: ?>
                            <span class="user-avatar fallback">👤</span>
                        <?php endif; ?>
                        <span class="user-name"><?= htmlspecialchars($_SESSION['nombre'] ?? 'Cliente'); ?></span>
                        <span class="user-menu-caret">▾</span>
                    </button>

                    <div class="user-menu-dropdown">
                        <a href="/KorePrime/public/login.php" class="user-menu-item">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </header>

        <script>
        document.querySelectorAll('.user-menu').forEach((menu) => {
            const toggle = menu.querySelector('.user-menu-toggle');
            const dropdown = menu.querySelector('.user-menu-dropdown');
            if (!toggle || !dropdown) return;

            const closeMenu = () => {
                menu.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            };

            toggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const willOpen = !menu.classList.contains('open');
                document.querySelectorAll('.user-menu.open').forEach((openMenu) => {
                    openMenu.classList.remove('open');
                    const openToggle = openMenu.querySelector('.user-menu-toggle');
                    if (openToggle) {
                        openToggle.setAttribute('aria-expanded', 'false');
                    }
                });

                if (willOpen) {
                    menu.classList.add('open');
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });

            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target)) {
                    closeMenu();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeMenu();
                }
            });
        });

        (() => {
            const body = document.body;
            const sidebar = document.getElementById('clienteSidebar');
            const toggleBtn = document.querySelector('.cliente-sidebar-toggle');
            const closeTargets = document.querySelectorAll('[data-sidebar-close="true"]');
            const media = window.matchMedia('(max-width: 900px)');

            if (!sidebar || !toggleBtn) {
                return;
            }

            const closeSidebar = () => {
                body.classList.remove('cliente-sidebar-open');
                toggleBtn.setAttribute('aria-expanded', 'false');
            };

            const openSidebar = () => {
                body.classList.add('cliente-sidebar-open');
                toggleBtn.setAttribute('aria-expanded', 'true');
            };

            toggleBtn.addEventListener('click', () => {
                const isOpen = body.classList.contains('cliente-sidebar-open');
                if (isOpen) {
                    closeSidebar();
                    return;
                }
                openSidebar();
            });

            closeTargets.forEach((target) => {
                target.addEventListener('click', closeSidebar);
            });

            sidebar.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => {
                    if (media.matches) {
                        closeSidebar();
                    }
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });

            media.addEventListener('change', (event) => {
                if (!event.matches) {
                    closeSidebar();
                }
            });
        })();
        </script>

        <main class="cliente-content">
