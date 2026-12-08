<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

try {
    // Consultar únicamente a los jugadores (excluyendo administradores) ordenados de mayor a menor puntaje
    $stmt = $pdo->query("SELECT nombre, puntos FROM usuarios WHERE rol != 'admin' ORDER BY puntos DESC, id ASC LIMIT 10");
    $ranking_usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    $ranking_usuarios = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ITQÉ TIEMPOS - Ranking de Jugadores</title>
  <link rel="stylesheet" href="estilos.css">
</head>
<body>

  <?php include 'encabezado.php'; ?>

  <!-- Contenedor Principal del Ranking -->
  <main class="main-container">
    <div class="form-container" style="max-width: 650px;">
      <h2 class="card-title">Tabla de Líderes (Ranking)</h2>
      <p class="card-subtitle">Los ingenieros con mejor desempeño en los desafíos del Escape Room.</p>
      
      <!-- Tabla de Clasificación Real -->
      <div style="overflow-x: auto; margin-top: 20px;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
          <thead>
            <tr style="border-bottom: 2px solid rgba(27, 57, 106, 0.3); color: #1b396a;">
              <th style="padding: 10px;">#</th>
              <th style="padding: 10px;">Ingeniero / Jugador</th>
              <th style="padding: 10px; text-align: center;">Puntuación / Retos</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($ranking_usuarios) > 0): ?>
              <?php $pos = 1; foreach ($ranking_usuarios as $jugador): ?>
                <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.3); color: #4a5568;">
                  <td style="padding: 12px 10px; font-weight: bold; color: #1b396a;">
                    <?php 
                        if ($pos === 1) echo '🥇 1';
                        elseif ($pos === 2) echo '🥈 2';
                        elseif ($pos === 3) echo '🥉 3';
                        else echo $pos;
                    ?>
                  </td>
                  <td style="padding: 12px 10px; font-weight: 600; color: #1b396a;">
                    <?php echo htmlspecialchars($jugador['nombre']); ?>
                  </td>
                  <td style="padding: 12px 10px; text-align: center; font-weight: bold; color: #d63384;">
                    <?php echo intval($jugador['puntos']); ?> XP
                  </td>
                </tr>
              <?php $pos++; endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" style="text-align: center; padding: 20px; color: #4a5568;">
                  Aún no hay registros en el ranking.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </main>

  <!-- Pie de página -->
  <footer class="footer">
    <p>&copy; ITQÉ Tiempos - Tabla de Posiciones</p>
  </footer>

</body>
</html>