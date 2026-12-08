<?php
session_start();
require_once 'conexion.php';

if (!isset($pdo) && isset($db) && $db instanceof PDO) {
    $pdo = $db;
} elseif (!isset($pdo) && class_exists('Conexion')) {
    $conexionObj = new Conexion();
    $pdo = $conexionObj->conectar();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || trim($password) === '') {
        header("Location: index.php?error=campos_vacios");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, nombre, correo, telefono, fecha_nacimiento, password_hash, rol, activo FROM usuarios WHERE correo = ? LIMIT 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            if ((int)($usuario['activo'] ?? 0) !== 1) {
                header("Location: index.php?error=cuenta_no_verificada");
                exit;
            }

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['correo'] = $usuario['correo'];
            $_SESSION['telefono'] = $usuario['telefono'];
            $_SESSION['fecha_nacimiento'] = $usuario['fecha_nacimiento'];
            $_SESSION['rol'] = $usuario['rol'];

            if ($usuario['rol'] === 'admin') {
                header("Location: admin_desafios.php");
            } else {
                header("Location: perfil.php");
            }
            exit;
        } else {
            header("Location: index.php?error=credenciales_incorrectas");
            exit;
        }
    } catch (PDOException $e) {
        die("Error en la consulta: " . htmlspecialchars($e->getMessage()));
    }
} else {
    header("Location: index.php");
    exit;
}