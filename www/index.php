<?php
session_start();
$logueado = isset($_SESSION['usuario_id']);
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ITQÉ TIEMPOS - Bienvenida</title>
  <link rel="stylesheet" href="estilos.css">
</head>

<body>
  <?php include 'encabezado.php'; ?>

  <main class="main-container">
    
    <!-- 1. PANTALLA DE BIENVENIDA -->
    <div id="pantalla-bienvenida" class="bienvenida-wrapper">
      <div class="bienvenida-img-box">
        <img src="img/INICIO.png" alt="¡Bienvenido Ingeniero! A ITQÉ Tiempos">
        
        <?php if ($logueado): ?>
          <a href="<?= (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') ? 'admin_desafios.php' : 'perfil.php' ?>" class="btn-iniciar-hero" style="text-decoration: none;">
            Entrar a la App
          </a>
        <?php else: ?>
          <button type="button" id="btn-mostrar-login" class="btn-iniciar-hero">Iniciar Sesión</button>
        <?php endif; ?>
      </div>
    </div>

    <!-- 2. FORMULARIO DE INICIO DE SESIÓN -->
    <div id="contenedor-login" class="form-container" style="max-width: 450px; display: none;">
      <h2 class="card-title">Iniciar Sesión</h2>
      <p class="card-subtitle">Ingresa tus credenciales para comenzar tu viaje en el tiempo.</p>

      <?php if ($error !== ''): ?>
        <div style="padding: 10px; margin-bottom: 15px; background: #f8d7da; color: #721c24; border-radius: 6px; text-align: center; font-weight: bold;">
          <?php 
            if ($error === 'campos_vacios') {
                echo 'Por favor, llena todos los campos.';
            } elseif ($error === 'requiere_login') {
                echo 'Inicia sesión para acceder a esa sección.';
            } elseif ($error === 'cuenta_no_verificada') {
                echo 'Debes confirmar tu correo electrónico antes de iniciar sesión. Revisa tu bandeja o spam.';
            } else {
                echo 'Correo o contraseña incorrectos.';
            }
          ?>
        </div>
      <?php endif; ?>

      <form action="login.php" method="POST">
        <div class="form-group">
          <label for="email">CORREO INSTITUCIONAL O PERSONAL</label>
          <input type="email" id="email" name="email" placeholder="ejemplo@queretaro.tecnm.mx" required>
        </div>

        <div class="form-group">
          <label for="password">CONTRASEÑA</label>
          <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>

        <div style="text-align: right; margin-top: -8px; margin-bottom: 15px;">
          <a href="recuperar_password.php" style="color: #1b396a; font-size: 0.85rem; text-decoration: underline;">
            ¿Olvidaste tu contraseña?
          </a>
        </div>

        <button type="submit">Ingresar</button>
      </form>

      <div style="margin-top: 15px; text-align: center; font-size: 0.9rem;">
        <p style="color: #4a5568;">¿Aún no tienes cuenta? <a href="registro.php" style="color: #d63384; font-weight: bold;">Regístrate aquí</a></p>
        <button type="button" id="btn-volver-bienvenida" style="background: transparent; color: #1b396a; border: none; text-decoration: underline; cursor: pointer; margin-top: 8px; font-size: 0.85rem;">
          &larr; Volver a la bienvenida
        </button>
      </div>
    </div>

  </main>

  <footer class="footer">
    <p>&copy; ITQÉ Tiempos - Instituto Tecnológico de Querétaro</p>
  </footer>

  <script>
    const btnMostrarLogin = document.getElementById('btn-mostrar-login');
    const btnVolver = document.getElementById('btn-volver-bienvenida');
    const pantallaBienvenida = document.getElementById('pantalla-bienvenida');
    const contenedorLogin = document.getElementById('contenedor-login');

    if (btnMostrarLogin) {
      btnMostrarLogin.addEventListener('click', () => {
        pantallaBienvenida.style.display = 'none';
        contenedorLogin.style.display = 'block';
      });
    }

    if (btnVolver) {
      btnVolver.addEventListener('click', () => {
        contenedorLogin.style.display = 'none';
        pantallaBienvenida.style.display = 'block';
      });
    }

    if (window.location.search.includes('error') || window.location.search.includes('login=1')) {
      pantallaBienvenida.style.display = 'none';
      contenedorLogin.style.display = 'block';
    }
  </script>

</body>
</html>