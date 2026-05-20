<?php
require_once '../config/conexion_servidor.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 'MEDICO') {
    header('Location: ../publico/pagina_principal.php');
    exit();
}

$id_medico = $_SESSION['id_usuario'];
$nombre_medico = $_SESSION['nombre_usuario'];
$especialidad_medico = $_SESSION['especialidad_medico'];
$fecha_actual = date('Y-m-d');

// Obtener nombre de la especialidad
$stmt = $conexion->prepare("SELECT nombre_especialidad FROM especialidades_medicas WHERE id_especialidad = ?");
$stmt->execute([$especialidad_medico]);
$especialidad_nombre = $stmt->fetchColumn();

// Obtener pacientes pagados de su especialidad
$stmt = $conexion->prepare("
    SELECT 
        c.id_cita,
        c.dni_paciente_cita,
        c.nombre_paciente_cita,
        c.telefono_paciente_cita,
        c.fecha_cita,
        c.estado_cita,
        c.monto_cita,
        e.nombre_especialidad
    FROM citas_programadas c
    JOIN especialidades_medicas e ON c.id_especialidad_cita = e.id_especialidad
    WHERE c.fecha_cita = ? AND c.id_especialidad_cita = ? AND c.estado_cita IN ('PAGADA', 'ATENDIDA')
    ORDER BY FIELD(c.estado_cita, 'PAGADA', 'ATENDIDA'), c.id_cita
");
$stmt->execute([$fecha_actual, $especialidad_medico]);
$pacientes_dia = $stmt->fetchAll();

$total_por_atender = 0;
$total_atendidos = 0;
foreach ($pacientes_dia as $paciente) {
    if ($paciente['estado_cita'] == 'PAGADA') $total_por_atender++;
    if ($paciente['estado_cita'] == 'ATENDIDA') $total_atendidos++;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Médico - Clínica Vitalis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos_sistema.css">
</head>
<body>

<header class="cabecera_principal medico_header">
    <div class="contenedor_central">
        <div class="marca_sitio">
            <i class="fas fa-stethoscope"></i>
            <h2>MÓDULO MÉDICO</h2>
        </div>
        <div class="info_usuario">
            <i class="fas fa-user-md"></i>
            <span>Dr. <?php echo $nombre_medico; ?></span>
            <a href="../auth/finalizar_sesion.php" class="btn_cerrar"><i class="fas fa-sign-out-alt"></i> CERRAR SESIÓN</a>
        </div>
    </div>
</header>

<main class="contenedor_central">
    <div class="info_medico">
        <div class="medico_datos">
            <i class="fas fa-hospital-user"></i>
            <div>
                <h3>Dr(a). <?php echo $nombre_medico; ?></h3>
                <p>Especialidad: <strong><?php echo $especialidad_nombre; ?></strong></p>
            </div>
        </div>
    </div>

    <div class="tabla_pacientes_medico">
        <table class="tabla_citas">
            <thead>
                <tr>
                    <th>ITEM</th>
                    <th>PACIENTE</th>
                    <th>FECHA CITA</th>
                    <th>ESTADO</th>
                    <th>ACCIÓN</th>
                </tr>
            </thead>
            <tbody>
                <?php $contador = 1; foreach($pacientes_dia as $paciente): ?>
                <tr class="fila_<?php echo $paciente['estado_cita'] == 'PAGADA' ? 'pendiente' : 'atendido'; ?>">
                    <td><?php echo str_pad($contador++, 2, '0', STR_PAD_LEFT); ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($paciente['nombre_paciente_cita']); ?></strong><br>
                        <small>DNI: <?php echo $paciente['dni_paciente_cita']; ?></small><br>
                        <small>📞 <?php echo $paciente['telefono_paciente_cita']; ?></small>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($paciente['fecha_cita'])); ?></td>
                    <td class="estado_<?php echo $paciente['estado_cita'] == 'PAGADA' ? 'por_atender' : 'atendido'; ?>">
                        <?php echo $paciente['estado_cita'] == 'PAGADA' ? 'PENDIENTE' : 'ATENDIDO'; ?>
                    </td>
                    <td>
                        <?php if($paciente['estado_cita'] == 'PAGADA'): ?>
                            <a href="guardar_atencion_paciente.php?id_cita=<?php echo $paciente['id_cita']; ?>" class="btn_atender">
                                <i class="fas fa-notes-medical"></i> ATENDER
                            </a>
                        <?php else: ?>
                            <span class="texto_atendido"><i class="fas fa-check-circle"></i> ATENDIDO</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($pacientes_dia)): ?>
                <tr class="fila_vacia">
                    <td colspan="5">No hay pacientes asignados para hoy</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="estadisticas_medico">
        <div class="tarjeta_estadistica warning">
            <i class="fas fa-hourglass-half"></i>
            <div class="numero_estadistica"><?php echo $total_por_atender; ?></div>
            <div class="texto_estadistica">POR ATENDER</div>
        </div>
        <div class="tarjeta_estadistica exito">
            <i class="fas fa-check-double"></i>
            <div class="numero_estadistica"><?php echo $total_atendidos; ?></div>
            <div class="texto_estadistica">ATENDIDOS</div>
        </div>
        <div class="tarjeta_estadistica total">
            <i class="fas fa-users"></i>
            <div class="numero_estadistica"><?php echo $total_por_atender + $total_atendidos; ?></div>
            <div class="texto_estadistica">TOTAL</div>
        </div>
    </div>
</main>

<script src="../js/scripts_interfaz.js"></script>
</body>
</html>