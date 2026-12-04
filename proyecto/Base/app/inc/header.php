<?php
// Cabecera común. Cada página define $titulo y $activa antes de incluirla.
require_once __DIR__ . '/funciones.php';
$titulo = $titulo ?? 'Tienda Natalia';
$activa = $activa ?? '';
$menu = [
    'inicio'     => ['index.php',      'Inicio'],
    'venta'      => ['venta.php',      'Registrar venta'],
    'inventario' => ['inventario.php', 'Inventario'],
    'cierre'     => ['cierre.php',     'Cierre del día'],
    'clientes'   => ['clientes.php',   'Clientes'],
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titulo) ?> · Tienda Natalia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="barra">
    <div class="contenedor barra-fila">
        <a class="marca" href="index.php">Tienda <span>Natalia</span></a>
        <nav>
            <?php foreach ($menu as $clave => $item): ?>
                <a href="<?= h($item[0]) ?>"<?= $clave === $activa ? ' class="activo"' : '' ?>><?= h($item[1]) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main class="contenedor">
