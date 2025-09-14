<?php
/**
 * Script para ajustar fechas de tareas activas y probar el CRON
 * Ejecutar este script antes de probar el CRON
 */

require_once __DIR__ . '/config/database.php';

// Configurar zona horaria de Colombia
date_default_timezone_set('America/Bogota');

echo "<h2>🔧 Ajustador de Fechas para Pruebas del CRON</h2>";
echo "<p><strong>Fecha actual:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Función para mostrar estado actual
function mostrarEstadoActual() {
    global $GLOBALS;
    
    echo "<h3>📊 Estado Actual de Tareas Activas:</h3>";
    
    $sql = "SELECT 
                ta.id as tarea_activa_id,
                ta.tarea_id,
                ta.empleado_id,
                ta.estado,
                ta.fecha_inicio,
                ta.fecha_fin,
                u.nombre as empleado_nombre,
                t.contenido,
                t.periodo,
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
                    WHEN DATEDIFF(CURDATE(), ta.fecha_inicio) >= CASE t.periodo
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
                    END THEN 'VENCIDA' 
                    ELSE 'VIGENTE' 
                END as estado_vencimiento
            FROM tareas_activas ta
            JOIN tareas t ON ta.tarea_id = t.id
            LEFT JOIN usuarios u ON ta.empleado_id = u.id
            ORDER BY ta.fecha_inicio";
    
    $result = $GLOBALS['db']->query($sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>
                <th>ID</th>
                <th>Empleado</th>
                <th>Tarea</th>
                <th>Estado</th>
                <th>Período</th>
                <th>Fecha Inicio</th>
                <th>Fecha Fin</th>
                <th>Días desde Inicio</th>
                <th>Días del Período</th>
                <th>Estado Vencimiento</th>
              </tr>";
        
        while ($row = $result->fetch_assoc()) {
            $colorFila = $row['estado_vencimiento'] === 'VENCIDA' ? "background-color: #ffcccc;" : "background-color: #ccffcc;";
            $icono = $row['estado_vencimiento'] === 'VENCIDA' ? "❌" : "✅";
            
            echo "<tr style='$colorFila'>
                    <td>{$row['tarea_activa_id']}</td>
                    <td>{$row['empleado_nombre']}</td>
                    <td>{$row['contenido']}</td>
                    <td>{$row['estado']}</td>
                    <td>{$row['periodo']}</td>
                    <td>{$row['fecha_inicio']}</td>
                    <td>{$row['fecha_fin']}</td>
                    <td>{$row['dias_desde_inicio']}</td>
                    <td>{$row['dias_periodo']}</td>
                    <td>$icono {$row['estado_vencimiento']}</td>
                  </tr>";
        }
        echo "</table>";
        
        return $result->num_rows;
    } else {
        echo "<p>❌ No hay tareas activas en el sistema.</p>";
        return 0;
    }
}

// Función para ajustar fechas
function ajustarFechas() {
    global $GLOBALS;
    
    echo "<h3>🔄 Ajustando Fechas para Pruebas...</h3>";
    
    $tareasAfectadas = 0;
    
    // Ajustar fechas según el período de cada tarea
    $ajustes = [
        ['periodo' => 'diario', 'fecha' => '2025-07-25', 'descripcion' => 'Hace 2 días (debería estar vencida)'],
        ['periodo' => 'semanal', 'fecha' => '2025-07-19', 'descripcion' => 'Hace 8 días (debería estar vencida)'],
        ['periodo' => 'quincenal', 'fecha' => '2025-07-11', 'descripcion' => 'Hace 16 días (debería estar vencida)'],
        ['periodo' => 'mensual', 'fecha' => '2025-06-26', 'descripcion' => 'Hace más de 30 días (debería estar vencida)']
    ];
    
    foreach ($ajustes as $ajuste) {
        $sql = "UPDATE tareas_activas ta
                JOIN tareas t ON ta.tarea_id = t.id
                SET ta.fecha_inicio = '{$ajuste['fecha']}'
                WHERE t.periodo = '{$ajuste['periodo']}'";
        
        if ($GLOBALS['db']->query($sql)) {
            $affected = $GLOBALS['db']->affected_rows;
            if ($affected > 0) {
                echo "<p>✅ Tareas <strong>{$ajuste['periodo']}</strong>: $affected tareas ajustadas a {$ajuste['fecha']} - {$ajuste['descripcion']}</p>";
                $tareasAfectadas += $affected;
            }
        }
    }
    
    // Ajustar otras tareas (que no sean los períodos específicos)
    $sql = "UPDATE tareas_activas ta
            JOIN tareas t ON ta.tarea_id = t.id
            SET ta.fecha_inicio = '2025-07-16'
            WHERE t.periodo NOT IN ('diario', 'semanal', 'quincenal', 'mensual')";
    
    if ($GLOBALS['db']->query($sql)) {
        $affected = $GLOBALS['db']->affected_rows;
        if ($affected > 0) {
            echo "<p>✅ Otras tareas: $affected tareas ajustadas a 2025-07-16 - Hace 11 días</p>";
            $tareasAfectadas += $affected;
        }
    }
    
    if ($tareasAfectadas > 0) {
        echo "<p><strong>✅ Total de tareas ajustadas: $tareasAfectadas</strong></p>";
        echo "<p>� <strong>Nota:</strong> Solo se modificó fecha_inicio, fecha_fin se mantiene igual</p>";
        return true;
    } else {
        echo "<p>⚠️ No se encontraron tareas para ajustar</p>";
        return false;
    }
}

// Función para revertir fechas
function revertirFechas() {
    global $GLOBALS;
    
    echo "<h3>↩️ Revirtiendo Fechas...</h3>";
    
    $hoy = date('Y-m-d');
    $fechaFin = date('Y-m-d', strtotime('+7 days'));
    
    $sql = "UPDATE tareas_activas 
            SET 
                fecha_inicio = '$hoy',
                fecha_fin = '$fechaFin'
            WHERE id > 0";
    
    if ($GLOBALS['db']->query($sql)) {
        $tareasAfectadas = $GLOBALS['db']->affected_rows;
        echo "<p>✅ <strong>Fechas revertidas exitosamente!</strong></p>";
        echo "<p>📊 <strong>Tareas modificadas:</strong> $tareasAfectadas</p>";
        echo "<p>📅 <strong>Nueva fecha de inicio:</strong> $hoy (hoy)</p>";
        echo "<p>📅 <strong>Nueva fecha de fin:</strong> $fechaFin (en 7 días)</p>";
        return true;
    } else {
        echo "<p>❌ Error al revertir fechas: " . $GLOBALS['db']->error . "</p>";
        return false;
    }
}

// Mostrar estado inicial
$numTareas = mostrarEstadoActual();

if ($numTareas === 0) {
    echo "<div style='background-color: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; margin: 20px 0;'>";
    echo "<h4>⚠️ No hay tareas activas para probar</h4>";
    echo "<p>Para probar el CRON necesitas:</p>";
    echo "<ol>";
    echo "<li>Ir al portal de empleados</li>";
    echo "<li>Iniciar algunas tareas</li>";
    echo "<li>Luego volver aquí para ajustar las fechas</li>";
    echo "</ol>";
    echo "</div>";
} else {
    // Procesar acciones
    if (isset($_GET['accion'])) {
        echo "<hr>";
        
        switch ($_GET['accion']) {
            case 'ajustar':
                if (ajustarFechas()) {
                    echo "<hr>";
                    echo "<h3>📊 Estado DESPUÉS del Ajuste:</h3>";
                    mostrarEstadoActual();
                }
                break;
                
            case 'revertir':
                if (revertirFechas()) {
                    echo "<hr>";
                    echo "<h3>📊 Estado DESPUÉS de Revertir:</h3>";
                    mostrarEstadoActual();
                }
                break;
        }
    } else {
        // Mostrar botones de acción
        echo "<hr>";
        echo "<div style='text-align: center; padding: 20px;'>";
        echo "<a href='?accion=ajustar' style='background-color: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>📅 AJUSTAR FECHAS (Hacer Vencidas)</a>";
        echo "<a href='?accion=revertir' style='background-color: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>↩️ REVERTIR FECHAS (Vigentes)</a>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<div style='background-color: #e7f3ff; padding: 15px; border: 1px solid #b3d9ff;'>";
echo "<h4>📋 Pasos para Probar el CRON:</h4>";
echo "<ol>";
echo "<li><strong>Ajustar fechas:</strong> Haz clic en 'AJUSTAR FECHAS' para que las tareas aparezcan como vencidas</li>";
echo "<li><strong>Ejecutar CRON:</strong> Ve a <a href='test_cron.php' target='_blank'>test_cron.php</a> y ejecuta el CRON</li>";
echo "<li><strong>Verificar resultado:</strong> Las tareas vencidas se moverán al historial y se crearán nuevas</li>";
echo "<li><strong>Revertir (opcional):</strong> Usa 'REVERTIR FECHAS' para volver al estado normal</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background-color: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; margin-top: 10px;'>";
echo "<h4>🎯 Enlaces útiles:</h4>";
echo "<p><a href='test_cron.php' target='_blank'>🧪 Probador del CRON</a></p>";
echo "<p><a href='../vistas/empleado.php' target='_blank'>👤 Portal de Empleados</a></p>";
echo "<p><a href='verificar_bd.php' target='_blank'>🗄️ Verificador de Base de Datos</a></p>";
echo "</div>";
?>
