<?php
/**
 * Script para verificar y crear la tabla historial_tareas si no existe
 */

require_once __DIR__ . '/config/database.php';

echo "<h2>🔍 Verificación de Estructura de Base de Datos</h2>";

// Verificar si existe la tabla historial_tareas
$checkTable = "SHOW TABLES LIKE 'historial_tareas'";
$result = $GLOBALS['db']->query($checkTable);

if ($result->num_rows == 0) {
    echo "<p>❌ La tabla <strong>historial_tareas</strong> NO existe. Creándola...</p>";
    
    // Crear la tabla historial_tareas
    $createTable = "
    CREATE TABLE `historial_tareas` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `tarea_activa_id` int(11) NOT NULL,
        `tarea_id` int(11) NOT NULL,
        `empleado_id` int(11) NOT NULL,
        `asignador_id` int(11) NOT NULL,
        `estado` enum('Asignado','Iniciada','Finalizada') COLLATE utf8mb4_general_ci NOT NULL,
        `fecha_inicio` date NOT NULL,
        `fecha_fin` date NOT NULL,
        `periodo` int(11) NOT NULL,
        `observaciones` text COLLATE utf8mb4_general_ci DEFAULT '',
        `observaciones_finales` text COLLATE utf8mb4_general_ci DEFAULT '',
        `urldoc` varchar(500) COLLATE utf8mb4_general_ci DEFAULT '',
        `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_tarea_activa_id` (`tarea_activa_id`),
        KEY `idx_tarea_id` (`tarea_id`),
        KEY `idx_empleado_id` (`empleado_id`),
        KEY `idx_asignador_id` (`asignador_id`),
        KEY `idx_fecha_registro` (`fecha_registro`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Historial de tareas completadas para trazabilidad'
    ";
    
    if ($GLOBALS['db']->query($createTable)) {
        echo "<p>✅ Tabla <strong>historial_tareas</strong> creada exitosamente.</p>";
    } else {
        echo "<p>❌ Error al crear la tabla: " . $GLOBALS['db']->error . "</p>";
    }
} else {
    echo "<p>✅ La tabla <strong>historial_tareas</strong> ya existe.</p>";
    
    // Verificar si existe el campo urldoc en historial_tareas
    $checkUrldoc = "SHOW COLUMNS FROM historial_tareas LIKE 'urldoc'";
    $result = $GLOBALS['db']->query($checkUrldoc);
    
    if ($result->num_rows == 0) {
        echo "<p>⚠️ El campo <strong>urldoc</strong> no existe en historial_tareas. Agregándolo...</p>";
        
        $addUrldoc = "ALTER TABLE `historial_tareas` ADD `urldoc` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL AFTER `observaciones_finales`";
        
        if ($GLOBALS['db']->query($addUrldoc)) {
            echo "<p>✅ Campo <strong>urldoc</strong> agregado exitosamente a historial_tareas.</p>";
        } else {
            echo "<p>❌ Error al agregar el campo urldoc: " . $GLOBALS['db']->error . "</p>";
        }
    } else {
        echo "<p>✅ El campo <strong>urldoc</strong> ya existe en historial_tareas.</p>";
    }
    
    // Verificar y corregir campos que no permiten NULL
    echo "<p>🔧 Verificando campos que puedan causar errores de NULL...</p>";
    
    // Corregir campo observaciones para permitir valores vacíos
    $fixObservaciones = "ALTER TABLE `historial_tareas` MODIFY `observaciones` text COLLATE utf8mb4_general_ci DEFAULT ''";
    if ($GLOBALS['db']->query($fixObservaciones)) {
        echo "<p>✅ Campo <strong>observaciones</strong> corregido para permitir valores vacíos.</p>";
    } else {
        echo "<p>⚠️ Campo observaciones: " . $GLOBALS['db']->error . "</p>";
    }
    
    // Corregir campo observaciones_finales para permitir valores vacíos
    $fixObservacionesFinales = "ALTER TABLE `historial_tareas` MODIFY `observaciones_finales` text COLLATE utf8mb4_general_ci DEFAULT ''";
    if ($GLOBALS['db']->query($fixObservacionesFinales)) {
        echo "<p>✅ Campo <strong>observaciones_finales</strong> corregido para permitir valores vacíos.</p>";
    } else {
        echo "<p>⚠️ Campo observaciones_finales: " . $GLOBALS['db']->error . "</p>";
    }
    
    // Corregir campo urldoc para permitir valores vacíos en lugar de NULL
    $fixUrldoc = "ALTER TABLE `historial_tareas` MODIFY `urldoc` varchar(500) COLLATE utf8mb4_general_ci DEFAULT ''";
    if ($GLOBALS['db']->query($fixUrldoc)) {
        echo "<p>✅ Campo <strong>urldoc</strong> corregido para usar cadena vacía por defecto.</p>";
    } else {
        echo "<p>⚠️ Campo urldoc: " . $GLOBALS['db']->error . "</p>";
    }
}

// Mostrar estructura de la tabla
echo "<h3>📋 Estructura de la tabla historial_tareas:</h3>";
$describe = "DESCRIBE historial_tareas";
$result = $GLOBALS['db']->query($describe);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>
            <th>Campo</th>
            <th>Tipo</th>
            <th>Nulo</th>
            <th>Clave</th>
            <th>Predeterminado</th>
            <th>Extra</th>
          </tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['Field']}</td>
                <td>{$row['Type']}</td>
                <td>{$row['Null']}</td>
                <td>{$row['Key']}</td>
                <td>{$row['Default']}</td>
                <td>{$row['Extra']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ Error al obtener la estructura: " . $GLOBALS['db']->error . "</p>";
}

// Verificar estructura de tareas_activas para asegurar compatibilidad
echo "<h3>📋 Estructura de la tabla tareas_activas:</h3>";
$describe = "DESCRIBE tareas_activas";
$result = $GLOBALS['db']->query($describe);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>
            <th>Campo</th>
            <th>Tipo</th>
            <th>Nulo</th>
            <th>Clave</th>
            <th>Predeterminado</th>
            <th>Extra</th>
          </tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['Field']}</td>
                <td>{$row['Type']}</td>
                <td>{$row['Null']}</td>
                <td>{$row['Key']}</td>
                <td>{$row['Default']}</td>
                <td>{$row['Extra']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ Error al obtener la estructura: " . $GLOBALS['db']->error . "</p>";
}

// Verificar estructura de tareas base
echo "<h3>📋 Estructura de la tabla tareas:</h3>";
$describe = "DESCRIBE tareas";
$result = $GLOBALS['db']->query($describe);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>
            <th>Campo</th>
            <th>Tipo</th>
            <th>Nulo</th>
            <th>Clave</th>
            <th>Predeterminado</th>
            <th>Extra</th>
          </tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['Field']}</td>
                <td>{$row['Type']}</td>
                <td>{$row['Null']}</td>
                <td>{$row['Key']}</td>
                <td>{$row['Default']}</td>
                <td>{$row['Extra']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ Error al obtener la estructura: " . $GLOBALS['db']->error . "</p>";
}

echo "<hr>";
echo "<h3>✅ Sistema listo para el CRON de rotación</h3>";
echo "<p>El sistema está configurado correctamente para manejar la rotación automática de tareas.</p>";
?>
