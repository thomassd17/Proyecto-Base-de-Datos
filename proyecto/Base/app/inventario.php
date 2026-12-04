<?php
$titulo = 'Inventario';
$activa = 'inventario';
require __DIR__ . '/inc/header.php';

$pdo = db();

// Regla de negocio:
//   estante + almacén <= mínimo  -> COMPRAR al por mayor
//   estante <= mínimo            -> TRANSFERIR del almacén al estante
$productos = $pdo->query(
    "SELECT p.id_producto, p.nombre, p.marca, p.categoria, p.precio_venta,
            p.stock_estante, p.stock_almacen, p.stock_min, a.nombre_almacen,
            CASE
                WHEN p.stock_estante + p.stock_almacen <= p.stock_min THEN 'comprar'
                WHEN p.stock_estante <= p.stock_min THEN 'transferir'
                ELSE 'ok'
            END AS estado
     FROM PRODUCTO p
     JOIN ALMACEN a ON a.id_almacen = p.id_almacen
     ORDER BY FIELD(
                CASE
                    WHEN p.stock_estante + p.stock_almacen <= p.stock_min THEN 'comprar'
                    WHEN p.stock_estante <= p.stock_min THEN 'transferir'
                    ELSE 'ok'
                END, 'comprar', 'transferir', 'ok'),
              p.nombre"
)->fetchAll();

$comprar = array_filter($productos, function ($p) { return $p['estado'] === 'comprar'; });
$transferir = array_filter($productos, function ($p) { return $p['estado'] === 'transferir'; });
$etiquetas = [
    'ok'         => ['estado-ok', 'Stock suficiente'],
    'transferir' => ['estado-transferir', 'Transferir del almacén'],
    'comprar'    => ['estado-comprar', 'Comprar al mayor'],
];
?>
<h1>Inventario</h1>
<p class="sub">Unidades en el estante y en el almacén, con avisos cuando queda poco stock.</p>

<?php if ($comprar): ?>
    <div class="mensaje error">
        <strong>Lista de compras (al por mayor):</strong>
        <ul>
            <?php foreach ($comprar as $p): ?>
                <li><?= h($p['nombre']) ?> (<?= h($p['marca']) ?>): quedan <?= (int)$p['stock_estante'] ?> en estante y <?= (int)$p['stock_almacen'] ?> en almacén; el mínimo es <?= (int)$p['stock_min'] ?>.</li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?php if ($transferir): ?>
    <div class="mensaje info">
        <strong>Reponer el estante desde el almacén:</strong>
        <ul>
            <?php foreach ($transferir as $p): ?>
                <li><?= h($p['nombre']) ?>: <?= (int)$p['stock_estante'] ?> en estante (mínimo <?= (int)$p['stock_min'] ?>); hay <?= (int)$p['stock_almacen'] ?> en almacén.</li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="tabla-scroll">
<table>
    <thead>
        <tr>
            <th>Código</th><th>Producto</th><th>Marca</th><th>Categoría</th>
            <th class="num">Precio venta</th><th class="num">Estante</th><th class="num">Almacén</th>
            <th class="num">Mínimo</th><th>Estado</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$productos): ?>
        <tr><td colspan="9" class="vacio">No hay productos registrados.</td></tr>
    <?php endif; ?>
    <?php foreach ($productos as $p): ?>
        <tr>
            <td><?= h($p['id_producto']) ?></td>
            <td><?= h($p['nombre']) ?></td>
            <td><?= h($p['marca']) ?></td>
            <td><?= h($p['categoria']) ?></td>
            <td class="num"><?= h(bs($p['precio_venta'])) ?></td>
            <td class="num"><?= (int)$p['stock_estante'] ?></td>
            <td class="num"><?= (int)$p['stock_almacen'] ?></td>
            <td class="num"><?= (int)$p['stock_min'] ?></td>
            <td><span class="etiqueta-estado <?= h($etiquetas[$p['estado']][0]) ?>"><?= h($etiquetas[$p['estado']][1]) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
