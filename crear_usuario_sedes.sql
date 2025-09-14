-- Script para crear tabla usuario_sedes y migrar datos existentes
-- Crear la nueva tabla para relación many-to-many

CREATE TABLE IF NOT EXISTS `usuario_sedes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `sede_id` int(11) NOT NULL,
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_sede_unique` (`usuario_id`, `sede_id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_sede_id` (`sede_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Migrar datos existentes de usuarios que tienen sede asignada
INSERT INTO `usuario_sedes` (`usuario_id`, `sede_id`, `fecha_asignacion`)
SELECT 
    u.id as usuario_id, 
    s.id as sede_id, 
    NOW() as fecha_asignacion
FROM `usuarios` u
INNER JOIN `sedes` s ON u.sede = s.id
WHERE u.sede IS NOT NULL 
  AND u.sede != '' 
  AND u.sede != '0'
  AND u.perfil IN ('supervisor', 'consejo')
ON DUPLICATE KEY UPDATE fecha_asignacion = NOW();

-- Mostrar resumen de la migración
SELECT 
    'Usuarios con sedes asignadas' as descripcion,
    COUNT(*) as cantidad
FROM usuario_sedes;

SELECT 
    u.nombre as usuario,
    u.perfil,
    GROUP_CONCAT(s.nombre SEPARATOR ', ') as sedes_asignadas
FROM usuarios u
LEFT JOIN usuario_sedes us ON u.id = us.usuario_id
LEFT JOIN sedes s ON us.sede_id = s.id
WHERE u.perfil IN ('supervisor', 'consejo', 'admin')
GROUP BY u.id, u.nombre, u.perfil
ORDER BY u.perfil, u.nombre;
