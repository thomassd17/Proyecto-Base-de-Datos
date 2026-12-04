<?php
$titulo = 'Clientes';
$activa = 'clientes';
require __DIR__ . '/inc/header.php';

$pdo = db();
$mensaje = null;
$error = null;

// Alta de un cliente nuevo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $telefono = trim((string)($_POST['telefono'] ?? ''));
    if (!csrf_valido()) {
        $error = 'La sesión expiró. Vuelve a enviar el formulario.';
    } elseif ($nombre === '' || mb_strlen($nombre) > 100) {
        $error = 'Escribe el nombre del cliente (máximo 100 caracteres).';
    } elseif (mb_strlen($telefono) > 20) {
        $error = 'El teléfono no puede pasar de 20 caracteres.';
    } else {
        try {
            $id = siguiente_codigo($pdo, 'CLIENTE', 'id_cliente', 'CLI', 2);
            $st = $pdo->prepare("INSERT INTO CLIENTE (id_cliente, nombre, telefono) VALUES (?, ?, ?)");
            $st->execute([$id, $nombre, $telefono === '' ? null : $telefono]);
            $mensaje = "Cliente $nombre registrado con el código $id.";
        } catch (PDOException $e) {
            $error = 'No se pudo registrar el cliente.';
        }
    }
}

$clientes = $pdo->query(
    "SELECT c.id_cliente, c.nombre, c.telefono,
            COUNT(v.id_venta) AS compras,
            COALESCE(SUM(v.monto_total), 0) AS total_gastado,
            MAX(v.fecha_hora) AS ultima
     FROM CLIENTE c
     LEFT JOIN VENTA v ON v.id_cliente = c.id_cliente
     GROUP BY c.id_cliente, c.nombre, c.telefono
     ORDER BY total_gastado DESC, c.nombre"
)->fetchAll();
?>
<h1>Clientes</h1>
<p class="sub">Historial de compras de cada cliente.</p>

<?php if ($mensaje): ?><div class="mensaje ok"><?= h($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="mensaje error"><?= h($error) ?></div><?php endif; ?>

<div class="tabla-scroll">
<table>
    <thead>
        <tr><th>Código</th><th>Nombre</th><th>Teléfono</th><th class="num">Compras</th><th class="num">Total gastado</th><th>Última compra</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($clientes as $c): ?>
        <tr>
            <td><?= h($c['id_cliente']) ?></td>
            <td><?= h($c['nombre']) ?></td>
            <td><?= h($c['telefono']) ?></td>
            <td class="num"><?= (int)$c['compras'] ?></td>
            <td class="num"><?= h(bs($c['total_gastado'])) ?></td>
            <td><?= $c['ultima'] ? h(substr($c['ultima'], 0, 16)) : '—' ?></td>
            <td><a href="cliente.php?id=<?= h(urlencode($c['id_cliente'])) ?>">Ver historial</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2>Registrar un cliente nuevo</h2>
<form method="post" class="tarjeta">
    <?= csrf_campo() ?>
    <div class="fila" style="margin-bottom:0;align-items:flex-end">
        <div class="campo"><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" maxlength="100" required></div>
        <div class="campo"><label for="telefono">Teléfono (opcional)</label><input type="text" id="telefono" name="telefono" maxlength="20"></div>
        <div><button type="submit">Registrar</button></div>
    </div>
</form>
<?php require __DIR__ . '/inc/footer.php'; ?>
