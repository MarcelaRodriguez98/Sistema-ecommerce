<?php
$adminActivePage = $adminActivePage ?? '';
$currentFile = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');

if ($adminActivePage === '') {
    switch ($currentFile) {
        case 'dashboard.php':
            $adminActivePage = 'dashboard';
            break;
        case 'productos_admin.php':
        case 'crear_producto.php':
        case 'editar_producto.php':
        case 'guardar_producto.php':
        case 'eliminar_producto.php':
        case 'productos.php':
        case 'inventario.php':
            $adminActivePage = 'productos';
            break;
        case 'usuarios.php':
            $adminActivePage = 'usuarios';
            break;
        case 'pedidos.php':
        case 'detalle_pedido.php':
        case 'cambiar_estado_pedido.php':
            $adminActivePage = 'pedidos';
            break;
        case 'ventas.php':
        case 'gastos.php':
            $adminActivePage = 'ventas';
            break;
        case 'reportes.php':
        case 'reportes_pdf.php':
        case 'reportes_excel.php':
            $adminActivePage = 'reportes';
            break;
        case 'configuracion_admin.php':
            $adminActivePage = 'configuracion';
            break;
    }
}

$menuItems = [
    'dashboard' => ['label' => '🏠 Inicio', 'href' => '/KorePrime/admin/dashboard.php'],
    'productos' => ['label' => '📦 Productos', 'href' => '/KorePrime/admin/productos_admin.php'],
    'usuarios' => ['label' => '👥 Usuarios', 'href' => '/KorePrime/admin/usuarios.php'],
    'pedidos' => ['label' => '🛒 Pedidos', 'href' => '/KorePrime/admin/pedidos.php'],
    'ventas' => ['label' => '💰 Ventas', 'href' => '/KorePrime/admin/ventas.php'],
    'reportes' => ['label' => '📈 Reportes', 'href' => '/KorePrime/admin/reportes.php'],
    'configuracion' => ['label' => '⚙️ Configuración', 'href' => '/KorePrime/admin/configuracion_admin.php'],
];

$adminDisplayName = trim((string)($_SESSION['nombre'] ?? 'Administrador'));
$pedidosNoRevisados = 0;
$lastSeenSessionKey = 'admin_last_seen_order_id';

try {
    if (!isset($conexion)) {
        require_once __DIR__ . '/../config/conexion.php';
    }

    $adminUsuarioId = (int)($_SESSION['id'] ?? 0);
    if ($adminUsuarioId > 0) {
        $ultimoPedidoActual = (int)$conexion->query("SELECT COALESCE(MAX(id), 0) FROM pedidos")->fetchColumn();

        $hasLastSeenColumn = (bool)$conexion->query("SHOW COLUMNS FROM usuarios LIKE 'ultimo_pedido_visto_id'")->fetchColumn();
        if ($hasLastSeenColumn) {
            $stmtVista = $conexion->prepare("SELECT COALESCE(ultimo_pedido_visto_id, 0) FROM usuarios WHERE id = :id LIMIT 1");
            $stmtVista->bindValue(':id', $adminUsuarioId, PDO::PARAM_INT);
            $stmtVista->execute();
            $ultimoVisto = (int)($stmtVista->fetchColumn() ?? 0);
        } else {
            if (!isset($_SESSION[$lastSeenSessionKey])) {
                $_SESSION[$lastSeenSessionKey] = $ultimoPedidoActual;
            }
            $ultimoVisto = (int)($_SESSION[$lastSeenSessionKey] ?? 0);
        }

        if ($ultimoVisto < 0 || $ultimoVisto > $ultimoPedidoActual) {
            $ultimoVisto = $ultimoPedidoActual;
            if ($hasLastSeenColumn) {
                $stmtFixVista = $conexion->prepare("UPDATE usuarios SET ultimo_pedido_visto_id = :ultimo WHERE id = :id");
                $stmtFixVista->bindValue(':ultimo', $ultimoVisto, PDO::PARAM_INT);
                $stmtFixVista->bindValue(':id', $adminUsuarioId, PDO::PARAM_INT);
                $stmtFixVista->execute();
            }
            $_SESSION[$lastSeenSessionKey] = $ultimoVisto;
        }

        $stmtNoRevisados = $conexion->prepare("SELECT COUNT(*) FROM pedidos WHERE id > :ultimo_visto");
        $stmtNoRevisados->bindValue(':ultimo_visto', $ultimoVisto, PDO::PARAM_INT);
        $stmtNoRevisados->execute();
        $pedidosNoRevisados = (int)$stmtNoRevisados->fetchColumn();
    }
} catch (Throwable $e) {
    $pedidosNoRevisados = 0;
}
?>
<style>
    .mobile-sidebar-toggle {
        position: fixed;
        top: 14px;
        left: 14px;
        z-index: 2600;
        width: 40px;
        height: 40px;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.28);
        background: rgba(24, 24, 27, 0.65);
        color: #fff;
        font-size: 22px;
        line-height: 1;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .mobile-sidebar-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        z-index: 2400;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
    }

    body.mobile-sidebar-open .mobile-sidebar-backdrop {
        opacity: 1;
        visibility: visible;
    }

    .admin-quick-user {
        position: fixed;
        top: 14px;
        right: 18px;
        z-index: 2500;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 14px;
        background: rgba(24, 24, 27, 0.55);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.18);
        color: #f3f4f6;
        font-weight: 600;
    }

    .admin-quick-user .admin-name {
        white-space: nowrap;
    }

    .admin-quick-user .admin-logout-icon {
        color: #ffffff;
        font-size: 16px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .admin-quick-user .admin-logout-icon:hover {
        background: rgba(255, 255, 255, 0.14);
        transform: translateY(-1px);
    }

    .sidebar-nav a.menu-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .sidebar-nav .menu-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .sidebar-nav .menu-badge {
        min-width: 22px;
        height: 22px;
        padding: 0 6px;
        border-radius: 999px;
        background: #dc2626;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(220, 38, 38, 0.35);
    }

    @media (max-width: 1024px) {
        .mobile-sidebar-toggle {
            display: inline-flex;
        }

        .admin-quick-user {
            right: 12px;
            padding: 7px 10px;
        }

        .admin-quick-user .admin-name {
            display: none;
        }
    }
</style>

<button type="button" class="mobile-sidebar-toggle" aria-label="Abrir menu" aria-expanded="false">☰</button>
<div class="mobile-sidebar-backdrop" aria-hidden="true"></div>

<div class="admin-quick-user">
    <span class="admin-name">¡Hola, <?= htmlspecialchars($adminDisplayName); ?>!</span>
    <a class="admin-logout-icon" href="/KorePrime/public/login.php" title="Cerrar sesión" aria-label="Cerrar sesión">
        <i class="fa-solid fa-arrow-right-from-bracket"></i>
    </a>
</div>

<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="/KorePrime/uploads/logo_empresa.jpg" alt="Logo empresa">
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($menuItems as $key => $item): ?>
            <a href="<?= htmlspecialchars($item['href']); ?>" class="menu-link <?= $adminActivePage === $key ? 'active' : ''; ?>">
                <span class="menu-label"><?= htmlspecialchars($item['label']); ?></span>
                <?php if ($key === 'pedidos' && $pedidosNoRevisados > 0): ?>
                    <span class="menu-badge"><?= $pedidosNoRevisados; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <a href="/KorePrime/index.php" class="logout">🚪 Salir</a>
    </nav>
</aside>

<script>
(() => {
    const toggleBtn = document.querySelector('.mobile-sidebar-toggle');
    const backdrop = document.querySelector('.mobile-sidebar-backdrop');
    const sidebar = document.querySelector('.sidebar');
    const media = window.matchMedia('(max-width: 1024px)');

    if (!toggleBtn || !backdrop || !sidebar) {
        return;
    }

    const closeSidebar = () => {
        document.body.classList.remove('mobile-sidebar-open');
        toggleBtn.setAttribute('aria-expanded', 'false');
    };

    const openSidebar = () => {
        document.body.classList.add('mobile-sidebar-open');
        toggleBtn.setAttribute('aria-expanded', 'true');
    };

    toggleBtn.addEventListener('click', () => {
        if (document.body.classList.contains('mobile-sidebar-open')) {
            closeSidebar();
            return;
        }
        openSidebar();
    });

    backdrop.addEventListener('click', closeSidebar);

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (media.matches) {
                closeSidebar();
            }
        });
    });

    media.addEventListener('change', (event) => {
        if (!event.matches) {
            closeSidebar();
        }
    });
})();
</script>
