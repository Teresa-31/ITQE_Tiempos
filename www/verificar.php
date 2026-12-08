<?php
require_once 'conexion.php';

if (!isset($pdo) && isset($db) && $db instanceof PDO) {
    $pdo = $db;
} elseif (!isset($pdo) && class_exists('Conexion')) {
    $conexionObj = new Conexion();
    $pdo = $conexionObj->conectar();
}

$token = trim($_GET['token'] ?? '');
$tipo_mensaje = 'mensaje-alerta';
$mensaje = 'El enlace de verificación no es válido.';

if ($token !== '') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, activo, token_expira
            FROM usuarios
            WHERE token_verificacion = ?
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $mensaje = 'Este enlace de verificación no existe o ya fue utilizado.';
        } elseif ((int)$usuario['activo'] === 1) {
            $tipo_mensaje = 'mensaje-exito';
            $mensaje = 'Tu cuenta ya estaba verificada. Ya puedes <a href="index.php">iniciar sesión</a>.';
        } elseif (!empty($usuario['token_expira']) && strtotime($usuario['token_expira']) < time()) {
            $mensaje = 'El enlace de verificación ha expirado. Regístrate nuevamente o solicita un enlace nuevo.';
        } else {
            $upd = $pdo->prepare("
                UPDATE usuarios
                SET activo = 1, token_verificacion = NULL, token_expira = NULL
                WHERE id = ?
            ");
            $upd->execute([(int)$usuario['id']]);

            $tipo_mensaje = 'mensaje-exito';
            $mensaje = '¡Correo confirmado con éxito! Tu cuenta ya está activa y puedes <a href="index.php">iniciar sesión</a>.';
        }
    } catch (PDOException $e) {
        $mensaje = 'Error al verificar la cuenta: ' . htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Cuenta - Museo Escape Room</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <?php include 'encabezado.php'; ?>

    <main class="main-container">
        <div class="form-container">
            <h2 class="card-title">Confirmación de Correo</h2>
            <div class="<?php echo $tipo_mensaje; ?>">
                <?php echo $mensaje; ?>
            </div>
            <div class="signup-link">
                <a href="index.php">Ir al Inicio / Login</a>
            </div>
        </div>
    </main>

    <footer class="footer">
        Museo ITQÉ Tiempos &copy; 2026
    </footer>
</body>
</html>