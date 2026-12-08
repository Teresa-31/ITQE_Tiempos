-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: db
-- Tiempo de generación: 08-12-2026 a las 18:27:03
-- Versión del servidor: 12.3.3-MariaDB-ubu2404
-- Versión de PHP: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `db_sistema_u4`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `decadas`
--

CREATE TABLE `decadas` (
  `id` int(11) NOT NULL,
  `anio` varchar(10) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `descripcion` text NOT NULL,
  `imagen_url` varchar(255) DEFAULT NULL,
  `orden` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `decadas`
--

INSERT INTO `decadas` (`id`, `anio`, `titulo`, `descripcion`, `imagen_url`, `orden`) VALUES
(1, '1970', 'Fundación e Inicios (Década 1970)', 'Se inauguran los primeros edificios académicos y se dan la bienvenida a las primeras generaciones universitarias', NULL, 1),
(2, '1980', 'Expansión e Infraestructura (Década 1980)', 'Construcción de los laboratorios principales y primeras ferias de ciencias y tecnología.', NULL, 2),
(3, '1990', 'Era Digital y Cómputo (Década 1990)', 'Llegada de los primeros centros de cómputo con acceso a la red de internet universitaria.', NULL, 3),
(4, '2000', 'Innovación Tecnológica (Década 2000)', 'Modernización de planes educativos e intercambios académicos internacionales.', NULL, 4),
(5, '2010', 'Crecimiento Estudiantil (Década 2010)', 'Aumento récord de matriculación y consolidación de grupos deportivos y culturales.', NULL, 5),
(6, '2020', 'Transformación Digital (Década 2020)', 'Implementación de aulas virtuales, campus inteligente y museos interactivos.', NULL, 6);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `desafios`
--

CREATE TABLE `desafios` (
  `id` int(11) NOT NULL,
  `decada_id` int(11) NOT NULL,
  `pregunta` varchar(255) NOT NULL,
  `respuesta_correcta` varchar(100) NOT NULL,
  `puntos` int(11) DEFAULT 100,
  `info_completado` text DEFAULT NULL,
  `imagen_completado` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `desafios`
--

INSERT INTO `desafios` (`id`, `decada_id`, `pregunta`, `respuesta_correcta`, `puntos`, `info_completado`, `imagen_completado`) VALUES
(1, 1, '¿En qué año iniciaron las actividades de la institución?', '1967', 100, 'En sus inicios el TECNM comenzo como una pequeña institucion alojada en una secundaria con el nombre de TEC Regional', 'img/DESAFIO_1795562277_903.png'),
(3, 3, 'Nombre del primer centro de cómputo:', 'lab1', 200, 'Laboratorio de computo', 'img/DESAFIO_1795562545_397.png'),
(6, 6, 'En que fecha termino el paro de 2016', '01 nov', 110, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `multimedia_decadas`
--

CREATE TABLE `multimedia_decadas` (
  `id` int(11) NOT NULL,
  `decada` varchar(10) NOT NULL,
  `ruta_archivo` varchar(255) NOT NULL,
  `tipo` enum('imagen','video') NOT NULL DEFAULT 'imagen',
  `descripcion` text DEFAULT NULL,
  `fecha_subida` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `multimedia_decadas`
--

INSERT INTO `multimedia_decadas` (`id`, `decada`, `ruta_archivo`, `tipo`, `descripcion`, `fecha_subida`) VALUES
(2, '1970', 'img/ITQ1970_1795367578_490.png', 'imagen', 'Antes llamado Tec Regional de Queretaro', '2026-11-22 17:12:58'),
(4, '2000', 'img/ITQ2000_1795440987_175.png', 'imagen', 'Inicio de la carrera de Ingeniería en Gestión Empresarial', '2026-11-23 13:36:27'),
(5, '2020', 'img/ITQ2020_1795538557_494.mp4', 'video', 'Nacional Deportivo', '2026-11-24 16:42:37'),
(6, '2020', 'img/ITQ2020_1795538659_764.png', 'imagen', 'Bienvenida de Alumnos de Intercambio PILA', '2026-11-24 16:44:19'),
(7, '2010', 'img/ITQ2010_1795699735_523.png', 'imagen', 'Expanción Institucional academica e infraestructura', '2026-11-26 13:28:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `progreso_desafios`
--

CREATE TABLE `progreso_desafios` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `desafio_id` int(11) NOT NULL,
  `fecha_completado` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `progreso_desafios`
--

INSERT INTO `progreso_desafios` (`id`, `usuario_id`, `desafio_id`, `fecha_completado`) VALUES
(1, 11, 1, '2026-11-24 23:08:21'),
(2, 11, 3, '2026-11-24 23:08:50'),
(3, 11, 6, '2026-11-26 13:24:23'),
(4, 14, 1, '2026-12-08 18:13:30'),
(5, 14, 3, '2026-12-08 18:13:43'),
(6, 14, 6, '2026-12-08 18:13:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `progreso_usuario`
--

CREATE TABLE `progreso_usuario` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `decada_id` int(11) NOT NULL,
  `completado` tinyint(1) DEFAULT 0,
  `fecha_completado` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `progreso_usuario`
--

INSERT INTO `progreso_usuario` (`id`, `usuario_id`, `decada_id`, `completado`, `fecha_completado`) VALUES
(1, 9, 1, 1, NULL),
(2, 9, 3, 1, NULL),
(3, 9, 2, 1, NULL),
(4, 11, 1, 1, NULL),
(5, 11, 3, 1, NULL),
(13, 9, 6, 1, NULL),
(17, 11, 6, 1, NULL),
(18, 14, 1, 1, NULL),
(19, 14, 3, 1, NULL),
(20, 14, 6, 1, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `telefono` varchar(10) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `puntos_totales` int(11) DEFAULT 0,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  `rol` varchar(20) DEFAULT 'jugador',
  `puntos` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 0,
  `token_verificacion` varchar(64) DEFAULT NULL,
  `token_expira` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `password_hash`, `telefono`, `fecha_nacimiento`, `puntos_totales`, `fecha_registro`, `rol`, `puntos`, `activo`, `token_verificacion`, `token_expira`) VALUES
(9, 'Teresa', 'l22140823@queretaro.tecnm.mx', '$2y$10$SpVKv2G35M1wkHCCZT6hGuELjVe3NvFFDLrfE3Brm6p/nZPVh7jLa', '4411083996', '2004-07-31', 0, '2026-10-17 01:41:54', 'admin', 1210, 1, NULL, NULL),
(11, 'Alejandro', 'teresanxz@gmail.com', '$2y$10$s2W6oDQ8Bh9IiZmQ3V2Ec.is7dLlW.flUALHpybBUCSfZzVTXHLxO', '4401938769', '2001-04-12', 1, '2026-11-12 02:17:20', 'jugador', 710, 1, NULL, NULL),
(14, 'Sara', 'sanxz.glz.tere@gmail.com', '$2y$10$hR42Dfyc1Rg5z3nkTMhB0.p7vEoEEHiRRWQBKPg5TEKXyh2uPfVe6', '4411083996', '2004-10-10', 0, '2026-12-08 18:04:03', 'jugador', 410, 1, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `decadas`
--
ALTER TABLE `decadas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orden` (`orden`),
  ADD UNIQUE KEY `anio` (`anio`);

--
-- Indices de la tabla `desafios`
--
ALTER TABLE `desafios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `decada_id` (`decada_id`);

--
-- Indices de la tabla `multimedia_decadas`
--
ALTER TABLE `multimedia_decadas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `progreso_desafios`
--
ALTER TABLE `progreso_desafios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_usuario_desafio` (`usuario_id`,`desafio_id`);

--
-- Indices de la tabla `progreso_usuario`
--
ALTER TABLE `progreso_usuario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario_decada_unica` (`usuario_id`,`decada_id`),
  ADD KEY `decada_id` (`decada_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `decadas`
--
ALTER TABLE `decadas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `desafios`
--
ALTER TABLE `desafios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `multimedia_decadas`
--
ALTER TABLE `multimedia_decadas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `progreso_desafios`
--
ALTER TABLE `progreso_desafios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `progreso_usuario`
--
ALTER TABLE `progreso_usuario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `desafios`
--
ALTER TABLE `desafios`
  ADD CONSTRAINT `1` FOREIGN KEY (`decada_id`) REFERENCES `decadas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `progreso_usuario`
--
ALTER TABLE `progreso_usuario`
  ADD CONSTRAINT `1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `2` FOREIGN KEY (`decada_id`) REFERENCES `decadas` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
