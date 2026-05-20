<?php
require_once '../config/conexion_servidor.php';

if (isset($_GET['fecha']) && isset($_GET['id_especialidad'])) {
    $fecha = $_GET['fecha'];
    $id_especialidad = $_GET['id_especialidad'];
    
    $stmt = $conexion->prepare("
        SELECT 
            e.cupo_maximo_diario AS maximo,
            COALESCE(COUNT(c.id_cita), 0) AS citados,
            (e.cupo_maximo_diario - COALESCE(COUNT(c.id_cita), 0)) AS restantes
        FROM especialidades_medicas e
        LEFT JOIN citas_programadas c ON e.id_especialidad = c.id_especialidad_cita 
            AND c.fecha_cita = ? 
            AND c.estado_cita != 'CANCELADA'
        WHERE e.id_especialidad = ?
        GROUP BY e.id_especialidad
    ");
    $stmt->execute([$fecha, $id_especialidad]);
    $resultado = $stmt->fetch();
    
    header('Content-Type: application/json');
    echo json_encode($resultado ?: ['maximo' => 0, 'citados' => 0, 'restantes' => 0]);
}
?>