-- Script SQL para probar el CRON ajustando fechas de tareas activas
-- Esto hará que las tareas aparezcan como vencidas para probar la rotación automática

-- 1. Ver el estado actual de las tareas activas
SELECT 
    ta.id as tarea_activa_id,
    ta.tarea_id,
    ta.empleado_id,
    ta.estado,
    ta.fecha_inicio,
    ta.fecha_fin,
    u.nombre as empleado_nombre,
    t.contenido,
    CASE 
        WHEN CURDATE() > ta.fecha_fin THEN 'VENCIDA' 
        ELSE 'VIGENTE' 
    END as estado_vencimiento
FROM tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
LEFT JOIN usuarios u ON ta.empleado_id = u.id
ORDER BY ta.fecha_inicio;

-- 2. Ajustar fechas para que las tareas aparezcan como vencidas
-- Ajustamos solo fecha_inicio según el período de cada tarea
-- La fecha_fin se mantiene igual (puede ser modificada por el empleado)

-- Para tareas DIARIAS (vencen después de 1 día)
UPDATE tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
SET ta.fecha_inicio = '2025-07-25'  -- Hace 2 días, debería estar vencida
WHERE t.periodo = 'diario';

-- Para tareas SEMANALES (vencen después de 7 días)
UPDATE tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
SET ta.fecha_inicio = '2025-07-19'  -- Hace 8 días, debería estar vencida
WHERE t.periodo = 'semanal';

-- Para tareas QUINCENALES (vencen después de 15 días)
UPDATE tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
SET ta.fecha_inicio = '2025-07-11'  -- Hace 16 días, debería estar vencida
WHERE t.periodo = 'quincenal';

-- Para tareas MENSUALES (vencen después de 30 días)
UPDATE tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
SET ta.fecha_inicio = '2025-06-26'  -- Hace más de 30 días, debería estar vencida
WHERE t.periodo = 'mensual';

-- Para otras tareas (ajuste general - hace 10 días)
UPDATE tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
SET ta.fecha_inicio = '2025-07-16'  -- Hace 11 días
WHERE t.periodo NOT IN ('diario', 'semanal', 'quincenal', 'mensual');

-- 3. Verificar el cambio - Ahora mostramos la lógica correcta
SELECT 
    ta.id as tarea_activa_id,
    ta.tarea_id,
    ta.empleado_id,
    ta.estado,
    ta.fecha_inicio,
    ta.fecha_fin,
    u.nombre as empleado_nombre,
    t.contenido,
    t.periodo,
    CURDATE() as fecha_hoy,
    DATEDIFF(CURDATE(), ta.fecha_inicio) as dias_desde_inicio,
    CASE t.periodo
        WHEN 'diario' THEN 1
        WHEN 'semanal' THEN 7
        WHEN 'quincenal' THEN 15
        WHEN 'mensual' THEN 30
        WHEN 'bimestral' THEN 60
        WHEN 'trimestral' THEN 90
        WHEN 'cuatrimestral' THEN 120
        WHEN 'semestral' THEN 180
        WHEN 'anual' THEN 365
        ELSE 7
    END as dias_periodo,
    CASE 
        WHEN DATEDIFF(CURDATE(), ta.fecha_inicio) > CASE t.periodo
            WHEN 'diario' THEN 1
            WHEN 'semanal' THEN 7
            WHEN 'quincenal' THEN 15
            WHEN 'mensual' THEN 30
            WHEN 'bimestral' THEN 60
            WHEN 'trimestral' THEN 90
            WHEN 'cuatrimestral' THEN 120
            WHEN 'semestral' THEN 180
            WHEN 'anual' THEN 365
            ELSE 7
        END THEN '❌ VENCIDA (por período)' 
        ELSE '✅ VIGENTE' 
    END as estado_vencimiento
FROM tareas_activas ta
JOIN tareas t ON ta.tarea_id = t.id
LEFT JOIN usuarios u ON ta.empleado_id = u.id
ORDER BY ta.fecha_inicio;

-- 4. (OPCIONAL) Para revertir los cambios después de probar:
-- Solo revertimos fecha_inicio, fecha_fin se mantiene como está
-- UPDATE tareas_activas 
-- SET fecha_inicio = CURDATE()
-- WHERE id > 0;
