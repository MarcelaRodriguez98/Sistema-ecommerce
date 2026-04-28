<?php
$vendedorActivePage = $vendedorActivePage ?? '';
$currentFile = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');

if ($vendedorActivePage === '') {
    switch ($currentFile) {
        case 'dashboard_vendedor.php':
            $vendedorActivePage = 'dashboard';
            break;
        case 'productos_vendedor.php':
        case 'crear_producto.php':
        case 'editar_producto.php':
            $vendedorActivePage = 'productos';
            break;
        case 'pedidos_vendedor.php':
            $vendedorActivePage = 'pedidos';
            break;
        case 'configuracion_vendedor.php':
            $vendedorActivePage = 'configuracion';
            break;
    }
}

$vendedorMenuItems = [
    'dashboard' => ['label' => '🏠 Inicio', 'href' => '/KorePrime/vendedores/dashboard_vendedor.php'],
    'productos' => ['label' => '📦 Productos', 'href' => '/KorePrime/vendedores/productos_vendedor.php'],
    'pedidos' => ['label' => '🛒 Pedidos', 'href' => '/KorePrime/vendedores/pedidos_vendedor.php'],
    'configuracion' => ['label' => '⚙️ Configuración', 'href' => '/KorePrime/vendedores/configuracion_vendedor.php'],
];

$vendedorDisplayName = trim((string)($_SESSION['nombre'] ?? 'Vendedor'));
$pedidosNoRevisados = 0;
$lastSeenSessionKey = 'vendedor_last_seen_order_id';

try {
    if (!isset($conexion)) {
        require_once __DIR__ . '/../config/conexion.php';
    }

    $vendedorUsuarioId = (int)($_SESSION['id'] ?? 0);
    if ($vendedorUsuarioId > 0) {
        $ultimoPedidoActual = (int)$conexion->query("SELECT COALESCE(MAX(id), 0) FROM pedidos")->fetchColumn();

        $hasLastSeenColumn = (bool)$conexion->query("SHOW COLUMNS FROM usuarios LIKE 'ultimo_pedido_visto_id'")->fetchColumn();
        if ($hasLastSeenColumn) {
            $stmtVista = $conexion->prepare("SELECT COALESCE(ultimo_pedido_visto_id, 0) FROM usuarios WHERE id = :id LIMIT 1");
            $stmtVista->bindValue(':id', $vendedorUsuarioId, PDO::PARAM_INT);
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
                $stmtFixVista->bindValue(':id', $vendedorUsuarioId, PDO::PARAM_INT);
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

    .vendedor-quick-user {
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

    .vendedor-quick-user .vendedor-name {
        white-space: nowrap;
    }

    .vendedor-quick-user .vendedor-logout-icon {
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

    .vendedor-quick-user .vendedor-logout-icon:hover {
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

        .vendedor-quick-user {
            right: 12px;
            padding: 7px 10px;
        }

        .vendedor-quick-user .vendedor-name {
            display: none;
        }
    }
</style>

<button type="button" class="mobile-sidebar-toggle" aria-label="Abrir menu" aria-expanded="false">☰</button>
<div class="mobile-sidebar-backdrop" aria-hidden="true"></div>

<div class="vendedor-quick-user">
    <span class="vendedor-name">¡Hola, <?= htmlspecialchars($vendedorDisplayName); ?>!</span>
    <a class="vendedor-logout-icon" href="/KorePrime/public/login.php" title="Cerrar sesión" aria-label="Cerrar sesión">
        <i class="fa-solid fa-arrow-right-from-bracket"></i>
    </a>
</div>

<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="/KorePrime/uploads/logo_empresa.jpg" alt="Logo vendedor">
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($vendedorMenuItems as $key => $item): ?>
            <a href="<?= htmlspecialchars($item['href']); ?>" class="menu-link <?= $vendedorActivePage === $key ? 'active' : ''; ?>">
                <span class="menu-label"><?= htmlspecialchars($item['label']); ?></span>
                <?php if ($key === 'pedidos' && $pedidosNoRevisados > 0): ?>
                    <span class="menu-badge"><?= $pedidosNoRevisados; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <a href="/KorePrime/public/login.php" class="logout">🚪 Salir</a>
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
