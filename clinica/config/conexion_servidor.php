<?php
$servidor_mysql = 'localhost';
$nombre_bd = 'clinica_vitalis';
$usuario_bd = 'root';
$clave_bd = '';

try {
    $conexion = new PDO("mysql:host=$servidor_mysql;dbname=$nombre_bd;charset=utf8", $usuario_bd, $clave_bd);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $error_conexion) {
    die("Error al conectar con la base de datos: " . $error_conexion->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>