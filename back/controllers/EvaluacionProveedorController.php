<?php
/**
 * Controlador para Evaluaciones de Proveedores
 * Sistema de Gestión de Tareas
 */

require_once __DIR__ . '/../config/database.php';

class EvaluacionProveedorController {
    private $db;
    
    public function __construct() {
        $this->db = $GLOBALS['db'];
    }
    
    /**
     * Guardar nueva evaluación de proveedor
     */
    public function guardarEvaluacion() {
        try {
            // Verificar autenticación
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            
            // Verificar que el usuario tenga perfil de consejo
            $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
            if ($perfil_usuario !== 'consejo') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Acceso denegado. Solo el perfil Consejo puede evaluar proveedores']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
                return;
            }
            
            // Vincular con plantilla (evaluacion_id) cuando aplique
            $evaluacion_id = isset($input['evaluacion_id']) ? intval($input['evaluacion_id']) : null;
            $plantilla = null;
            if ($evaluacion_id) {
                // Validar que la plantilla exista
                $qp = $this->db->prepare("SELECT id, proveedor, categoria, sede_id FROM evaluaciones_plantillas WHERE id = ? AND publicada = 1");
                if ($qp) {
                    $qp->bind_param('i', $evaluacion_id);
                    $qp->execute();
                    $plantillaRes = $qp->get_result();
                    $plantilla = $plantillaRes->fetch_assoc();
                    $qp->close();
                }
                if (!$plantilla) {
                    echo json_encode(['success' => false, 'error' => 'Plantilla no encontrada o no disponible']);
                    return;
                }
                // Verificar sede contra sedes del usuario (multi-sede)
                $sedesUsuario = $_SESSION['usuario_sede_ids'] ?? '';
                if (!empty($sedesUsuario)) {
                    $sedesIds = array_filter(array_map('intval', explode(',', $sedesUsuario)));
                    if (!in_array(intval($plantilla['sede_id']), $sedesIds)) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'error' => 'No tiene permiso para calificar esta plantilla (sede no asignada)']);
                        return;
                    }
                }
            }
            
            // Validar datos requeridos
            // Si viene de plantilla, tomar proveedor/categoría de la plantilla y bloquear edición
            $proveedor = $plantilla ? ($plantilla['proveedor'] ?? '') : trim($input['nombreProveedor'] ?? '');
            $categoria = $plantilla ? ($plantilla['categoria'] ?? '') : trim($input['categoriaProveedor'] ?? '');
            $criterios = $input['criterios'] ?? [];
            $observaciones = trim($input['observaciones'] ?? '');
            
            if (empty($proveedor) || empty($categoria)) {
                echo json_encode(['success' => false, 'error' => 'Proveedor y categoría son requeridos']);
                return;
            }
            
            // Validar que todos los criterios estén presentes
            $criteriosRequeridos = ['calidad', 'precio', 'tiempo', 'atencion', 'flexibilidad', 'comunicacion', 'cumplimiento'];
            foreach ($criteriosRequeridos as $criterio) {
                if (!isset($criterios[$criterio]) || $criterios[$criterio] < 1 || $criterios[$criterio] > 5) {
                    echo json_encode(['success' => false, 'error' => "Criterio '$criterio' inválido"]);
                    return;
                }
            }
            
            // Calcular promedio
            $suma = array_sum($criterios);
            $promedio = round($suma / count($criterios), 2);
            
            // Obtener datos del evaluador
            $evaluador_id = $_SESSION['usuario_id'];
            $evaluador_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
            
            // Si hay plantilla, verificar que no exista evaluación previa del mismo usuario para esa plantilla
            if ($evaluacion_id) {
                $qv = $this->db->prepare("SELECT id FROM evaluaciones_proveedores WHERE evaluacion_id = ? AND evaluador_id = ? LIMIT 1");
                if ($qv) {
                    $qv->bind_param('ii', $evaluacion_id, $evaluador_id);
                    $qv->execute();
                    $rv = $qv->get_result();
                    if ($rv && $rv->fetch_assoc()) {
                        echo json_encode(['success' => false, 'error' => 'Ya registró una calificación para esta evaluación']);
                        return;
                    }
                    $qv->close();
                }
            }
            
            // Insertar en base de datos
            $query = "INSERT INTO evaluaciones_proveedores (
                proveedor, categoria, evaluador_id, evaluador_nombre,
                calidad, precio, tiempo, atencion, flexibilidad, comunicacion, cumplimiento,
                promedio, observaciones, evaluacion_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($query);
            if (!$stmt) {
                echo json_encode(['success' => false, 'error' => 'Error en la preparación de la consulta']);
                return;
            }
            
            $stmt->bind_param('ssissiiiiiidsi',
                $proveedor, $categoria, $evaluador_id, $evaluador_nombre,
                $criterios['calidad'], $criterios['precio'], $criterios['tiempo'], $criterios['atencion'],
                $criterios['flexibilidad'], $criterios['comunicacion'], $criterios['cumplimiento'],
                $promedio, $observaciones, $evaluacion_id
            );
            
            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Evaluación guardada exitosamente',
                    'id' => $this->db->insert_id,
                    'promedio' => $promedio
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al guardar la evaluación: ' . $this->db->error]);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }

    /**
     * Crear plantilla de evaluación (ADMIN)
     */
    public function crearPlantilla() {
        try {
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            if (($_SESSION['usuario_perfil'] ?? '') !== 'admin') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Solo admin puede crear evaluaciones']);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) { echo json_encode(['success'=>false,'error'=>'Datos inválidos']); return; }
            $proveedor = trim($input['proveedor'] ?? '');
            $categoria = trim($input['categoria'] ?? '');
            $sede_id = intval($input['sede_id'] ?? 0);
            $labels = $input['labels'] ?? [];
            if (!$proveedor || !$categoria || !$sede_id) { echo json_encode(['success'=>false,'error'=>'Proveedor, categoría y sede son requeridos']); return; }
            // Defaults (coinciden con las etiquetas mostradas al Consejo)
            $defaults = [
                'Calidad del Producto/Servicio',
                'Competitividad en Precios',
                'Cumplimiento en Tiempos de Entrega',
                'Atención al Cliente',
                'Flexibilidad y Adaptabilidad',
                'Comunicación y Coordinación',
                'Cumplimiento Contractual'
            ];
            for ($i=0;$i<7;$i++){ if (empty($labels[$i])) $labels[$i] = $defaults[$i]; }
            $creada_por = intval($_SESSION['usuario_id']);
            $stmt = $this->db->prepare("INSERT INTO evaluaciones_plantillas (proveedor,categoria,sede_id,parametro1_label,parametro2_label,parametro3_label,parametro4_label,parametro5_label,parametro6_label,parametro7_label,publicada,creada_por) VALUES (?,?,?,?,?,?,?,?,?,?,1,?)");
            if(!$stmt){ echo json_encode(['success'=>false,'error'=>'Error preparando inserción']); return;}
            $stmt->bind_param('ssisssssssI', /* placeholder invalid to force next alternative */);
        } catch (Throwable $e) {
            // Workaround for PHP bind types with variable-length strings
        }
        try {
            // Re-preparar con tipos correctos
            session_start();
            $input = json_decode(file_get_contents('php://input'), true);
            $proveedor = trim($input['proveedor'] ?? '');
            $categoria = trim($input['categoria'] ?? '');
            $sede_id = intval($input['sede_id'] ?? 0);
            $labels = $input['labels'] ?? [];
            $defaults = [
                'Calidad del Producto/Servicio',
                'Competitividad en Precios',
                'Cumplimiento en Tiempos de Entrega',
                'Atención al Cliente',
                'Flexibilidad y Adaptabilidad',
                'Comunicación y Coordinación',
                'Cumplimiento Contractual'
            ];
            for ($i=0;$i<7;$i++){ if (empty($labels[$i])) $labels[$i] = $defaults[$i]; }
            $creada_por = intval($_SESSION['usuario_id']);
            $stmt = $this->db->prepare("INSERT INTO evaluaciones_plantillas (proveedor,categoria,sede_id,parametro1_label,parametro2_label,parametro3_label,parametro4_label,parametro5_label,parametro6_label,parametro7_label,publicada,creada_por) VALUES (?,?,?,?,?,?,?,?,?,?,1,?)");
            $stmt->bind_param('ssisssssssI', /* placeholder */);
        } catch (Throwable $e) {
            // Para mantener simple, hacemos bind manual concatenando (evitamos prepare en hosting sin mysqlnd)
            $proveedor = $this->db->real_escape_string($proveedor);
            $categoria = $this->db->real_escape_string($categoria);
            $p = array_map(fn($x)=>$this->db->real_escape_string($x), $labels);
            $creada_por = intval($_SESSION['usuario_id']);
            $sql = "INSERT INTO evaluaciones_plantillas (proveedor,categoria,sede_id,parametro1_label,parametro2_label,parametro3_label,parametro4_label,parametro5_label,parametro6_label,parametro7_label,publicada,creada_por) VALUES ('$proveedor','$categoria',$sede_id,'$p[0]','$p[1]','$p[2]','$p[3]','$p[4]','$p[5]','$p[6]',1,$creada_por)";
            if ($this->db->query($sql)) {
                echo json_encode(['success'=>true,'id'=>$this->db->insert_id]);
            } else {
                echo json_encode(['success'=>false,'error'=>'Error al crear plantilla: '.$this->db->error]);
            }
            return;
        }
    }

    /**
     * Listar plantillas para admin
     */
    public function listarPlantillasAdmin() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (($_SESSION['usuario_perfil'] ?? '') !== 'admin') { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Acceso denegado']); return; }
        @file_put_contents(__DIR__ . '/../debug.log', date('c') . " [Eval] listarPlantillasAdmin uid=" . ($_SESSION['usuario_id'] ?? '') . "\n", FILE_APPEND);
        $res = $this->db->query("SELECT p.*, s.nombre as sede_nombre, DATE_FORMAT(fecha_creacion,'%d/%m/%Y %H:%i') as fecha_creacion FROM evaluaciones_plantillas p LEFT JOIN sedes s ON s.id=p.sede_id ORDER BY p.fecha_creacion DESC");
        if ($res === false) {
            @file_put_contents(__DIR__ . '/../debug.log', date('c') . " [Eval] listarPlantillasAdmin DB Error: " . $this->db->error . "\n", FILE_APPEND);
        }
        $data=[]; if($res){ while($r=$res->fetch_assoc()){ $data[]=$r; }}
        echo json_encode(['success'=>true,'plantillas'=>$data]);
    }

    /**
     * Listar plantillas disponibles para consejo (por sedes)
     */
    public function listarPlantillasDisponibles() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (($_SESSION['usuario_perfil'] ?? '') !== 'consejo') { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Acceso denegado']); return; }
        $sedesUsuario = $_SESSION['usuario_sede_ids'] ?? '';
        $ids = array_filter(array_map('intval', explode(',', $sedesUsuario)));
        if (empty($ids)) { echo json_encode(['success'=>true,'plantillas'=>[]]); return; }
        $in = implode(',', $ids);
        $usuarioId = intval($_SESSION['usuario_id'] ?? 0);
        $sql = "SELECT p.id, p.proveedor, p.categoria, p.sede_id, s.nombre as sede_nombre, 
                       p.parametro1_label, p.parametro2_label, p.parametro3_label, p.parametro4_label, p.parametro5_label, p.parametro6_label, p.parametro7_label
                FROM evaluaciones_plantillas p 
                LEFT JOIN sedes s ON s.id=p.sede_id
                LEFT JOIN evaluaciones_proveedores ep ON ep.evaluacion_id = p.id AND ep.evaluador_id = $usuarioId
                WHERE p.publicada=1 AND p.sede_id IN ($in) AND ep.id IS NULL
                ORDER BY p.fecha_creacion DESC";
        @file_put_contents(__DIR__.'/../debug.log', date('c')." [Eval] listarPlantillasDisponibles uid=$usuarioId SQL: ".$sql."\n", FILE_APPEND);
        $res = $this->db->query($sql);
        if ($res === false) {
            @file_put_contents(__DIR__.'/../debug.log', date('c')." [Eval] listarPlantillasDisponibles DB Error: ".$this->db->error."\n", FILE_APPEND);
        }
        $data=[]; if($res){ while($r=$res->fetch_assoc()){ $data[]=$r; }}
        echo json_encode(['success'=>true,'plantillas'=>$data]);
    }

    /**
     * Obtener plantilla por id
     */
    public function obtenerPlantilla($id) {
        session_start();
        if (!isset($_SESSION['usuario_id'])) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'No autorizado']); return; }
        $id = intval($id);
        $sql = "SELECT p.*, s.nombre as sede_nombre FROM evaluaciones_plantillas p LEFT JOIN sedes s ON s.id=p.sede_id WHERE p.id=$id";
        $res = $this->db->query($sql);
        if ($res && $row=$res->fetch_assoc()) { echo json_encode(['success'=>true,'plantilla'=>$row]); } else { echo json_encode(['success'=>false,'error'=>'No encontrada']); }
    }
    
    /**
     * Obtener todas las evaluaciones
     */
    public function obtenerEvaluaciones() {
        try {
            // Verificar autenticación
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            
            $perfil = $_SESSION['usuario_perfil'] ?? '';
            $usuarioId = intval($_SESSION['usuario_id']);
            $where = '';
            if ($perfil === 'consejo') {
                $where = "WHERE evaluador_id = $usuarioId";
            }
            @file_put_contents(__DIR__.'/../debug.log', date('c')." [Eval] obtenerEvaluaciones perfil=$perfil uid=$usuarioId where='".$where."'\n", FILE_APPEND);
            $query = "SELECT 
                id, proveedor, categoria, evaluador_nombre as evaluador,
                calidad, precio, tiempo, atencion, flexibilidad, comunicacion, cumplimiento,
                promedio, observaciones,
                DATE_FORMAT(fecha_evaluacion, '%d/%m/%Y %H:%i') as fecha_evaluacion
            FROM evaluaciones_proveedores 
            $where
            ORDER BY fecha_evaluacion DESC";
            @file_put_contents(__DIR__.'/../debug.log', date('c')." [Eval] obtenerEvaluaciones SQL: ".$query."\n", FILE_APPEND);
            $result = $this->db->query($query);
            if ($result === false) {
                @file_put_contents(__DIR__.'/../debug.log', date('c')." [Eval] obtenerEvaluaciones DB Error: ".$this->db->error."\n", FILE_APPEND);
            }
            $evaluaciones = [];
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $evaluaciones[] = $row;
                }
            }
            echo json_encode([
                'success' => true,
                'evaluaciones' => $evaluaciones
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Obtener ranking de proveedores
     */
    public function obtenerRanking() {
        try {
            // Verificar autenticación
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            
            $query = "SELECT 
                proveedor,
                ROUND(AVG(promedio), 2) as promedio,
                COUNT(*) as total_evaluaciones,
                DATE_FORMAT(MAX(fecha_evaluacion), '%d/%m/%Y') as ultima_evaluacion
            FROM evaluaciones_proveedores 
            GROUP BY proveedor 
            ORDER BY promedio DESC, total_evaluaciones DESC";
            
            $result = $this->db->query($query);
            $ranking = [];
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $ranking[] = $row;
                }
            }
            
            echo json_encode([
                'success' => true,
                'ranking' => $ranking
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Obtener estadísticas generales
     */
    public function obtenerEstadisticas() {
        try {
            // Verificar autenticación
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            
            // Estadísticas por categoría
            $queryCategorias = "SELECT categoria, COUNT(*) as total 
                               FROM evaluaciones_proveedores 
                               GROUP BY categoria 
                               ORDER BY total DESC";
            
            $resultCategorias = $this->db->query($queryCategorias);
            $categorias = [];
            
            if ($resultCategorias) {
                while ($row = $resultCategorias->fetch_assoc()) {
                    $categorias[$row['categoria']] = (int)$row['total'];
                }
            }
            
            // Promedios por criterios
            $queryCriterios = "SELECT 
                ROUND(AVG(calidad), 2) as calidad,
                ROUND(AVG(precio), 2) as precio,
                ROUND(AVG(tiempo), 2) as tiempo,
                ROUND(AVG(atencion), 2) as atencion,
                ROUND(AVG(flexibilidad), 2) as flexibilidad,
                ROUND(AVG(comunicacion), 2) as comunicacion,
                ROUND(AVG(cumplimiento), 2) as cumplimiento
            FROM evaluaciones_proveedores";
            
            $resultCriterios = $this->db->query($queryCriterios);
            $promediosCriterios = [];
            
            if ($resultCriterios && $row = $resultCriterios->fetch_assoc()) {
                $promediosCriterios = [
                    'calidad' => (float)$row['calidad'],
                    'precio' => (float)$row['precio'],
                    'tiempo' => (float)$row['tiempo'],
                    'atencion' => (float)$row['atencion'],
                    'flexibilidad' => (float)$row['flexibilidad'],
                    'comunicacion' => (float)$row['comunicacion'],
                    'cumplimiento' => (float)$row['cumplimiento']
                ];
            }
            
            echo json_encode([
                'success' => true,
                'categorias' => $categorias,
                'promedios_criterios' => $promediosCriterios
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Obtener detalle de una evaluación específica
     */
    public function obtenerDetalleEvaluacion($id) {
        try {
            // Verificar autenticación
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            
            if (empty($id) || !is_numeric($id)) {
                echo json_encode(['success' => false, 'error' => 'ID inválido']);
                return;
            }
            
            // Traer también labels de plantilla si aplica
            $query = "SELECT 
                ep.id, ep.proveedor, ep.categoria, ep.evaluador_nombre as evaluador,
                ep.calidad, ep.precio, ep.tiempo, ep.atencion, ep.flexibilidad, ep.comunicacion, ep.cumplimiento,
                ep.promedio, ep.observaciones, ep.evaluacion_id,
                DATE_FORMAT(ep.fecha_evaluacion, '%d/%m/%Y %H:%i') as fecha_evaluacion,
                pl.parametro1_label, pl.parametro2_label, pl.parametro3_label, pl.parametro4_label, pl.parametro5_label, pl.parametro6_label, pl.parametro7_label
            FROM evaluaciones_proveedores ep
            LEFT JOIN evaluaciones_plantillas pl ON pl.id = ep.evaluacion_id
            WHERE ep.id = ?";
            
            $stmt = $this->db->prepare($query);
            if (!$stmt) {
                echo json_encode(['success' => false, 'error' => 'Error en la consulta']);
                return;
            }
            
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                // Preparar labels
                $labels = [
                    $row['parametro1_label'] ?? 'Calidad',
                    $row['parametro2_label'] ?? 'Precio',
                    $row['parametro3_label'] ?? 'Tiempo',
                    $row['parametro4_label'] ?? 'Atención',
                    $row['parametro5_label'] ?? 'Flexibilidad',
                    $row['parametro6_label'] ?? 'Comunicación',
                    $row['parametro7_label'] ?? 'Cumplimiento'
                ];
                echo json_encode([
                    'success' => true,
                    'evaluacion' => $row,
                    'labels' => $labels
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Evaluación no encontrada']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Eliminar evaluación
     */
    public function eliminarEvaluacion($id) {
        try {
            // Verificar autenticación
            session_start();
            if (!isset($_SESSION['usuario_id'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'No autorizado']);
                return;
            }
            
            // Verificar que el usuario tenga perfil de consejo
            $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
            if ($perfil_usuario !== 'consejo') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Acceso denegado']);
                return;
            }
            
            if (empty($id) || !is_numeric($id)) {
                echo json_encode(['success' => false, 'error' => 'ID inválido']);
                return;
            }
            
            $query = "DELETE FROM evaluaciones_proveedores WHERE id = ?";
            $stmt = $this->db->prepare($query);
            
            if (!$stmt) {
                echo json_encode(['success' => false, 'error' => 'Error en la consulta']);
                return;
            }
            
            $stmt->bind_param('i', $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'Evaluación eliminada exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Evaluación no encontrada']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al eliminar la evaluación']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Crear tabla si no existe (para instalación automática)
     */
    public function crearTabla() {
        try {
            $sql = file_get_contents(__DIR__ . '/../sql/evaluaciones_proveedores.sql');
            
            if ($sql && $this->db->multi_query($sql)) {
                do {
                    // Procesar todos los resultados
                    if ($result = $this->db->store_result()) {
                        $result->free();
                    }
                } while ($this->db->next_result());
                
                echo json_encode(['success' => true, 'message' => 'Tabla creada exitosamente']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al crear la tabla: ' . $this->db->error]);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
}

?>
