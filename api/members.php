<?php
// api/members.php
// API Endpoint para Miembros del Proyecto - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$pdo = require __DIR__ . '/../config/db.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null; // Para DELETE
$usuario = getUsuarioActual();

if (!$project_id) {
    jsonError('ID de proyecto no especificado.', 400);
}

try {
    // Validar si el proyecto existe
    $stmt = $pdo->prepare("SELECT * FROM proyectos WHERE id = ?");
    $stmt->execute([$project_id]);
    $proyecto = $stmt->fetch();

    if (!$proyecto) {
        jsonError('El proyecto no existe.', 404);
    }

    if ($method === 'GET') {
        // Validación de acceso para colaboradores
        if ($usuario['rol'] === 'colaborador') {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
            $stmtCheck->execute([$project_id, $usuario['id']]);
            if ($stmtCheck->fetchColumn() == 0) {
                jsonError('Acceso denegado. No eres miembro de este proyecto.', 403);
            }
        }

        // Obtener miembros del proyecto
        $stmtMiembros = $pdo->prepare("
            SELECT pm.id as asignacion_id, 
                   pm.usuario_id, 
                   pm.rol_en_proyecto, 
                   pm.fecha_asignacion,
                   u.nombre, 
                   u.apellidos, 
                   u.correo, 
                   u.rol, 
                   u.departamento
            FROM proyecto_miembro pm
            INNER JOIN usuarios u ON pm.usuario_id = u.id
            WHERE pm.proyecto_id = ?
            ORDER BY pm.id ASC
        ");
        $stmtMiembros->execute([$project_id]);
        $miembros = $stmtMiembros->fetchAll();

        jsonResponse($miembros);

    } elseif ($method === 'POST') {
        validateRequestCsrf();

        // Control de permisos para asignación:
        // - administrador: puede asignar miembros a cualquier proyecto.
        // - jefe_proyecto: solo puede asignar si es el responsable_id del proyecto.
        // - colaborador: sin acceso.
        if ($usuario['rol'] === 'colaborador') {
            jsonError('Acceso denegado. Los colaboradores no pueden añadir miembros.', 403);
        }
        if ($usuario['rol'] === 'jefe_proyecto' && (int)$proyecto['responsable_id'] !== $usuario['id']) {
            jsonError('Acceso denegado. Solo puedes asignar miembros a proyectos de los que eres responsable.', 403);
        }

        $input = getJsonInput();
        $target_user_id = isset($input['usuario_id']) ? (int)$input['usuario_id'] : null;
        $rol_en_proyecto = $input['rol_en_proyecto'] ?? '';

        if (!$target_user_id || empty(trim($rol_en_proyecto))) {
            jsonError('El ID del usuario y el rol en el proyecto son campos requeridos.', 400);
        }

        // Validar si el usuario a añadir existe
        $stmtUser = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmtUser->execute([$target_user_id]);
        $targetUser = $stmtUser->fetch();
        if (!$targetUser) {
            jsonError('El usuario que intentas añadir no existe.', 404);
        }

        // Validar duplicados
        $stmtDup = $pdo->prepare("SELECT COUNT(*) FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
        $stmtDup->execute([$project_id, $target_user_id]);
        if ($stmtDup->fetchColumn() > 0) {
            jsonError('El usuario ya pertenece a este proyecto.', 400);
        }

        // Registrar miembro
        $stmtInsert = $pdo->prepare("
            INSERT INTO proyecto_miembro (proyecto_id, usuario_id, rol_en_proyecto)
            VALUES (?, ?, ?)
        ");
        $stmtInsert->execute([$project_id, $target_user_id, trim($rol_en_proyecto)]);

        jsonResponse(['message' => 'Miembro añadido con éxito.'], 201);

    } elseif ($method === 'DELETE') {
        validateRequestCsrf();

        // Control de permisos para desasignación:
        // - administrador: cualquier proyecto.
        // - jefe_proyecto: solo si es responsable_id.
        if ($usuario['rol'] === 'colaborador') {
            jsonError('Acceso denegado. Los colaboradores no pueden remover miembros.', 403);
        }
        if ($usuario['rol'] === 'jefe_proyecto' && (int)$proyecto['responsable_id'] !== $usuario['id']) {
            jsonError('Acceso denegado. Solo puedes remover miembros de tus propios proyectos.', 403);
        }

        if (!$user_id) {
            jsonError('ID de usuario no especificado para la desasignación.', 400);
        }

        // No permitir que el responsable se autoelimine a menos que sea el administrador
        // ya que el proyecto siempre necesita a su responsable.
        if ($user_id === (int)$proyecto['responsable_id'] && $usuario['rol'] !== 'administrador') {
            jsonError('No puedes remover al responsable directo del proyecto. Modifica primero el responsable.', 400);
        }

        $stmtDelete = $pdo->prepare("DELETE FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
        $stmtDelete->execute([$project_id, $user_id]);

        jsonResponse(['message' => 'Miembro eliminado del equipo con éxito.']);
    } else {
        jsonError('Método no permitido.', 405);
    }

} catch (PDOException $e) {
    jsonError('Error del servidor: ' . $e->getMessage(), 500);
}
