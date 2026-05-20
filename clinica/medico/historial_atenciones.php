<?php
require_once '../config/conexion_servidor.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 'MEDICO') {
    header('Location: ../publico/pagina_principal.php');
    exit();
}

$id_medico = $_SESSION['id_usuario'];
$dni_buscar = isset($_GET['dni']) ? $_GET['dni'] : '';

$historial = [];
if (!empty($dni_buscar)) {
    $stmt = $conexion->prepare("
        SELECT h.*, t.nombre_trabajador as medico_nombre
        FROM historias_clinicas_pacientes h
        JOIN trabajadores_sistema t ON h.id_medico_atendio = t.id_trabajador
        WHERE h.dni_paciente_atencion = ?
        ORDER BY h.fecha_atencion DESC
    ");
    $stmt->execute([$dni_buscar]);
    $historial = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial Clínico - Vitalis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos_sistema.css">
</head>
<body>
    <header class="cabecera_principal medico_header">
        <div class="contenedor_central">
            <div class="marca_sitio">
                <i class="fas fa-history"></i>
                <h2>HISTORIAL CLÍNICO</h2>
            </div>
            <div class="info_usuario">
                <i class="fas fa-user-md"></i>
                <span>Dr. <?php echo $_SESSION['nombre_usuario']; ?></span>
                <a href="../auth/finalizar_sesion.php" class="btn_cerrar"><i class="fas fa-sign-out-alt"></i> CERRAR SESIÓN</a>
            </div>
        </div>
    </header>

    <main class="contenedor_central">
        <div class="buscador_paciente">
            <form method="GET" class="formulario_busqueda">
                <div class="campo_busqueda">
                    <label><i class="fas fa-id-card"></i> DNI del Paciente:</label>
                    <input type="text" name="dni" placeholder="Ingrese DNI" value="<?php echo htmlspecialchars($dni_buscar); ?>" required>
                </div>
                <button type="submit" class="btn_buscar"><i class="fas fa-search"></i> BUSCAR HISTORIAL</button>
            </form>
        </div>

        <?php if (!empty($historial)): ?>
        <div class="historial_container">
            <h3><i class="fas fa-folder-open"></i> Historial de Atenciones</h3>
            <?php foreach($historial as $registro): ?>
            <div class="tarjeta_historial">
                <div class="historial_header">
                    <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($registro['fecha_atencion'])); ?></span>
                    <span><i class="fas fa-clock"></i> <?php echo substr($registro['hora_atencion'], 0, 5); ?> Hs</span>
                    <span><i class="fas fa-user-md"></i> Dr. <?php echo $registro['medico_nombre']; ?></span>
                </div>
                <div class="historial_body">
                    <p><strong>Motivo:</strong> <?php echo nl2br(htmlspecialchars($registro['motivo_consulta'])); ?></p>
                    <p><strong>Tratamiento:</strong> <?php echo nl2br(htmlspecialchars($registro['tratamiento_indicado'])); ?></p>
                    <p><strong>Medicamentos:</strong> <?php echo nl2br(htmlspecialchars($registro['medicamentos_recetados'])); ?></p>
                    <p><strong>Observaciones:</strong> <?php echo nl2br(htmlspecialchars($registro['observaciones_medicas'])); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php elseif(!empty($dni_buscar)): ?>
        <div class="alert_info">No se encontraron atenciones para el DNI ingresado</div>
        <?php endif; ?>
    </main>
</body>
</html>