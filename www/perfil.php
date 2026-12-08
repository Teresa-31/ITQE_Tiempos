<?php
session_start();

// Validar que el usuario haya iniciado sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'conexion.php';

// Compatibilidad con la conexión PDO de tu proyecto
if (!isset($pdo) && class_exists('Conexion')) {
    $database = new Conexion();
    $pdo = $database->conectar();
}

$usuario_id = (int)$_SESSION['usuario_id'];
$mensaje = "";
$error = "";
$modo_edicion = isset($_GET['editar']) && $_GET['editar'] == '1';

// --- PROCESAR ACTUALIZACIÓN DEL PERFIL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    $nueva_password = $_POST['nueva_password'] ?? '';

    if (empty($nombre) || empty($correo)) {
        $error = "El nombre y el correo electrónico son obligatorios.";
        $modo_edicion = true;
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Por favor ingresa un correo electrónico válido.";
        $modo_edicion = true;
    } else {
        try {
            // Verificar que el correo no pertenezca a otro usuario
            $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo AND id != :id");
            $stmt_check->bindParam(':correo', $correo);
            $stmt_check->bindParam(':id', $usuario_id, PDO::PARAM_INT);
            $stmt_check->execute();

            if ($stmt_check->fetch()) {
                $error = "Ese correo electrónico ya está registrado por otro usuario.";
                $modo_edicion = true;
            } else {
                // Si escribió una nueva contraseña, actualizarla también
                if (!empty($nueva_password)) {
                    $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios 
                            SET nombre = :nombre, correo = :correo, telefono = :telefono, fecha_nacimiento = :fecha_nacimiento, password = :password 
                            WHERE id = :id";
                    $stmt_upd = $pdo->prepare($sql);
                    $stmt_upd->bindParam(':password', $password_hash);
                } else {
                    $sql = "UPDATE usuarios 
                            SET nombre = :nombre, correo = :correo, telefono = :telefono, fecha_nacimiento = :fecha_nacimiento 
                            WHERE id = :id";
                    $stmt_upd = $pdo->prepare($sql);
                }

                $stmt_upd->bindParam(':nombre', $nombre);
                $stmt_upd->bindParam(':correo', $correo);
                $stmt_upd->bindParam(':telefono', $telefono);
                $stmt_upd->bindParam(':fecha_nacimiento', $fecha_nacimiento);
                $stmt_upd->bindParam(':id', $usuario_id, PDO::PARAM_INT);

                if ($stmt_upd->execute()) {
                    // Actualizar sesión y regresar a la vista normal
                    $_SESSION['nombre'] = $nombre;
                    $_SESSION['correo'] = $correo;
                    $_SESSION['telefono'] = $telefono;
                    $_SESSION['fecha_nacimiento'] = $fecha_nacimiento;

                    $mensaje = "Tu perfil ha sido actualizado correctamente.";
                    $modo_edicion = false;
                } else {
                    $error = "No se pudieron guardar los cambios. Inténtalo de nuevo.";
                    $modo_edicion = true;
                }
            }
        } catch (PDOException $e) {
            $error = "Error al actualizar los datos en la base de datos.";
            $modo_edicion = true;
        }
    }
}

// --- CONSULTAR DATOS ACTUALES DEL USUARIO DESDE LA BD ---
try {
    $stmt_user = $pdo->prepare("SELECT nombre, correo, telefono, fecha_nacimiento, puntos, rol FROM usuarios WHERE id = :id");
    $stmt_user->bindParam(':id', $usuario_id, PDO::PARAM_INT);
    $stmt_user->execute();
    $usuario = $stmt_user->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $usuario = null;
}

$nombre_actual = $usuario['nombre'] ?? ($_SESSION['nombre'] ?? '');
$correo_actual = $usuario['correo'] ?? ($_SESSION['correo'] ?? '');
$telefono_actual = $usuario['telefono'] ?? ($_SESSION['telefono'] ?? '');
$fecha_actual = $usuario['fecha_nacimiento'] ?? ($_SESSION['fecha_nacimiento'] ?? '');
$puntos_actuales = $usuario['puntos'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ITQÉ TIEMPOS - Perfil</title>
  <link rel="stylesheet" href="estilos.css">
</head>
<body>
  
  <?php include 'encabezado.php'; ?>

  <main class="main-container">
    <div class="form-container" style="max-width: 520px;">
      <h2 class="card-title">Perfil de Jugador</h2>
      <p class="card-subtitle">
        Puntuación actual: <strong><?php echo intval($puntos_actuales); ?> XP</strong>
      </p>

      <?php if ($mensaje): ?>
        <div class="mensaje-exito"><?php echo htmlspecialchars($mensaje); ?></div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="mensaje-alerta"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if (!$modo_edicion): ?>
        <!-- VISTA DE SOLO LECTURA -->
        <div style="text-align: left; margin-top: 1.5rem; line-height: 1.8;">
          <p><strong>Nombre:</strong> <?php echo htmlspecialchars($nombre_actual); ?></p>
          <p><strong>Correo Electrónico:</strong> <?php echo htmlspecialchars($correo_actual); ?></p>
          <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($telefono_actual ?: 'No registrado'); ?></p>
          <p><strong>Fecha de Nacimiento:</strong> <?php echo htmlspecialchars($fecha_actual ?: 'No registrada'); ?></p>
        </div>

        <div style="margin-top: 1.8rem;">
          <a href="perfil.php?editar=1" style="display: block; width: 100%; padding: 12px; background: #1b396a; color: #fff; text-align: center; border-radius: 6px; text-decoration: none; font-weight: bold;">
            Editar Perfil
          </a>
        </div>

      <?php else: ?>
        <!-- FORMULARIO DE EDICIÓN (SOLO AL DAR CLIC EN EDITAR) -->
        <form method="POST" action="perfil.php?editar=1" style="text-align: left; margin-top: 1.2rem;">
          <div class="form-group">
            <label for="nombre">Nombre completo:</label>
            <input type="text" id="nombre" name="nombre" required value="<?php echo htmlspecialchars($nombre_actual); ?>">
          </div>

          <div class="form-group">
            <label for="correo">Correo Electrónico:</label>
            <input type="email" id="correo" name="correo" required value="<?php echo htmlspecialchars($correo_actual); ?>">
          </div>

          <div class="form-group">
            <label for="telefono">Teléfono:</label>
            <input type="tel" id="telefono" name="telefono" maxlength="15" value="<?php echo htmlspecialchars($telefono_actual); ?>">
          </div>

          <div class="form-group">
            <label for="fecha_nacimiento">Fecha de Nacimiento:</label>
            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="<?php echo htmlspecialchars($fecha_actual); ?>">
          </div>

          <div class="form-group">
            <label for="nueva_password">Nueva Contraseña (déjalo en blanco para mantener la actual):</label>
            <input type="password" id="nueva_password" name="nueva_password" minlength="6" placeholder="••••••••">
          </div>

          <button type="submit">Guardar Cambios</button>

          <div style="text-align: center; margin-top: 12px;">
            <a href="perfil.php" style="color: #1b396a; text-decoration: underline;">Cancelar</a>
          </div>
        </form>
      <?php endif; ?>

      <div style="margin-top: 1.8rem; text-align: center;">
        <a href="logout.php" style="color: #ff4d4d; text-decoration: underline;">Cerrar sesión</a>
      </div>
    </div>
  </main>

  <footer class="footer">
    <p>&copy; ITQÉ Tiempos.</p>
  </footer>

</body>
</html>