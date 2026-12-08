<?php
session_start();
require_once 'conexion.php';

// Compatibilidad con la conexión PDO de tu proyecto
if (!isset($pdo) && class_exists('Conexion')) {
    $database = new Conexion();
    $pdo = $database->conectar();
}

$mensaje = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $nueva_password = $_POST['nueva_password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';

    if (empty($correo) || empty($fecha_nacimiento) || empty($telefono) || empty($nueva_password)) {
        $error = "Todos los campos son obligatorios para verificar tu identidad.";
    } elseif ($nueva_password !== $confirmar_password) {
        $error = "Las contraseñas nuevas no coinciden.";
    } elseif (strlen($nueva_password) < 6) {
        $error = "La nueva contraseña debe tener al menos 6 caracteres.";
    } else {
        try {
            // Verificar que coincidan correo, fecha de nacimiento y teléfono
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo AND fecha_nacimiento = :fecha AND telefono = :telefono");
            $stmt->bindParam(':correo', $correo);
            $stmt->bindParam(':fecha', $fecha_nacimiento);
            $stmt->bindParam(':telefono', $telefono);
            $stmt->execute();
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);

                $stmt_upd = $pdo->prepare("UPDATE usuarios SET password = :password WHERE id = :id");
                $stmt_upd->bindParam(':password', $password_hash);
                $stmt_upd->bindParam(':id', $usuario['id'], PDO::PARAM_INT);

                if ($stmt_upd->execute()) {
                    $mensaje = "Contraseña restablecida correctamente. Ya puedes iniciar sesión con tu nueva clave.";
                } else {
                    $error = "Ocurrió un error al actualizar la contraseña.";
                }
            } else {
                $error = "Los datos ingresados no coinciden con ninguna cuenta registrada.";
            }
        } catch (PDOException $e) {
            $error = "Error de conexión con la base de datos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ITQÉ TIEMPOS - Recuperar Contraseña</title>
  <link rel="stylesheet" href="estilos.css">
</head>
<body>

  <?php include 'encabezado.php'; ?>

  <main class="main-container">
    <div class="form-container" style="max-width: 480px;">
      <h2 class="card-title">Restablecer Contraseña</h2>
      <p class="card-subtitle">Confirma los datos de tu cuenta para asignar una nueva contraseña.</p>

      <?php if ($mensaje): ?>
        <div class="mensaje-exito"><?php echo htmlspecialchars($mensaje); ?></div>
        <div style="text-align: center; margin-top: 15px;">
          <a href="index.php" style="display: inline-block; padding: 10px 20px; background: #1b396a; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold;">
            Ir a Iniciar Sesión
          </a>
        </div>
      <?php else: ?>

        <?php if ($error): ?>
          <div class="mensaje-alerta"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="recuperar_password.php" style="text-align: left; margin-top: 1.2rem;">
          <div class="form-group">
            <label for="correo">CORREO INSTITUCIONAL O PERSONAL</label>
            <input type="email" id="correo" name="correo" required placeholder="ejemplo@queretaro.tecnm.mx" value="<?php echo htmlspecialchars($_POST['correo'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label for="fecha_nacimiento">FECHA DE NACIMIENTO REGISTRADA</label>
            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" required value="<?php echo htmlspecialchars($_POST['fecha_nacimiento'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label for="telefono">TELÉFONO REGISTRADO</label>
            <input type="tel" id="telefono" name="telefono" required maxlength="15" placeholder="Ej. 4421234567" value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label for="nueva_password">NUEVA CONTRASEÑA</label>
            <input type="password" id="nueva_password" name="nueva_password" required minlength="6" placeholder="Mínimo 6 caracteres">
          </div>

          <div class="form-group">
            <label for="confirmar_password">CONFIRMAR NUEVA CONTRASEÑA</label>
            <input type="password" id="confirmar_password" name="confirmar_password" required minlength="6" placeholder="Repite tu nueva contraseña">
          </div>

          <button type="submit">Cambiar Contraseña</button>
        </form>

        <div style="text-align: center; margin-top: 15px;">
          <a href="index.php" style="color: #1b396a; text-decoration: underline; font-size: 0.9rem;">
            &larr; Volver a Iniciar Sesión
          </a>
        </div>

      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">
    <p>&copy; ITQÉ Tiempos - Instituto Tecnológico de Querétaro</p>
  </footer>

</body>
</html>