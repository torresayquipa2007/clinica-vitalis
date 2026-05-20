<?php
require_once '../config/conexion_servidor.php';
require_once '../config/funciones_auxiliares.php';

if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol_usuario'] != 'CAJERO' && $_SESSION['rol_usuario'] != 'ADMINISTRADOR')) {
    header('Location: ../publico/pagina_principal.php');
    exit();
}

$fecha_actual = date('Y-m-d');
$nombre_cajero = $_SESSION['nombre_usuario'];

$stmt = $conexion->prepare("
    SELECT 
        c.id_cita,
        c.dni_paciente_cita,
        c.nombre_paciente_cita,
        c.telefono_paciente_cita,
        c.fecha_cita,
        c.estado_cita,
        c.monto_cita,
        e.nombre_especialidad,
        e.id_especialidad,
        e.precio_consulta
    FROM citas_programadas c
    JOIN especialidades_medicas e ON c.id_especialidad_cita = e.id_especialidad
    WHERE c.fecha_cita = ? AND c.estado_cita != 'CANCELADA'
    ORDER BY c.id_cita
");
$stmt->execute([$fecha_actual]);
$pacientes_hoy = $stmt->fetchAll();

$total_deben = 0;
$total_pagaron = 0;
foreach ($pacientes_hoy as $paciente) {
    if ($paciente['estado_cita'] == 'PENDIENTE_PAGO') $total_deben++;
    if ($paciente['estado_cita'] == 'PAGADA') $total_pagaron++;
}
$total_citados = $total_deben + $total_pagaron;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Administrativo - Clínica Vitalis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos_sistema.css">
</head>
<body>

<header class="cabecera_principal admin_header">
    <div class="contenedor_central">
        <div class="marca_sitio">
            <i class="fas fa-cash-register"></i>
            <h2>MÓDULO ADMINISTRATIVO / CAJA</h2>
        </div>
        <div class="info_usuario">
            <i class="fas fa-user-tie"></i>
            <span><?php echo $nombre_cajero; ?></span>
            <a href="../auth/finalizar_sesion.php" class="btn_cerrar"><i class="fas fa-sign-out-alt"></i> CERRAR SESIÓN</a>
        </div>
    </div>
</header>

<main class="contenedor_central">
    <div class="fecha_trabajo">
        <h3><i class="fas fa-calendar-day"></i> PACIENTES DEL DÍA: <?php echo date('d/m/Y'); ?></h3>
    </div>

    <div class="tabla_pacientes">
        <table class="tabla_citas">
            <thead>
                <tr>
                    <th>ITEM</th>
                    <th>PACIENTE</th>
                    <th>FECHA CITA</th>
                    <th>ESPECIALIDAD</th>
                    <th>MONTO</th>
                    <th>ESTADO</th>
                    <th>ACCIÓN</th>
                </tr>
            </thead>
            <tbody>
                <?php $contador = 1; foreach($pacientes_hoy as $paciente): ?>
                <tr>
                    <td><?php echo str_pad($contador++, 2, '0', STR_PAD_LEFT); ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($paciente['nombre_paciente_cita']); ?></strong><br>
                        <small>DNI: <?php echo $paciente['dni_paciente_cita']; ?></small><br>
                        <small>📞 <?php echo $paciente['telefono_paciente_cita']; ?></small>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($paciente['fecha_cita'])); ?></td>
                    <td><?php echo $paciente['nombre_especialidad']; ?></td>
                    <td>$<?php echo number_format($paciente['precio_consulta'], 2); ?> USD</td>
                    <td class="estado_<?php echo $paciente['estado_cita'] == 'PENDIENTE_PAGO' ? 'debe' : 'pagado'; ?>">
                        <?php echo $paciente['estado_cita'] == 'PENDIENTE_PAGO' ? 'DEBE' : 'PAGADO'; ?>
                    </td>
                    <td>
                        <?php if($paciente['estado_cita'] == 'PENDIENTE_PAGO'): ?>
                            <button class="btn_cobrar" onclick="abrirModalCobro(
                                <?php echo $paciente['id_cita']; ?>,
                                '<?php echo addslashes($paciente['nombre_paciente_cita']); ?>',
                                <?php echo $paciente['precio_consulta']; ?>,
                                <?php echo $paciente['id_especialidad']; ?>
                            )">
                                <i class="fas fa-money-bill-wave"></i> COBRAR
                            </button>
                        <?php else: ?>
                            <span class="texto_pagado"><i class="fas fa-check-circle"></i> PAGADO</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($pacientes_hoy)): ?>
                <tr class="fila_vacia">
                    <td colspan="7">No hay citas programadas para hoy</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="estadisticas_caja">
        <div class="tarjeta_estadistica">
            <i class="fas fa-hourglass-half"></i>
            <div class="numero_estadistica"><?php echo $total_deben; ?></div>
            <div class="texto_estadistica">DEBEN</div>
        </div>
        <div class="tarjeta_estadistica exito">
            <i class="fas fa-check-circle"></i>
            <div class="numero_estadistica"><?php echo $total_pagaron; ?></div>
            <div class="texto_estadistica">PAGARON</div>
        </div>
        <div class="tarjeta_estadistica total">
            <i class="fas fa-users"></i>
            <div class="numero_estadistica"><?php echo $total_citados; ?></div>
            <div class="texto_estadistica">TOTAL CITADOS</div>
        </div>
    </div>
</main>

<!-- Modal para realizar cobro -->
<div id="modal_cobro" class="ventana_modal">
    <div class="contenido_modal">
        <div class="cabecera_modal">
            <h3><i class="fas fa-cash-register"></i> REGISTRAR COBRO</h3>
            <span class="cerrar_modal" onclick="cerrarModalCobro()">&times;</span>
        </div>
        <div id="info_cobro" class="info_cobro"></div>
        <form id="formulario_cobro" method="POST" action="registrar_pago_cita.php">
            <input type="hidden" name="id_cita_cobro" id="campo_id_cita">
            <input type="hidden" name="monto_cobro" id="campo_monto">
            <input type="hidden" name="id_especialidad_cobro" id="campo_especialidad">
            
            <div class="campo_formulario">
                <label><i class="fas fa-credit-card"></i> Método de Pago:</label>
                <select name="metodo_pago" required>
                    <option value="EFECTIVO">💵 Efectivo</option>
                    <option value="TARJETA">💳 Tarjeta de Crédito/Débito</option>
                    <option value="TRANSFERENCIA">🏦 Transferencia Bancaria</option>
                </select>
            </div>
            
            <div class="campo_formulario">
                <label><i class="fas fa-stethoscope"></i> Asignar Médico (opcional):</label>
                <select name="id_medico_asignado">
                    <option value="">-- Seleccionar Médico --</option>
                    <?php
                    $stmt_medicos = $conexion->prepare("SELECT id_trabajador, nombre_trabajador FROM trabajadores_sistema WHERE tipo_trabajador = 'MEDICO' AND estado_trabajador = 'ACTIVO'");
                    $stmt_medicos->execute();
                    while($medico = $stmt_medicos->fetch()):
                    ?>
                    <option value="<?php echo $medico['id_trabajador']; ?>">Dr. <?php echo $medico['nombre_trabajador']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <button type="submit" class="btn_guardar"><i class="fas fa-check-circle"></i> CONFIRMAR PAGO</button>
        </form>
    </div>
</div>

<script src="../js/scripts_interfaz.js"></script>
<script>
function abrirModalCobro(id_cita, nombre_paciente, monto, id_especialidad) {
    document.getElementById('campo_id_cita').value = id_cita;
    document.getElementById('campo_monto').value = monto;
    document.getElementById('campo_especialidad').value = id_especialidad;
    document.getElementById('info_cobro').innerHTML = `
        <div class="datos_cobro">
            <p><strong>Paciente:</strong> ${nombre_paciente}</p>
            <p><strong>Monto a pagar:</strong> $${monto} USD</p>
        </div>
    `;
    document.getElementById('modal_cobro').style.display = 'flex';
}

function cerrarModalCobro() {
    document.getElementById('modal_cobro').style.display = 'none';
}
</script>
</body>
</html>