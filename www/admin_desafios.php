<?php
session_start();

// 1. PROTECCIÓN DE RUTA: Solo entra quien tenga rol 'admin'
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.php?error=requiere_login");
    exit();
}

require_once 'conexion.php';

if (!isset($db) && class_exists('Conexion')) {
    $database = new Conexion();
    $db = $database->conectar();
}

$mensaje = "";
$error = "";
$desafio_editar = null;
$decada_editar = null;
$media_editar = null;

// --- DELETE (Eliminar década) ---
if (isset($_GET['eliminar_decada'])) {
    $id_dec = (int)$_GET['eliminar_decada'];
    try {
        $stmt_del_dec = $db->prepare("DELETE FROM decadas WHERE id = :id");
        $stmt_del_dec->bindParam(':id', $id_dec, PDO::PARAM_INT);
        if ($stmt_del_dec->execute()) {
            $mensaje = "Década eliminada correctamente.";
        }
    } catch (PDOException $e) {
        $error = "No se puede eliminar esta década porque tiene desafíos asociados.";
    }
}

// --- CARGAR DATOS PARA UPDATE (Editar década) ---
if (isset($_GET['editar_decada'])) {
    $id_dec = (int)$_GET['editar_decada'];
    $stmt_ed_dec = $db->prepare("SELECT * FROM decadas WHERE id = :id");
    $stmt_ed_dec->bindParam(':id', $id_dec, PDO::PARAM_INT);
    $stmt_ed_dec->execute();
    $decada_editar = $stmt_ed_dec->fetch();
}

// --- DELETE (Eliminar foto/video de la línea del tiempo) ---
if (isset($_GET['eliminar_foto'])) {
    $id_foto = (int)$_GET['eliminar_foto'];
    $stmt_f = $db->prepare("SELECT ruta_archivo FROM multimedia_decadas WHERE id = :id");
    $stmt_f->bindParam(':id', $id_foto, PDO::PARAM_INT);
    $stmt_f->execute();
    $foto_data = $stmt_f->fetch();

    if ($foto_data) {
        if (!empty($foto_data['ruta_archivo']) && file_exists($foto_data['ruta_archivo'])) {
            unlink($foto_data['ruta_archivo']);
        }
        $stmt_del = $db->prepare("DELETE FROM multimedia_decadas WHERE id = :id");
        $stmt_del->bindParam(':id', $id_foto, PDO::PARAM_INT);
        $stmt_del->execute();
        $mensaje = "Archivo multimedia eliminado de la línea del tiempo.";
    }
}

// --- CARGAR DATOS PARA UPDATE (Editar foto/video) ---
if (isset($_GET['editar_foto'])) {
    $id_foto = (int)$_GET['editar_foto'];
    $stmt_ed_foto = $db->prepare("SELECT * FROM multimedia_decadas WHERE id = :id");
    $stmt_ed_foto->bindParam(':id', $id_foto, PDO::PARAM_INT);
    $stmt_ed_foto->execute();
    $media_editar = $stmt_ed_foto->fetch();
}

// --- DELETE (Eliminar desafío) ---
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    try {
        $stmt_img_d = $db->prepare("SELECT imagen_completado FROM desafios WHERE id = :id");
        $stmt_img_d->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt_img_d->execute();
        $ruta_img_d = $stmt_img_d->fetchColumn();

        $sql = "DELETE FROM desafios WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        if ($stmt->execute()) {
            if (!empty($ruta_img_d) && file_exists($ruta_img_d)) {
                unlink($ruta_img_d);
            }
            $mensaje = "Desafío eliminado correctamente.";
        }
    } catch (PDOException $e) {
        $error = "No se puede eliminar este desafío porque tiene registros de progreso asociados.";
    }
}

// --- CARGAR DATOS PARA UPDATE (Editar desafío) ---
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $sql = "SELECT * FROM desafios WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $desafio_editar = $stmt->fetch();
}

// --- PROCESAR FORMULARIOS POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_formulario = $_POST['tipo_formulario'] ?? 'desafio';

    if ($tipo_formulario === 'decada') {
        $anio = trim($_POST['anio'] ?? '');
        $titulo = trim($_POST['titulo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        try {
            if (!empty($_POST['id_decada'])) {
                $id_decada = (int)$_POST['id_decada'];
                $stmt_prev = $db->prepare("SELECT anio FROM decadas WHERE id = :id");
                $stmt_prev->bindParam(':id', $id_decada, PDO::PARAM_INT);
                $stmt_prev->execute();
                $anio_anterior = $stmt_prev->fetchColumn();

                $db->beginTransaction();

                $stmt_dec = $db->prepare("UPDATE decadas SET anio = :anio, titulo = :titulo, descripcion = :descripcion WHERE id = :id");
                $stmt_dec->bindParam(':id', $id_decada, PDO::PARAM_INT);
                $stmt_dec->bindParam(':anio', $anio);
                $stmt_dec->bindParam(':titulo', $titulo);
                $stmt_dec->bindParam(':descripcion', $descripcion);
                $stmt_dec->execute();

                if ($anio_anterior !== false && $anio_anterior !== $anio) {
                    $stmt_upd_media = $db->prepare("UPDATE multimedia_decadas SET decada = :nuevo_anio WHERE decada = :anio_anterior");
                    $stmt_upd_media->bindParam(':nuevo_anio', $anio);
                    $stmt_upd_media->bindParam(':anio_anterior', $anio_anterior);
                    $stmt_upd_media->execute();
                }

                $db->commit();
                $mensaje = "Década {$anio}s y su galería multimedia actualizadas correctamente.";
            } else {
                $stmt_dec = $db->prepare("INSERT INTO decadas (anio, titulo, descripcion) VALUES (:anio, :titulo, :descripcion)");
                $stmt_dec->bindParam(':anio', $anio);
                $stmt_dec->bindParam(':titulo', $titulo);
                $stmt_dec->bindParam(':descripcion', $descripcion);
                $stmt_dec->execute();
                $mensaje = "Década {$anio}s agregada correctamente al juego.";
            }
            $decada_editar = null;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Error al guardar la década (verifica que el año '{$anio}' no esté repetido).";
        }
    } elseif ($tipo_formulario === 'multimedia') {
        $decada_str = trim($_POST['decada_linea'] ?? '');
        $descripcion_foto = trim($_POST['descripcion_foto'] ?? '');
        $id_media = !empty($_POST['id_media']) ? (int)$_POST['id_media'] : null;

        $cod_err = $_FILES['archivo_multimedia']['error'] ?? UPLOAD_ERR_NO_FILE;
        $hay_archivo_nuevo = ($cod_err === UPLOAD_ERR_OK);

        $permitidos_img = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $permitidos_vid = ['mp4', 'webm'];

        if ($id_media) {
            $stmt_actual = $db->prepare("SELECT * FROM multimedia_decadas WHERE id = :id");
            $stmt_actual->bindParam(':id', $id_media, PDO::PARAM_INT);
            $stmt_actual->execute();
            $registro_actual = $stmt_actual->fetch();

            if ($registro_actual) {
                $ruta_final = $registro_actual['ruta_archivo'];
                $tipo_final = $registro_actual['tipo'];
                $todo_ok = true;

                if ($hay_archivo_nuevo) {
                    $nombre_orig = basename($_FILES['archivo_multimedia']['name']);
                    $extension = strtolower(pathinfo($nombre_orig, PATHINFO_EXTENSION));

                    if (in_array($extension, $permitidos_img, true) || in_array($extension, $permitidos_vid, true)) {
                        $tipo_final = in_array($extension, $permitidos_vid, true) ? 'video' : 'imagen';
                        $nuevo_nombre = "ITQ_" . $decada_str . "_" . time() . "_" . rand(100, 999) . "." . $extension;
                        $ruta_nueva = "img/" . $nuevo_nombre;

                        if (move_uploaded_file($_FILES['archivo_multimedia']['tmp_name'], $ruta_nueva)) {
                            if (!empty($registro_actual['ruta_archivo']) && file_exists($registro_actual['ruta_archivo'])) {
                                unlink($registro_actual['ruta_archivo']);
                            }
                            $ruta_final = $ruta_nueva;
                        } else {
                            $error = "Error al guardar el nuevo archivo en la carpeta img/.";
                            $todo_ok = false;
                        }
                    } else {
                        $error = "Formato no permitido. Usa JPG, PNG, WEBP, GIF, MP4 o WEBM.";
                        $todo_ok = false;
                    }
                } elseif ($cod_err !== UPLOAD_ERR_NO_FILE) {
                    $todo_ok = false;
                    if ($cod_err === UPLOAD_ERR_INI_SIZE || $cod_err === UPLOAD_ERR_FORM_SIZE) {
                        $error = "El archivo supera el tamaño máximo permitido por el servidor (100 MB).";
                    } else {
                        $error = "Error al subir el archivo de reemplazo (Código: {$cod_err}).";
                    }
                }

                if ($todo_ok) {
                    $stmt_upd = $db->prepare("UPDATE multimedia_decadas SET decada = :decada, ruta_archivo = :ruta, tipo = :tipo, descripcion = :descripcion WHERE id = :id");
                    $stmt_upd->bindParam(':decada', $decada_str);
                    $stmt_upd->bindParam(':ruta', $ruta_final);
                    $stmt_upd->bindParam(':tipo', $tipo_final);
                    $stmt_upd->bindParam(':descripcion', $descripcion_foto);
                    $stmt_upd->bindParam(':id', $id_media, PDO::PARAM_INT);
                    $stmt_upd->execute();
                    $mensaje = "Elemento multimedia actualizado correctamente.";
                    $media_editar = null;
                }
            }
        } else {
            if ($hay_archivo_nuevo) {
                $nombre_orig = basename($_FILES['archivo_multimedia']['name']);
                $extension = strtolower(pathinfo($nombre_orig, PATHINFO_EXTENSION));

                if (in_array($extension, $permitidos_img, true) || in_array($extension, $permitidos_vid, true)) {
                    $tipo_media = in_array($extension, $permitidos_vid, true) ? 'video' : 'imagen';
                    $nuevo_nombre = "ITQ_" . $decada_str . "_" . time() . "_" . rand(100, 999) . "." . $extension;
                    $ruta_destino = "img/" . $nuevo_nombre;

                    if (move_uploaded_file($_FILES['archivo_multimedia']['tmp_name'], $ruta_destino)) {
                        $stmt_ins = $db->prepare("INSERT INTO multimedia_decadas (decada, ruta_archivo, tipo, descripcion) VALUES (:decada, :ruta, :tipo, :descripcion)");
                        $stmt_ins->bindParam(':decada', $decada_str);
                        $stmt_ins->bindParam(':ruta', $ruta_destino);
                        $stmt_ins->bindParam(':tipo', $tipo_media);
                        $stmt_ins->bindParam(':descripcion', $descripcion_foto);
                        $stmt_ins->execute();
                        $mensaje = "Archivo agregado correctamente a la década de {$decada_str}s.";
                    } else {
                        $error = "Error al guardar el archivo en la carpeta img/. Verifica los permisos.";
                    }
                } else {
                    $error = "Formato no permitido. Usa JPG, PNG, WEBP, GIF, MP4 o WEBM.";
                }
            } else {
                if ($cod_err === UPLOAD_ERR_INI_SIZE || $cod_err === UPLOAD_ERR_FORM_SIZE) {
                    $error = "El video es demasiado pesado. El límite máximo permitido es de 100 MB.";
                } else {
                    $error = "Por favor selecciona un archivo válido (Código de error: {$cod_err}).";
                }
            }
        }
    } else {
        // CREATE / UPDATE DE DESAFÍOS
        $decada_id = (int)($_POST['decada_id'] ?? 0);
        $pregunta = trim($_POST['pregunta'] ?? '');
        $respuesta_correcta = trim($_POST['respuesta_correcta'] ?? '');
        $puntos = (int)($_POST['puntos'] ?? 100);
        $info_completado = trim($_POST['info_completado'] ?? '');
        $eliminar_img_actual = isset($_POST['eliminar_imagen_desafio']);
        $id_editando = !empty($_POST['id']) ? (int)$_POST['id'] : null;

        $ruta_imagen_final = null;

        if ($id_editando) {
            $stmt_prev_d = $db->prepare("SELECT imagen_completado FROM desafios WHERE id = :id");
            $stmt_prev_d->bindParam(':id', $id_editando, PDO::PARAM_INT);
            $stmt_prev_d->execute();
            $ruta_imagen_final = $stmt_prev_d->fetchColumn() ?: null;

            if ($eliminar_img_actual && $ruta_imagen_final) {
                if (file_exists($ruta_imagen_final)) {
                    unlink($ruta_imagen_final);
                }
                $ruta_imagen_final = null;
            }
        }

        $todo_ok_desafio = true;
        $err_img_d = $_FILES['imagen_completado']['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($err_img_d === UPLOAD_ERR_OK) {
            $nombre_orig_d = basename($_FILES['imagen_completado']['name']);
            $ext_d = strtolower(pathinfo($nombre_orig_d, PATHINFO_EXTENSION));
            $permitidos_d = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($ext_d, $permitidos_d, true)) {
                $nuevo_nombre_d = "DESAFIO_" . time() . "_" . rand(100, 999) . "." . $ext_d;
                $ruta_nueva_d = "img/" . $nuevo_nombre_d;

                if (move_uploaded_file($_FILES['imagen_completado']['tmp_name'], $ruta_nueva_d)) {
                    if ($ruta_imagen_final && file_exists($ruta_imagen_final)) {
                        unlink($ruta_imagen_final);
                    }
                    $ruta_imagen_final = $ruta_nueva_d;
                } else {
                    $error = "Error al guardar la imagen del desafío en la carpeta img/.";
                    $todo_ok_desafio = false;
                }
            } else {
                $error = "Formato de imagen no permitido para el desafío (usa JPG, PNG, WEBP o GIF).";
                $todo_ok_desafio = false;
            }
        } elseif ($err_img_d !== UPLOAD_ERR_NO_FILE) {
            $error = "Error al subir la imagen del desafío (Código: {$err_img_d}).";
            $todo_ok_desafio = false;
        }

        if ($todo_ok_desafio) {
            if ($id_editando) {
                $sql = "UPDATE desafios
                        SET decada_id = :decada_id,
                            pregunta = :pregunta,
                            respuesta_correcta = :respuesta_correcta,
                            puntos = :puntos,
                            info_completado = :info_completado,
                            imagen_completado = :imagen_completado
                        WHERE id = :id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $id_editando, PDO::PARAM_INT);
                $accion = "actualizado";
            } else {
                $sql = "INSERT INTO desafios (decada_id, pregunta, respuesta_correcta, puntos, info_completado, imagen_completado)
                        VALUES (:decada_id, :pregunta, :respuesta_correcta, :puntos, :info_completado, :imagen_completado)";
                $stmt = $db->prepare($sql);
                $accion = "registrado";
            }

            $stmt->bindParam(':decada_id', $decada_id, PDO::PARAM_INT);
            $stmt->bindParam(':pregunta', $pregunta);
            $stmt->bindParam(':respuesta_correcta', $respuesta_correcta);
            $stmt->bindParam(':puntos', $puntos, PDO::PARAM_INT);
            $stmt->bindParam(':info_completado', $info_completado);
            $stmt->bindParam(':imagen_completado', $ruta_imagen_final);

            if ($stmt->execute()) {
                $mensaje = "Desafío {$accion} correctamente.";
                $desafio_editar = null;
            }
        }
    }
}

// --- UPDATE DE ROLES DE USUARIO ---
if (isset($_GET['cambiar_rol']) && isset($_GET['nuevo_rol'])) {
    $id_user = (int)$_GET['cambiar_rol'];
    $nuevo_rol = ($_GET['nuevo_rol'] === 'admin') ? 'admin' : 'jugador';
    if (isset($_SESSION['usuario_id']) && $id_user !== (int)$_SESSION['usuario_id']) {
        $stmt_rol = $db->prepare("UPDATE usuarios SET rol = :rol WHERE id = :id");
        $stmt_rol->bindParam(':rol', $nuevo_rol);
        $stmt_rol->bindParam(':id', $id_user, PDO::PARAM_INT);
        if ($stmt_rol->execute()) {
            $mensaje = "Rol de usuario actualizado a '{$nuevo_rol}'.";
        }
    }
}

// --- CONSULTAS READ ---
$stmt_decadas = $db->prepare("SELECT * FROM decadas ORDER BY anio ASC, id ASC");
$stmt_decadas->execute();
$lista_decadas = $stmt_decadas->fetchAll(PDO::FETCH_ASSOC);

$stmt_media = $db->prepare("SELECT * FROM multimedia_decadas ORDER BY decada ASC, id DESC");
$stmt_media->execute();
$lista_multimedia = $stmt_media->fetchAll(PDO::FETCH_ASSOC);

$stmt_leer = $db->prepare("SELECT * FROM desafios ORDER BY id ASC");
$stmt_leer->execute();
$desafios = $stmt_leer->fetchAll(PDO::FETCH_ASSOC);

$stmt_users = $db->prepare("SELECT id, nombre, correo, rol FROM usuarios ORDER BY id ASC");
$stmt_users->execute();
$lista_usuarios = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Museo ITQÉ Tiempos</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        html {
            scroll-behavior: smooth;
        }
        .grid-form-admin {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .grid-form-full {
            grid-column: 1 / -1;
        }
    </style>
</head>
<body>
    <?php include 'encabezado.php'; ?>

    <main class="admin-container">
        <h2 class="card-title">Panel de Administración</h2>
        <p class="card-subtitle">Gestión de décadas, galería histórica, desafíos y roles del museo</p>

        <?php if ($mensaje): ?>
            <div class="mensaje-exito"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mensaje-alerta"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- SECCIÓN 1: AGREGAR / EDITAR DÉCADA AL VIDEOJUEGO -->
        <h3 id="form-decadas" class="card-title" style="text-align: left; font-size: 1.2rem; margin-top: 10px; scroll-margin-top: 90px;">
            <?php echo $decada_editar ? 'Editar Década #' . (int)$decada_editar['id'] : 'Agregar Nueva Década al Museo'; ?>
        </h3>
        <form method="POST" action="admin_desafios.php#form-decadas" style="margin-bottom: 25px;">
            <input type="hidden" name="tipo_formulario" value="decada">
            <input type="hidden" name="id_decada" value="<?php echo htmlspecialchars($decada_editar['id'] ?? ''); ?>">
            <div class="grid-form-admin">
                <div class="form-group">
                    <label>Año / Década (ej. 2030):</label>
                    <input type="text" name="anio" required maxlength="10" placeholder="Ej. 2030" value="<?php echo htmlspecialchars($decada_editar['anio'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Título de la etapa:</label>
                    <input type="text" name="titulo" required placeholder="Ej. Era de la Inteligencia Artificial (Década 2030)" value="<?php echo htmlspecialchars($decada_editar['titulo'] ?? ''); ?>">
                </div>
                <div class="form-group grid-form-full">
                    <label>Descripción general de respaldo (opcional):</label>
                    <input type="text" name="descripcion" placeholder="Texto por defecto si alguna foto no tiene descripción..." value="<?php echo htmlspecialchars($decada_editar['descripcion'] ?? ''); ?>">
                </div>
            </div>
            <button type="submit">
                <?php echo $decada_editar ? 'Guardar Cambios de Década' : 'Agregar Década'; ?>
            </button>
            <?php if ($decada_editar): ?>
                <div style="text-align: center; margin-top: 12px;">
                    <a href="admin_desafios.php#form-decadas">Cancelar edición</a>
                </div>
            <?php endif; ?>
        </form>

        <!-- TABLA DE DÉCADAS REGISTRADAS -->
        <div style="overflow-x: auto; margin-bottom: 35px;">
            <table class="tabla-estilizada">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Década</th>
                        <th>Título</th>
                        <th>Descripción</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_decadas as $dec): ?>
                        <tr>
                            <td><strong><?php echo (int)$dec['id']; ?></strong></td>
                            <td><strong><?php echo htmlspecialchars($dec['anio']); ?>s</strong></td>
                            <td><?php echo htmlspecialchars($dec['titulo']); ?></td>
                            <td style="font-size: 0.88rem;"><?php echo htmlspecialchars($dec['descripcion'] ?? ''); ?></td>
                            <td style="text-align: center; white-space: nowrap;">
                                <a href="admin_desafios.php?editar_decada=<?php echo (int)$dec['id']; ?>#form-decadas" class="btn-accion-editar">Editar</a>
                                <a href="admin_desafios.php?eliminar_decada=<?php echo (int)$dec['id']; ?>#form-decadas" class="btn-accion-eliminar" onclick="return confirm('¿Eliminar esta década?');">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.4); margin: 30px 0;">

        <!-- SECCIÓN 2: AGREGAR / EDITAR FOTOS O VIDEOS CON DESCRIPCIÓN INDIVIDUAL -->
        <h3 id="form-multimedia" class="card-title" style="text-align: left; font-size: 1.2rem; scroll-margin-top: 90px;">
            <?php echo $media_editar ? 'Editar Foto / Video #' . (int)$media_editar['id'] : 'Agregar Foto / Video a la Línea del Tiempo'; ?>
        </h3>
        <form method="POST" action="admin_desafios.php#form-multimedia" enctype="multipart/form-data" style="margin-bottom: 25px;">
            <input type="hidden" name="tipo_formulario" value="multimedia">
            <input type="hidden" name="id_media" value="<?php echo htmlspecialchars($media_editar['id'] ?? ''); ?>">

            <?php if ($media_editar): ?>
                <div style="margin-bottom: 15px; padding: 10px; background: rgba(255,255,255,0.35); border-radius: 6px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                    <?php if ($media_editar['tipo'] === 'imagen'): ?>
                        <img src="<?php echo htmlspecialchars($media_editar['ruta_archivo']); ?>" alt="Actual" style="height: 60px; width: 85px; object-fit: cover; border-radius: 6px;">
                    <?php else: ?>
                        <span style="font-weight: bold; color: #1b396a;">Video actual: <?php echo htmlspecialchars(basename($media_editar['ruta_archivo'])); ?></span>
                    <?php endif; ?>
                    <span style="font-size: 0.88rem; color: #1b396a;">
                        Archivo actual guardado. Selecciona uno nuevo solo si deseas reemplazarlo.
                    </span>
                </div>
            <?php endif; ?>

            <div class="grid-form-admin">
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Década destino:</label>
                    <select name="decada_linea" required style="width: 100%; padding: 12px 14px; border: 1.5px solid rgba(255, 255, 255, 0.6); background: rgba(255, 255, 255, 0.45); border-radius: 6px; font-size: 0.95rem; color: #1b396a; outline: none;">
                        <?php foreach ($lista_decadas as $dec): ?>
                            <?php $sel_media = (isset($media_editar['decada']) && $media_editar['decada'] === $dec['anio']) ? 'selected' : ''; ?>
                            <option value="<?php echo htmlspecialchars($dec['anio']); ?>" <?php echo $sel_media; ?>>
                                Década <?php echo htmlspecialchars($dec['anio']); ?>s
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label><?php echo $media_editar ? 'Reemplazar archivo (opcional):' : 'Seleccionar Archivo (JPG, PNG, WEBP, MP4 o WEBM):'; ?></label>
                    <input type="file" name="archivo_multimedia" accept="image/*,video/mp4,video/webm" <?php echo $media_editar ? '' : 'required'; ?> style="padding: 9px; background: rgba(255, 255, 255, 0.45); border-radius: 6px; width: 100%;">
                </div>
                <div class="form-group grid-form-full" style="margin-bottom: 0;">
                    <label>Descripción de esta fotografía / video:</label>
                    <input type="text" name="descripcion_foto" required placeholder="Ej. Ceremonia de inauguración del primer edificio de Ingeniería en 1972." value="<?php echo htmlspecialchars($media_editar['descripcion'] ?? ''); ?>">
                </div>
            </div>
            <button type="submit" style="margin-top: 15px;">
                <?php echo $media_editar ? 'Guardar Cambios de Multimedia' : 'Subir a la Línea del Tiempo'; ?>
            </button>
            <?php if ($media_editar): ?>
                <div style="text-align: center; margin-top: 12px;">
                    <a href="admin_desafios.php#form-multimedia">Cancelar edición</a>
                </div>
            <?php endif; ?>
        </form>

        <!-- TABLA DE FOTOS / VIDEOS SUBIDOS -->
        <?php if (count($lista_multimedia) > 0): ?>
            <div style="overflow-x: auto; margin-bottom: 35px;">
                <table class="tabla-estilizada">
                    <thead>
                        <tr>
                            <th>Vista Previa</th>
                            <th>Década</th>
                            <th>Descripción de la Fotografía</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista_multimedia as $media): ?>
                            <tr>
                                <td>
                                    <?php if ($media['tipo'] === 'imagen'): ?>
                                        <img src="<?php echo htmlspecialchars($media['ruta_archivo']); ?>" alt="Foto" style="height: 50px; width: 70px; object-fit: cover; border-radius: 6px;">
                                    <?php else: ?>
                                        <span style="font-weight: bold; color: #1b396a;">Video <?php echo strtoupper(pathinfo($media['ruta_archivo'], PATHINFO_EXTENSION)); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($media['decada']); ?>s</strong></td>
                                <td style="font-size: 0.88rem;"><?php echo htmlspecialchars($media['descripcion'] ?? 'Sin descripción'); ?></td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="admin_desafios.php?editar_foto=<?php echo (int)$media['id']; ?>#form-multimedia" class="btn-accion-editar">Editar</a>
                                    <a href="admin_desafios.php?eliminar_foto=<?php echo (int)$media['id']; ?>#form-multimedia" class="btn-accion-eliminar" onclick="return confirm('¿Eliminar este archivo de la línea del tiempo?');">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.4); margin: 30px 0;">

        <!-- SECCIÓN 3: FORMULARIO CREATE / UPDATE DE DESAFÍOS -->
        <h3 id="form-desafios" class="card-title" style="text-align: left; font-size: 1.2rem; scroll-margin-top: 90px;">
            <?php echo $desafio_editar ? 'Editar Desafío #' . (int)$desafio_editar['id'] : 'Registrar Nuevo Desafío'; ?>
        </h3>
        <form method="POST" action="admin_desafios.php#form-desafios" enctype="multipart/form-data">
            <input type="hidden" name="tipo_formulario" value="desafio">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($desafio_editar['id'] ?? ''); ?>">

            <div class="grid-form-admin">
                <div class="form-group">
                    <label>Década:</label>
                    <select name="decada_id" required style="width: 100%; padding: 12px 14px; border: 1.5px solid rgba(255, 255, 255, 0.6); background: rgba(255, 255, 255, 0.45); border-radius: 6px; font-size: 0.95rem; color: #1b396a; outline: none;">
                        <?php foreach ($lista_decadas as $dec): ?>
                            <?php $selected = (isset($desafio_editar['decada_id']) && (int)$desafio_editar['decada_id'] === (int)$dec['id']) ? 'selected' : ''; ?>
                            <option value="<?php echo (int)$dec['id']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($dec['anio']); ?>s - <?php echo htmlspecialchars($dec['titulo']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Puntos:</label>
                    <input type="number" name="puntos" min="10" step="10" required value="<?php echo htmlspecialchars($desafio_editar['puntos'] ?? '100'); ?>">
                </div>
                <div class="form-group grid-form-full">
                    <label>Pregunta del desafío:</label>
                    <input type="text" name="pregunta" required placeholder="Ej. ¿En qué año se fundó el laboratorio?" value="<?php echo htmlspecialchars($desafio_editar['pregunta'] ?? ''); ?>">
                </div>
                <div class="form-group grid-form-full">
                    <label>Respuesta correcta:</label>
                    <input type="text" name="respuesta_correcta" required placeholder="Ej. 1985" value="<?php echo htmlspecialchars($desafio_editar['respuesta_correcta'] ?? ''); ?>">
                </div>
                <div class="form-group grid-form-full">
                    <label>Información histórica / Dato curioso al completar el desafío:</label>
                    <textarea name="info_completado" rows="3" placeholder="Ej. ¡Excelente! El laboratorio fue inaugurado en 1985 por los primeros egresados de Ingeniería..." style="width: 100%; padding: 12px 14px; border: 1.5px solid rgba(255, 255, 255, 0.6); background: rgba(255, 255, 255, 0.45); border-radius: 6px; font-size: 0.95rem; color: #1b396a; outline: none; font-family: inherit;"><?php echo htmlspecialchars($desafio_editar['info_completado'] ?? ''); ?></textarea>
                </div>
                <div class="form-group grid-form-full">
                    <label>Imagen revelada al completar el desafío (opcional):</label>
                    <input type="file" name="imagen_completado" accept="image/*" style="padding: 9px; background: rgba(255, 255, 255, 0.45); border-radius: 6px; width: 100%;">

                    <?php if (!empty($desafio_editar['imagen_completado'])): ?>
                        <div style="margin-top: 10px; padding: 10px; background: rgba(255,255,255,0.35); border-radius: 6px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                            <img src="<?php echo htmlspecialchars($desafio_editar['imagen_completado']); ?>" alt="Imagen actual" style="height: 60px; width: 85px; object-fit: cover; border-radius: 6px;">
                            <label style="display: flex; align-items: center; gap: 6px; font-size: 0.88rem; color: #721c24; cursor: pointer; margin: 0;">
                                <input type="checkbox" name="eliminar_imagen_desafio" value="1"> Eliminar imagen actual
                            </label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <button type="submit">
                <?php echo $desafio_editar ? 'Guardar Cambios' : 'Agregar Desafío'; ?>
            </button>
            <?php if ($desafio_editar): ?>
                <div style="text-align: center; margin-top: 12px;">
                    <a href="admin_desafios.php#form-desafios">Cancelar edición</a>
                </div>
            <?php endif; ?>
        </form>

        <!-- TABLA READ DE DESAFÍOS -->
        <h3 class="card-title" style="margin-top: 40px; text-align: left; font-size: 1.2rem;">Desafíos Registrados</h3>
        <div style="overflow-x: auto;">
            <table class="tabla-estilizada">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Década ID</th>
                        <th>Pregunta</th>
                        <th>Respuesta</th>
                        <th>Recompensa</th>
                        <th>Puntos</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($desafios as $fila): ?>
                        <tr>
                            <td><strong><?php echo (int)$fila['id']; ?></strong></td>
                            <td><?php echo (int)$fila['decada_id']; ?></td>
                            <td><?php echo htmlspecialchars($fila['pregunta']); ?></td>
                            <td><?php echo htmlspecialchars($fila['respuesta_correcta']); ?></td>
                            <td style="font-size: 0.85rem;">
                                <?php if (!empty($fila['imagen_completado'])): ?>
                                    <img src="<?php echo htmlspecialchars($fila['imagen_completado']); ?>" alt="Img" style="height: 40px; width: 55px; object-fit: cover; border-radius: 4px; display: block; margin-bottom: 4px;">
                                <?php endif; ?>
                                <?php echo !empty($fila['info_completado']) ? htmlspecialchars(mb_strimwidth($fila['info_completado'], 0, 45, '...')) : '<span style="color:#666;">Sin info extra</span>'; ?>
                            </td>
                            <td><?php echo (int)$fila['puntos']; ?> pts</td>
                            <td style="text-align: center; white-space: nowrap;">
                                <a href="admin_desafios.php?editar=<?php echo (int)$fila['id']; ?>#form-desafios" class="btn-accion-editar">Editar</a>
                                <a href="admin_desafios.php?eliminar=<?php echo (int)$fila['id']; ?>#form-desafios" class="btn-accion-eliminar" onclick="return confirm('¿Estás seguro de eliminar este desafío permanentemente?');">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- TABLA DE GESTIÓN DE ROLES DE USUARIOS -->
        <h3 id="tabla-usuarios" class="card-title" style="margin-top: 40px; text-align: left; font-size: 1.2rem; scroll-margin-top: 90px;">Gestión de Roles de Usuarios</h3>
        <div style="overflow-x: auto;">
            <table class="tabla-estilizada">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol Actual</th>
                        <th style="text-align: center;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_usuarios as $u): ?>
                        <tr>
                            <td><strong><?php echo (int)$u['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($u['correo']); ?></td>
                            <td>
                                <span class="badge-rol <?php echo $u['rol'] === 'admin' ? 'admin' : 'jugador'; ?>">
                                    <?php echo htmlspecialchars($u['rol']); ?>
                                </span>
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <?php if (isset($_SESSION['usuario_id']) && (int)$u['id'] === (int)$_SESSION['usuario_id']): ?>
                                    <span style="color: #4a5568; font-size: 0.85rem; font-style: italic;">(Tu sesión activa)</span>
                                <?php elseif ($u['rol'] === 'jugador'): ?>
                                    <a href="admin_desafios.php?cambiar_rol=<?php echo (int)$u['id']; ?>&nuevo_rol=admin#tabla-usuarios" class="btn-accion-editar" onclick="return confirm('¿Dar permisos de administrador a este usuario?');">Hacer Admin</a>
                                <?php else: ?>
                                    <a href="admin_desafios.php?cambiar_rol=<?php echo (int)$u['id']; ?>&nuevo_rol=jugador#tabla-usuarios" class="btn-accion-eliminar" onclick="return confirm('¿Quitar permisos de administrador a este usuario?');">Quitar Admin</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer class="footer">
        Museo ITQÉ Tiempos &copy; 2026
    </footer>
</body>
</html>