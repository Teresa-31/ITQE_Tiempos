<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'conexion.php';
require_once 'PHPMailer/Exception.php';
require_once 'PHPMailer/PHPMailer.php';
require_once 'PHPMailer/SMTP.php';

if (!isset($pdo) && isset($db) && $db instanceof PDO) {
    $pdo = $db;
} elseif (!isset($pdo) && class_exists('Conexion')) {
    $conexionObj = new Conexion();
    $pdo = $conexionObj->conectar();
}

$mensaje = '';
$tipo_mensaje = '';

// Se define la fecha límite de 18 años
$fecha_maxima = date('Y-m-d', strtotime('-18 years'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $clave = trim($_POST['clave'] ?? '');
    $confirmar_clave = trim($_POST['confirmar_clave'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    $terminos = $_POST['terminos'] ?? null;

    // Validación en el servidor (PHP)
    if (empty($nombre) || empty($correo) || empty($clave) || empty($confirmar_clave) || empty($telefono) || empty($fecha_nacimiento) || !$terminos) {
        $mensaje = 'Por favor, completa todos los campos requeridos y acepta los términos.';
        $tipo_mensaje = 'mensaje-alerta';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Ingresa un correo electrónico válido.';
        $tipo_mensaje = 'mensaje-alerta';
    } elseif ($clave !== $confirmar_clave) {
        $mensaje = 'Las contraseñas no coinciden.';
        $tipo_mensaje = 'mensaje-alerta';
    } elseif ($fecha_nacimiento > $fecha_maxima) {
        $mensaje = 'Debes ser mayor de 18 años para poder registrarte.';
        $tipo_mensaje = 'mensaje-alerta';
    } else {
        $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+24 hours'));

        try {
            $stmt = $pdo->prepare("
                INSERT INTO usuarios
                    (nombre, correo, password_hash, telefono, fecha_nacimiento, activo, token_verificacion, token_expira)
                VALUES
                    (?, ?, ?, ?, ?, 0, ?, ?)
            ");
            $stmt->execute([$nombre, $correo, $clave_hash, $telefono, $fecha_nacimiento, $token, $expira]);

            // Construir enlace dinámicamente (o usar APP_URL si está definida en Railway)
            $appUrlEnv = getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '');
            if (!empty($appUrlEnv)) {
                $baseUrl = rtrim($appUrlEnv, '/');
            } else {
                $scheme = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
                    ? $_SERVER['HTTP_X_FORWARDED_PROTO']
                    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
                $host = $_SERVER['HTTP_HOST'] ?? 'itqetiempos-production.up.railway.app';
                $baseUrl = $scheme . '://' . $host;
            }
            $enlace_verificacion = $baseUrl . "/verificar.php?token=" . urlencode($token);

            // Prueba con puerto 465 y SSL; si defines SMTP_PORT en Railway, cámbiala o quítala para forzar 465
            $smtpHost     = getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
            $smtpPort     = (int)(getenv('SMTP_PORT') ?: ($_ENV['SMTP_PORT'] ?? 465));
            $smtpUser     = getenv('SMTP_USER') ?: ($_ENV['SMTP_USER'] ?? 'teresanxz@gmail.com');
            $smtpPass     = getenv('SMTP_PASS') ?: ($_ENV['SMTP_PASS'] ?? 'mofy xgjv pcpg jyow');
            $smtpFromName = getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? 'ITQE Tiempos');

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = ($smtpPort === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $smtpPort;
            $mail->Timeout    = 8;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($smtpUser, $smtpFromName);
            $mail->addAddress($correo, $nombre);

            $mail->isHTML(true);
            $mail->Subject = 'Confirma tu cuenta - Museo ITQÉ Tiempos';
            $mail->Body    = "
                <h2>¡Bienvenido a ITQÉ Tiempos!</h2>
                <p>Hola <strong>" . htmlspecialchars($nombre) . "</strong>, se ha registrado una cuenta con este correo.</p>
                <p>Haz clic en el siguiente enlace para activar tu cuenta:</p>
                <p><a href='" . htmlspecialchars($enlace_verificacion) . "'>Confirmar mi correo electrónico</a></p>
                <p>Este enlace vence en 24 horas. Si tú no realizaste este registro, ignora este mensaje.</p>
            ";
            $mail->AltBody = "Hola " . $nombre . ", confirma tu cuenta visitando este enlace: " . $enlace_verificacion;

            $mail->send();

            $mensaje = '¡Registro exitoso! Te enviamos un mensaje de confirmación a <strong>' . htmlspecialchars($correo) . '</strong>. Revisa tu bandeja de entrada o spam.';
            $tipo_mensaje = 'mensaje-exito';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $mensaje = 'El correo ya está registrado.';
            } else {
                $mensaje = 'Error al registrar: ' . htmlspecialchars($e->getMessage());
            }
            $tipo_mensaje = 'mensaje-alerta';
        } catch (Exception $e) {
            error_log("Error PHPMailer registro: " . $mail->ErrorInfo);
            $mensaje = 'Tu cuenta se creó, pero no pudimos enviar el correo de confirmación: ' . htmlspecialchars($mail->ErrorInfo);
            $tipo_mensaje = 'mensaje-alerta';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Museo Escape Room</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        /* Estilos dinámicos para campos válidos e inválidos */
        .form-container input.campo-valido {
            border: 2px solid #28a745 !important;
            background-color: rgba(212, 237, 218, 0.6) !important;
            color: #155724;
        }

        .form-container input.campo-invalido {
            border: 2px solid #dc3545 !important;
            background-color: rgba(248, 215, 218, 0.6) !important;
            color: #721c24;
        }
    </style>
</head>
<body>

    <?php include 'encabezado.php'; ?>

    <div class="form-container">
        <h2>Crear Cuenta</h2>

        <?php if (!empty($mensaje)): ?>
            <div class="<?php echo $tipo_mensaje; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <!-- 'novalidate' desactiva las alertas flotantes del navegador para usar la validación personalizada -->
        <form method="POST" action="registro.php" novalidate>
            <div class="form-group">
                <label for="nombre">Nombre Completo *</label>
                <input type="text" id="nombre" name="nombre" required placeholder="Tu nombre completo" value="<?php echo htmlspecialchars($nombre ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="correo">Correo Electrónico *</label>
                <input type="email" id="correo" name="correo" required placeholder="usuario@ejemplo.com" value="<?php echo htmlspecialchars($correo ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="clave">Contraseña *</label>
                <input type="password" id="clave" name="clave" minlength="6" required placeholder="Mínimo 6 caracteres">
            </div>

            <div class="form-group">
                <label for="confirmar_clave">Confirmar Contraseña *</label>
                <input type="password" id="confirmar_clave" name="confirmar_clave" required placeholder="Repite tu contraseña">
            </div>

            <div class="form-group">
                <label for="telefono">Número Telefónico (10 dígitos) *</label>
                <input type="tel" id="telefono" name="telefono" pattern="[0-9]{10}" title="Ingresa un número de exactamente 10 dígitos" required placeholder="5512345678" value="<?php echo htmlspecialchars($telefono ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="fecha_nacimiento">Fecha de Nacimiento (Mayor de edad) *</label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" max="<?php echo $fecha_maxima; ?>" required value="<?php echo htmlspecialchars($fecha_nacimiento ?? ''); ?>">
            </div>

            <div class="form-group checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="terminos" id="terminos" required>
                    Acepto los términos y condiciones *
                </label>
            </div>

            <button type="submit">Registrarse</button>
        </form>

        <p><a href="index.php">Volver al Inicio / Login</a></p>
    </div>

    <!-- Script para validar en tiempo real y cambiar colores -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const inputs = document.querySelectorAll('.form-container input[type="text"], .form-container input[type="email"], .form-container input[type="password"], .form-container input[type="tel"], .form-container input[type="date"]');
        const claveInput = document.getElementById('clave');
        const confirmarClaveInput = document.getElementById('confirmar_clave');

        function validarCampo(input) {
            const valor = input.value.trim();

            if (valor === '') {
                input.classList.remove('campo-valido', 'campo-invalido');
                return;
            }

            // Validación específica para "Confirmar Contraseña"
            if (input.id === 'confirmar_clave') {
                if (valor === claveInput.value && valor.length >= 6) {
                    input.classList.add('campo-valido');
                    input.classList.remove('campo-invalido');
                } else {
                    input.classList.add('campo-invalido');
                    input.classList.remove('campo-valido');
                }
                return;
            }

            // Validación nativa de HTML (email correcto, minlength, pattern de teléfono, fecha max)
            if (input.checkValidity()) {
                input.classList.add('campo-valido');
                input.classList.remove('campo-invalido');
            } else {
                input.classList.add('campo-invalido');
                input.classList.remove('campo-valido');
            }
        }

        inputs.forEach(input => {
            input.addEventListener('input', () => validarCampo(input));
            input.addEventListener('blur', () => validarCampo(input));
        });

        // Si se cambia la contraseña principal, revalidar la confirmación
        claveInput.addEventListener('input', () => {
            if (confirmarClaveInput.value.length > 0) {
                validarCampo(confirmarClaveInput);
            }
        });
    });
    </script>
</body>
</html>