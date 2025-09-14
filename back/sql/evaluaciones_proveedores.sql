-- Script para crear tabla de evaluaciones de proveedores
-- Sistema de Gestión de Tareas - Módulo Calificar Proveedores

CREATE TABLE IF NOT EXISTS evaluaciones_proveedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proveedor VARCHAR(255) NOT NULL,
    categoria VARCHAR(100) NOT NULL,
    evaluador_id INT NOT NULL,
    evaluador_nombre VARCHAR(255) NOT NULL,
    
    -- Criterios de evaluación (1-5)
    calidad TINYINT NOT NULL CHECK (calidad >= 1 AND calidad <= 5),
    precio TINYINT NOT NULL CHECK (precio >= 1 AND precio <= 5),
    tiempo TINYINT NOT NULL CHECK (tiempo >= 1 AND tiempo <= 5),
    atencion TINYINT NOT NULL CHECK (atencion >= 1 AND atencion <= 5),
    flexibilidad TINYINT NOT NULL CHECK (flexibilidad >= 1 AND flexibilidad <= 5),
    comunicacion TINYINT NOT NULL CHECK (comunicacion >= 1 AND comunicacion <= 5),
    cumplimiento TINYINT NOT NULL CHECK (cumplimiento >= 1 AND cumplimiento <= 5),
    
    -- Promedio calculado
    promedio DECIMAL(3,2) NOT NULL,
    
    -- Observaciones adicionales
    observaciones TEXT,
    
    -- Metadatos
    fecha_evaluacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Índices para mejorar rendimiento
    INDEX idx_proveedor (proveedor),
    INDEX idx_categoria (categoria),
    INDEX idx_evaluador (evaluador_id),
    INDEX idx_fecha (fecha_evaluacion),
    INDEX idx_promedio (promedio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comentarios para documentar la tabla
ALTER TABLE evaluaciones_proveedores 
COMMENT = 'Tabla para almacenar evaluaciones de proveedores con criterios múltiples';

-- Insertar algunos datos de ejemplo para pruebas
INSERT INTO evaluaciones_proveedores (
    proveedor, categoria, evaluador_id, evaluador_nombre,
    calidad, precio, tiempo, atencion, flexibilidad, comunicacion, cumplimiento, promedio,
    observaciones
) VALUES 
(
    'TechSolutions S.A.S.', 'Tecnología', 1, 'Admin Sistema',
    5, 4, 5, 4, 5, 4, 5, 4.57,
    'Excelente proveedor de soluciones tecnológicas. Muy recomendado para proyectos futuros.'
),
(
    'Constructora Andina', 'Construcción', 1, 'Admin Sistema',
    4, 3, 3, 4, 3, 4, 4, 3.57,
    'Buen trabajo en general, pero pueden mejorar en tiempos de entrega.'
),
(
    'Servicios Integrales', 'Servicios', 1, 'Admin Sistema',
    3, 5, 4, 3, 4, 3, 3, 3.57,
    'Precios muy competitivos, servicio aceptable.'
);
