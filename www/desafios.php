<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'conexion.php';

// Compatibilidad con la conexión PDO del proyecto
if (!isset($pdo) && class_exists('Conexion')) {
    $database = new Conexion();
    $pdo = $database->conectar();
}

$usuario_id = (int)$_SESSION['usuario_id'];
$es_admin = (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin');
$mensaje_feedback = "";
$tipo_feedback = ""; // 'exito' o 'error'
$desafio_recien_completado = null;

// Inicializar sesión para pruebas temporales del admin (sin tocar BD)
if (!isset($_SESSION['desafios_superados_admin'])) {
    $_SESSION['desafios_superados_admin'] = [];
}

// 1. Procesar la respuesta cuando el usuario envía un desafío
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desafio_id'], $_POST['respuesta'])) {
    $desafio_id = intval($_POST['desafio_id']);
    $respuesta_usuario = trim($_POST['respuesta']);

    // Consultar la respuesta correcta, puntos, info e imagen de ese desafío
    $stmt = $pdo->prepare("SELECT id, decada_id, pregunta, respuesta_correcta, puntos, info_completado, imagen_completado FROM desafios WHERE id = ?");
    $stmt->execute([$desafio_id]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila) {
        if (strcasecmp($respuesta_usuario, trim($fila['respuesta_correcta'])) === 0) {
            $desafio_recien_completado = $fila;

            if ($es_admin) {
                // Modo administrador: valida respuesta pero NO guarda avance en BD ni suma puntos
                if (!in_array($desafio_id, $_SESSION['desafios_superados_admin'], true)) {
                    $_SESSION['desafios_superados_admin'][] = $desafio_id;
                }
                $mensaje_feedback = "¡Felicidades! Respuesta correcta (Modo Administrador: avance temporal de prueba).";
                $tipo_feedback = "exito";
            } else {
                // Verificar si el jugador ya había completado este desafío en la BD
                $stmt_check = $pdo->prepare("SELECT id FROM progreso_desafios WHERE usuario_id = ? AND desafio_id = ?");
                $stmt_check->execute([$usuario_id, $desafio_id]);

                if (!$stmt_check->fetch()) {
                    // Guardar progreso individual del desafío en la BD
                    $ins_des = $pdo->prepare("INSERT INTO progreso_desafios (usuario_id, desafio_id) VALUES (?, ?)");
                    $ins_des->execute([$usuario_id, $desafio_id]);

                    // Registrar progreso por década en progreso_usuario
                    try {
                        $insert = $pdo->prepare("INSERT IGNORE INTO progreso_usuario (usuario_id, decada_id, completado) VALUES (?, ?, 1)");
                        $insert->execute([$usuario_id, $fila['decada_id']]);
                    } catch (PDOException $e) {}

                    // Sumar puntos al usuario en la BD
                    try {
                        $update = $pdo->prepare("UPDATE usuarios SET puntos = puntos + ? WHERE id = ?");
                        $update->execute([(int)$fila['puntos'], $usuario_id]);
                    } catch (PDOException $e) {}

                    $mensaje_feedback = "¡Felicidades! Has superado el desafío y ganado +" . (int)$fila['puntos'] . " puntos.";
                    $tipo_feedback = "exito";
                } else {
                    $mensaje_feedback = "¡Felicidades! Ya habías superado este desafío.";
                    $tipo_feedback = "exito";
                }
            }
        } else {
            $mensaje_feedback = "Código o respuesta incorrecta. Inténtalo de nuevo para avanzar.";
            $tipo_feedback = "error";
        }
    }
}

// 2. Obtener todos los desafíos ordenados por ID (con datos de su década si existen)
$stmt_desafios = $pdo->query("
    SELECT d.id, d.decada_id, d.pregunta, d.respuesta_correcta, d.puntos, d.info_completado, d.imagen_completado,
           dc.anio, dc.titulo AS titulo_decada
    FROM desafios d
    LEFT JOIN decadas dc ON d.decada_id = dc.id
    ORDER BY d.id ASC
");
$lista_desafios = $stmt_desafios->fetchAll(PDO::FETCH_ASSOC);
$total_desafios = count($lista_desafios);

// 3. Cargar los IDs de desafíos completados desde la BD (o desde sesión si es admin)
if ($es_admin) {
    $ids_superados = array_map('intval', $_SESSION['desafios_superados_admin']);
} else {
    $stmt_prog = $pdo->prepare("SELECT desafio_id FROM progreso_desafios WHERE usuario_id = ?");
    $stmt_prog->execute([$usuario_id]);
    $ids_superados = array_map('intval', $stmt_prog->fetchAll(PDO::FETCH_COLUMN));
}

// 4. Determinar el índice donde va el usuario (el primer desafío NO superado)
$indice_pendiente = null; // null significa que ya completó todos
foreach ($lista_desafios as $indice => $desafio) {
    if (!in_array((int)$desafio['id'], $ids_superados, true)) {
        $indice_pendiente = $indice;
        break;
    }
}

// 5. Determinar qué desafío se está visualizando actualmente
$indice_mostrar = $indice_pendiente;

// Si acaba de completar uno en este mismo envío POST, mantenerlo en pantalla para que vea su tarjeta de felicitación e imagen
if ($desafio_recien_completado !== null) {
    foreach ($lista_desafios as $idx => $d) {
        if ((int)$d['id'] === (int)$desafio_recien_completado['id']) {
            $indice_mostrar = $idx;
            break;
        }
    }
} elseif (isset($_GET['nivel']) && $total_desafios > 0) {
    $nivel_solicitado = intval($_GET['nivel']) - 1;
    $max_indice_permitido = ($indice_pendiente !== null) ? $indice_pendiente : ($total_desafios - 1);

    if ($nivel_solicitado >= 0 && $nivel_solicitado <= $max_indice_permitido) {
        $indice_mostrar = $nivel_solicitado;
    }
}

$desafio_vista = ($indice_mostrar !== null && isset($lista_desafios[$indice_mostrar])) ? $lista_desafios[$indice_mostrar] : null;
$numero_vista = ($indice_mostrar !== null) ? ($indice_mostrar + 1) : 0;
$ya_completado_vista = ($desafio_vista !== null) && in_array((int)$desafio_vista['id'], $ids_superados, true);

// 6. Filtrar los desafíos superados para mostrarlos en la bitácora
$lista_superados = [];
foreach ($lista_desafios as $idx => $d) {
    if (in_array((int)$d['id'], $ids_superados, true)) {
        $d['numero_nivel'] = $idx + 1;
        $lista_superados[] = $d;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ITQÉ TIEMPOS - Desafíos y Escape Room</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

  <?php include 'encabezado.php'; ?>

  <main class="main-container">
    <div class="form-container" style="max-width: 650px;">
      <h2 class="card-title">Desafío del Escape Room Tecnológico</h2>
      <p class="card-subtitle">Supera cada acertijo para desbloquear el siguiente nivel y sumar puntos.</p>

      <?php if ($es_admin): ?>
        <div style="padding: 10px; margin-bottom: 15px; border-radius: 6px; background: rgba(27, 57, 106, 0.12); color: #1b396a; font-size: 0.88rem; text-align: center;">
          🛡️ <strong>Vista de Administrador:</strong> Prueba los desafíos que hayas agregado.
        </div>
      <?php endif; ?>

      <!-- Mensaje de alerta tras enviar una respuesta -->
      <?php if ($mensaje_feedback !== ""): ?>
        <div style="padding: 12px; margin-bottom: 20px; border-radius: 6px; font-weight: bold; text-align: center;
                    background-color: <?= $tipo_feedback === 'exito' ? '#d4edda' : '#f8d7da' ?>; 
                    color: <?= $tipo_feedback === 'exito' ? '#155724' : '#721c24' ?>;">
          <?= htmlspecialchars($mensaje_feedback) ?>
        </div>
      <?php endif; ?>

      <?php if ($total_desafios === 0): ?>
        <p style="text-align: center; color: #4a5568;">No hay desafíos registrados en la base de datos todavía.</p>

      <?php elseif ($desafio_vista !== null): ?>
        <!-- Encabezado del nivel actual o revisado -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
          <span style="font-weight: bold; color: #d63384; font-size: 0.92rem;">
            <?= $ya_completado_vista ? '✅' : '🔒' ?> Nivel <?= $numero_vista ?> de <?= $total_desafios ?> &bull; Valor: <?= (int)$desafio_vista['puntos'] ?> pts
          </span>
          <?php if (!empty($desafio_vista['anio'])): ?>
            <span style="font-size: 0.85rem; color: #1b396a; font-weight: 600;">
              Década <?= htmlspecialchars($desafio_vista['anio']) ?>s
            </span>
          <?php endif; ?>
        </div>

        <?php if ($ya_completado_vista): ?>
          <!-- TARJETA DE FELICITACIONES, INFORMACIÓN E IMAGEN DEL DESAFÍO COMPLETADO -->
          <div style="padding: 20px; background: rgba(255, 255, 255, 0.78); border: 2px solid #28a745; border-radius: 10px; margin-bottom: 15px; text-align: center;">
            <h3 style="margin-top: 0; margin-bottom: 8px; color: #155724; font-size: 1.25rem;">
              🎉 ¡Felicidades! Desafío Superado
            </h3>

            <p style="font-size: 1rem; color: #1b396a; font-weight: bold; margin-bottom: 6px;">
              <?= htmlspecialchars($desafio_vista['pregunta']) ?>
            </p>
            <p style="margin: 0 0 14px 0; color: #155724; font-size: 0.92rem;">
              <strong>Respuesta correcta:</strong> <?= htmlspecialchars($desafio_vista['respuesta_correcta']) ?>
            </p>

            <?php if (!empty($desafio_vista['imagen_completado'])): ?>
              <div style="margin: 14px 0;">
                <img src="<?= htmlspecialchars($desafio_vista['imagen_completado']) ?>" 
                     alt="Imagen del desafío" 
                     loading="lazy"
                     decoding="async"
                     style="max-width: 100%; max-height: 280px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.18); object-fit: cover;">
              </div>
            <?php endif; ?>

            <?php if (!empty($desafio_vista['info_completado'])): ?>
              <div style="text-align: left; background: rgba(27, 57, 106, 0.08); padding: 14px; border-radius: 8px; color: #1b396a; font-size: 0.94rem; line-height: 1.5; margin-top: 12px;">
                <?= nl2br(htmlspecialchars($desafio_vista['info_completado'])) ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($desafio_vista['titulo_decada'])): ?>
              <p style="margin: 12px 0 0 0; color: #4a5568; font-size: 0.85rem;">
                Etapa histórica: <?= htmlspecialchars($desafio_vista['titulo_decada']) ?>
              </p>
            <?php endif; ?>

            <!-- Botón principal para avanzar al siguiente desafío pendiente -->
            <?php if ($indice_pendiente !== null): ?>
              <div style="margin-top: 18px;">
                <a href="desafios.php" style="display: inline-block; padding: 12px 24px; background: #1b396a; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.95rem;">
                  Continuar al siguiente desafío &rarr;
                </a>
              </div>
            <?php endif; ?>
          </div>

        <?php else: ?>
          <!-- MODO DESAFÍO ACTIVO PENDIENTE -->
          <form method="POST" action="desafios.php">
            <input type="hidden" name="desafio_id" value="<?= (int)$desafio_vista['id'] ?>">
            
            <div class="form-group">
              <label for="respuesta-desafio" style="font-size: 1.05rem; color: #1b396a; margin-bottom: 8px; display: block;">
                <?= htmlspecialchars($desafio_vista['pregunta']) ?>
              </label>
              <input type="text" id="respuesta-desafio" name="respuesta" placeholder="Escribe la respuesta o código secreto..." required autocomplete="off" autofocus>
            </div>

            <button type="submit">Verificar Código</button>
          </form>
        <?php endif; ?>

        <!-- CONTROLES DE NAVEGACIÓN ENTRE DESAFÍOS -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; gap: 10px; flex-wrap: wrap;">
          <?php if ($indice_mostrar > 0): ?>
            <a href="desafios.php?nivel=<?= $numero_vista - 1 ?>" style="padding: 8px 14px; background: rgba(27, 57, 106, 0.15); color: #1b396a; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.88rem;">
              &larr; Desafío Anterior
            </a>
          <?php else: ?>
            <span></span>
          <?php endif; ?>

          <?php
            $max_indice_permitido = ($indice_pendiente !== null) ? $indice_pendiente : ($total_desafios - 1);
          ?>
          <?php if ($indice_mostrar < $max_indice_permitido): ?>
            <div style="display: flex; gap: 8px;">
              <a href="desafios.php?nivel=<?= $numero_vista + 1 ?>" style="padding: 8px 14px; background: rgba(27, 57, 106, 0.15); color: #1b396a; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.88rem;">
                Siguiente &rarr;
              </a>
              <?php if ($indice_pendiente !== null && ($indice_mostrar + 1) < $indice_pendiente): ?>
                <a href="desafios.php" style="padding: 8px 14px; background: #1b396a; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.88rem;">
                  Volver a mi desafío actual
                </a>
              <?php endif; ?>
            </div>
          <?php elseif ($indice_pendiente === null): ?>
            <a href="desafios.php" style="padding: 8px 14px; background: #28a745; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.88rem;">
              Ver resumen final
            </a>
          <?php endif; ?>
        </div>

      <?php else: ?>
        <!-- Pantalla final cuando ya resolvió absolutamente todos los desafíos -->
        <div style="padding: 20px; background: #d4edda; border-radius: 8px; text-align: center; color: #155724;">
          <h3 style="margin-top: 0;">🎉 ¡Escape Room Completado!</h3>
          <p style="margin-bottom: 12px;">Has superado todos los desafíos disponibles (<?= $total_desafios ?> de <?= $total_desafios ?>).</p>
          <?php if ($total_desafios > 0): ?>
            <a href="desafios.php?nivel=<?= $total_desafios ?>" style="display: inline-block; padding: 8px 16px; background: #155724; color: #fff; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.88rem;">
              &larr; Revisar desafíos anteriores
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- Bitácora de Desafíos Superados (Con enlace directo para revisar cada uno) -->
      <div style="margin-top: 25px;">
        <h3 style="color: #1b396a; font-size: 1.1rem; margin-bottom: 10px;">Bitácora de Desafíos Superados:</h3>
        <ul id="lista-retos" style="list-style-type: none; padding: 0;">
          <?php if (count($lista_superados) > 0): ?>
            <?php foreach ($lista_superados as $sup): ?>
              <li style="padding: 8px 12px; margin-bottom: 6px; background: #d4edda; border-radius: 6px; color: #155724; font-size: 0.9rem; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span>
                  ✅ <strong>Nivel <?= (int)$sup['numero_nivel'] ?>:</strong> <?= htmlspecialchars($sup['pregunta']) ?> (+<?= (int)$sup['puntos'] ?> pts)
                </span>
                <a href="desafios.php?nivel=<?= (int)$sup['numero_nivel'] ?>" style="color: #155724; font-weight: bold; text-decoration: underline; white-space: nowrap; font-size: 0.85rem;">
                  Ver contenido
                </a>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li style="padding: 8px 12px; margin-bottom: 6px; background: rgba(255,255,255,0.3); border-radius: 6px; color: #4a5568; font-size: 0.9rem;">
              🔍 Ningún desafío completado todavía. Resuelve el Nivel 1 para avanzar.
            </li>
          <?php endif; ?>
        </ul>
      </div>

    </div>
  </main>

  <footer class="footer">
    <p>&copy; ITQÉ Tiempos - Módulo de Desafíos</p>
  </footer>

</body>
</html>