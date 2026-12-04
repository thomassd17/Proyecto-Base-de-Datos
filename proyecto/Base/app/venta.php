<?php
// Registrar una venta. El POST se procesa ANTES de imprimir HTML para poder redirigir.
require_once __DIR__ . '/inc/funciones.php';

$pdo = db();
$errores = [];

// Datos para el formulario
$clientes  = $pdo->query("SELECT id_cliente, nombre FROM CLIENTE ORDER BY (id_cliente = 'CLI00') DESC, nombre")->fetchAll();
$metodos   = $pdo->query("SELECT id_metodo, descripcion FROM METODO_DE_PAGO ORDER BY descripcion")->fetchAll();
$productos = $pdo->query(
    "SELECT id_producto, nombre, marca, precio_venta, stock_estante FROM PRODUCTO ORDER BY nombre"
)->fetchAll();

$mapaProductos = [];
foreach ($productos as $p) { $mapaProductos[$p['id_producto']] = $p; }
$idsClientes = array_column($clientes, 'id_cliente');
$idsMetodos  = array_column($metodos, 'id_metodo');

// Valores iniciales del formulario
$idCliente = in_array('CLI00', $idsClientes, true) ? 'CLI00' : ($idsClientes[0] ?? '');
$idMetodo  = $idsMetodos[0] ?? '';
$cantidades = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCliente = (string)($_POST['id_cliente'] ?? '');
    $idMetodo  = (string)($_POST['id_metodo'] ?? '');
    $cantidades = (isset($_POST['cant']) && is_array($_POST['cant'])) ? $_POST['cant'] : [];

    if (!csrf_valido()) {
        $errores[] = 'La sesión expiró. Vuelve a enviar el formulario.';
    }
    if (!in_array($idCliente, $idsClientes, true)) { $errores[] = 'Elige un cliente de la lista.'; }
    if (!in_array($idMetodo, $idsMetodos, true))   { $errores[] = 'Elige un método de pago de la lista.'; }

    // Validar las cantidades escritas
    $items = [];
    foreach ($cantidades as $idp => $q) {
        $idp = (string)$idp;
        if (!isset($mapaProductos[$idp])) { continue; }
        $q = is_scalar($q) ? trim((string)$q) : '';
        if ($q === '' || $q === '0') { continue; }
        $nombre = $mapaProductos[$idp]['nombre'];
        if (!ctype_digit($q) || strlen($q) > 6) {
            $errores[] = 'La cantidad de «' . $nombre . '» debe ser un número entero positivo.';
        } elseif ((int)$q > (int)$mapaProductos[$idp]['stock_estante']) {
            $errores[] = 'De «' . $nombre . '» solo hay ' . (int)$mapaProductos[$idp]['stock_estante'] . ' unidades en el estante.';
        } else {
            $items[$idp] = (int)$q;
        }
    }
    if (!$items && !$errores) {
        $errores[] = 'Escribe la cantidad de al menos un producto.';
    }

    // Registrar la venta: TODO o NADA (transacción)
    if (!$errores) {
        try {
            $pdo->beginTransaction();

            $idVenta = siguiente_codigo($pdo, 'VENTA', 'id_venta', 'V', 3);
            $pdo->prepare("INSERT INTO VENTA (id_venta, id_cliente, id_metodo) VALUES (?, ?, ?)")
                ->execute([$idVenta, $idCliente, $idMetodo]);

            $stPrecio  = $pdo->prepare("SELECT precio_venta FROM PRODUCTO WHERE id_producto = ?");
            $stDetalle = $pdo->prepare(
                "INSERT INTO DETALLE_VENTA (id_detalle, id_venta, id_producto, cantidad, precio_unitario)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($items as $idp => $cant) {
                $stPrecio->execute([$idp]);
                $precio = $stPrecio->fetchColumn();            // precio "congelado" de la venta
                $idDetalle = siguiente_codigo($pdo, 'DETALLE_VENTA', 'id_detalle', 'D', 2);
                $stDetalle->execute([$idDetalle, $idVenta, $idp, $cant, $precio]);
            }

            $pdo->commit();
            header('Location: venta.php?ok=' . urlencode($idVenta));
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if (stripos($e->getMessage(), 'Stock insuficiente') !== false) {
                $errores[] = 'El stock cambió mientras registrabas la venta y ya no alcanza. No se guardó nada; revisa el inventario.';
            } else {
                $errores[] = 'No se pudo registrar la venta. No se guardó nada; inténtalo de nuevo.';
            }
        }
    }
}

// Resumen de una venta recién registrada (redirección con ?ok=V006)
$recibo = null;
if (isset($_GET['ok']) && preg_match('/^V\d{1,8}$/', (string)$_GET['ok'])) {
    $st = $pdo->prepare(
        "SELECT v.id_venta, v.fecha_hora, v.monto_total, c.nombre AS cliente, m.descripcion AS metodo
         FROM VENTA v
         JOIN CLIENTE c        ON c.id_cliente = v.id_cliente
         JOIN METODO_DE_PAGO m ON m.id_metodo = v.id_metodo
         WHERE v.id_venta = ?"
    );
    $st->execute([$_GET['ok']]);
    $recibo = $st->fetch() ?: null;
    if ($recibo) {
        $st = $pdo->prepare(
            "SELECT p.nombre, d.cantidad, d.precio_unitario, d.subtotal
             FROM DETALLE_VENTA d JOIN PRODUCTO p ON p.id_producto = d.id_producto
             WHERE d.id_venta = ? ORDER BY p.nombre"
        );
        $st->execute([$recibo['id_venta']]);
        $recibo['lineas'] = $st->fetchAll();
    }
}

$titulo = 'Registrar venta';
$activa = 'venta';
require __DIR__ . '/inc/header.php';
?>
<h1>Registrar una venta</h1>
<p class="sub">Venta al contado. Al guardar se descuenta el stock del estante y se calcula el total.</p>

<?php if ($recibo): ?>
    <div class="mensaje ok">
        <strong>Venta <?= h($recibo['id_venta']) ?> registrada.</strong>
        Cliente: <?= h($recibo['cliente']) ?> · <?= h($recibo['metodo']) ?> · Total: <strong><?= h(bs($recibo['monto_total'])) ?></strong>
        <ul>
            <?php foreach ($recibo['lineas'] as $l): ?>
                <li><?= (int)$l['cantidad'] ?> × <?= h($l['nombre']) ?> a <?= h(bs($l['precio_unitario'])) ?> = <?= h(bs($l['subtotal'])) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($errores): ?>
    <div class="mensaje error">
        <strong>No se registró la venta:</strong>
        <ul><?php foreach ($errores as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="venta.php">
    <?= csrf_campo() ?>
    <div class="fila">
        <div class="campo">
            <label for="id_cliente">Cliente</label>
            <select id="id_cliente" name="id_cliente" required>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= h($c['id_cliente']) ?>"<?= $c['id_cliente'] === $idCliente ? ' selected' : '' ?>><?= h($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="id_metodo">Método de pago</label>
            <select id="id_metodo" name="id_metodo" required>
                <?php foreach ($metodos as $m): ?>
                    <option value="<?= h($m['id_metodo']) ?>"<?= $m['id_metodo'] === $idMetodo ? ' selected' : '' ?>><?= h($m['descripcion']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="tabla-scroll">
    <table>
        <thead>
            <tr><th>Producto</th><th>Marca</th><th class="num">Precio</th><th class="num">En estante</th><th class="num">Cantidad</th></tr>
        </thead>
        <tbody>
        <?php foreach ($productos as $p): ?>
            <?php $idp = $p['id_producto']; $sinStock = (int)$p['stock_estante'] <= 0; ?>
            <tr>
                <td><?= h($p['nombre']) ?></td>
                <td><?= h($p['marca']) ?></td>
                <td class="num"><?= h(bs($p['precio_venta'])) ?></td>
                <td class="num"><?= (int)$p['stock_estante'] ?></td>
                <td class="num">
                    <input class="cant" type="number" min="0" max="<?= (int)$p['stock_estante'] ?>" step="1"
                           name="cant[<?= h($idp) ?>]" data-precio="<?= h($p['precio_venta']) ?>"
                           value="<?= h(isset($cantidades[$idp]) && is_scalar($cantidades[$idp]) ? $cantidades[$idp] : '') ?>"
                           placeholder="0" <?= $sinStock ? 'disabled title="Sin stock en el estante"' : '' ?>>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <p style="margin:16px 0"><strong>Total estimado: <span id="total">0.00 Bs</span></strong></p>
    <button type="submit">Registrar venta</button>
</form>

<script>
// Calcula el total estimado mientras escribes (el total oficial lo calcula la base de datos).
(function () {
    var campos = document.querySelectorAll('input.cant');
    var total = document.getElementById('total');
    function recalcular() {
        var suma = 0;
        campos.forEach(function (c) {
            var q = parseInt(c.value, 10);
            if (q > 0) { suma += q * parseFloat(c.dataset.precio); }
        });
        total.textContent = suma.toFixed(2) + ' Bs';
    }
    campos.forEach(function (c) { c.addEventListener('input', recalcular); });
    recalcular();
})();
</script>
<?php require __DIR__ . '/inc/footer.php'; ?>
