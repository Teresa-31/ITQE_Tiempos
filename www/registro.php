<?php
require_once 'conexion.php';

if (!isset($pdo) && isset($db) && $db instanceof PDO) {
    $pdo = $db;
} elseif (!isset($pdo) && class_exists('Conexion')) {
    $conexionObj = new Conexion();
    $pdo = $conexionObj->conectar();
}

/**
 * Envía el correo de confirmación usando la API transaccional de Brevo por HTTPS (cURL).
 */
function enviarCorreoVerificacionBrevo(string $paraCorreo, string $paraNombre, string $enlaceVerificacion): array
{
    $apiKey = trim((string)(getenv('BREVO_API_KEY') ?: ($_ENV['BREVO_API_KEY'] ?? '')));
    $remitenteEmail = trim((string)(getenv('BREVO_SENDER_EMAIL') ?: ($_ENV['BREVO_SENDER_EMAIL'] ?? 'teresanxz@gmail.com')));
    $remitenteNombre = trim((string)(getenv('BREVO_SENDER_NAME') ?: ($_ENV['BREVO_SENDER_NAME'] ?? 'ITQE Tiempos')));

    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Falta configurar BREVO_API_KEY en las variables de Railway.'];
    }

    if ($remitenteEmail === '' || !filter_var($remitenteEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Falta configurar un correo remitente válido en BREVO_SENDER_EMAIL.'];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'La extensión cURL no está habilitada en PHP.'];
    }

    $nombreSeguro = htmlspecialchars($paraNombre, ENT_QUOTES, 'UTF-8');
    $enlaceSeguro = htmlspecialchars($enlaceVerificacion, ENT_QUOTES, 'UTF-8');

    $htmlContent = "
        <h2>¡Bienvenido a ITQÉ Tiempos!</h2>
        <p>Hola <strong>{$nombreSeguro}</strong>, se ha registrado una cuenta con este correo.</p>
        <p>Haz clic en el siguiente enlace para activar tu cuenta:</p>
        <p><a href='{$enlaceSeguro}'>Confirmar mi correo electrónico</a></p>
        <p>Este enlace vence en 24 horas. Si tú no realizaste este registro, ignora este mensaje.</p>
    ";

    $payload = [
        'sender' => [
            'name'  => $remitenteNombre,
            'email' => $remitenteEmail,
        ],
        'to' => [
            [
                'email' => $paraCorreo,
                'name'  => $paraNombre,
            ],
        ],
        'subject'     => 'Confirma tu cuenta - Museo ITQÉ Tiempos',
        'htmlContent' => $htmlContent,
        'textContent' => "Hola {$paraNombre}, confirma tu cuenta visitando este enlace: {$enlaceVerificacion}",
    ];

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($jsonPayload === false) {
        return ['ok' => false, 'error' => 'Error al codificar el cuerpo JSON de la petición.'];
    }

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'api-key: ' . $apiKey,
            'content-type: application/json',
        ],
        CURLOPT_POSTFIELDS     => $jsonPayload,
    ]);

    $respuesta = curl_exec($ch);
    $errno = curl_errno($ch);
    $curlError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno !== 0) {
        return ['ok' => false, 'error' => 'Error de conexión cURL: ' . $curlError];
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        return ['ok' => false, 'error' => 'Brevo respondió HTTP ' . $httpCode . ': ' . (string)$respuesta];
    }

    return ['ok' => true, 'error' => ''];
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
            $appUrlEnv = trim((string)(getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')));
            if ($appUrlEnv !== '') {
                $baseUrl = rtrim($appUrlEnv, '/');
            } else {
                $scheme = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
                    ? $_SERVER['HTTP_X_FORWARDED_PROTO']
                    : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
                $host = $_SERVER['HTTP_HOST'] ?? 'itqetiempos-production.up.railway.app';
                $baseUrl = $scheme . '://' . $host;
            }
            $enlace_verificacion = $baseUrl . "/verificar.php?token=" . urlencode($token);

            $envio = enviarCorreoVerificacionBrevo($correo, $nombre, $enlace_verificacion);
            if (!$envio['ok']) {
                throw new RuntimeException($envio['error']);
            }

            $mensaje = '¡Registro exitoso! Te enviamos un mensaje de confirmación a <strong>' . htmlspecialchars($correo) . '</strong>. Revisa tu bandeja de entrada o spam.';
            $tipo_mensaje = 'mensaje-exito';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $mensaje = 'El correo ya está registrado.';
            } else {
                $mensaje = 'Error al registrar: ' . htmlspecialchars($e->getMessage());
            }
            $tipo_mensaje = 'mensaje-alerta';
        } catch (Throwable $e) {
            error_log("Error envío Brevo registro: " . $e->getMessage());
            $mensaje = 'Tu cuenta se creó, pero no pudimos enviar el correo de confirmación: ' . htmlspecialchars($e->getMessage());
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