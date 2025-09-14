<?php
/**
 * Script de prueba para el CRON de rotación de tareas
 * Ejecutar manualmente para probar la funcionalidad
 */

require_once __DIR__ . '/config/database.php';

// Configurar zona horaria de Colombia
date_default_timezone_set('America/Bogota');

echo "<h2>🔧 Probador del CRON de Rotación de Tareas</h2>";
echo "<p><strong>Fecha y hora actual (Colombia):</strong> " . date('Y-m-d H:i:s') . "</p>";

// Función para mostrar tareas activas
function mostrarTareasActivas() {
    global $GLOBALS;
    
    echo "<h3>📋 Tareas Activas Actuales:</h3>";
    
    $sql = "SELECT 
                ta.id as tarea_activa_id,
                ta.tarea_id,
                ta.empleado_id,
                ta.estado,
                ta.fecha_inicio,
                ta.fecha_fin,
                ta.urldoc,
                t.contenido,
                t.periodo as periodo_texto,
                u.nombre as empleado_nombre,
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
                END as dias_periodo
            FROM tareas_activas ta
            JOIN tareas t ON ta.tarea_id = t.id
            LEFT JOIN usuarios u ON ta.empleado_id = u.id
            ORDER BY ta.fecha_inicio ASC";
    
    $result = $GLOBALS['db']->query($sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>
                <th>ID Activa</th>
                <th>Empleado</th>
                <th>Tarea</th>
                <th>Estado</th>
                <th>Período</th>
                <th>Fecha Inicio</th>
                <th>Fecha Fin</th>
                <th>Días desde Inicio</th>
                <th>Días del Período</th>
                <th>Documento</th>
                <th>Estado Vencimiento</th>
              </tr>";
        
        while ($row = $result->fetch_assoc()) {
            // Usar la misma lógica que el CRON: días transcurridos >= días del período
            $vencida = $row['dias_desde_inicio'] >= $row['dias_periodo'];
            $estadoVencimiento = $vencida ? "❌ VENCIDA (por período)" : "✅ VIGENTE";
            $colorFila = $vencida ? "background-color: #ffcccc;" : "background-color: #ccffcc;";
            
            // Mostrar documento si existe
            $documento = "Sin documento";
            if (!empty($row['urldoc'])) {
                $documento = "<a href='../{$row['urldoc']}' target='_blank'>📄 Ver documento</a>";
            }
            
            echo "<tr style='$colorFila'>
                    <td>{$row['tarea_activa_id']}</td>
                    <td>{$row['empleado_nombre']}</td>
                    <td>{$row['contenido']}</td>
                    <td>{$row['estado']}</td>
                    <td>{$row['periodo_texto']}</td>
                    <td>{$row['fecha_inicio']}</td>
                    <td>{$row['fecha_fin']}</td>
                    <td>{$row['dias_desde_inicio']}</td>
                    <td>{$row['dias_periodo']}</td>
                    <td>$documento</td>
                    <td>$estadoVencimiento</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No hay tareas activas en el sistema.</p>";
    }
}

// Función para mostrar historial
function mostrarHistorial($limite = 10) {
    global $GLOBALS;
    
    echo "<h3>📚 Últimas $limite Entradas del Historial:</h3>";
    
    $sql = "SELECT 
                h.*,
                t.contenido,
                u.nombre as empleado_nombre
            FROM historial_tareas h
            JOIN tareas t ON h.tarea_id = t.id
            LEFT JOIN usuarios u ON h.empleado_id = u.id
            ORDER BY h.fecha_registro DESC
            LIMIT $limite";
    
    $result = $GLOBALS['db']->query($sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #f0f0f0;'>
                <th>ID</th>
                <th>Empleado</th>
                <th>Tarea</th>
                <th>Estado Final</th>
                <th>Fecha Inicio</th>
                <th>Fecha Fin</th>
                <th>Documento</th>
                <th>Fecha Registro</th>
              </tr>";
        
        while ($row = $result->fetch_assoc()) {
            // Mostrar documento si existe
            $documento = "Sin documento";
            if (!empty($row['urldoc'])) {
                $documento = "<a href='../{$row['urldoc']}' target='_blank'>📄 Ver documento</a>";
            }
            
            echo "<tr>
                    <td>{$row['id']}</td>
                    <td>{$row['empleado_nombre']}</td>
                    <td>{$row['contenido']}</td>
                    <td>{$row['estado']}</td>
                    <td>{$row['fecha_inicio']}</td>
                    <td>{$row['fecha_fin']}</td>
                    <td>$documento</td>
                    <td>{$row['fecha_registro']}</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No hay entradas en el historial.</p>";
    }
}

// Función para mostrar qué tareas serán procesadas por el CRON
function mostrarTareasQueProcesaraElCron() {
    global $GLOBALS;
    
    echo "<h3>🎯 Tareas que Procesará el CRON (Análisis Previo):</h3>";
    
    $sql = "SELECT 
                ta.id as tarea_activa_id,
                ta.tarea_id,
                ta.empleado_id,
                ta.estado,
                ta.fecha_inicio,
                ta.fecha_fin,
                ta.urldoc,
                t.contenido,
                t.periodo,
                u.nombre as empleado_nombre,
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
                END as dias_periodo
            FROM tareas_activas ta
            JOIN tareas t ON ta.tarea_id = t.id
            LEFT JOIN usuarios u ON ta.empleado_id = u.id
            HAVING dias_desde_inicio >= dias_periodo
            ORDER BY ta.fecha_inicio ASC";
    
    $result = $GLOBALS['db']->query($sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<div style='background-color: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; margin: 10px 0;'>";
        echo "<p><strong>⚠️ El CRON procesará {$result->num_rows} tarea(s) vencida(s):</strong></p>";
        echo "</div>";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background-color: #ffcccc;'>
                <th>ID</th>
                <th>Empleado</th>
                <th>Tarea</th>
                <th>Período</th>
                <th>Fecha Inicio</th>
                <th>Días Transcurridos</th>
                <th>Días del Período</th>
                <th>Exceso de Días</th>
                <th>Acción CRON</th>
              </tr>";
        
        while ($row = $result->fetch_assoc()) {
            $exceso = $row['dias_desde_inicio'] - $row['dias_periodo'];
            
            echo "<tr style='background-color: #ffeeee;'>
                    <td>{$row['tarea_activa_id']}</td>
                    <td>{$row['empleado_nombre']}</td>
                    <td>{$row['contenido']}</td>
                    <td>{$row['periodo']}</td>
                    <td>{$row['fecha_inicio']}</td>
                    <td>{$row['dias_desde_inicio']}</td>
                    <td>{$row['dias_periodo']}</td>
                    <td style='color: red; font-weight: bold;'>+{$exceso} días</td>
                    <td>🔄 Mover a historial → Crear nueva</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<div style='background-color: #d4edda; padding: 15px; border: 1px solid #c3e6cb; margin: 10px 0;'>";
        echo "<p><strong>✅ No hay tareas vencidas. El CRON no procesará nada.</strong></p>";
        echo "</div>";
    }
}

// Función para simular el cron
function simularCron() {
    echo "<h3>🚀 Simulando Ejecución del CRON...</h3>";
    
    // Incluir y ejecutar el cron
    ob_start();
    include __DIR__ . '/cron.php';
    $salida = ob_get_clean();
    
    echo "<div style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
    echo "<pre>$salida</pre>";
    echo "</div>";
    
    // Mostrar el log del cron
    $logFile = __DIR__ . '/cron_log.txt';
    if (file_exists($logFile)) {
        echo "<h4>📝 Log del CRON:</h4>";
        $logContent = file_get_contents($logFile);
        $ultimasLineas = explode("\n", $logContent);
        $ultimasLineas = array_slice($ultimasLineas, -20); // Últimas 20 líneas
        
        echo "<div style='background-color: #000; color: #00ff00; padding: 10px; font-family: monospace; max-height: 300px; overflow-y: scroll;'>";
        foreach ($ultimasLineas as $linea) {
            if (trim($linea)) {
                echo htmlspecialchars($linea) . "<br>";
            }
        }
        echo "</div>";
    }
}

// Mostrar información inicial
mostrarTareasActivas();
echo "<hr>";
mostrarTareasQueProcesaraElCron();
echo "<hr>";
mostrarHistorial();

// Si se solicita ejecutar el cron
if (isset($_GET['ejecutar']) && $_GET['ejecutar'] === 'si') {
    echo "<hr>";
    simularCron();
    echo "<hr>";
    echo "<h3>📊 Estado DESPUÉS de la ejecución:</h3>";
    mostrarTareasActivas();
    echo "<hr>";
    mostrarTareasQueProcesaraElCron();
    echo "<hr>";
    mostrarHistorial();
} else {
    echo "<hr>";
    echo "<div style='text-align: center; padding: 20px;'>";
    echo "<a href='?ejecutar=si' style='background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔄 EJECUTAR CRON AHORA</a>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>⚙️ Instrucciones para Configurar el CRON:</h3>";
echo "<div style='background-color: #fff3cd; padding: 15px; border: 1px solid #ffeaa7;'>";
echo "<p><strong>Para ejecutar automáticamente a las 23:55 PM todos los días:</strong></p>";
echo "<code>55 23 * * * /usr/bin/php " . __DIR__ . "/cron.php</code>";
echo "<p><strong>Para probar cada minuto (solo para pruebas):</strong></p>";
echo "<code>* * * * * /usr/bin/php " . __DIR__ . "/cron.php</code>";
echo "</div>";

echo "<h3>🎯 ¿Cómo funciona el CORE de la aplicación?</h3>";
echo "<div style='background-color: #e7f3ff; padding: 15px; border: 1px solid #b3d9ff;'>";
echo "<ol>";
echo "<li><strong>Evaluación por Período:</strong> Revisa cada tarea activa y calcula cuántos días han pasado desde su <code>fecha_inicio</code></li>";
echo "<li><strong>Comparación Inteligente:</strong> Compara los días transcurridos con el período de la tarea (diario=1 día, semanal=7 días, mensual=30 días, etc.)</li>";
echo "<li><strong>Detección de Vencimiento:</strong> Si días transcurridos >= días del período → Tarea VENCIDA</li>";
echo "<li><strong>Archivado Completo:</strong> Mueve tareas vencidas a <code>historial_tareas</code> conservando TODOS los datos (incluido urldoc)</li>";
echo "<li><strong>Reinicio Automático:</strong> Crea una nueva instancia de la tarea con <code>fecha_inicio = HOY</code> y estado limpio</li>";
echo "<li><strong>Periodicidad Continua:</strong> El ciclo se repite automáticamente según el período definido</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background-color: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; margin-top: 10px;'>";
echo "<h4>📋 Ejemplo de Lógica CORREGIDA:</h4>";
echo "<ul>";
echo "<li><strong>Tarea Diaria:</strong> Si inició hace 1 día o más → VENCIDA (1 >= 1) ✅</li>";
echo "<li><strong>Tarea Semanal:</strong> Si inició hace 7 días o más → VENCIDA (7 >= 7) ✅</li>";
echo "<li><strong>Tarea Mensual:</strong> Si inició hace 30 días o más → VENCIDA (30 >= 30) ✅</li>";
echo "<li><strong>Programado a las 1:00 AM:</strong> Las tareas del día anterior ya estarán vencidas</li>";
echo "</ul>";
echo "</div>";
?>
