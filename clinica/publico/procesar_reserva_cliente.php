<?php
require_once '../config/conexion_servidor.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $dni_cliente = $_POST['dni_paciente'];
    $nombre_cliente = strtoupper($_POST['nombre_paciente']);
    $telefono_cliente = $_POST['telefono_paciente'];
    $id_especialidad = $_POST['id_especialidad'];
    $fecha_cita = $_POST['fecha_cita'];
    
    // Verificar cupo disponible
    $stmt = $conexion->prepare("CALL obtener_cupos_disponibles(?)");
    $stmt->execute([$fecha_cita]);
    $cupos = $stmt->fetchAll();
    
    $cupo_libre = 0;
    foreach ($cupos as $cupo) {
        if ($cupo['id_especialidad'] == $id_especialidad) {
            $cupo_libre = $cupo['cupos_restantes'];
            break;
        }
    }
    
    if ($cupo_libre > 0) {
        // Verificar si el paciente ya existe
        $stmt = $conexion->prepare("SELECT id_paciente FROM pacientes_registrados WHERE dni_paciente = ?");
        $stmt->execute([$dni_cliente]);
        $paciente_existe = $stmt->fetch();
        
        if (!$paciente_existe) {
            $stmt = $conexion->prepare("INSERT INTO pacientes_registrados (dni_paciente, nombre_paciente, telefono_paciente) VALUES (?, ?, ?)");
            $stmt->execute([$dni_cliente, $nombre_cliente, $telefono_cliente]);
        }
        
        // Guardar la cita
        $stmt = $conexion->prepare("INSERT INTO citas_programadas (dni_paciente_cita, nombre_paciente_cita, telefono_paciente_cita, id_especialidad_cita, fecha_cita, estado_cita) VALUES (?, ?, ?, ?, ?, 'PENDIENTE_PAGO')");
        
        if ($stmt->execute([$dni_cliente, $nombre_cliente, $telefono_cliente, $id_especialidad, $fecha_cita])) {
            echo "<script>
                alert('✅ CITA RESERVADA EXITOSAMENTE\\n\\nPor favor acercarse a caja para realizar el pago y confirmar su cita.');
                window.location.href='pagina_principal.php?consultar_cupos=1&fecha_buscar=$fecha_cita';
            </script>";
        } else {
            echo "<script>
                alert('❌ Error al guardar la reserva. Intente nuevamente.');
                window.location.href='pagina_principal.php?consultar_cupos=1&fecha_buscar=$fecha_cita';
            </script>";
        }
    } else {
        echo "<script>
            alert('❌ NO HAY CUPOS DISPONIBLES para esta especialidad en la fecha seleccionada.');
            window.location.href='pagina_principal.php?consultar_cupos=1&fecha_buscar=$fecha_cita';
        </script>";
    }
}
?>