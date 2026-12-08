<?php
// Detecta automáticamente en qué archivo estás para pintar el enlace activo
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>

<!-- Encabezado y Navegación -->
<header class="navbar-header">
    <div class="logo-container">
        <a href="index.php" style="display: flex; align-items: center; text-decoration: none;">
            <img src="img/LOGOO.png" alt="ITQÉ TIEMPOS Logo" style="height: 60px; width: auto; border-radius: 50%; object-fit: cover;">
        </a>
    </div>

    <div class="nav-right">
        <nav class="nav-menu">
            <a href="index.php" <?= ($pagina_actual === 'index.php') ? 'class="active" style="color: #d63384;"' : '' ?>>Inicio</a>
            <a href="linea_tiempo.php" <?= ($pagina_actual === 'linea_tiempo.php') ? 'class="active" style="color: #d63384;"' : '' ?>>Línea del tiempo</a>
            <a href="desafios.php" <?= ($pagina_actual === 'desafios.php') ? 'class="active" style="color: #d63384;"' : '' ?>>Desafíos</a>
            <a href="ranking.php" <?= ($pagina_actual === 'ranking.php') ? 'class="active" style="color: #d63384;"' : '' ?>>Ranking</a>
            <a href="perfil.php" <?= ($pagina_actual === 'perfil.php') ? 'class="active" style="color: #d63384;"' : '' ?>>Perfil</a>

            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <a href="admin_desafios.php" <?= ($pagina_actual === 'admin_desafios.php') ? 'class="active" style="color: #d63384;"' : '' ?>>Administrar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>