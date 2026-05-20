-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 20-05-2026 a las 02:35:28
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `clinica_vitalis`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `obtener_cupos_disponibles` (IN `fecha_consulta` DATE)   BEGIN
    SELECT 
        e.id_especialidad,
        e.nombre_especialidad,
        e.cupo_maximo_diario AS maximo_cupos,
        COALESCE(COUNT(c.id_cita), 0) AS citas_ocupadas,
        (e.cupo_maximo_diario - COALESCE(COUNT(c.id_cita), 0)) AS cupos_restantes,
        e.precio_consulta
    FROM especialidades_medicas e
    LEFT JOIN citas_programadas c ON e.id_especialidad = c.id_especialidad_cita 
        AND c.fecha_cita = fecha_consulta 
        AND c.estado_cita != 'CANCELADA'
    WHERE e.estado_especialidad = 'ACTIVA'
    GROUP BY e.id_especialidad;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas_programadas`
--

CREATE TABLE `citas_programadas` (
  `id_cita` int(11) NOT NULL,
  `dni_paciente_cita` varchar(20) NOT NULL,
  `nombre_paciente_cita` varchar(100) NOT NULL,
  `telefono_paciente_cita` varchar(20) DEFAULT NULL,
  `id_especialidad_cita` int(11) NOT NULL,
  `fecha_cita` date NOT NULL,
  `hora_cita` time DEFAULT '09:00:00',
  `estado_cita` enum('PENDIENTE_PAGO','PAGADA','ATENDIDA','CANCELADA') DEFAULT 'PENDIENTE_PAGO',
  `monto_cita` decimal(10,2) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cobros_realizados`
--

CREATE TABLE `cobros_realizados` (
  `id_cobro` int(11) NOT NULL,
  `id_cita_relacionada` int(11) NOT NULL,
  `id_cajero_registro` int(11) NOT NULL,
  `id_especialidad_cobro` int(11) NOT NULL,
  `id_medico_asignado` int(11) DEFAULT NULL,
  `fecha_cobro` date NOT NULL,
  `hora_cobro` time NOT NULL,
  `monto_pagado` decimal(10,2) NOT NULL,
  `estado_debe` enum('SI','NO') DEFAULT 'NO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `especialidades_medicas`
--

CREATE TABLE `especialidades_medicas` (
  `id_especialidad` int(11) NOT NULL,
  `nombre_especialidad` varchar(60) NOT NULL,
  `cupo_maximo_diario` int(11) NOT NULL DEFAULT 10,
  `precio_consulta` decimal(10,2) NOT NULL,
  `estado_especialidad` enum('ACTIVA','INACTIVA') DEFAULT 'ACTIVA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `especialidades_medicas`
--

INSERT INTO `especialidades_medicas` (`id_especialidad`, `nombre_especialidad`, `cupo_maximo_diario`, `precio_consulta`, `estado_especialidad`) VALUES
(1, 'MEDICINA GENERAL', 10, 35.00, 'ACTIVA'),
(2, 'ODONTOLOGÍA', 12, 50.00, 'ACTIVA'),
(3, 'PEDIATRÍA', 10, 40.00, 'ACTIVA'),
(4, 'OBSTETRICIA', 8, 60.00, 'ACTIVA'),
(5, 'CARDIOLOGÍA', 8, 70.00, 'ACTIVA'),
(6, 'DERMATOLOGÍA', 10, 55.00, 'ACTIVA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historias_clinicas_pacientes`
--

CREATE TABLE `historias_clinicas_pacientes` (
  `id_historia` int(11) NOT NULL,
  `dni_paciente_atencion` varchar(20) NOT NULL,
  `id_medico_atendio` int(11) NOT NULL,
  `fecha_atencion` date NOT NULL,
  `hora_atencion` time NOT NULL,
  `motivo_consulta` text DEFAULT NULL,
  `tratamiento_indicado` text DEFAULT NULL,
  `medicamentos_recetados` text DEFAULT NULL,
  `observaciones_medicas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes_registrados`
--

CREATE TABLE `pacientes_registrados` (
  `id_paciente` int(11) NOT NULL,
  `dni_paciente` varchar(20) NOT NULL,
  `nombre_paciente` varchar(100) NOT NULL,
  `telefono_paciente` varchar(20) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `sexo_paciente` enum('MASCULINO','FEMENINO','OTRO') DEFAULT NULL,
  `direccion_paciente` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `trabajadores_sistema`
--

CREATE TABLE `trabajadores_sistema` (
  `id_trabajador` int(11) NOT NULL,
  `dni_trabajador` varchar(20) NOT NULL,
  `nombre_trabajador` varchar(100) NOT NULL,
  `tipo_trabajador` enum('ADMINISTRADOR','MEDICO','CAJERO') NOT NULL,
  `especialidad_asignada` int(11) DEFAULT NULL,
  `login_acceso` varchar(50) NOT NULL,
  `password_acceso` varchar(255) NOT NULL,
  `estado_trabajador` enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `trabajadores_sistema`
--

INSERT INTO `trabajadores_sistema` (`id_trabajador`, `dni_trabajador`, `nombre_trabajador`, `tipo_trabajador`, `especialidad_asignada`, `login_acceso`, `password_acceso`, `estado_trabajador`) VALUES
(1, '12345678', 'JUAN LUIS LOPEZ', 'CAJERO', NULL, 'cajero', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVO'),
(2, '87654321', 'ANDREE GARCIA', 'MEDICO', 1, 'medico', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVO'),
(3, '11111111', 'ADMIN SISTEMA', 'ADMINISTRADOR', NULL, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVO');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `citas_programadas`
--
ALTER TABLE `citas_programadas`
  ADD PRIMARY KEY (`id_cita`),
  ADD KEY `id_especialidad_cita` (`id_especialidad_cita`);

--
-- Indices de la tabla `cobros_realizados`
--
ALTER TABLE `cobros_realizados`
  ADD PRIMARY KEY (`id_cobro`),
  ADD KEY `id_cita_relacionada` (`id_cita_relacionada`),
  ADD KEY `id_cajero_registro` (`id_cajero_registro`),
  ADD KEY `id_especialidad_cobro` (`id_especialidad_cobro`),
  ADD KEY `id_medico_asignado` (`id_medico_asignado`);

--
-- Indices de la tabla `especialidades_medicas`
--
ALTER TABLE `especialidades_medicas`
  ADD PRIMARY KEY (`id_especialidad`),
  ADD UNIQUE KEY `nombre_especialidad` (`nombre_especialidad`);

--
-- Indices de la tabla `historias_clinicas_pacientes`
--
ALTER TABLE `historias_clinicas_pacientes`
  ADD PRIMARY KEY (`id_historia`),
  ADD KEY `id_medico_atendio` (`id_medico_atendio`);

--
-- Indices de la tabla `pacientes_registrados`
--
ALTER TABLE `pacientes_registrados`
  ADD PRIMARY KEY (`id_paciente`),
  ADD UNIQUE KEY `dni_paciente` (`dni_paciente`);

--
-- Indices de la tabla `trabajadores_sistema`
--
ALTER TABLE `trabajadores_sistema`
  ADD PRIMARY KEY (`id_trabajador`),
  ADD UNIQUE KEY `dni_trabajador` (`dni_trabajador`),
  ADD UNIQUE KEY `login_acceso` (`login_acceso`),
  ADD KEY `especialidad_asignada` (`especialidad_asignada`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas_programadas`
--
ALTER TABLE `citas_programadas`
  MODIFY `id_cita` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cobros_realizados`
--
ALTER TABLE `cobros_realizados`
  MODIFY `id_cobro` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `especialidades_medicas`
--
ALTER TABLE `especialidades_medicas`
  MODIFY `id_especialidad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `historias_clinicas_pacientes`
--
ALTER TABLE `historias_clinicas_pacientes`
  MODIFY `id_historia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pacientes_registrados`
--
ALTER TABLE `pacientes_registrados`
  MODIFY `id_paciente` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `trabajadores_sistema`
--
ALTER TABLE `trabajadores_sistema`
  MODIFY `id_trabajador` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas_programadas`
--
ALTER TABLE `citas_programadas`
  ADD CONSTRAINT `citas_programadas_ibfk_1` FOREIGN KEY (`id_especialidad_cita`) REFERENCES `especialidades_medicas` (`id_especialidad`);

--
-- Filtros para la tabla `cobros_realizados`
--
ALTER TABLE `cobros_realizados`
  ADD CONSTRAINT `cobros_realizados_ibfk_1` FOREIGN KEY (`id_cita_relacionada`) REFERENCES `citas_programadas` (`id_cita`),
  ADD CONSTRAINT `cobros_realizados_ibfk_2` FOREIGN KEY (`id_cajero_registro`) REFERENCES `trabajadores_sistema` (`id_trabajador`),
  ADD CONSTRAINT `cobros_realizados_ibfk_3` FOREIGN KEY (`id_especialidad_cobro`) REFERENCES `especialidades_medicas` (`id_especialidad`),
  ADD CONSTRAINT `cobros_realizados_ibfk_4` FOREIGN KEY (`id_medico_asignado`) REFERENCES `trabajadores_sistema` (`id_trabajador`);

--
-- Filtros para la tabla `historias_clinicas_pacientes`
--
ALTER TABLE `historias_clinicas_pacientes`
  ADD CONSTRAINT `historias_clinicas_pacientes_ibfk_1` FOREIGN KEY (`id_medico_atendio`) REFERENCES `trabajadores_sistema` (`id_trabajador`);

--
-- Filtros para la tabla `trabajadores_sistema`
--
ALTER TABLE `trabajadores_sistema`
  ADD CONSTRAINT `trabajadores_sistema_ibfk_1` FOREIGN KEY (`especialidad_asignada`) REFERENCES `especialidades_medicas` (`id_especialidad`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
