<?php
// Función para limpiar datos
function limpiar_dato($dato) {
    $dato = trim($dato);
    $dato = stripslashes($dato);
    $dato = htmlspecialchars($dato);
    return $dato;
}

// Función para obtener nombre de especialidad
function obtener_nombre_especialidad($conexion, $id_especialidad) {
    $stmt = $conexion->prepare("SELECT nombre_especialidad FROM especialidades_medicas WHERE id_especialidad = ?");
    $stmt->execute([$id_especialidad]);
    $resultado = $stmt->fetch();
    return $resultado ? $resultado['nombre_especialidad'] : 'No especificada';
}

// Función para verificar si hay cupo disponible
function verificar_cupo_disponible($conexion, $id_especialidad, $fecha) {
    $stmt = $conexion->prepare("
        SELECT (e.cupo_maximo_diario - COUNT(c.id_cita)) AS cupos_restantes
        FROM especialidades_medicas e
        LEFT JOIN citas_programadas c ON e.id_especialidad = c.id_especialidad_cita 
            AND c.fecha_cita = ? 
            AND c.estado_cita != 'CANCELADA'
        WHERE e.id_especialidad = ?
        GROUP BY e.id_especialidad
    ");
    $stmt->execute([$fecha, $id_especialidad]);
    $resultado = $stmt->fetch();
    return $resultado ? $resultado['cupos_restantes'] : 0;
}
?>