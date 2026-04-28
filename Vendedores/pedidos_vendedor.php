<?php
session_start();
require_once "../config/conexion.php";

/* 🔐 PROTECCIÓN */
if (!isset($_SESSION['rol']) || !in_array(strtolower(trim($_SESSION['rol'])), ['administrador', 'admin', 'vendedor'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['ajax'])) {
    try {
        $ultimoPedidoActual = (int)$conexion->query("SELECT COALESCE(MAX(id), 0) FROM pedidos")->fetchColumn();
        $usuarioId = (int)($_SESSION['id'] ?? 0);
        if ($usuarioId > 0) {
            $hasLastSeenColumn = (bool)$conexion->query("SHOW COLUMNS FROM usuarios LIKE 'ultimo_pedido_visto_id'")->fetchColumn();
            if ($hasLastSeenColumn) {
                $stmtVista = $conexion->prepare("UPDATE usuarios SET ultimo_pedido_visto_id = :ultimo WHERE id = :id");
                $stmtVista->bindValue(':ultimo', $ultimoPedidoActual, PDO::PARAM_INT);
                $stmtVista->bindValue(':id', $usuarioId, PDO::PARAM_INT);
                $stmtVista->execute();
            }
            $_SESSION['vendedor_last_seen_order_id'] = $ultimoPedidoActual;
        }
    } catch (Throwable $e) {
        // Si falla la consulta, no interrumpir la vista de pedidos.
    }
}

/* 📌 FILTROS (IMPORTANTE) */
$codigo_orden = $_GET['codigo_orden'] ?? '';
$fecha = $_GET['fecha'] ?? '';
$nombre = $_GET['nombre'] ?? '';
$contacto = $_GET['contacto'] ?? '';
$estado = $_GET['estado'] ?? '';

/* 📦 CONSULTA DINÁMICA */
$sql = "SELECT p.id, p.codigo_orden, p.fecha, p.total, p.estado,
        p.nombre_cliente, p.email_cliente, p.celular_cliente,
        u.nombre as nombre_usuario
        FROM pedidos p
        LEFT JOIN usuarios u ON p.usuario_id = u.id
        WHERE 1=1";

$params = [];

/* FILTROS */
if (!empty($codigo_orden)) {
    $sql .= " AND p.codigo_orden LIKE :codigo";
    $params[':codigo'] = "%$codigo_orden%";
}

if (!empty($fecha)) {
    $sql .= " AND DATE(p.fecha) = :fecha";
    $params[':fecha'] = $fecha;
}

if (!empty($nombre)) {
    $sql .= " AND (p.nombre_cliente LIKE :nombre OR u.nombre LIKE :nombre)";
    $params[':nombre'] = "%$nombre%";
}

if (!empty($contacto)) {
    $sql .= " AND (p.email_cliente LIKE :contacto OR p.celular_cliente LIKE :contacto)";
    $params[':contacto'] = "%$contacto%";
}

if (!empty($estado)) {
    $sql .= " AND p.estado = :estado";
    $params[':estado'] = $estado;
}

$sql .= " ORDER BY p.id DESC";

$stmt = $conexion->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}

$stmt->execute();
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* 🔥 AJAX */
if (isset($_GET['ajax'])) {
    foreach ($pedidos as $p) {

        $fechaFormateada = date('d F Y - g:i A', strtotime($p['fecha']));
        $fechaFormateada = str_replace(
            ['January','February','March','April','May','June','July','August','September','October','November','December'],
            ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'],
            $fechaFormateada
        );

        echo "<tr>
        <td>{$p['codigo_orden']}</td>
        <td>{$fechaFormateada}</td>
        <td>" . ($p['nombre_usuario'] ?? $p['nombre_cliente'] ?? 'Cliente') . "</td>
        <td>{$p['email_cliente']}<br>{$p['celular_cliente']}</td>
        <td>$" . number_format($p['total'],0,',','.') . "</td>
        <td>
            <select onchange='cambiarEstado({$p['id']}, this.value)'>
                <option value='pendiente' ".($p['estado']=='pendiente'?'selected':'').">Pendiente</option>
                <option value='enviado' ".($p['estado']=='enviado'?'selected':'').">Enviado</option>
                <option value='entregado' ".($p['estado']=='entregado'?'selected':'').">Entregado</option>
            </select>
        </td>
        <td>
            <button class='btn-ver' onclick='verDetalle({$p['id']})'>
                <i class='fa fa-eye'></i>
            </button>
        </td>
        </tr>";
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pedidos</title>
<link rel="stylesheet" href="/KorePrime/css/pedidos.css">
<link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="layout">
<?php
$vendedorActivePage = 'pedidos';
require_once __DIR__ . '/vendedor_header.php';
?>

<main class="main-content">

<header class="top-bar">
<div class="breadcrumb">Indicadores > <strong>Gestión de Pedidos</strong></div>
<div class="user-info">
¡Hola, <strong><?= $_SESSION['nombre'] ?></strong>!
</div>
</header>

<h1 class="titulo">Gestión de Pedidos</h1>

<div class="container-filtros">
<input type="text" id="codigo_orden" placeholder="ID del pedido..." oninput="buscar()">
<input type="date" id="fecha" oninput="buscar()">
<input type="text" id="nombre" placeholder="Nombre del cliente..." oninput="buscar()">
<input type="text" id="contacto" placeholder="Correo o celular..." oninput="buscar()">

<select id="estado" onchange="buscar()">
<option value="">Estado</option>
<option value="pendiente">Pendiente</option>
<option value="enviado">Enviado</option>
<option value="entregado">Entregado</option>
</select>

<div class="filter-buttons">
<button class="btn-buscar" onclick="buscar()">Buscar</button>
<button class="btn-clear" onclick="limpiar()">Limpiar</button>
</div>
</div>

<table>
<thead>
<tr>
<th># Orden</th>
<th>Fecha</th>
<th>Cliente</th>
<th>Contacto</th>
<th>Total</th>
<th>Estado</th>
<th>Acciones</th>
</tr>
</thead>

<tbody id="tablaPedidos">
<?php foreach ($pedidos as $p): 
    $fechaFormateada = date('d F Y - g:i A', strtotime($p['fecha']));
    $fechaFormateada = str_replace(
        ['January','February','March','April','May','June','July','August','September','October','November','December'],
        ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'],
        $fechaFormateada
    );
?>
<tr>
<td><?= $p['codigo_orden'] ?></td>
<td><?= $fechaFormateada ?></td>
<td><?= $p['nombre_usuario'] ?? $p['nombre_cliente'] ?></td>
<td><?= $p['email_cliente'] ?><br><?= $p['celular_cliente'] ?></td>
<td>$<?= number_format($p['total'],0,',','.') ?></td>
<td>
<select onchange="cambiarEstado(<?= $p['id'] ?>, this.value)">
<option value="pendiente" <?= $p['estado']=='pendiente'?'selected':'' ?>>Pendiente</option>
<option value="enviado" <?= $p['estado']=='enviado'?'selected':'' ?>>Enviado</option>
<option value="entregado" <?= $p['estado']=='entregado'?'selected':'' ?>>Entregado</option>
</select>
</td>
<td>
<button class="btn-ver" onclick="verDetalle(<?= $p['id'] ?>)">
<i class="fa fa-eye"></i>
</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</main>
</div>

<script>
function buscar(){
    const codigoOrden = document.getElementById("codigo_orden").value;
    const fecha = document.getElementById("fecha").value;
    const nombre = document.getElementById("nombre").value;
    const contacto = document.getElementById("contacto").value;
    const estado = document.getElementById("estado").value;

    const params = new URLSearchParams({
        ajax: "1",
        codigo_orden: codigoOrden,
        fecha: fecha,
        nombre: nombre,
        contacto: contacto,
        estado: estado
    });

    fetch(`pedidos_vendedor.php?${params.toString()}`)
    .then(r => r.text())
    .then(d => {
        document.getElementById("tablaPedidos").innerHTML = d;
    });
}

function limpiar(){
    document.getElementById("codigo_orden").value = "";
    document.getElementById("fecha").value = "";
    document.getElementById("nombre").value = "";
    document.getElementById("contacto").value = "";
    document.getElementById("estado").value = "";
    buscar();
}

function cambiarEstado(id, estado){
    if(!confirm("¿Cambiar estado del pedido?")) return;

    let f = new FormData();
    f.append("id", id);
    f.append("estado", estado);

    fetch("/KorePrime/admin/cambiar_estado_pedido.php", {
        method: "POST",
        body: f
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            location.reload();
        } else {
            alert(data.error || "No se pudo cambiar el estado");
        }
    })
    .catch(() => {
        alert("Error de conexión al cambiar estado");
    });
}

function verDetalle(id){
    window.location.href = "/KorePrime/vendedores/detalle_pedido.php?id=" + id;
}
</script>

</body>
</html>