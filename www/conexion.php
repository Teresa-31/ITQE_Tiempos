<?php
class Conexion {
    private $host = 'db';
    private $dbname = 'db_sistema_u4'; 
    private $username = 'root';
    private $password = 'root';
    private $conn;

    public function conectar() {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->dbname . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error de conexión de la base de datos: " . $e->getMessage());
        }
        return $this->conn;
    }
}

// Compatibilidad con archivos anteriores (login.php, ranking.php, etc.)
$conexion = new Conexion();
$pdo = $conexion->conectar();
?>