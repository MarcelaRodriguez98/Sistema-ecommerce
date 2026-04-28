<?php
$pageTitle = 'Direcciones';
if (!isset($_SESSION)) {
    session_start();
}
if (!isset($_SESSION['rol']) || strtolower(trim($_SESSION['rol'])) !== 'cliente') {
    header('Location: /KorePrime/public/login.php');
    exit;
}
require_once __DIR__ . '/../config/conexion.php';

$usuario_id = $_SESSION['id'] ?? null;
if (!$usuario_id) {
    header('Location: /KorePrime/public/login.php');
    exit;
}

$sqlCreate = "CREATE TABLE IF NOT EXISTS direcciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    barrio VARCHAR(100) NOT NULL,
    ciudad VARCHAR(100) NOT NULL,
    departamento VARCHAR(100) NOT NULL,
    tipo VARCHAR(60) NOT NULL,
    es_principal TINYINT(1) NOT NULL DEFAULT 0,
    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
)";
$conexion->exec($sqlCreate);

$hasBarrio = (bool) $conexion->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'direcciones' AND COLUMN_NAME = 'barrio'")->fetchColumn();
if (!$hasBarrio) {
    $conexion->exec("ALTER TABLE direcciones ADD COLUMN barrio VARCHAR(100) NOT NULL DEFAULT '' AFTER direccion");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accion']) && $_POST['accion'] === 'agregar_direccion') {
        $direccion = trim($_POST['direccion'] ?? '');
        $barrio = trim($_POST['barrio'] ?? '');
        $ciudad = trim($_POST['ciudad'] ?? '');
        $departamento = trim($_POST['departamento'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $principal = isset($_POST['principal']) ? 1 : 0;

        $count = $conexion->prepare('SELECT COUNT(*) FROM direcciones WHERE usuario_id = :usuario_id');
        $count->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
        $count->execute();
        $totalDirecciones = $count->fetchColumn();

        if ($totalDirecciones < 3 && $direccion !== '' && $barrio !== '' && $ciudad !== '' && $departamento !== '' && $tipo !== '') {
            if ($principal) {
                $conexion->prepare('UPDATE direcciones SET es_principal = 0 WHERE usuario_id = :usuario_id')
                    ->execute([':usuario_id' => $usuario_id]);
            }
            $insert = $conexion->prepare('INSERT INTO direcciones (usuario_id, direccion, barrio, ciudad, departamento, tipo, es_principal) VALUES (:usuario_id, :direccion, :barrio, :ciudad, :departamento, :tipo, :principal)');
            $insert->execute([
                ':usuario_id' => $usuario_id,
                ':direccion' => $direccion,
                ':barrio' => $barrio,
                ':ciudad' => $ciudad,
                ':departamento' => $departamento,
                ':tipo' => $tipo,
                ':principal' => $principal,
            ]);
        }

        header('Location: /KorePrime/cliente/direcciones.php');
        exit;
    }

    if (isset($_POST['accion']) && $_POST['accion'] === 'actualizar_direccion') {
        $direccionId = (int)($_POST['direccion_id'] ?? 0);
        $direccion = trim($_POST['direccion'] ?? '');
        $barrio = trim($_POST['barrio'] ?? '');
        $ciudad = trim($_POST['ciudad'] ?? '');
        $departamento = trim($_POST['departamento'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $principal = isset($_POST['principal']) ? 1 : 0;

        if ($direccionId > 0 && $direccion !== '' && $barrio !== '' && $ciudad !== '' && $departamento !== '' && $tipo !== '') {
            if ($principal) {
                $conexion->prepare('UPDATE direcciones SET es_principal = 0 WHERE usuario_id = :usuario_id')
                    ->execute([':usuario_id' => $usuario_id]);
            }

            $updateDir = $conexion->prepare('UPDATE direcciones SET direccion = :direccion, barrio = :barrio, ciudad = :ciudad, departamento = :departamento, tipo = :tipo, es_principal = :principal WHERE id = :id AND usuario_id = :usuario_id');
            $updateDir->execute([
                ':direccion' => $direccion,
                ':barrio' => $barrio,
                ':ciudad' => $ciudad,
                ':departamento' => $departamento,
                ':tipo' => $tipo,
                ':principal' => $principal,
                ':id' => $direccionId,
                ':usuario_id' => $usuario_id,
            ]);
        }

        header('Location: /KorePrime/cliente/direcciones.php');
        exit;
    }

    if (isset($_POST['accion']) && $_POST['accion'] === 'eliminar_direccion') {
        $direccionId = (int)($_POST['direccion_id'] ?? 0);
        if ($direccionId > 0) {
            $deleteDir = $conexion->prepare('DELETE FROM direcciones WHERE id = :id AND usuario_id = :usuario_id');
            $deleteDir->execute([
                ':id' => $direccionId,
                ':usuario_id' => $usuario_id,
            ]);
        }

        header('Location: /KorePrime/cliente/direcciones.php');
        exit;
    }

    if (isset($_POST['accion']) && $_POST['accion'] === 'marcar_principal') {
        $direccionId = (int)($_POST['direccion_id'] ?? 0);
        if ($direccionId > 0) {
            $conexion->prepare('UPDATE direcciones SET es_principal = 0 WHERE usuario_id = :usuario_id')
                ->execute([':usuario_id' => $usuario_id]);
            $conexion->prepare('UPDATE direcciones SET es_principal = 1 WHERE id = :id AND usuario_id = :usuario_id')
                ->execute([':id' => $direccionId, ':usuario_id' => $usuario_id]);
        }

        header('Location: /KorePrime/cliente/direcciones.php');
        exit;
    }
}

$direcciones = $conexion->prepare('SELECT * FROM direcciones WHERE usuario_id = :usuario_id ORDER BY es_principal DESC, id DESC');
$direcciones->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
$direcciones->execute();
$direcciones = $direcciones->fetchAll(PDO::FETCH_ASSOC);

$editarId = (int)($_GET['editar'] ?? 0);
$direccionEdicion = null;

if ($editarId > 0) {
    foreach ($direcciones as $dir) {
        if ((int)$dir['id'] === $editarId) {
            $direccionEdicion = $dir;
            break;
        }
    }
}

$esEdicion = $direccionEdicion !== null;

require_once __DIR__ . '/cliente_header.php';
?>

<div class="section-card">
    <h2>Direcciones de envío</h2>
    <p>Puedes registrar hasta 3 direcciones distintas para tus pedidos.</p>
</div>

<div class="section-grid" style="margin-top:1.5rem; gap:1.5rem; grid-template-columns: 1fr 1fr;">
<div class="section-card">
<h3>Direcciones guardadas</h3>
<?php if (count($direcciones) > 0): ?>
<?php foreach ($direcciones as $direccion): ?>
<div style="padding:1rem; border:1px solid rgba(15,23,42,0.08); border-radius:16px; margin-bottom:1rem;">
<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.9rem;">
<div style="min-width:0; flex:1;">
    <p style="font-weight:700; margin-bottom:0.4rem;"><?= htmlspecialchars($direccion['tipo']); ?> <?= $direccion['es_principal'] ? '(Principal)' : ''; ?></p>
    <p style="color:#4b5563; margin-bottom:0.25rem;"><?= htmlspecialchars($direccion['direccion']); ?></p>
    <p style="color:#4b5563; margin-bottom:0.25rem;">Barrio: <?= htmlspecialchars($direccion['barrio'] ?? ''); ?></p>
    <p style="color:#4b5563; margin-bottom:0.25rem;"><?= htmlspecialchars($direccion['ciudad']); ?>, <?= htmlspecialchars($direccion['departamento']); ?></p>
</div>

<div style="display:flex; flex-direction:column; gap:0.4rem; align-items:stretch; min-width:132px;">
    <a href="/KorePrime/cliente/direcciones.php?editar=<?= (int)$direccion['id']; ?>" style="background:#334155; color:#fff; padding:0.45rem 0.7rem; border:none; border-radius:9px; text-decoration:none; font-size:0.86rem; text-align:center;">Editar</a>
    <form method="post" onsubmit="return confirm('¿Seguro que deseas eliminar esta dirección?');" style="display:block;">
        <input type="hidden" name="accion" value="eliminar_direccion">
        <input type="hidden" name="direccion_id" value="<?= (int)$direccion['id']; ?>">
        <button type="submit" style="width:100%; background:#dc2626; color:#fff; padding:0.45rem 0.7rem; border:none; border-radius:9px; cursor:pointer; font-size:0.86rem;">Eliminar</button>
    </form>
</div>
</div>

<?php if (!$direccion['es_principal']): ?>
    <form method="post" style="margin-top:0.75rem;">
        <input type="hidden" name="accion" value="marcar_principal">
        <input type="hidden" name="direccion_id" value="<?= (int)$direccion['id']; ?>">
        <button type="submit" style="background:#1d4ed8; color:#fff; padding:0.7rem 1rem; border:none; border-radius:12px; cursor:pointer;">Establecer como dirección principal</button>
    </form>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php else: ?>
<p>No tienes direcciones registradas.</p>
<?php endif; ?>
</div>

    <div class="section-card">
        <h3><?= $esEdicion ? 'Editar dirección' : 'Agregar nueva dirección'; ?></h3>
        <?php if (count($direcciones) >= 3 && !$esEdicion): ?>
            <p>Ya tienes 3 direcciones registradas. Elimina una para agregar otra.</p>
        <?php else: ?>
            <form method="post" class="settings-form" style="margin-top: 1cm;">
                <input type="hidden" name="accion" value="<?= $esEdicion ? 'actualizar_direccion' : 'agregar_direccion'; ?>">
                <?php if ($esEdicion): ?>
                    <input type="hidden" name="direccion_id" value="<?= (int)$direccionEdicion['id']; ?>">
                <?php endif; ?>
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" value="<?= htmlspecialchars((string)($direccionEdicion['direccion'] ?? '')); ?>" required>
                <label for="barrio">Barrio</label>
                <input type="text" id="barrio" name="barrio" value="<?= htmlspecialchars((string)($direccionEdicion['barrio'] ?? '')); ?>" required>
                <label for="ciudad">Ciudad</label>
                <input type="text" id="ciudad" name="ciudad" value="<?= htmlspecialchars((string)($direccionEdicion['ciudad'] ?? '')); ?>" required>
                <label for="departamento">Departamento</label>
                <input type="text" id="departamento" name="departamento" value="<?= htmlspecialchars((string)($direccionEdicion['departamento'] ?? '')); ?>" required>
                <label for="tipo">Tipo de dirección</label>
                <select id="tipo" name="tipo" required>
                    <option value="Casa" <?= (($direccionEdicion['tipo'] ?? '') === 'Casa') ? 'selected' : ''; ?>>Casa</option>
                    <option value="Trabajo" <?= (($direccionEdicion['tipo'] ?? '') === 'Trabajo') ? 'selected' : ''; ?>>Trabajo</option>
                    <option value="Otro" <?= (($direccionEdicion['tipo'] ?? '') === 'Otro') ? 'selected' : ''; ?>>Otro</option>
                </select>
                <label style="margin-top:0.75rem; display:flex; align-items:center; gap:0.5rem;">
                    <input type="checkbox" name="principal" id="principal" <?= !empty($direccionEdicion['es_principal']) ? 'checked' : ''; ?>>
                    Establecer como dirección principal
                </label>
                <button type="submit" class="btn-submit" style="margin-top:1rem;"><?= $esEdicion ? 'Actualizar dirección' : 'Guardar dirección'; ?></button>
                <?php if ($esEdicion): ?>
                    <a href="/KorePrime/cliente/direcciones.php" style="margin-top:0.55rem; display:inline-block; color:#334155; text-decoration:underline;">Cancelar edición</a>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
