<?php
/**
 * CRON de Rotación Automática de Tareas
 * Ejecutar a las 23:55 PM todos los días
 * 
 * Este es el CORE de la aplicación que hace la rotación inteligente:
 * - Revisa cada tarea activa y su período en la tabla `tareas`
 * - Mueve tareas vencidas a `historial_tareas`
 * - Reinicia tareas para el siguiente ciclo con estado 'Asignado'
 * - Limpia observaciones y archivos para empezar de nuevo
 * 
 * Crontab sugerida (cada 5 min para pruebas):
 *   Usa el patrón de crontab “cada 5 minutos” y apunta a:
 *   /usr/local/bin/php -q /home/USUARIO/public_html/back/cron.php >> /home/USUARIO/logs/cron.log 2>&1
 */

// 1) Configurar zona horaria y logging ANTES de cualquier include para asegurar registro incluso ante fallos
date_default_timezone_set('America/Bogota');
$__cron_start = microtime(true);
$logFile = __DIR__ . '/cron_log.txt';
function escribirLog($mensaje) {
    global $logFile;
    // Asegurar que el directorio existe (por si se mueve el script)
    if (!is_dir(dirname($logFile))) {
        @mkdir(dirname($logFile), 0775, true);
    }
    $fecha = date('Y-m-d H:i:s');
    $linea = "[$fecha] $mensaje\n";
    $ok = @file_put_contents($logFile, $linea, FILE_APPEND);
    if ($ok === false) {
        // Log de respaldo en el home del usuario: /home/USUARIO/cron_sys.log
        $homeLog = dirname(dirname(__DIR__)) . '/cron_sys.log';
        @file_put_contents($homeLog, $linea, FILE_APPEND);
    }
    // También mostrar en pantalla para ejecución manual
    echo "[$fecha] $mensaje\n";
}

// 2) Log de inicio inmediato y contexto de ejecución
$sapi = php_sapi_name();
$cwd = getcwd();
// Si se ejecuta vía navegador, habilitar salida legible y errores visibles
if ($sapi !== 'cli') {
    @header('Content-Type: text/plain; charset=UTF-8');
    @ini_set('display_errors', '1');
    @ini_set('display_startup_errors', '1');
    @error_reporting(E_ALL);
}
@set_time_limit(180);
// Diagnóstico extendido (útil para cPanel/CLI)
$phpBin = defined('PHP_BINARY') ? PHP_BINARY : 'N/A';
$iniFile = function_exists('php_ini_loaded_file') ? (php_ini_loaded_file() ?: 'N/A') : 'N/A';
$runUser = function_exists('get_current_user') ? get_current_user() : 'N/A';
escribirLog("CRON START | sapi=$sapi | cwd=$cwd | pid=" . getmypid() . " | PHP=" . PHP_VERSION . " | BIN=$phpBin | INI=$iniFile | USER=$runUser");
if ($sapi !== 'cli') {
    // Si se invoca por web, registrar IP y query
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    escribirLog("Invocado por web | ip=$ip | uri=$uri");
    echo "PHP Version: " . PHP_VERSION . "\n";
}

// 3) Evitar solapamiento si se programa cada 5 minutos
$lockPath = __DIR__ . '/cron.lock';
$lockFp = @fopen($lockPath, 'c');
if ($lockFp === false) {
    escribirLog('ADVERTENCIA: No se pudo abrir/crear el archivo de lock. Continuando sin lock.');
} else {
    if (!@flock($lockFp, LOCK_EX | LOCK_NB)) {
        escribirLog('Otro proceso de cron ya está en ejecución. Saliendo.');
        exit(0);
    }
}

// 4) Registrar shutdown para capturar errores fatales y duración
register_shutdown_function(function () use ($__cron_start) {
    $last = error_get_last();
    $dur = microtime(true) - $__cron_start;
    if ($last && in_array($last['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        escribirLog('CRON END WITH FATAL ERROR: ' . ($last['message'] ?? 'unknown') . ' @ ' . ($last['file'] ?? '') . ':' . ($last['line'] ?? ''));
    } else {
        escribirLog('CRON END | duration=' . number_format($dur, 3) . 's');
    }
});

// 5) Incluir DB después del logging para poder ver fallos de include/conexión
try {
    // Endpoint de salud rápido: no toca BD
    if (isset($_GET['health']) && $_GET['health'] == '1') {
        echo "HEALTH: OK | PHP=" . PHP_VERSION . " | SAPI=$sapi\n";
        escribirLog('HEALTH CHECK OK');
        exit(0);
    }

    // Verificar extensión mysqli antes de incluir
    if (!class_exists('mysqli')) {
        escribirLog('ERROR: La extensión mysqli no está disponible en este PHP');
        echo "ERROR: La extensión mysqli no está disponible en este PHP. Versión: " . PHP_VERSION . "\n";
        exit(1);
    }

    // Indicar al config que estamos en modo CRON para manejo especial de errores
    if (!defined('CRON_MODE')) {
        define('CRON_MODE', true);
    }
        // Resolver ruta de config (soporte para ambas ubicaciones posibles)
        $candidates = [
            __DIR__ . '/config/database.php',
            __DIR__ . '/app/config/database.php'
        ];
        $dbConfigPath = null;
        foreach ($candidates as $cand) {
            if (file_exists($cand)) { $dbConfigPath = $cand; break; }
        }
        if ($dbConfigPath === null) {
            escribirLog('ERROR: No se encontró archivo de configuración de base de datos en: ' . implode(', ', $candidates));
            echo "ERROR: Falta archivo de configuración de base de datos.\n";
            exit(1);
        }
        escribirLog('Usando configuración de BD: ' . $dbConfigPath);
        echo "Config BD: $dbConfigPath\n";
        require_once $dbConfigPath;
        // Compatibilidad: algunos configs definen $db en vez de $GLOBALS['db']
        if (!isset($GLOBALS['db']) && isset($db) && ($db instanceof mysqli)) {
            $GLOBALS['db'] = $db;
        }
        if (!isset($GLOBALS['db']) || !($GLOBALS['db'] instanceof mysqli)) {
            escribirLog('ERROR: $GLOBALS[db] no fue inicializada como mysqli por ' . $dbConfigPath);
            echo "ERROR: No se pudo inicializar la conexión a la base de datos.\n";
            exit(1);
        }
        if ($GLOBALS['db']->connect_error) {
            escribirLog('ERROR: Falló conexión a BD: ' . $GLOBALS['db']->connect_error);
            echo 'ERROR: Falló conexión a BD: ' . $GLOBALS['db']->connect_error . "\n";
            exit(1);
    }
} catch (Throwable $e) {
    escribirLog('ERROR al incluir configuración de DB: ' . $e->getMessage());
    echo 'ERROR al incluir configuración de DB: ' . $e->getMessage() . "\n";
    exit(1);
}

function calcularProximaFechaInicio($periodo) {
    $manana = new DateTime('tomorrow'); // Mañana a las 00:00:00
    return $manana->format('Y-m-d');
}

function calcularFechaVencimiento($fechaInicio, $periodo) {
    $fecha = new DateTime($fechaInicio);
    
    switch (strtolower($periodo)) {
        case 'diario':
            // Vence el mismo día a medianoche
            return $fecha->format('Y-m-d');
            
        case 'semanal':
            $fecha->add(new DateInterval('P6D')); // +6 días (7 días total)
            return $fecha->format('Y-m-d');
            
        case 'quincenal':
            $fecha->add(new DateInterval('P14D')); // +14 días (15 días total)
            return $fecha->format('Y-m-d');
            
        case 'mensual':
            $fecha->add(new DateInterval('P1M'))->sub(new DateInterval('P1D')); // +1 mes -1 día
            return $fecha->format('Y-m-d');
            
        case 'bimestral':
            $fecha->add(new DateInterval('P2M'))->sub(new DateInterval('P1D')); // +2 meses -1 día
            return $fecha->format('Y-m-d');
            
        case 'trimestral':
            $fecha->add(new DateInterval('P3M'))->sub(new DateInterval('P1D')); // +3 meses -1 día
            return $fecha->format('Y-m-d');
            
        case 'cuatrimestral':
            $fecha->add(new DateInterval('P4M'))->sub(new DateInterval('P1D')); // +4 meses -1 día
            return $fecha->format('Y-m-d');
            
        case 'semestral':
            $fecha->add(new DateInterval('P6M'))->sub(new DateInterval('P1D')); // +6 meses -1 día
            return $fecha->format('Y-m-d');
            
        case 'anual':
            $fecha->add(new DateInterval('P1Y'))->sub(new DateInterval('P1D')); // +1 año -1 día
            return $fecha->format('Y-m-d');
            
        default:
            // Fallback para períodos numéricos (días)
            $dias = intval($periodo);
            if ($dias > 0) {
                $fecha->add(new DateInterval("P{$dias}D"));
                return $fecha->format('Y-m-d');
            }
            return $fecha->format('Y-m-d');
    }
}

function esVencida($fechaInicio, $periodo) {
    $hoy = date('Y-m-d');
    
    // Calcular días transcurridos desde el inicio
    $diasTranscurridos = (strtotime($hoy) - strtotime($fechaInicio)) / (24 * 60 * 60);
    
    // Determinar días del período
    $p = strtolower((string)$periodo);
    switch ($p) {
        case 'diario':
            $diasPeriodo = 1; break;
        case 'semanal':
            $diasPeriodo = 7; break;
        case 'quincenal':
            $diasPeriodo = 15; break;
        case 'mensual':
            $diasPeriodo = 30; break;
        case 'bimestral':
            $diasPeriodo = 60; break;
        case 'trimestral':
            $diasPeriodo = 90; break;
        case 'cuatrimestral':
            $diasPeriodo = 120; break;
        case 'semestral':
            $diasPeriodo = 180; break;
        case 'anual':
            $diasPeriodo = 365; break;
        default:
            // Intentar interpretar como número de días
            $val = intval($p);
            $diasPeriodo = $val > 0 ? $val : 7;
            break;
    }
    
    // Una tarea está vencida si los días transcurridos son >= días del período
    $vencida = $diasTranscurridos >= $diasPeriodo;
    
    // Mostrar información detallada en pantalla
    echo " | Días: $diasTranscurridos/$diasPeriodo";
    
    escribirLog("Evaluando tarea con fecha_inicio: $fechaInicio, período: $periodo");
    escribirLog("Días transcurridos: $diasTranscurridos, Días del período: $diasPeriodo");
    escribirLog("¿Está vencida? " . ($vencida ? "SÍ" : "NO"));
    
    return $vencida;
}

try {
    echo "\n🚀 ========================================\n";
    echo "   CRON DE ROTACIÓN AUTOMÁTICA DE TAREAS\n";
    echo "   Fecha: " . date('Y-m-d H:i:s') . " (Colombia)\n";
    echo "========================================\n\n";
    
    escribirLog("=== INICIO DEL CRON DE ROTACIÓN DE TAREAS ===");
    escribirLog("Heartbeat: proceso iniciado correctamente (prueba cada 5 min)");
    // Modo dry-run para pruebas desde navegador: ?dry=1
    $dryRun = isset($_GET['dry']) && $_GET['dry'] == '1';
    if ($dryRun) {
        echo "[MODO PRUEBA] Dry-run activado: no se harán cambios en la BD. Use &dry=0 para ejecutar.\n\n";
        escribirLog('[DRY-RUN] Activado por parámetro');
    }
    
    // 1. Obtener todas las tareas activas con información de la tarea base
    echo "📋 Obteniendo tareas activas...\n";
    $sql = "SELECT 
                ta.id as tarea_activa_id,
                ta.tarea_id,
                ta.empleado_id,
                ta.asignador_id,
                ta.estado,
                ta.fecha_inicio,
                ta.fecha_fin,
                ta.periodo as periodo_dias,
                ta.observaciones,
                ta.observaciones_finales,
                ta.urldoc,
                t.periodo as periodo_texto,
                t.contenido as tarea_contenido,
                u.nombre as empleado_nombre
            FROM tareas_activas ta
            JOIN tareas t ON ta.tarea_id = t.id
            LEFT JOIN usuarios u ON ta.empleado_id = u.id";
    
    $result = $GLOBALS['db']->query($sql);
    
    if (!$result) {
        echo "❌ ERROR: No se pudieron obtener las tareas activas\n";
        echo "   Error SQL: " . $GLOBALS['db']->error . "\n";
        escribirLog("ERROR: No se pudieron obtener las tareas activas - " . $GLOBALS['db']->error);
        exit(1);
    }
    
    $totalTareas = $result->num_rows;
    echo "✅ Se encontraron $totalTareas tareas activas para evaluar\n";
    
    if ($totalTareas === 0) {
        echo "⚠️  ADVERTENCIA: No hay tareas activas en el sistema\n";
        echo "   Esto es normal si es la primera ejecución o no se han asignado tareas\n\n";
    } else {
        echo "\n🔍 Evaluando tareas una por una...\n";
        echo "--------------------------------\n";
    }
    
    $tareasVencidas = 0;
    $tareasReinicias = 0;
    $tareasEvaluadas = 0;
    
    while ($tarea = $result->fetch_assoc()) {
        $tareasEvaluadas++;
        $tareaActivaId = $tarea['tarea_activa_id'];
        $fechaInicio = $tarea['fecha_inicio'];
        $periodo = $tarea['periodo_texto']; // Usar el período de la tabla tareas (texto)
        $empleadoNombre = $tarea['empleado_nombre'] ?? 'Sin asignar';
        $tareaContenido = substr($tarea['tarea_contenido'], 0, 30) . '...';
        
        echo "[$tareasEvaluadas/$totalTareas] ID: $tareaActivaId | $empleadoNombre | $tareaContenido\n";
        echo "    📅 Período: $periodo | Inicio: $fechaInicio";
        
        escribirLog("Evaluando tarea activa ID: $tareaActivaId, Período: $periodo, Fecha inicio: $fechaInicio");
        
        // 2. Verificar si la tarea está vencida según su período
        if (esVencida($fechaInicio, $periodo)) {
            echo " → ❌ VENCIDA - PROCESANDO...\n";
            escribirLog("Tarea $tareaActivaId está VENCIDA - Moviendo a historial");
            
            // 3. Mover la tarea a historial_tareas
            $sqlHistorial = "INSERT INTO historial_tareas (
                tarea_activa_id, 
                tarea_id, 
                empleado_id, 
                asignador_id, 
                estado, 
                fecha_inicio, 
                fecha_fin, 
                periodo, 
                observaciones, 
                observaciones_finales,
                urldoc,
                fecha_registro
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $GLOBALS['db']->prepare($sqlHistorial);
            if ($stmt) {
                // Manejar valores nulos para evitar errores
                $observaciones = $tarea['observaciones'] ?? '';
                $observacionesFinales = $tarea['observaciones_finales'] ?? '';
                $urldoc = $tarea['urldoc'] ?? '';
                
                echo "    📝 Datos a mover: Obs=" . (empty($observaciones) ? 'vacío' : 'con datos') . 
                     ", ObsFinales=" . (empty($observacionesFinales) ? 'vacío' : 'con datos') . 
                     ", Doc=" . (empty($urldoc) ? 'sin documento' : 'con documento') . "\n";
                
                $stmt->bind_param(
                    'iiisssissss',
                    $tarea['tarea_activa_id'],
                    $tarea['tarea_id'],
                    $tarea['empleado_id'],
                    $tarea['asignador_id'],
                    $tarea['estado'],
                    $tarea['fecha_inicio'],
                    $tarea['fecha_fin'],
                    $tarea['periodo_dias'],
                    $observaciones,
                    $observacionesFinales,
                    $urldoc
                );
                
                if ($dryRun) {
                    echo "    [DRY-RUN] Simulado INSERT a historial_tareas.\n";
                    escribirLog("[DRY-RUN] Simulado movimiento a historial para tarea $tareaActivaId");
                    $tareasVencidas++;
                    // Simular reinicio también
                    $nuevaFechaInicio = calcularProximaFechaInicio($periodo);
                    $nuevaFechaFin = calcularFechaVencimiento($nuevaFechaInicio, $periodo);
                    echo "    [DRY-RUN] Simulado reinicio para: $nuevaFechaInicio - $nuevaFechaFin\n";
                    $tareasReinicias++;
                } elseif ($stmt->execute()) {
                    echo "    ✅ Movida al historial exitosamente\n";
                    escribirLog("Tarea $tareaActivaId movida al historial exitosamente");
                    $tareasVencidas++;
                    
                    // 4. Reiniciar la tarea para el siguiente ciclo
                    $nuevaFechaInicio = calcularProximaFechaInicio($periodo);
                    $nuevaFechaFin = calcularFechaVencimiento($nuevaFechaInicio, $periodo);
                    
                    echo "    🔄 Reiniciando para: $nuevaFechaInicio - $nuevaFechaFin\n";
                    
                    // Limpiar la tarea para el nuevo ciclo
                    $sqlReinicio = "UPDATE tareas_activas SET 
                        estado = 'Asignado',
                        fecha_inicio = ?,
                        fecha_fin = ?,
                        observaciones = '',
                        observaciones_finales = NULL,
                        urldoc = NULL,
                        fecha_asignacion = NOW()
                        WHERE id = ?";
                    
                    $stmtReinicio = $GLOBALS['db']->prepare($sqlReinicio);
                    if ($stmtReinicio) {
                        $stmtReinicio->bind_param('ssi', $nuevaFechaInicio, $nuevaFechaFin, $tareaActivaId);
                        if ($dryRun) {
                            echo "    [DRY-RUN] Simulado UPDATE de reinicio.\n";
                            escribirLog("[DRY-RUN] Simulado reinicio para tarea $tareaActivaId");
                            $tareasReinicias++;
                        } elseif ($stmtReinicio->execute()) {
                            echo "    ✅ Tarea reiniciada exitosamente\n";
                            escribirLog("Tarea $tareaActivaId reiniciada para período $nuevaFechaInicio - $nuevaFechaFin");
                            $tareasReinicias++;
                        } else {
                            echo "    ❌ ERROR al reiniciar: " . $stmtReinicio->error . "\n";
                            escribirLog("ERROR: No se pudo reiniciar la tarea $tareaActivaId - " . $stmtReinicio->error);
                        }
                        $stmtReinicio->close();
                    } else {
                        echo "    ❌ ERROR al preparar reinicio\n";
                    }
                } else {
                    echo "    ❌ ERROR al mover al historial: " . $stmt->error . "\n";
                    echo "    🔍 SQL Error: " . $GLOBALS['db']->error . "\n";
                    echo "    📊 Datos que fallaron - ID: {$tarea['tarea_activa_id']}, Estado: {$tarea['estado']}\n";
                    escribirLog("ERROR: No se pudo mover la tarea $tareaActivaId al historial - " . $stmt->error);
                    escribirLog("Datos: Estado={$tarea['estado']}, Obs='$observaciones', ObsFinales='$observacionesFinales', Doc='$urldoc'");
                }
                $stmt->close();
            } else {
                echo "    ❌ ERROR al preparar consulta de historial\n";
                escribirLog("ERROR: No se pudo preparar la consulta del historial - " . $GLOBALS['db']->error);
            }
        } else {
            echo " → ✅ VIGENTE (no vencida)\n";
            escribirLog("Tarea $tareaActivaId NO está vencida - Continúa activa");
        }
    }
    
    // Mostrar resumen final en pantalla
    echo "\n🎯 ========================================\n";
    echo "   RESUMEN DE EJECUCIÓN\n";
    echo "========================================\n";
    echo "📊 Total de tareas evaluadas: $tareasEvaluadas\n";
    echo "❌ Tareas vencidas encontradas: $tareasVencidas\n";
    echo "🔄 Tareas reiniciadas exitosamente: $tareasReinicias\n";
    echo "✅ Tareas que continúan vigentes: " . ($tareasEvaluadas - $tareasVencidas) . "\n";
    
    if ($tareasVencidas > 0) {
        echo "\n🚨 ACCIÓN REALIZADA: Se procesaron $tareasVencidas tareas vencidas\n";
        echo "   - Movidas al historial_tareas ✅\n";
        echo "   - Reiniciadas para nuevo período ✅\n";
    } else {
        echo "\n💤 SIN ACCIÓN: No se encontraron tareas vencidas\n";
    }
    
    echo "\n⏰ Ejecución completada: " . date('Y-m-d H:i:s') . "\n";
    echo "=========== FIN CRON ===========\n\n";
    
    // 5. Limpiar archivos huérfanos (opcional)
    // Si hay archivos de soporte que ya no se referencian, se pueden eliminar aquí
    
    escribirLog("=== RESUMEN DE EJECUCIÓN ===");
    escribirLog("Total tareas evaluadas: $tareasEvaluadas");
    escribirLog("Tareas vencidas procesadas: $tareasVencidas");
    escribirLog("Tareas reiniciadas exitosamente: $tareasReinicias");
    escribirLog("=== FIN DEL CRON DE ROTACIÓN DE TAREAS ===");
    
    // 6. Opcional: Notificaciones por email o webhooks
    if ($tareasVencidas > 0) {
        escribirLog("Se procesaron $tareasVencidas tareas vencidas - Sistema funcionando correctamente");
    }
    
} catch (Exception $e) {
    escribirLog("ERROR CRÍTICO: " . $e->getMessage());
    escribirLog("Stack trace: " . $e->getTraceAsString());
    exit(1);
}

escribirLog("Cron ejecutado exitosamente");
// Liberar lock si se tomó
if (isset($lockFp) && is_resource($lockFp)) {
    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);
}
?>
