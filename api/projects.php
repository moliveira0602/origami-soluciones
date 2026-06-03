<?php
// api/projects.php
// API Endpoint para Gestión de Proyectos - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/recalc_project.php';
$pdo = require __DIR__ . '/../config/db.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$usuario = getUsuarioActual();

// Operaciones por ID (PUT, DELETE)
if ($id !== null) {
    // Buscar si el proyecto existe
    $stmt = $pdo->prepare("SELECT * FROM proyectos WHERE id = ?");
    $stmt->execute([$id]);
    $proyecto = $stmt->fetch();
    
    if (!$proyecto) {
        jsonError('El proyecto no existe.', 404);
    }

    if ($method === 'PUT') {
        validateRequestCsrf();
        
        // Reglas de acceso para edición:
        // - Administrador: Edita cualquier proyecto.
        // - Jefe Proyecto: Solo edita si es el responsable del proyecto.
        // - Colaborador: Sin acceso (403)
        if ($usuario['rol'] === 'colaborador') {
            jsonError('Acceso denegado. No tienes permisos para editar proyectos.', 403);
        }
        if ($usuario['rol'] === 'jefe_proyecto' && (int)$proyecto['responsable_id'] !== $usuario['id']) {
            jsonError('Acceso denegado. Solo puedes editar tus propios proyectos.', 403);
        }

        $input = getJsonInput();
        $nombre = $input['nombre'] ?? '';
        $descripcion = $input['descripcion'] ?? '';
        $fecha_inicio = $input['fecha_inicio'] ?? '';
        $fecha_entrega = $input['fecha_entrega'] ?? '';
        $responsable_id = isset($input['responsable_id']) ? (int)$input['responsable_id'] : null;
        $estado = $input['estado'] ?? $proyecto['estado']; // Si no viene, mantener el actual

        // Validaciones obligatorias
        if (empty($nombre) || empty($descripcion) || empty($fecha_inicio) || empty($fecha_entrega) || !$responsable_id) {
            jsonError('Todos los campos son obligatorios.', 400);
        }

        // Validar nombre único (excluyendo el proyecto actual)
        $stmtName = $pdo->prepare("SELECT COUNT(*) FROM proyectos WHERE nombre = ? AND id != ?");
        $stmtName->execute([$nombre, $id]);
        if ($stmtName->fetchColumn() > 0) {
            jsonError('Ya existe otro proyecto con ese mismo nombre.', 400);
        }

        // Validar fechas: fecha_entrega > fecha_inicio
        if (strtotime($fecha_entrega) <= strtotime($fecha_inicio)) {
            jsonError('La fecha de entrega debe ser posterior a la fecha de inicio.', 400);
        }

        // Validar que el responsable tenga el rol jefe_proyecto
        $stmtResp = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmtResp->execute([$responsable_id]);
        $respUser = $stmtResp->fetch();
        if (!$respUser || $respUser['rol'] !== 'jefe_proyecto') {
            jsonError('El responsable asignado debe tener el rol de Jefe de Proyecto.', 400);
        }

        // Actualizar datos
        try {
            $stmtUpdate = $pdo->prepare("
                UPDATE proyectos 
                SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_entrega = ?, responsable_id = ?, estado = ?
                WHERE id = ?
            ");
            $stmtUpdate->execute([$nombre, $descripcion, $fecha_inicio, $fecha_entrega, $responsable_id, $estado, $id]);
            
            // Recalcular porcentaje y corregir estado según fases (si el estado no es pausado)
            recalcularProyecto($id, $pdo);

            // Obtener datos actualizados del proyecto
            $stmtUpdated = $pdo->prepare("SELECT * FROM proyectos WHERE id = ?");
            $stmtUpdated->execute([$id]);
            $proyectoActualizado = $stmtUpdated->fetch();

            jsonResponse($proyectoActualizado, 200);

        } catch (PDOException $e) {
            jsonError('Error al actualizar el proyecto: ' . $e->getMessage(), 500);
        }

    } elseif ($method === 'DELETE') {
        validateRequestCsrf();
        
        // Solo administrador puede borrar
        if ($usuario['rol'] !== 'administrador') {
            jsonError('Acceso denegado. Solo un administrador puede eliminar proyectos.', 403);
        }

        try {
            $stmtDelete = $pdo->prepare("DELETE FROM proyectos WHERE id = ?");
            $stmtDelete->execute([$id]);
            jsonResponse(['message' => 'Proyecto eliminado exitosamente.']);
        } catch (PDOException $e) {
            jsonError('Error al eliminar el proyecto: ' . $e->getMessage(), 500);
        }

    } else {
        jsonError('Método no permitido.', 405);
    }

// Operaciones globales sin ID (GET listado, POST creación)
} else {
    if ($method === 'GET') {
        try {
            // administrador / jefe_proyecto: ven todos los proyectos
            // colaborador: ve solo los proyectos en los que participa
            $sql = "
                SELECT p.*, 
                       u.nombre as responsable_nombre, 
                       u.apellidos as responsable_apellidos
                FROM proyectos p
                LEFT JOIN usuarios u ON p.responsable_id = u.id
            ";
            
            $where = [];
            $params = [];

            if ($usuario['rol'] === 'colaborador') {
                $sql .= " INNER JOIN proyecto_miembro pm ON p.id = pm.proyecto_id";
                $where[] = "pm.usuario_id = ?";
                $params[] = $usuario['id'];
            }

            // Aplicar filtros
            if (!empty($_GET['estado'])) {
                $where[] = "p.estado = ?";
                $params[] = $_GET['estado'];
            }
            if (!empty($_GET['responsable_id'])) {
                $where[] = "p.responsable_id = ?";
                $params[] = (int)$_GET['responsable_id'];
            }
            if (!empty($_GET['q'])) {
                $where[] = "p.nombre LIKE ?";
                $params[] = '%' . $_GET['q'] . '%';
            }

            if ($where) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }

            $sql .= " ORDER BY p.id DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $proyectos = $stmt->fetchAll();

            jsonResponse($proyectos);

        } catch (PDOException $e) {
            jsonError('Error al listar proyectos: ' . $e->getMessage(), 500);
        }

    } elseif ($method === 'POST') {
        validateRequestCsrf();
        
        // Solo administrador o jefe_proyecto pueden crear
        if ($usuario['rol'] === 'colaborador') {
            jsonError('Acceso denegado. No tienes permisos para crear proyectos.', 403);
        }

        $input = getJsonInput();
        $nombre = $input['nombre'] ?? '';
        $descripcion = $input['descripcion'] ?? '';
        $fecha_inicio = $input['fecha_inicio'] ?? '';
        $fecha_entrega = $input['fecha_entrega'] ?? '';
        $responsable_id = isset($input['responsable_id']) ? (int)$input['responsable_id'] : null;

        // Validaciones de obligatoriedad
        if (empty($nombre) || empty($descripcion) || empty($fecha_inicio) || empty($fecha_entrega) || !$responsable_id) {
            jsonError('Todos los campos son obligatorios para crear un proyecto.', 400);
        }

        // Nombre único
        $stmtName = $pdo->prepare("SELECT COUNT(*) FROM proyectos WHERE nombre = ?");
        $stmtName->execute([$nombre]);
        if ($stmtName->fetchColumn() > 0) {
            jsonError('El nombre del proyecto ya está en uso.', 400);
        }

        // Fechas coherentes: fecha_entrega > fecha_inicio
        if (strtotime($fecha_entrega) <= strtotime($fecha_inicio)) {
            jsonError('La fecha de entrega debe ser posterior a la fecha de inicio.', 400);
        }

        // Responsable debe tener rol jefe_proyecto
        $stmtResp = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmtResp->execute([$responsable_id]);
        $respUser = $stmtResp->fetch();
        if (!$respUser || $respUser['rol'] !== 'jefe_proyecto') {
            jsonError('El responsable asignado debe tener el rol de Jefe de Proyecto.', 400);
        }

        try {
            $stmtInsert = $pdo->prepare("
                INSERT INTO proyectos (nombre, descripcion, fecha_inicio, fecha_entrega, responsable_id, estado, porcentaje_avance)
                VALUES (?, ?, ?, ?, ?, 'planificacion', 0)
            ");
            $stmtInsert->execute([$nombre, $descripcion, $fecha_inicio, $fecha_entrega, $responsable_id]);
            $nuevoId = $pdo->lastInsertId();

            // Asignar automáticamente al responsable como miembro del proyecto
            // para que también le aparezca en sus listados personales.
            $stmtMemb = $pdo->prepare("
                INSERT INTO proyecto_miembro (proyecto_id, usuario_id, rol_en_proyecto)
                VALUES (?, ?, 'Jefe de Proyecto')
            ");
            $stmtMemb->execute([$nuevoId, $responsable_id]);

            $stmtProject = $pdo->prepare("SELECT * FROM proyectos WHERE id = ?");
            $stmtProject->execute([$nuevoId]);
            $proyectoCreado = $stmtProject->fetch();

            jsonResponse($proyectoCreado, 201);

        } catch (PDOException $e) {
            jsonError('Error al crear el proyecto: ' . $e->getMessage(), 500);
        }

    } else {
        jsonError('Método no permitido.', 405);
    }
}
