<?php
require_once '../config/conexion_servidor.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 'MEDICO') {
    header('Location: ../publico/pagina_principal.php');
    exit();
}

$id_cita = $_GET['id_cita'];
$id_medico = $_SESSION['id_usuario'];

// Obtener datos del paciente
$stmt = $conexion->prepare("
    SELECT c.*, e.nombre_especialidad 
    FROM citas_programadas c
    JOIN especialidades_medicas e ON c.id_especialidad_cita = e.id_especialidad
    WHERE c.id_cita = ? AND c.estado_cita = 'PAGADA'
");
$stmt->execute([$id_cita]);
$cita = $stmt->fetch();

if (!$cita) {
    header('Location: panel_medico_principal.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $motivo = $_POST['motivo_consulta'];
    $tratamiento = $_POST['tratamiento_indicado'];
    $medicamentos = $_POST['medicamentos_recetados'];
    $observaciones = $_POST['observaciones_medicas'];
    
    $conexion->beginTransaction();
    
    try {
        // Guardar historia clínica
        $stmt = $conexion->prepare("INSERT INTO historias_clinicas_pacientes (dni_paciente_atencion, id_medico_atendio, fecha_atencion, hora_atencion, motivo_consulta, tratamiento_indicado, medicamentos_recetados, observaciones_medicas) VALUES (?, ?, CURDATE(), CURTIME(), ?, ?, ?, ?)");
        $stmt->execute([$cita['dni_paciente_cita'], $id_medico, $motivo, $tratamiento, $medicamentos, $observaciones]);
        
        // Actualizar estado de la cita
        $stmt = $conexion->prepare("UPDATE citas_programadas SET estado_cita = 'ATENDIDA' WHERE id_cita = ?");
        $stmt->execute([$id_cita]);
        
        $conexion->commit();
        
        echo "<script>
            alert('✅ ATENCIÓN MÉDICA REGISTRADA EXITOSAMENTE');
            window.location.href='panel_medico_principal.php';
        </script>";
    } catch(Exception $error) {
        $conexion->rollBack();
        echo "<script>
            alert('❌ Error al guardar la atención: " . addslashes($error->getMessage()) . "');
            window.location.href='panel_medico_principal.php';
        </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Atender Paciente - Clínica Vitalis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos_sistema.css">
</head>
<body>

<header class="cabecera_principal medico_header">
    <div class="contenedor_central">
        <div class="marca_sitio">
            <i class="fas fa-notes-medical"></i>
            <h2>REGISTRAR ATENCIÓN MÉDICA</h2>
        </div>
        <div class="info_usuario">
            <i class="fas fa-user-md"></i>
            <span>Dr. <?php echo $_SESSION['nombre_usuario']; ?></span>
            <a href="../auth/finalizar_sesion.php" class="btn_cerrar"><i class="fas fa-sign-out-alt"></i> CERRAR SESIÓN</a>
        </div>
    </div>
</header>

<main class="contenedor_central">
    <div class="formulario_atencion">
        <div class="datos_paciente">
            <h3><i class="fas fa-user-injured"></i> DATOS DEL PACIENTE</h3>
            <div class="info_paciente">
                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($cita['nombre_paciente_cita']); ?></p>
                <p><strong>DNI:</strong> <?php echo $cita['dni_paciente_cita']; ?></p>
                <p><strong>Teléfono:</strong> <?php echo $cita['telefono_paciente_cita']; ?></p>
                <p><strong>Especialidad:</strong> <?php echo $cita['nombre_especialidad']; ?></p>
                <p><strong>Fecha Cita:</strong> <?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?></p>
            </div>
        </div>
        
        <form method="POST">
            <div class="campo_formulario">
                <label><i class="fas fa-notes-medical"></i> Motivo de Consulta:</label>
                <textarea name="motivo_consulta" rows="3" placeholder="Describa el motivo de la consulta..." required></textarea>
            </div>
            
            <div class="campo_formulario">
                <label><i class="fas fa-stethoscope"></i> Tratamiento Indicado:</label>
                <textarea name="tratamiento_indicado" rows="3" placeholder="Indique el tratamiento recomendado..."></textarea>
            </div>
            
            <div class="campo_formulario">
                <label><i class="fas fa-pills"></i> Medicamentos Recetados:</label>
                <textarea name="medicamentos_recetados" rows="2" placeholder="Lista de medicamentos recetados..."></textarea>
            </div>
            
            <div class="campo_formulario">
                <label><i class="fas fa-comment-dots"></i> Observaciones:</label>
                <textarea name="observaciones_medicas" rows="2" placeholder="Observaciones adicionales..."></textarea>
            </div>
            
            <div class="botones_formulario">
                <button type="submit" class="btn_guardar"><i class="fas fa-save"></i> GUARDAR ATENCIÓN</button>
                <a href="panel_medico_principal.php" class="btn_cancelar"><i class="fas fa-times"></i> CANCELAR</a>
            </div>
        </form>
    </div>
</main>

</body>
</html>