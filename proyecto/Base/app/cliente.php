<?php
$titulo = 'Historial del cliente';
$activa = 'clientes';
require __DIR__ . '/inc/header.php';

$pdo = db();

$st = $pdo->prepare("SELECT id_cliente, nombre, telefono FROM CLIENTE WHERE id_cliente = ?");
$st->execute([(string)($_GET['id'] ?? '')]);
$cliente = $st->fetch();

if (!$cliente) {
    http_response_code(404);
    echo '<h1>Cliente no encontrado</h1><p><a href="clientes.php">Volver a clientes</a></p>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

// Todas las líneas de todas las compras del cliente
$st = $pdo->prepare(
    "SELECT v.id_venta, v.fecha_hora, v.monto_total, m.descripcion AS metodo,
            p.nombre AS producto, d.cantidad, d.precio_unitario, d.subtotal
     FROM VENTA v
     JOIN METODO_DE_PAGO m   ON m.id_metodo = v.id_metodo
     JOIN DETALLE_VENTA d    ON d.id_venta = v.id_venta
     JOIN PRODUCTO p         ON p.id_producto = d.id_producto
     WHERE v.id_cliente = ?
     ORDER BY v.fecha_hora DESC, v.id_venta DESC, p.nombre"
);
$st->execute([$cliente['id_cliente']]);

$compras = [];
foreach ($st->fetchAll() as $fila) {
    $id = $fila['id_venta'];
    if (!isset($compras[$id])) {
        $compras[$id] = [
            'fecha' => $fila['fecha_hora'], 'metodo' => $fila['metodo'],
            'total' => $fila['monto_total'], 'lineas' => [],
        ];
    }
    $compras[$id]['lineas'][] = $fila;
}
$gastado = 0.0;
foreach ($compras as $c) { $gastado += (float)$c['total']; }
?>
<p><a href="clientes.php">← Volver a clientes</a></p>
<h1><?= h($cliente['nombre']) ?></h1>
<p class="sub">Código <?= h($cliente['id_cliente']) ?><?= $cliente['telefono'] ? ' · Tel. ' . h($cliente['telefono']) : '' ?></p>

<div class="rejilla" style="margin-bottom:20px">
    <div class="dato"><div class="valor"><?= count($compras) ?></div><div class="etiqueta">Compras</div></div>
    <div class="dato"><div class="valor"><?= h(bs($gastado)) ?></div><div class="etiqueta">Total gastado</div></div>
</div>

<?php if (!$compras): ?>
    <div class="mensaje info">Este cliente todavía no tiene compras.</div>
<?php endif; ?>

<?php foreach ($compras as $id => $c): ?>
    <h2><?= h($id) ?> · <?= h(substr($c['fecha'], 0, 16)) ?> · <?= h($c['metodo']) ?> · <?= h(bs($c['total'])) ?></h2>
    <div class="tabla-scroll">
    <table>
        <thead><tr><th>Producto</th><th class="num">Cantidad</th><th class="num">Precio unitario</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($c['lineas'] as $l): ?>
            <tr>
                <td><?= h($l['producto']) ?></td>
                <td class="num"><?= (int)$l['cantidad'] ?></td>
                <td class="num"><?= h(bs($l['precio_unitario'])) ?></td>
                <td class="num"><?= h(bs($l['subtotal'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
