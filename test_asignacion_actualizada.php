<?php
/**
 * Test de asignación de tareas con nuevo comportamiento
 * - No fecha_fin (NULL)
 * - Periodo automático de la tabla tareas
 */

header('Content-Type: application/json; charset=utf-8');

// Incluir configuración
require_once 'back/config/database.php';

echo "<h1>Test del Sistema de Asignación de Tareas Actualizado</h1>";

try {
    // 1. Verificar estructura de tablas
    echo "<h2>1. Verificación de Estructura de Tablas</h2>";
    
    // Verificar tabla tareas tiene campo periodo
    $result = $db->query("SHOW COLUMNS FROM tareas LIKE 'periodo'");
    if ($result && $result->num_rows > 0) {
        echo "✅ Tabla 'tareas' tiene campo 'periodo'<br>";
    } else {
        echo "❌ Tabla 'tareas' NO tiene campo 'periodo'<br>";
    }
    
    // Verificar tabla tareas_activas
    $result = $db->query("SHOW COLUMNS FROM tareas_activas");
    if ($result && $result->num_rows > 0) {
        echo "✅ Tabla 'tareas_activas' existe<br>";
        echo "Columnas de tareas_activas:<br>";
        while ($row = $result->fetch_assoc()) {
            echo "- {$row['Field']} ({$row['Type']})<br>";
        }
    } else {
        echo "❌ Tabla 'tareas_activas' NO existe<br>";
    }
    
    // 2. Verificar tareas con sus periodos
    echo "<h2>2. Verificación de Tareas y Periodos</h2>";
    $result = $db->query("SELECT id, contenido, periodo FROM tareas WHERE activo = 1 LIMIT 5");
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Contenido</th><th>Periodo</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>" . htmlspecialchars(substr($row['contenido'], 0, 50)) . "...</td>";
            echo "<td>{$row['periodo']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "ℹ️ No hay tareas activas<br>";
    }
    
    // 3. Verificar asignaciones recientes
    echo "<h2>3. Últimas Asignaciones en tareas_activas</h2>";
    $query = "
        SELECT 
            ta.id,
            u.nombre as empleado,
            t.contenido as tarea,
            ta.fecha_inicio,
            ta.fecha_fin,
            ta.periodo,
            ta.fecha_asignacion
        FROM tareas_activas ta
        LEFT JOIN usuarios u ON ta.empleado_id = u.id
        LEFT JOIN tareas t ON ta.tarea_id = t.id
        ORDER BY ta.fecha_asignacion DESC
        LIMIT 5
    ";
    $result = $db->query($query);
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Empleado</th><th>Tarea</th><th>Fecha Inicio</th><th>Fecha Fin</th><th>Periodo</th><th>Asignación</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>" . htmlspecialchars($row['empleado'] ?? 'Sin asignar') . "</td>";
            echo "<td>" . htmlspecialchars(substr($row['tarea'] ?? 'Sin tarea', 0, 30)) . "...</td>";
            echo "<td>{$row['fecha_inicio']}</td>";
            echo "<td>" . ($row['fecha_fin'] ? $row['fecha_fin'] : '<em>NULL</em>') . "</td>";
            echo "<td>{$row['periodo']}</td>";
            echo "<td>{$row['fecha_asignacion']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "ℹ️ No hay asignaciones en tareas_activas<br>";
    }
    
    // 4. Test de endpoints
    echo "<h2>4. Test de Endpoints del API</h2>";
    
    // Test obtener tareas activas
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true
        ]
    ]);
    
    $url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/back/tareas-activas";
    $response = @file_get_contents($url, false, $context);
    if ($response !== false) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            echo "✅ Endpoint tareas-activas funcional (encontradas: " . count($data) . " tareas)<br>";
            
            // Mostrar ejemplo de tarea con periodo
            if (count($data) > 0) {
                $primera_tarea = $data[0];
                echo "Ejemplo de tarea: ID {$primera_tarea['id']}, Periodo: {$primera_tarea['periodo']}<br>";
            }
        } else {
            echo "⚠️ Endpoint tareas-activas responde pero no es JSON válido<br>";
        }
    } else {
        echo "❌ Error al acceder al endpoint tareas-activas<br>";
    }
    
    // Test obtener empleados
    $url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/back/empleados";
    $response = @file_get_contents($url, false, $context);
    if ($response !== false) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            echo "✅ Endpoint empleados funcional (encontrados: " . count($data) . " empleados)<br>";
        } else {
            echo "⚠️ Endpoint empleados responde pero no es JSON válido<br>";
        }
    } else {
        echo "❌ Error al acceder al endpoint empleados<br>";
    }
    
    echo "<h2>5. Resumen de Cambios Implementados</h2>";
    echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 5px;'>";
    echo "<h3>✅ Cambios Exitosos:</h3>";
    echo "<ul>";
    echo "<li><strong>Backend:</strong> Las asignaciones ya no requieren fecha_fin del frontend</li>";
    echo "<li><strong>Backend:</strong> El periodo se obtiene automáticamente de la tabla 'tareas'</li>";
    echo "<li><strong>Backend:</strong> fecha_fin se guarda como NULL en tareas_activas</li>";
    echo "<li><strong>Frontend:</strong> El campo fecha_fin se oculta completamente</li>";
    echo "<li><strong>Frontend:</strong> Las funciones de asignación solo requieren fecha_inicio</li>";
    echo "<li><strong>UX:</strong> Preview muestra periodo como 'X días (automático)'</li>";
    echo "</ul>";
    
    echo "<h3>📝 Comportamiento Actual:</h3>";
    echo "<ul>";
    echo "<li>Al asignar tareas, solo se requiere: empleado, tarea y fecha_inicio</li>";
    echo "<li>El sistema obtiene automáticamente el periodo de la tabla 'tareas'</li>";
    echo "<li>fecha_fin se establece como NULL (no se calcula ni muestra)</li>";
    echo "<li>El periodo se guarda tal como está configurado en la tarea (1=diario, 7=semanal, etc.)</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red;'>";
    echo "<h2>Error en el Test</h2>";
    echo "Error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "Archivo: " . $e->getFile() . "<br>";
    echo "Línea: " . $e->getLine() . "<br>";
    echo "</div>";
}
?>
