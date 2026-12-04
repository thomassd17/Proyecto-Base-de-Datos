<?php
$titulo = 'Inicio';
$activa = 'inicio';
require __DIR__ . '/inc/header.php';

$pdo = db();
$resumen = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM PRODUCTO) AS productos,
        (SELECT COUNT(*) FROM PRODUCTO WHERE stock_estante <= stock_min) AS en_alerta,
        (SELECT COUNT(*) FROM VENTA) AS ventas,
        (SELECT COALESCE(SUM(monto_total), 0) FROM VENTA) AS total_vendido"
)->fetch();
?>
<h1>Tienda Natalia</h1>
<p class="sub">Control de inventario y ventas al contado (efectivo y QR).</p>

<div class="rejilla">
    <div class="dato"><div class="valor"><?= (int)$resumen['productos'] ?></div><div class="etiqueta">Productos registrados</div></div>
    <div class="dato"><div class="valor"><?= (int)$resumen['en_alerta'] ?></div><div class="etiqueta">Productos con stock bajo</div></div>
    <div class="dato"><div class="valor"><?= (int)$resumen['ventas'] ?></div><div class="etiqueta">Ventas registradas</div></div>
    <div class="dato"><div class="valor"><?= h(bs($resumen['total_vendido'])) ?></div><div class="etiqueta">Total vendido</div></div>
</div>

<h2>¿Qué quieres hacer?</h2>
<div class="rejilla">
    <a class="acceso" href="venta.php"><strong>Registrar una venta</strong><span>Elegir cliente, método de pago y productos.</span></a>
    <a class="acceso" href="inventario.php"><strong>Ver el inventario</strong><span>Stock en estante y almacén, con avisos de reabastecimiento.</span></a>
    <a class="acceso" href="cierre.php"><strong>Cierre del día</strong><span>Total vendido, efectivo, QR y productos con más salida.</span></a>
    <a class="acceso" href="clientes.php"><strong>Clientes</strong><span>Historial de compras de cada cliente.</span></a>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
