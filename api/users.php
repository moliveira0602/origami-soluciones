<?php
// api/users.php
// API Endpoint para listar usuarios - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$pdo = require __DIR__ . '/../config/db.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$usuario = getUsuarioActual();

// Los colaboradores no tienen acceso a la gestión de usuarios
if ($usuario['rol'] === 'colaborador') {
    jsonError('Acceso denegado.', 403);
}

if ($method === 'GET') {
    try {
        $sql = "SELECT id, nombre, apellidos, correo, rol, departamento, created_at FROM usuarios";
        $where = [];
        $params = [];

        // Soporte para filtrar por rol
        if (!empty($_GET['rol'])) {
            $where[] = "rol = ?";
            $params[] = $_GET['rol'];
        }

        if ($where) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY nombre, apellidos";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $usuarios = $stmt->fetchAll();

        jsonResponse($usuarios);

    } catch (PDOException $e) {
        jsonError('Error al listar usuarios: ' . $e->getMessage(), 500);
    }

} elseif (in_array($method, ['POST', 'PUT', 'DELETE'])) {
    // Solo los administradores pueden modificar usuarios
    if ($usuario['rol'] !== 'administrador') {
        jsonError('Acceso denegado. Solo los administradores pueden gestionar usuarios.', 403);
    }

    validateRequestCsrf();

    if ($method === 'POST') {
        $input = getJsonInput();
        $nombre = $input['nombre'] ?? '';
        $apellidos = $input['apellidos'] ?? '';
        $correo = $input['correo'] ?? '';
        $contrasena = $input['contrasena'] ?? '';
        $rol = $input['rol'] ?? '';
        $departamento = $input['departamento'] ?? null;

        // Validaciones
        if (empty(trim($nombre)) || empty(trim($apellidos)) || empty(trim($correo)) || empty($contrasena) || empty($rol)) {
            jsonError('Todos los campos excepto departamento son obligatorios.', 400);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            jsonError('El correo electrónico no es válido.', 400);
        }

        if (strlen($contrasena) < 8) {
            jsonError('La contraseña debe tener al menos 8 caracteres.', 400);
        }

        if (!in_array($rol, ['administrador', 'jefe_proyecto', 'colaborador'])) {
            jsonError('El rol especificado no es válido.', 400);
        }

        try {
            // Verificar que el correo sea único
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = ?");
            $stmtCheck->execute([$correo]);
            if ($stmtCheck->fetchColumn() > 0) {
                jsonError('El correo electrónico ya está registrado por otro usuario.', 400);
            }

            // Insertar usuario
            $hashedPassword = password_hash($contrasena, PASSWORD_BCRYPT);
            $stmtInsert = $pdo->prepare("
                INSERT INTO usuarios (nombre, apellidos, correo, contrasena, rol, departamento)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtInsert->execute([
                trim($nombre),
                trim($apellidos),
                trim($correo),
                $hashedPassword,
                $rol,
                $departamento ? trim($departamento) : null
            ]);

            $nuevoId = $pdo->lastInsertId();
            
            // Retornar detalles del usuario
            $stmtUser = $pdo->prepare("SELECT id, nombre, apellidos, correo, rol, departamento, created_at FROM usuarios WHERE id = ?");
            $stmtUser->execute([$nuevoId]);
            jsonResponse($stmtUser->fetch(), 201);

        } catch (PDOException $e) {
            jsonError('Error al crear el usuario: ' . $e->getMessage(), 500);
        }

    } elseif ($method === 'PUT') {
        if (!$id) {
            jsonError('ID de usuario no especificado.', 400);
        }

        // Verificar que el usuario exista
        $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmtUser->execute([$id]);
        $targetUser = $stmtUser->fetch();
        if (!$targetUser) {
            jsonError('El usuario no existe.', 404);
        }

        $input = getJsonInput();
        $nombre = $input['nombre'] ?? '';
        $apellidos = $input['apellidos'] ?? '';
        $correo = $input['correo'] ?? '';
        $contrasena = $input['contrasena'] ?? '';
        $rol = $input['rol'] ?? '';
        $departamento = $input['departamento'] ?? null;

        // Validaciones
        if (empty(trim($nombre)) || empty(trim($apellidos)) || empty(trim($correo)) || empty($rol)) {
            jsonError('El nombre, apellidos, correo y rol son campos obligatorios.', 400);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            jsonError('El correo electrónico no es válido.', 400);
        }

        if (!in_array($rol, ['administrador', 'jefe_proyecto', 'colaborador'])) {
            jsonError('El rol especificado no es válido.', 400);
        }

        if (!empty($contrasena) && strlen($contrasena) < 8) {
            jsonError('La contraseña debe tener al menos 8 caracteres.', 400);
        }

        try {
            // Verificar que el correo sea único
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = ? AND id != ?");
            $stmtCheck->execute([$correo, $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                jsonError('El correo electrónico ya está registrado por otro usuario.', 400);
            }

            // Actualizar usuario
            if (!empty($contrasena)) {
                $hashedPassword = password_hash($contrasena, PASSWORD_BCRYPT);
                $stmtUpdate = $pdo->prepare("
                    UPDATE usuarios 
                    SET nombre = ?, apellidos = ?, correo = ?, contrasena = ?, rol = ?, departamento = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([
                    trim($nombre),
                    trim($apellidos),
                    trim($correo),
                    $hashedPassword,
                    $rol,
                    $departamento ? trim($departamento) : null,
                    $id
                ]);
            } else {
                $stmtUpdate = $pdo->prepare("
                    UPDATE usuarios 
                    SET nombre = ?, apellidos = ?, correo = ?, rol = ?, departamento = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([
                    trim($nombre),
                    trim($apellidos),
                    trim($correo),
                    $rol,
                    $departamento ? trim($departamento) : null,
                    $id
                ]);
            }

            // Si el rol cambia y era jefe de proyecto, verificar que no sea responsable de proyectos activos
            // ya que el responsable de un proyecto debe ser jefe de proyecto.
            if ($rol !== 'jefe_proyecto' && $targetUser['rol'] === 'jefe_proyecto') {
                $stmtProjCheck = $pdo->prepare("SELECT COUNT(*) FROM proyectos WHERE responsable_id = ?");
                $stmtProjCheck->execute([$id]);
                if ($stmtProjCheck->fetchColumn() > 0) {
                    jsonError('No se puede cambiar el rol de este usuario porque es responsable de proyectos activos. Asigne otro responsable antes.', 400);
                }
            }

            // Retornar usuario actualizado
            $stmtUpdated = $pdo->prepare("SELECT id, nombre, apellidos, correo, rol, departamento, created_at FROM usuarios WHERE id = ?");
            $stmtUpdated->execute([$id]);
            jsonResponse($stmtUpdated->fetch(), 200);

        } catch (PDOException $e) {
            jsonError('Error al actualizar el usuario: ' . $e->getMessage(), 500);
        }

    } elseif ($method === 'DELETE') {
        if (!$id) {
            jsonError('ID de usuario no especificado.', 400);
        }

        // Prevenir auto-eliminación
        if ($id === $usuario['id']) {
            jsonError('No puedes eliminar tu propio usuario administrador.', 400);
        }

        // Verificar que el usuario exista
        $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmtUser->execute([$id]);
        if (!$stmtUser->fetch()) {
            jsonError('El usuario no existe.', 404);
        }

        try {
            // Eliminar usuario
            $stmtDelete = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmtDelete->execute([$id]);
            jsonResponse(['message' => 'Usuario eliminado exitosamente.']);

        } catch (PDOException $e) {
            // Verificar si hay violación de restricción de clave foránea
            if ($e->getCode() == '23000') {
                jsonError('No se puede eliminar a este usuario porque está asignado como responsable o participa en algún proyecto activo.', 400);
            } else {
                jsonError('Error al eliminar el usuario: ' . $e->getMessage(), 500);
            }
        }
    }
} else {
    jsonError('Método no permitido.', 405);
}