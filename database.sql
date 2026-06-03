-- Schema de base de datos para la gestión de proyectos y equipos
-- Origami Soluciones - Prueba Técnica

CREATE DATABASE IF NOT EXISTS origami_gestion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE origami_gestion;

-- 1. Tabla usuarios
CREATE TABLE IF NOT EXISTS usuarios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(100) NOT NULL,
  apellidos   VARCHAR(150) NOT NULL,
  correo      VARCHAR(255) NOT NULL UNIQUE,
  contrasena  VARCHAR(255) NOT NULL,        -- password_hash() / bcrypt, mínimo 8 chars
  rol         ENUM('administrador', 'jefe_proyecto', 'colaborador') NOT NULL,
  departamento VARCHAR(100) DEFAULT NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla proyectos
CREATE TABLE IF NOT EXISTS proyectos (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  nombre            VARCHAR(255) NOT NULL UNIQUE,
  descripcion       TEXT NOT NULL,
  fecha_inicio      DATE NOT NULL,
  fecha_entrega     DATE NOT NULL,           -- deve ser > fecha_inicio
  estado            ENUM('planificacion','en_curso','pausado','finalizado') NOT NULL DEFAULT 'planificacion',
  responsable_id    INT NOT NULL,            -- FK → usuarios (apenas rol = jefe_proyecto)
  porcentaje_avance INT NOT NULL DEFAULT 0, -- calculado: (fases_completadas/total_fases)*100
  created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (responsable_id) REFERENCES usuarios(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla proyecto_miembro (muitos-para-muitos)
CREATE TABLE IF NOT EXISTS proyecto_miembro (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  proyecto_id   INT NOT NULL,
  usuario_id    INT NOT NULL,
  rol_en_proyecto VARCHAR(100) NOT NULL,     -- ex: analista, desarrollador, tester (informativo)
  fecha_asignacion DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)  ON DELETE CASCADE,
  UNIQUE KEY uq_proyecto_usuario (proyecto_id, usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla fases
CREATE TABLE IF NOT EXISTS fases (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  proyecto_id      INT NOT NULL,
  nombre           VARCHAR(255) NOT NULL,
  descripcion      TEXT DEFAULT NULL,
  orden            INT NOT NULL DEFAULT 0,
  completada       TINYINT(1) NOT NULL DEFAULT 0,
  fecha_completado DATETIME DEFAULT NULL,    -- preenchido automaticamente ao marcar
  created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DADOS DE TESTE
-- ============================================================================

-- Inserción de 5 usuarios (Contrasenas especificadas en el INSTALL.md)
-- Hash bcrypt generado usando PHP password_hash:
-- Admin Sistema (Admin1234): $2y$12$K4Tp9VlCu8xWxTMIWF2PfOPb/3QweZP1o9nQkwjRitkTmwwnIMccC
-- Jefe Proyecto 1 (Jefe1234): $2y$12$T95ya/zPE5Dpo7ISNtihC.lVlYhi1g4QCNG4tEWvDBK.qLIjjH1WW
-- Jefe Proyecto 2 (Jefe5678): $2y$12$d1eUm12BbnxwoI55QiCxSe.aw4/0uPFEbWvhb2SxIAE2xXtasF60C
-- Colaborador 1 (Colab1234): $2y$12$sS9cMoO729/Klkigvv1oLuJJkNS1is2UqfkYjaiMQdPSiAIzZko/K
-- Colaborador 2 (Colab5678): $2y$12$RzRI.Ady7PotFN1MJ6fLJuBkIk/Zwwvzx.WEaP8H8m6SWFH4UlbMO

INSERT INTO usuarios (id, nombre, apellidos, correo, contrasena, rol, departamento) VALUES
(1, 'Admin', 'Sistema', 'admin@empresa.com', '$2y$12$K4Tp9VlCu8xWxTMIWF2PfOPb/3QweZP1o9nQkwjRitkTmwwnIMccC', 'administrador', 'Sistemas'),
(2, 'Jefe', 'Proyecto 1', 'jefe1@empresa.com', '$2y$12$T95ya/zPE5Dpo7ISNtihC.lVlYhi1g4QCNG4tEWvDBK.qLIjjH1WW', 'jefe_proyecto', 'Desarrollo'),
(3, 'Jefe', 'Proyecto 2', 'jefe2@empresa.com', '$2y$12$d1eUm12BbnxwoI55QiCxSe.aw4/0uPFEbWvhb2SxIAE2xXtasF60C', 'jefe_proyecto', 'I+D'),
(4, 'Colaborador', '1', 'colab1@empresa.com', '$2y$12$sS9cMoO729/Klkigvv1oLuJJkNS1is2UqfkYjaiMQdPSiAIzZko/K', 'colaborador', 'Desarrollo Frontend'),
(5, 'Colaborador', '2', 'colab2@empresa.com', '$2y$12$RzRI.Ady7PotFN1MJ6fLJuBkIk/Zwwvzx.WEaP8H8m6SWFH4UlbMO', 'colaborador', 'Aseguramiento de Calidad');

-- Inserción de 3 proyectos
-- Proyecto A: planificacion (0% avance)
-- Proyecto B: en_curso (33% avance, 1 fase completada de 3)
-- Proyecto C: finalizado (100% avance, 3 fases completadas de 3)
INSERT INTO proyectos (id, nombre, descripcion, fecha_inicio, fecha_entrega, estado, responsable_id, porcentaje_avance) VALUES
(1, 'Plataforma E-commerce v2', 'Rediseño completo de la tienda online principal con pasarela de pagos integrada y headless CMS.', '2026-06-01', '2026-12-15', 'planificacion', 2, 0),
(2, 'Migración a la Nube AWS', 'Migrar toda la infraestructura local heredada a AWS (EC2, RDS, S3 y CloudFront).', '2026-05-01', '2026-08-30', 'en_curso', 2, 33),
(3, 'Auditoría de Seguridad LOPD', 'Revisión y adaptación de los flujos de datos a la normativa legal vigente de protección de datos.', '2026-01-10', '2026-04-30', 'finalizado', 3, 100);

-- Fases de Proyecto A (Plataforma E-commerce v2)
-- Todas incompletas (0% avance)
INSERT INTO fases (id, proyecto_id, nombre, descripcion, orden, completada, fecha_completado) VALUES
(1, 1, 'Definición de Requisitos', 'Reuniones iniciales con stakeholders para redactar la documentación técnica.', 1, 0, NULL),
(2, 1, 'Diseño UI/UX en Figma', 'Crear wireframes interactivos y flujos de usuario.', 2, 0, NULL),
(3, 1, 'Arquitectura de Base de Datos', 'Modelar tablas de usuarios, productos, pedidos y pagos.', 3, 0, NULL);

-- Fases de Proyecto B (Migración a la Nube AWS)
-- 1 de 3 completadas (33% avance)
INSERT INTO fases (id, proyecto_id, nombre, descripcion, orden, completada, fecha_completado) VALUES
(4, 2, 'Análisis de Servidores Locales', 'Inventariar bases de datos y servicios activos en local.', 1, 1, '2026-05-15 10:00:00'),
(5, 2, 'Configuración de Entornos VPC', 'Crear subredes públicas y privadas en AWS, tablas de ruteo.', 2, 0, NULL),
(6, 2, 'Migración de Datos SQL', 'Transferencia de datos a AWS RDS con ventana de mantenimiento mínima.', 3, 0, NULL);

-- Fases de Proyecto C (Auditoría de Seguridad LOPD)
-- 3 de 3 completadas (100% avance)
INSERT INTO fases (id, proyecto_id, nombre, descripcion, orden, completada, fecha_completado) VALUES
(7, 3, 'Evaluación de Impacto Inicial', 'Identificar riesgos en el manejo de datos de clientes.', 1, 1, '2026-01-20 17:30:00'),
(8, 3, 'Redacción de Políticas de Privacidad', 'Actualización de las políticas públicas y del documento de seguridad interno.', 2, 1, '2026-03-05 12:15:00'),
(9, 3, 'Sesiones de Formación al Personal', 'Formar al equipo de administración en buenas prácticas de protección de datos.', 3, 1, '2026-04-28 14:00:00');

-- Asignación de miembros a proyectos (proyecto_miembro)
-- Proyecto A (Plataforma E-commerce v2): Tiene como miembros a Jefe Proyecto 1 (responsable y miembro adicional), Colaborador 1 y Colaborador 2.
INSERT INTO proyecto_miembro (proyecto_id, usuario_id, rol_en_proyecto) VALUES
(1, 2, 'Director Técnico'),
(1, 4, 'Desarrollador Frontend'),
(1, 5, 'Analista QA');

-- Proyecto B (Migración a la Nube AWS): Tiene como miembros a Jefe Proyecto 1 y Colaborador 2.
INSERT INTO proyecto_miembro (proyecto_id, usuario_id, rol_en_proyecto) VALUES
(2, 2, 'Arquitecto Cloud'),
(2, 5, 'Ingeniero QA Devops');

-- Proyecto C (Auditoría de Seguridad LOPD): Tiene como miembros a Jefe Proyecto 2 y Colaborador 1.
INSERT INTO proyecto_miembro (proyecto_id, usuario_id, rol_en_proyecto) VALUES
(3, 3, 'Oficial de Seguridad'),
(3, 4, 'Asistente de Documentación');
