<?php
require_once 'config/conexion_servidor.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = $_POST['usuario'];
    $password = $_POST['password'];
    
    $stmt = $conexion->prepare("SELECT * FROM trabajadores_sistema WHERE login_acceso = ? AND estado_trabajador = 'ACTIVO'");
    $stmt->execute([$usuario]);
    $empleado = $stmt->fetch();
    
    if ($empleado && password_verify($password, $empleado['password_acceso'])) {
        $_SESSION['id_usuario'] = $empleado['id_trabajador'];
        $_SESSION['nombre_usuario'] = $empleado['nombre_trabajador'];
        $_SESSION['rol_usuario'] = $empleado['tipo_trabajador'];
        
        if ($empleado['tipo_trabajador'] == 'CAJERO') {
            header('Location: administrativo/panel_cajero.php');
        } elseif ($empleado['tipo_trabajador'] == 'MEDICO') {
            header('Location: medico/panel_medico.php');
        }
        exit();
    } else {
        echo "<script>alert('Usuario o contraseña incorrectos'); window.location.href='index.php';</script>";
    }
}
?>