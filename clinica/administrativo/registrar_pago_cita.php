<?php
require_once '../config/conexion_servidor.php';

if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol_usuario'] != 'CAJERO' && $_SESSION['rol_usuario'] != 'ADMINISTRADOR')) {
    header('Location: ../publico/pagina_principal.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_cita = $_POST['id_cita_cobro'];
    $monto = $_POST['monto_cobro'];
    $metodo_pago = $_POST['metodo_pago'];
    $id_especialidad = $_POST['id_especialidad_cobro'];
    $id_medico = !empty($_POST['id_medico_asignado']) ? $_POST['id_medico_asignado'] : NULL;
    $id_cajero = $_SESSION['id_usuario'];
    $fecha_hoy = date('Y-m-d');
    $hora_actual = date('H:i:s');
    
    $conexion->beginTransaction();
    
    try {
        // Insertar registro de cobro
        $stmt = $conexion->prepare("INSERT INTO cobros_realizados (id_cita_relacionada, id_cajero_registro, id_especialidad_cobro, id_medico_asignado, fecha_cobro, hora_cobro, monto_pagado, estado_debe) VALUES (?, ?, ?, ?, ?, ?, ?, 'NO')");
        $stmt->execute([$id_cita, $id_cajero, $id_especialidad, $id_medico, $fecha_hoy, $hora_actual, $monto]);
        
        // Actualizar estado de la cita
        $stmt = $conexion->prepare("UPDATE citas_programadas SET estado_cita = 'PAGADA', monto_cita = ? WHERE id_cita = ?");
        $stmt->execute([$monto, $id_cita]);
        
        $conexion->commit();
        
        echo "<script>
            alert('✅ PAGO REGISTRADO EXITOSAMENTE\\n\\nEl paciente puede ahora ser atendido por el médico.');
            window.location.href='panel_administrador.php';
        </script>";
    } catch(Exception $error) {
        $conexion->rollBack();
        echo "<script>
            alert('❌ Error al procesar el pago: " . addslashes($error->getMessage()) . "');
            window.location.href='panel_administrador.php';
        </script>";
    }
}
?>