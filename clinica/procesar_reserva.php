<?php
require_once 'config/conexion_servidor.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dni = $_POST['dni'];
    $nombre = strtoupper($_POST['nombre']);
    $telefono = $_POST['telefono'];
    $id_especialidad = $_POST['id_especialidad'];
    $fecha_cita = $_POST['fecha_cita'];
    
    // Guardar cita
    $stmt = $conexion->prepare("INSERT INTO citas_programadas (dni_paciente_cita, nombre_paciente_cita, telefono_paciente_cita, id_especialidad_cita, fecha_cita, estado_cita) VALUES (?, ?, ?, ?, ?, 'PENDIENTE_PAGO')");
    
    if ($stmt->execute([$dni, $nombre, $telefono, $id_especialidad, $fecha_cita])) {
        echo "<script>
            alert('✅ ¡CITA RESERVADA EXITOSAMENTE!\\n\\nDebe acercarse a caja para pagar y confirmar su cita.');
            window.location.href='index.php?buscar=1&fecha=$fecha_cita';
        </script>";
    } else {
        echo "<script>
            alert('❌ Error al reservar la cita. Intente nuevamente.');
            window.location.href='index.php';
        </script>";
    }
}
?>