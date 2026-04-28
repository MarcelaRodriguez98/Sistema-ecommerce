<?php
$pageTitle = 'Carrito';
$extraStyles = ['/KorePrime/css/catalogo.css?v=100'];
require_once __DIR__ . '/cliente_header.php';

$checkoutDefaults = [
    'nombre' => '',
    'cedula' => '',
    'correo' => '',
    'celular' => '',
    'direccion' => '',
    'barrio' => '',
    'ciudad' => '',
    'metodo' => '',
];
$checkoutStorageKey = 'checkout_cliente_datos_' . (int) $usuario_id;

$userColumns = ['nombre', 'email', 'celular'];
$hasCedulaColumn = false;

try {
    $stmtCol = $conexion->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'cedula'");
    $hasCedulaColumn = (bool) $stmtCol->fetchColumn();
    if ($hasCedulaColumn) {
        $userColumns[] = 'cedula';
    }
} catch (Throwable $e) {
    $hasCedulaColumn = false;
}

try {
    $sqlUser = 'SELECT ' . implode(', ', $userColumns) . ' FROM usuarios WHERE id = :id LIMIT 1';
    $stmtUser = $conexion->prepare($sqlUser);
    $stmtUser->bindParam(':id', $usuario_id, PDO::PARAM_INT);
    $stmtUser->execute();
    $userData = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];

    $checkoutDefaults['nombre'] = (string) ($userData['nombre'] ?? ($_SESSION['nombre'] ?? ''));
    $checkoutDefaults['correo'] = (string) ($userData['email'] ?? '');
    $checkoutDefaults['celular'] = (string) ($userData['celular'] ?? '');
    if ($hasCedulaColumn) {
        $checkoutDefaults['cedula'] = (string) ($userData['cedula'] ?? '');
    }
} catch (Throwable $e) {
    $checkoutDefaults['nombre'] = (string) ($_SESSION['nombre'] ?? '');
}

try {
    $stmtDir = $conexion->prepare('SELECT direccion, ciudad FROM direcciones WHERE usuario_id = :usuario_id ORDER BY es_principal DESC, id DESC LIMIT 1');
    $stmtDir->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
    $stmtDir->execute();
    $direccion = $stmtDir->fetch(PDO::FETCH_ASSOC);
    if ($direccion) {
        $checkoutDefaults['direccion'] = (string) ($direccion['direccion'] ?? '');
        $checkoutDefaults['ciudad'] = (string) ($direccion['ciudad'] ?? '');
    }
} catch (Throwable $e) {
}

try {
    $stmtPedido = $conexion->prepare('SELECT cedula_cliente, direccion_cliente, barrio_cliente, ciudad_cliente, metodo_pago FROM pedidos WHERE usuario_id = :usuario_id ORDER BY id DESC LIMIT 1');
    $stmtPedido->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
    $stmtPedido->execute();
    $ultimoPedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);

    if ($ultimoPedido) {
        if ($checkoutDefaults['cedula'] === '') {
            $checkoutDefaults['cedula'] = (string) ($ultimoPedido['cedula_cliente'] ?? '');
        }
        if ($checkoutDefaults['direccion'] === '') {
            $checkoutDefaults['direccion'] = (string) ($ultimoPedido['direccion_cliente'] ?? '');
        }
        $checkoutDefaults['barrio'] = (string) ($ultimoPedido['barrio_cliente'] ?? '');
        if ($checkoutDefaults['ciudad'] === '') {
            $checkoutDefaults['ciudad'] = (string) ($ultimoPedido['ciudad_cliente'] ?? '');
        }
        $checkoutDefaults['metodo'] = (string) ($ultimoPedido['metodo_pago'] ?? '');
    }
} catch (Throwable $e) {
}

if ($checkoutDefaults['metodo'] !== '') {
    $metodoNormalizado = strtolower(trim($checkoutDefaults['metodo']));
    if (strpos($metodoNormalizado, 'debit') !== false) {
        $checkoutDefaults['metodo'] = 'debito';
    } elseif (strpos($metodoNormalizado, 'credit') !== false) {
        $checkoutDefaults['metodo'] = 'credito';
    } elseif (strpos($metodoNormalizado, 'efectivo') !== false) {
        $checkoutDefaults['metodo'] = 'efectivo';
    }
}
?>

<div class="section-card">
    <h2>Carrito y datos de pago</h2>
    <p style="margin-top:0.4rem; color:#4b5563;">Tus datos se cargan por defecto para que no tengas que diligenciar todo en cada pedido. Puedes editarlos antes de confirmar.</p>
</div>

<div class="section-card" style="margin-top:1.25rem;">
    <h3 style="margin-bottom:1rem;">Resumen del carrito</h3>
    <div class="table-responsive">
        <table class="table-list">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio unidad</th>
                    <th>Total</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody id="carrito-body"></tbody>
        </table>
    </div>
    <div style="margin-top:1rem; display:flex; justify-content:flex-end; align-items:center; gap:0.75rem;">
        <span style="font-weight:700;">Total:</span>
        <span id="total-carrito" style="font-size:1.25rem; font-weight:700;">$0</span>
    </div>
</div>

<div class="section-card" style="margin-top:1.25rem;">
    <h3 style="margin-bottom:1rem;">Datos del pedido</h3>

    <form id="checkout-form">
        <div class="table-responsive">
            <table class="table-list">
                <tbody>
                    <tr>
                        <th style="width:220px;">Nombre completo</th>
                        <td><input type="text" id="nombre" name="nombre" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Cédula</th>
                        <td><input type="text" id="cedula" name="cedula" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Correo electrónico</th>
                        <td><input type="email" id="correo" name="correo" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Celular</th>
                        <td><input type="text" id="celular" name="celular" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Dirección</th>
                        <td><input type="text" id="direccion" name="direccion" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Barrio</th>
                        <td><input type="text" id="barrio" name="barrio" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Ciudad</th>
                        <td><input type="text" id="ciudad" name="ciudad" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;"></td>
                    </tr>
                    <tr>
                        <th>Método de pago</th>
                        <td>
                            <select id="metodo" name="metodo" required style="width:100%; padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;">
                                <option value="">Seleccione método</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="debito">Tarjeta débito</option>
                                <option value="credito">Tarjeta crédito</option>
                            </select>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="tarjeta" style="display:none; margin-top:1rem; gap:0.75rem; grid-template-columns:repeat(3, minmax(0, 1fr));">
            <input type="text" placeholder="Número de tarjeta" style="padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;">
            <input type="text" placeholder="MM/AA" style="padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;">
            <input type="text" placeholder="CVV" style="padding:0.7rem; border:1px solid #d1d5db; border-radius:10px;">
        </div>

        <div style="margin-top:1rem; display:flex; justify-content:flex-end; gap:0.75rem;">
            <button type="button" onclick="window.location.href='/KorePrime/cliente/catalogo_cliente.php'" style="padding:0.85rem 1.2rem; border:1px solid #d1d5db; background:#fff; border-radius:12px; cursor:pointer;">Seguir comprando</button>
            <button type="submit" style="padding:0.85rem 1.25rem; border:none; background:#111; color:#fff; border-radius:12px; cursor:pointer;">Hacer pedido</button>
        </div>
    </form>
</div>

<script>
let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
const defaultsFromServer = <?= json_encode($checkoutDefaults, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const checkoutStorageKey = <?= json_encode($checkoutStorageKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const datosGuardados = JSON.parse(localStorage.getItem(checkoutStorageKey) || '{}');
let totalGlobal = 0;

function renderCarrito() {
    const tbody = document.getElementById('carrito-body');
    if (!tbody) return;

    tbody.innerHTML = '';
    if (carrito.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No tienes productos en el carrito.</td></tr>';
        totalGlobal = 0;
        document.getElementById('total-carrito').innerText = '$0';
        return;
    }

    let totalGeneral = 0;
    carrito.forEach(item => {
        const totalItem = item.precio * item.cantidad;
        totalGeneral += totalItem;
        tbody.innerHTML += '<tr>' +
            '<td><div class="carrito-producto-cell"><img src="/KorePrime/uploads/' + item.imagen + '" alt="' + item.nombre + '" class="carrito-producto-thumb"><span class="carrito-producto-nombre">' + item.nombre + '</span></div></td>' +
            '<td><div class="carrito-cantidad-controls"><button type="button" class="btn-cantidad btn-cantidad-minus" onclick="cambiarCantidad(' + item.id + ', -1)">-</button><span class="cantidad-badge">' + item.cantidad + '</span><button type="button" class="btn-cantidad btn-cantidad-plus" onclick="cambiarCantidad(' + item.id + ', 1)">+</button></div></td>' +
            '<td>$' + Number(item.precio).toLocaleString('es-CO') + '</td>' +
            '<td>$' + Number(totalItem).toLocaleString('es-CO') + '</td>' +
            '<td><button type="button" class="btn-eliminar-carrito" onclick="eliminarItem(' + item.id + ')">Eliminar</button></td>' +
            '</tr>';
    });

    totalGlobal = totalGeneral;
    document.getElementById('total-carrito').innerText = '$' + Number(totalGeneral).toLocaleString('es-CO');
}

function cambiarCantidad(id, delta) {
    const item = carrito.find(p => p.id === id);
    if (!item) return;
    item.cantidad += delta;
    if (item.cantidad <= 0) {
        carrito = carrito.filter(p => p.id !== id);
    }
    guardarCarrito();
}

function eliminarItem(id) {
    carrito = carrito.filter(p => p.id !== id);
    guardarCarrito();
}

function guardarCarrito() {
    localStorage.setItem('carrito', JSON.stringify(carrito));
    renderCarrito();
}

function guardarDatosFormulario() {
    const form = document.getElementById('checkout-form');
    if (!form) return;

    const datos = {
        nombre: form.nombre.value.trim(),
        cedula: form.cedula.value.trim(),
        correo: form.correo.value.trim(),
        celular: form.celular.value.trim(),
        direccion: form.direccion.value.trim(),
        barrio: form.barrio.value.trim(),
        ciudad: form.ciudad.value.trim(),
        metodo: form.metodo.value
    };
    localStorage.setItem(checkoutStorageKey, JSON.stringify(datos));
}

function aplicarDatosPorDefecto() {
    const form = document.getElementById('checkout-form');
    if (!form) return;

    const iniciales = {
        ...defaultsFromServer
    };

    Object.keys(iniciales).forEach((key) => {
        const valorGuardado = datosGuardados[key];
        if (typeof valorGuardado !== 'string') {
            return;
        }
        if (key === 'metodo') {
            if (valorGuardado !== '') {
                iniciales[key] = valorGuardado;
            }
            return;
        }
        if (valorGuardado.trim() !== '') {
            iniciales[key] = valorGuardado;
        }
    });

    form.nombre.value = iniciales.nombre || '';
    form.cedula.value = iniciales.cedula || '';
    form.correo.value = iniciales.correo || '';
    form.celular.value = iniciales.celular || '';
    form.direccion.value = iniciales.direccion || '';
    form.barrio.value = iniciales.barrio || '';
    form.ciudad.value = iniciales.ciudad || '';
    form.metodo.value = iniciales.metodo || '';

    toggleTarjeta();
}

function toggleTarjeta() {
    const metodo = document.getElementById('metodo').value;
    const tarjeta = document.getElementById('tarjeta');
    if (!tarjeta) return;

    if (metodo === 'debito' || metodo === 'credito') {
        tarjeta.style.display = 'grid';
    } else {
        tarjeta.style.display = 'none';
    }
}

function hacerPedido() {
    if (carrito.length === 0) {
        alert('El carrito está vacío');
        return;
    }

    const form = document.getElementById('checkout-form');
    const numero = Math.floor(10000 + Math.random() * 90000);
    const orden = 'ORD-' + numero;

    const datos = {
        nombre: form.nombre.value.trim(),
        cedula: form.cedula.value.trim(),
        correo: form.correo.value.trim(),
        celular: form.celular.value.trim(),
        direccion: form.direccion.value.trim(),
        barrio: form.barrio.value.trim(),
        ciudad: form.ciudad.value.trim(),
        metodo: form.metodo.value,
        total: totalGlobal,
        orden: orden,
        carrito: carrito
    };

    guardarDatosFormulario();

    fetch('/KorePrime/public/guardar_pedido.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(datos)
    })
    .then(res => res.json())
    .then(data => {
        if (data.ok) {
            alert('Pedido realizado ✅\nNúmero de orden: ' + orden);
            localStorage.removeItem('carrito');
            window.location.href = '/KorePrime/cliente/catalogo_cliente.php';
        } else {
            alert('Error al guardar ❌');
        }
    })
    .catch(() => {
        alert('Error en la conexión ❌');
    });
}

document.getElementById('metodo').addEventListener('change', () => {
    toggleTarjeta();
    guardarDatosFormulario();
});

document.getElementById('checkout-form').addEventListener('input', guardarDatosFormulario);

document.getElementById('checkout-form').addEventListener('submit', function(e) {
    e.preventDefault();
    hacerPedido();
});

aplicarDatosPorDefecto();
renderCarrito();
</script>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
