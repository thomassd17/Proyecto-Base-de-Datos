<?php
// Funciones comunes: conexión, escape de texto, formato de dinero y token CSRF.

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Conexión PDO única. Todas las consultas usan parámetros (sin SQL injection). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<!doctype html><meta charset="utf-8"><title>Sin conexión</title>';
            echo '<body style="font-family:sans-serif;max-width:640px;margin:3rem auto;padding:0 1rem">';
            echo '<h1>No se pudo conectar a la base de datos</h1>';
            echo '<p>Revisa que <strong>MySQL esté en verde</strong> en el panel de XAMPP, que hayas importado ';
            echo '<code>mysql/crear_todo.sql</code> y que los datos de <code>config.php</code> sean correctos.</p>';
            echo '<p style="color:#666">Detalle técnico: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
            exit;
        }
    }
    return $pdo;
}

/** Escapa texto antes de mostrarlo en HTML (evita XSS). */
function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/** 12.5 -> "12.50 Bs" */
function bs($valor): string
{
    return number_format((float)$valor, 2, '.', ',') . ' Bs';
}

/** Token anti-CSRF para los formularios POST. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

/** Siguiente código con prefijo: ('VENTA','id_venta','V',3) -> V006 */
function siguiente_codigo(PDO $pdo, string $tabla, string $columna, string $prefijo, int $ancho): string
{
    // $tabla y $columna son constantes escritas en este código, nunca datos del usuario
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING($columna, " . (strlen($prefijo) + 1) . ") AS UNSIGNED)), 0) + 1 FROM $tabla";
    $n = (int)$pdo->query($sql)->fetchColumn();
    return $prefijo . str_pad((string)$n, $ancho, '0', STR_PAD_LEFT);
}
