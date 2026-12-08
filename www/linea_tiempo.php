<?php
session_start();
require_once 'conexion.php';

$database = new Conexion();
$db = $database->conectar();

// Consultar todas las décadas creadas en la base de datos
$stmt_decadas = $db->prepare("SELECT anio, titulo, descripcion FROM decadas ORDER BY anio ASC, id ASC");
$stmt_decadas->execute();
$decadas_bd = $stmt_decadas->fetchAll(PDO::FETCH_ASSOC);

// Consultar fotos y videos con su descripción individual
$stmt_media = $db->prepare("SELECT decada, ruta_archivo, tipo, descripcion FROM multimedia_decadas ORDER BY id ASC");
$stmt_media->execute();
$multimedia_bd = $stmt_media->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Línea del Tiempo - Museo ITQÉ Tiempos</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <?php include 'encabezado.php'; ?>

    <main class="main-container timeline-container">
        
        <!-- Filtro de Décadas Dinámico desde la Base de Datos -->
        <section class="decadas-bar">
            <?php foreach ($decadas_bd as $index => $dec): ?>
                <button class="btn-decada <?php echo $index === 0 ? 'active' : ''; ?>" data-decada="<?php echo htmlspecialchars($dec['anio']); ?>">
                    <?php echo htmlspecialchars($dec['anio']); ?>s
                </button>
            <?php endforeach; ?>
        </section>

        <!-- Carrusel con Flechas Laterales -->
        <div class="carrusel-wrapper">
            <button type="button" id="btn-prev-slide" class="btn-flecha-carrusel" title="Anterior">&#10094;</button>

            <div class="form-container timeline-card" style="max-width: 680px; margin: 0;">
                <div class="timeline-header">
                    <h2 id="timeline-titulo">Cargando década...</h2>
                    <span id="timeline-badge" class="badge">Década</span>
                </div>

                <!-- Información general de la década en la parte superior -->
                <div class="timeline-content" style="margin-bottom: 12px;">
                    <p id="timeline-descripcion"></p>
                </div>

                <div class="visor-slide" id="visor-multimedia"></div>
                <div id="dots-carrusel" class="dots-carrusel"></div>

                <!-- Descripción individual de la imagen/video en la parte inferior -->
                <div id="media-descripcion-box" class="media-descripcion" style="margin-top: 10px; margin-bottom: 12px; text-align: center;">
                    <p id="media-descripcion"></p>
                </div>

                <button id="btn-ver-desafio">Ver Desafío de esta Década</button>
                <div id="caja-desafio" style="display: none; margin-top: 15px; padding: 10px; background: rgba(255,255,255,0.3); border-radius: 8px;">
                    <p><strong>Pista del Escape Room:</strong> Busca el código oculto en los archivos de esta década.</p>
                </div>
            </div>

            <button type="button" id="btn-next-slide" class="btn-flecha-carrusel" title="Siguiente">&#10095;</button>
        </div>

    </main>

    <footer class="footer">
        <p>&copy; ITQÉ Tiempos - Recorrido Multimedia por Décadas Universitarias</p>
    </footer>

    <script>
        const decadasDesdeBD = <?php echo json_encode($decadas_bd); ?>;
        const multimediaExtraBD = <?php echo json_encode($multimedia_bd); ?>;
    </script>
    <script src="interactivo.js?v=5"></script>
</body>
</html>