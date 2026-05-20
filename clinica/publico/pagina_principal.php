<?php
require_once '../config/conexion_servidor.php';

$fecha_seleccionada = isset($_GET['fecha_buscar']) ? $_GET['fecha_buscar'] : date('Y-m-d');
$mostrar_cupos = false;
$lista_especialidades = [];

if (isset($_GET['consultar_cupos'])) {
    $stmt = $conexion->prepare("CALL obtener_cupos_disponibles(?)");
    $stmt->execute([$fecha_seleccionada]);
    $lista_especialidades = $stmt->fetchAll();
    $mostrar_cupos = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Clínica Vitalis - Reserva de Citas Médicas</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos_sistema.css">
</head>
<body>

<header class="cabecera_principal">
    <div class="contenedor_central">
        <div class="marca_sitio">
            <i class="fas fa-heartbeat"></i>
            <h1>Clínica <span>Vitalis</span></h1>
        </div>
        <button class="btn_iniciar_sesion" onclick="abrirModalLogin()">
            <i class="fas fa-sign-in-alt"></i> INICIAR SESIÓN
        </button>
    </div>
</header>

<main class="contenedor_central">
    <div class="hero_reservas">
        <h2>📋 Sistema de Reserva de Citas</h2>
        <p>Seleccione una fecha para ver los cupos disponibles por especialidad</p>
    </div>

    <div class="buscador_fechas">
        <form method="GET" class="formulario_busqueda">
            <div class="campo_fecha">
                <label><i class="fas fa-calendar-alt"></i> SELECCIONE LA FECHA:</label>
                <input type="date" name="fecha_buscar" value="<?php echo $fecha_seleccionada; ?>" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <button type="submit" name="consultar_cupos" class="btn_buscar">
                <i class="fas fa-search"></i> BUSCAR
            </button>
        </form>
    </div>

    <?php if ($mostrar_cupos): ?>
    <div class="tabla_cupos">
        <table class="tabla_especialidades">
            <thead>
                <tr>
                    <th>ITEM</th>
                    <th>ESPECIALIDAD</th>
                    <th>MAX</th>
                    <th>CITADOS</th>
                    <th>RESTANTES</th>
                    <th>PRECIO</th>
                    <th>ACCIÓN</th>
                </tr>
            </thead>
            <tbody>
                <?php $numeracion = 1; foreach($lista_especialidades as $especialidad): ?>
                <tr>
                    <td><?php echo $numeracion++; ?></td>
                    <td><strong><?php echo $especialidad['nombre_especialidad']; ?></strong></td>
                    <td><?php echo $especialidad['maximo_cupos']; ?></td>
                    <td><?php echo $especialidad['citas_ocupadas']; ?></td>
                    <td class="cupo_<?php echo $especialidad['cupos_restantes'] > 0 ? 'disponible' : 'agotado'; ?>">
                        <?php echo $especialidad['cupos_restantes']; ?>
                    </td>
                    <td>$<?php echo number_format($especialidad['precio_consulta'], 2); ?> USD</td>
                    <td>
                        <?php if ($especialidad['cupos_restantes'] > 0): ?>
                            <button class="btn_reservar" onclick="abrirModalReserva(
                                <?php echo $especialidad['id_especialidad']; ?>,
                                '<?php echo $especialidad['nombre_especialidad']; ?>',
                                '<?php echo $fecha_seleccionada; ?>',
                                <?php echo $especialidad['precio_consulta']; ?>
                            )">
                                <i class="fas fa-calendar-plus"></i> REALIZAR CITA
                            </button>
                        <?php else: ?>
                            <span class="tag_agotado"><i class="fas fa-times-circle"></i> AGOTADAS</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>

<!-- Modal: Reservar Cita -->
<div id="modal_reserva" class="ventana_modal">
    <div class="contenido_modal">
        <div class="cabecera_modal">
            <h3><i class="fas fa-notes-medical"></i> REGISTRAR NUEVA CITA</h3>
            <span class="cerrar_modal" onclick="cerrarModalReserva()">&times;</span>
        </div>
        <form id="formulario_reserva" method="POST" action="procesar_reserva_cliente.php">
            <input type="hidden" name="id_especialidad" id="campo_id_especialidad">
            <input type="hidden" name="fecha_cita" id="campo_fecha_cita">
            <input type="hidden" name="precio_cita" id="campo_precio_cita">
            
            <div id="info_especialidad_modal" class="info_especialidad"></div>
            
            <div class="campo_formulario">
                <label><i class="fas fa-id-card"></i> DNI del Paciente:</label>
                <input type="text" name="dni_paciente" id="campo_dni" placeholder="Ej: 12345678" required>
            </div>
            <div class="campo_formulario">
                <label><i class="fas fa-user"></i> Nombre Completo:</label>
                <input type="text" name="nombre_paciente" id="campo_nombre" placeholder="Nombres y apellidos" required>
            </div>
            <div class="campo_formulario">
                <label><i class="fas fa-phone"></i> Teléfono de Contacto:</label>
                <input type="tel" name="telefono_paciente" id="campo_telefono" placeholder="Ej: 987654321" required>
            </div>
            
            <button type="submit" class="btn_guardar"><i class="fas fa-save"></i> GUARDAR CITA</button>
        </form>
    </div>
</div>

<!-- Modal: Iniciar Sesión -->
<div id="modal_login" class="ventana_modal">
    <div class="contenido_modal modal_login">
        <div class="cabecera_modal">
            <h3><i class="fas fa-lock"></i> ACCESO PERSONAL</h3>
            <span class="cerrar_modal" onclick="cerrarModalLogin()">&times;</span>
        </div>
        <form method="POST" action="../auth/validar_acceso_empleado.php">
            <div class="campo_formulario">
                <label><i class="fas fa-user-circle"></i> Usuario:</label>
                <input type="text" name="usuario_acceso" placeholder="Ingrese su usuario" required>
            </div>
            <div class="campo_formulario">
                <label><i class="fas fa-key"></i> Contraseña:</label>
                <input type="password" name="clave_acceso" placeholder="Ingrese su contraseña" required>
            </div>
            <button type="submit" class="btn_guardar"><i class="fas fa-sign-in-alt"></i> INGRESAR</button>
        </form>
    </div>
</div>

<script src="../js/scripts_interfaz.js"></script>
</body>
</html>