<?php
// config/db.php
// Conexión PDO con MySQL - Origami Soluciones

$host = '127.0.0.1';
$db   = 'origami_gestion';
$user = 'root';
$pass = ''; // Por defecto en local / entornos de desarrollo
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
     return $pdo;
} catch (\PDOException $e) {
     // En un entorno de producción, registrar el error y mostrar un mensaje genérico.
     // Para la prueba técnica, devolvemos el error detallado para facilitar depuración.
     header('Content-Type: application/json; charset=utf-8', true, 500);
     echo json_encode([
         'error' => true,
         'message' => 'Error de conexión a la base de datos: ' . $e->getMessage()
     ]);
     exit;
}
