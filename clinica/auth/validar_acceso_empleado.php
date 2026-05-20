<?php
require_once '../config/conexion_servidor.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = $_POST['usuario_acceso'];
    $password = $_POST['clave_acceso'];
    
    $stmt = $conexion->prepare("SELECT * FROM trabajadores_sistema WHERE login_acceso = ? AND estado_trabajador = 'ACTIVO'");
    $stmt->execute([$usuario]);
    $empleado = $stmt->fetch();
    
    if ($empleado && password_verify($password, $empleado['password_acceso'])) {
        $_SESSION['id_usuario'] = $empleado['id_trabajador'];
        $_SESSION['nombre_usuario'] = $empleado['nombre_trabajador'];
        $_SESSION['rol_usuario'] = $empleado['tipo_trabajador'];
        $_SESSION['especialidad_medico'] = $empleado['especialidad_asignada'];
        
        if ($empleado['tipo_trabajador'] == 'CAJERO' || $empleado['tipo_trabajador'] == 'ADMINISTRADOR') {
            header('Location: ../administrativo/panel_administrador.php');
        } elseif ($empleado['tipo_trabajador'] == 'MEDICO') {
            header('Location: ../medico/panel_medico_principal.php');
        }
        exit();
    } else {
        echo "<script>
            alert('❌ USUARIO O CONTRASEÑA INCORRECTOS');
            window.location.href='../publico/pagina_principal.php';
        </script>";
    }
}
?>