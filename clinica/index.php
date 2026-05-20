<?php
require_once 'config/conexion_servidor.php';

$fecha_seleccionada = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$mostrar_cupos = false;
$especialidades = [];

if (isset($_GET['buscar'])) {
    $stmt = $conexion->prepare("
        SELECT 
            e.id_especialidad,
            e.nombre_especialidad,
            e.cupo_maximo_diario AS maximo,
            COALESCE(COUNT(c.id_cita), 0) AS citados,
            (e.cupo_maximo_diario - COALESCE(COUNT(c.id_cita), 0)) AS restantes,
            e.precio_consulta
        FROM especialidades_medicas e
        LEFT JOIN citas_programadas c ON e.id_especialidad = c.id_especialidad_cita 
            AND c.fecha_cita = ? 
            AND c.estado_cita != 'CANCELADA'
        WHERE e.estado_especialidad = 'ACTIVA'
        GROUP BY e.id_especialidad
    ");
    $stmt->execute([$fecha_seleccionada]);
    $especialidades = $stmt->fetchAll();
    $mostrar_cupos = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clínica Vitalis | Salud Moderna</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f0f4f8;
            color: #1a2a3a;
        }

        /* Contenedor principal */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* Header / Navbar */
        .navbar {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo i {
            font-size: 2rem;
            color: #2d6a4f;
        }

        .logo h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a3c34;
        }

        .logo span {
            color: #2d6a4f;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .btn-login {
            background: #2d6a4f;
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .btn-login:hover {
            background: #1b4d3e;
            transform: translateY(-2px);
        }

        /* Hero Section */
        .hero {
            text-align: center;
            padding: 60px 20px;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6d9 100%);
            border-radius: 30px;
            margin: 30px 0;
        }

        .hero h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1a3c34;
            margin-bottom: 16px;
        }

        .hero p {
            font-size: 1.2rem;
            color: #2d5a4a;
            margin-bottom: 24px;
        }

        .btn-agendar {
            background: #2d6a4f;
            color: white;
            border: none;
            padding: 14px 32px;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-agendar:hover {
            background: #1b4d3e;
            transform: translateY(-2px);
        }

        /* Buscador de fecha */
        .buscador {
            background: white;
            padding: 30px;
            border-radius: 24px;
            margin: 30px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .form-fecha {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            justify-content: center;
            flex-wrap: wrap;
        }

        .campo-fecha {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .campo-fecha label {
            font-weight: 600;
            color: #1a3c34;
        }

        .campo-fecha input {
            padding: 12px 16px;
            border: 2px solid #e0e8e5;
            border-radius: 16px;
            font-size: 1rem;
            width: 200px;
        }

        .btn-buscar {
            background: #1a3c34;
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 16px;
            cursor: pointer;
            font-weight: 600;
        }

        /* Tabla de especialidades */
        .tabla-container {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin: 30px 0;
        }

        .tabla-especialidades {
            width: 100%;
            border-collapse: collapse;
        }

        .tabla-especialidades th {
            background: #f5f8f6;
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: #1a3c34;
            border-bottom: 2px solid #e0e8e5;
        }

        .tabla-especialidades td {
            padding: 16px;
            border-bottom: 1px solid #eef2f0;
        }

        .tabla-especialidades tr:hover {
            background: #f9fffc;
        }

        .restante-disponible {
            color: #2d6a4f;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .restante-agotado {
            color: #dc3545;
            font-weight: 700;
        }

        .btn-cita {
            background: #2d6a4f;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-cita:hover {
            background: #1b4d3e;
        }

        .agotado-text {
            color: #dc3545;
            font-weight: 600;
        }

        .precio {
            color: #2d6a4f;
            font-weight: 600;
        }

        /* Sección de servicios (cards) */
        .servicios-section {
            margin: 60px 0 40px;
        }

        .servicios-title {
            text-align: center;
            font-size: 2rem;
            font-weight: 700;
            color: #1a3c34;
            margin-bottom: 40px;
        }

        .servicios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
        }

        .card-servicio {
            background: white;
            border-radius: 20px;
            padding: 30px 20px;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .card-servicio:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .card-icon {
            width: 70px;
            height: 70px;
            background: #e8f5e9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .card-icon i {
            font-size: 2rem;
            color: #2d6a4f;
        }

        .card-servicio h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: #1a3c34;
        }

        .card-servicio p {
            color: #5a6e66;
            margin-bottom: 15px;
        }

        .card-precio {
            font-weight: 700;
            color: #2d6a4f;
            font-size: 1.1rem;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            width: 90%;
            max-width: 450px;
            animation: modalIn 0.3s ease;
        }

        @keyframes modalIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            background: #2d6a4f;
            color: white;
            padding: 20px;
            border-radius: 24px 24px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close {
            font-size: 28px;
            cursor: pointer;
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1a3c34;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e8e5;
            border-radius: 12px;
            font-size: 1rem;
        }

        .btn-guardar {
            background: #2d6a4f;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            width: 100%;
            font-weight: 600;
            cursor: pointer;
        }

        .info-especialidad {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        /* Footer */
        footer {
            background: #1a3c34;
            color: white;
            text-align: center;
            padding: 30px;
            margin-top: 60px;
        }

        footer p {
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-content {
                flex-direction: column;
                text-align: center;
            }
            
            .hero h2 {
                font-size: 1.8rem;
            }
            
            .tabla-especialidades {
                font-size: 0.85rem;
            }
            
            .tabla-especialidades th,
            .tabla-especialidades td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container nav-content">
        <div class="logo">
            <i class="fas fa-heartbeat"></i>
            <h1>Clínica <span>Vitalis</span></h1>
        </div>
        <div class="nav-links">
            <button class="btn-login" onclick="abrirModalLogin()">
                <i class="fas fa-sign-in-alt"></i> INICIAR SESIÓN
            </button>
        </div>
    </div>
</nav>

<main class="container">
    <!-- Hero Section -->
    <div class="hero">
        <h2>Bienvenido a nuestra clínica</h2>
        <p>Atención médica moderna y rápida.</p>
        <button class="btn-agendar" onclick="scrollToBuscador()">
            <i class="fas fa-calendar-plus"></i> Agendar cita
        </button>
    </div>

    <!-- Buscador de fechas -->
    <div class="buscador" id="buscador">
        <form method="GET" class="form-fecha">
            <div class="campo-fecha">
                <label><i class="fas fa-calendar-alt"></i> Seleccione la fecha:</label>
                <input type="date" name="fecha" value="<?php echo $fecha_seleccionada; ?>" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <button type="submit" name="buscar" class="btn-buscar">
                <i class="fas fa-search"></i> BUSCAR
            </button>
        </form>
    </div>

    <?php if ($mostrar_cupos): ?>
    <div class="tabla-container">
        <table class="tabla-especialidades">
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
                <?php $contador = 1; foreach($especialidades as $esp): ?>
                <tr>
                    <td><?php echo $contador++; ?></td>
                    <td><strong><?php echo $esp['nombre_especialidad']; ?></strong></td>
                    <td><?php echo $esp['maximo']; ?></td>
                    <td><?php echo $esp['citados']; ?></td>
                    <td class="<?php echo $esp['restantes'] > 0 ? 'restante-disponible' : 'restante-agotado'; ?>">
                        <?php echo $esp['restantes']; ?>
                    </td>
                    <td class="precio">$<?php echo number_format($esp['precio_consulta'], 2); ?> USD</td>
                    <td>
                        <?php if ($esp['restantes'] > 0): ?>
                            <button class="btn-cita" onclick="abrirModalCita(
                                <?php echo $esp['id_especialidad']; ?>,
                                '<?php echo $esp['nombre_especialidad']; ?>',
                                '<?php echo $fecha_seleccionada; ?>',
                                <?php echo $esp['precio_consulta']; ?>
                            )">
                                <i class="fas fa-calendar-plus"></i> RESERVAR
                            </button>
                        <?php else: ?>
                            <span class="agotado-text"><i class="fas fa-times-circle"></i> AGOTADO</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Sección de Servicios (Cards) -->
    <div class="servicios-section">
        <h2 class="servicios-title">Nuestros Servicios</h2>
        <div class="servicios-grid">
            <div class="card-servicio">
                <div class="card-icon"><i class="fas fa-stethoscope"></i></div>
                <h3>Medicina General</h3>
                <p>Atención integral para toda la familia</p>
                <div class="card-precio">$35 USD</div>
            </div>
            <div class="card-servicio">
                <div class="card-icon"><i class="fas fa-tooth"></i></div>
                <h3>Odontología</h3>
                <p>Sonrisa saludable y radiante</p>
                <div class="card-precio">$50 USD</div>
            </div>
            <div class="card-servicio">
                <div class="card-icon"><i class="fas fa-child"></i></div>
                <h3>Pediatría</h3>
                <p>Cuidado especial para tus hijos</p>
                <div class="card-precio">$40 USD</div>
            </div>
            <div class="card-servicio">
                <div class="card-icon"><i class="fas fa-female"></i></div>
                <h3>Obstetricia</h3>
                <p>Atención prenatal y postnatal</p>
                <div class="card-precio">$60 USD</div>
            </div>
        </div>
    </div>
</main>

<footer>
    <div class="container">
        <p>© 2024 Clínica Vitalis | Cuidando tu salud con excelencia</p>
    </div>
</footer>

<!-- Modal para reservar cita -->
<div id="modalCita" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-calendar-check"></i> Reservar Cita</h3>
            <span class="close" onclick="cerrarModalCita()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="infoEspecialidad" class="info-especialidad"></div>
            <form id="formReserva" method="POST" action="procesar_reserva.php">
                <input type="hidden" name="id_especialidad" id="campo_id_especialidad">
                <input type="hidden" name="fecha_cita" id="campo_fecha_cita">
                <input type="hidden" name="precio" id="campo_precio">
                
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> DNI:</label>
                    <input type="text" name="dni" placeholder="Ej: 12345678" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nombre completo:</label>
                    <input type="text" name="nombre" placeholder="Nombres y apellidos" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Teléfono:</label>
                    <input type="tel" name="telefono" placeholder="Ej: 987654321" required>
                </div>
                <button type="submit" class="btn-guardar"><i class="fas fa-save"></i> Guardar Cita</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Login -->
<div id="modalLogin" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-lock"></i> Iniciar Sesión</h3>
            <span class="close" onclick="cerrarModalLogin()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Usuario:</label>
                    <input type="text" name="usuario" placeholder="Ingrese su usuario" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Contraseña:</label>
                    <input type="password" name="password" placeholder="Ingrese su contraseña" required>
                </div>
                <button type="submit" class="btn-guardar"><i class="fas fa-sign-in-alt"></i> Ingresar</button>
            </form>
        </div>
    </div>
</div>

<script>
    function scrollToBuscador() {
        document.getElementById('buscador').scrollIntoView({ behavior: 'smooth' });
    }

    function abrirModalCita(id, nombre, fecha, precio) {
        document.getElementById('campo_id_especialidad').value = id;
        document.getElementById('campo_fecha_cita').value = fecha;
        document.getElementById('campo_precio').value = precio;
        document.getElementById('infoEspecialidad').innerHTML = `
            <strong>${nombre}</strong><br>
            Fecha: ${fecha}<br>
            Precio: $${precio} USD
        `;
        document.getElementById('modalCita').style.display = 'flex';
    }

    function cerrarModalCita() {
        document.getElementById('modalCita').style.display = 'none';
    }

    function abrirModalLogin() {
        document.getElementById('modalLogin').style.display = 'flex';
    }

    function cerrarModalLogin() {
        document.getElementById('modalLogin').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
</script>

</body>
</html>