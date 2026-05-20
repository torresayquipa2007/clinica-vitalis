<?php
require_once '../config/conexion_servidor.php';

if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol_usuario'] != 'CAJERO' && $_SESSION['rol_usuario'] != 'ADMINISTRADOR')) {
    header('Location: ../publico/pagina_principal.php');
    exit();
}

$fecha_seleccionada = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');

$stmt = $conexion->prepare("
    SELECT 
        c.id_cita,
        c.dni_paciente_cita,
        c.nombre_paciente_cita,
        c.telefono_paciente_cita,
        c.fecha_cita,
        c.hora_cita,
        c.estado_cita,
        c.monto_cita,
        e.nombre_especialidad,
        e.precio_consulta,
        CASE WHEN c.estado_cita = 'PENDIENTE_PAGO' THEN 'DEBE' ELSE 'PAGADO' END AS estado_cobro
    FROM citas_programadas c
    JOIN especialidades_medicas e ON c.id_especialidad_cita = e.id_especialidad
    WHERE c.fecha_cita = ?
    ORDER BY c.id_cita
");
$stmt->execute([$fecha_seleccionada]);
$citas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Pacientes por Fecha</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/estilos_sistema.css">
</head>
<body>
    <header class="cabecera_principal admin_header">
        <div class="contenedor_central">
            <div class="marca_sitio">
                <i class="fas fa-list"></i>
                <h2>LISTADO DE PACIENTES</h2>
            </div>
            <div class="info_usuario">
                <i class="fas fa-user-tie"></i>
                <span><?php echo $_SESSION['nombre_usuario']; ?></span>
                <a href="../auth/finalizar_sesion.php" class="btn_cerrar"><i class="fas fa-sign-out-alt"></i> CERRAR SESIÓN</a>
            </div>
        </div>
    </header>

    <main class="contenedor_central">
        <div class="filtros_fecha">
            <form method="GET" class="formulario_fecha">
                <div class="campo_fecha">
                    <label><i class="fas fa-calendar"></i> Seleccionar Fecha:</label>
                    <input type="date" name="fecha" value="<?php echo $fecha_seleccionada; ?>" required>
                </div>
                <button type="submit" class="btn_buscar"><i class="fas fa-search"></i> BUSCAR</button>
            </form>
        </div>

        <div class="tabla_container">
            <table class="tabla_citas">
                <thead>
                    <tr>
                        <th>ID CITA</th>
                        <th>PACIENTE</th>
                        <th>DNI</th>
                        <th>TELÉFONO</th>
                        <th>ESPECIALIDAD</th>
                        <th>HORA</th>
                        <th>MONTO</th>
                        <th>ESTADO</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($citas as $cita): ?>
                    <tr>
                        <td><?php echo $cita['id_cita']; ?></td>
                        <td><?php echo htmlspecialchars($cita['nombre_paciente_cita']); ?></td>
                        <td><?php echo $cita['dni_paciente_cita']; ?></td>
                        <td><?php echo $cita['telefono_paciente_cita']; ?></td>
                        <td><?php echo $cita['nombre_especialidad']; ?></td>
                        <td><?php echo substr($cita['hora_cita'], 0, 5); ?> Hs</td>
                        <td>$<?php echo number_format($cita['precio_consulta'], 2); ?> USD</td>
                        <td class="estado_<?php echo $cita['estado_cobro'] == 'DEBE' ? 'debe' : 'pagado'; ?>">
                            <?php echo $cita['estado_cobro']; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>