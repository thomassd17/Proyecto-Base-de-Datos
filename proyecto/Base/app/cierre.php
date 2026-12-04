<?php
$titulo = 'Cierre del día';
$activa = 'cierre';
require __DIR__ . '/inc/header.php';

$pdo = db();

// Fecha elegida (AAAA-MM-DD). Si no hay o es inválida, se usa la última fecha con ventas.
$fecha = null;
if (isset($_GET['fecha'])) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$_GET['fecha']);
    if ($d && $d->format('Y-m-d') === $_GET['fecha']) {
        $fecha = $_GET['fecha'];
    }
}
if ($fecha === null) {
    $ultima = $pdo->query("SELECT DATE(MAX(fecha_hora)) FROM VENTA")->fetchColumn();
    $fecha = $ultima ?: date('Y-m-d');
}
$desde = $fecha . ' 00:00:00';
$hasta = (new DateTime($fecha))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

// Totales por método de pago
$st = $pdo->prepare(
    "SELECT m.descripcion AS metodo, COUNT(*) AS ventas, SUM(v.monto_total) AS total
     FROM VENTA v
     JOIN METODO_DE_PAGO m ON m.id_metodo = v.id_metodo
     WHERE v.fecha_hora >= ? AND v.fecha_hora < ?
     GROUP BY m.descripcion
     ORDER BY total DESC"
);
$st->execute([$desde, $hasta]);
$porMetodo = $st->fetchAll();

$totalGeneral = 0.0;
$nroVentas = 0;
$efectivo = 0.0;
$qr = 0.0;
foreach ($porMetodo as $m) {
    $totalGeneral += (float)$m['total'];
    $nroVentas += (int)$m['ventas'];
    if ($m['metodo'] === 'Efectivo') { $efectivo = (float)$m['total']; }
    if ($m['metodo'] === 'QR') { $qr = (float)$m['total']; }
}

// Productos con más salida ese día
$st = $pdo->prepare(
    "SELECT p.nombre, p.marca, SUM(d.cantidad) AS unidades, SUM(d.subtotal) AS ingresos
     FROM DETALLE_VENTA d
     JOIN VENTA v    ON v.id_venta = d.id_venta
     JOIN PRODUCTO p ON p.id_producto = d.id_producto
     WHERE v.fecha_hora >= ? AND v.fecha_hora < ?
     GROUP BY p.id_producto, p.nombre, p.marca
     ORDER BY unidades DESC, ingresos DESC
     LIMIT 5"
);
$st->execute([$desde, $hasta]);
$topProductos = $st->fetchAll();

// Ventas del día
$st = $pdo->prepare(
    "SELECT v.id_venta, v.fecha_hora, c.nombre AS cliente, m.descripcion AS metodo, v.monto_total
     FROM VENTA v
     JOIN CLIENTE c        ON c.id_cliente = v.id_cliente
     JOIN METODO_DE_PAGO m ON m.id_metodo = v.id_metodo
     WHERE v.fecha_hora >= ? AND v.fecha_hora < ?
     ORDER BY v.fecha_hora"
);
$st->execute([$desde, $hasta]);
$ventas = $st->fetchAll();
?>
<h1>Cierre del día</h1>
<p class="sub">Resumen de ventas de una fecha.</p>

<form method="get" class="tarjeta" style="margin-bottom:20px">
    <div class="fila" style="margin-bottom:0;align-items:flex-end">
        <div class="campo" style="max-width:240px">
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= h($fecha) ?>">
        </div>
        <div><button type="submit">Ver cierre</button></div>
    </div>
</form>

<?php if ($nroVentas === 0): ?>
    <div class="mensaje info">No hay ventas registradas el <?= h($fecha) ?>.</div>
<?php else: ?>
    <div class="rejilla">
        <div class="dato"><div class="valor"><?= h(bs($totalGeneral)) ?></div><div class="etiqueta">Total vendido (<?= $nroVentas ?> <?= $nroVentas === 1 ? 'venta' : 'ventas' ?>)</div></div>
        <div class="dato"><div class="valor"><?= h(bs($efectivo)) ?></div><div class="etiqueta">Cobrado en efectivo</div></div>
        <div class="dato"><div class="valor"><?= h(bs($qr)) ?></div><div class="etiqueta">Cobrado por QR</div></div>
    </div>

    <h2>Productos con más salida</h2>
    <div class="tabla-scroll">
    <table>
        <thead><tr><th>Producto</th><th>Marca</th><th class="num">Unidades</th><th class="num">Ingresos</th></tr></thead>
        <tbody>
        <?php foreach ($topProductos as $p): ?>
            <tr>
                <td><?= h($p['nombre']) ?></td>
                <td><?= h($p['marca']) ?></td>
                <td class="num"><?= (int)$p['unidades'] ?></td>
                <td class="num"><?= h(bs($p['ingresos'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <h2>Ventas del día</h2>
    <div class="tabla-scroll">
    <table>
        <thead><tr><th>Venta</th><th>Hora</th><th>Cliente</th><th>Método</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($ventas as $v): ?>
            <tr>
                <td><?= h($v['id_venta']) ?></td>
                <td><?= h(substr($v['fecha_hora'], 11, 5)) ?></td>
                <td><?= h($v['cliente']) ?></td>
                <td><?= h($v['metodo']) ?></td>
                <td class="num"><?= h(bs($v['monto_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
