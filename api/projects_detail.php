<?php
// api/projects_detail.php
// API Endpoint para Detalle Completo de un Proyecto - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$pdo = require __DIR__ . '/../config/db.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido. Se requiere GET.', 405);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$id) {
    jsonError('ID de proyecto no válido.', 400);
}

$usuario = getUsuarioActual();

try {
    // 1. Cargar el proyecto base
    $stmt = $pdo->prepare("
        SELECT p.*, 
               u.nombre as responsable_nombre, 
               u.apellidos as responsable_apellidos,
               u.correo as responsable_correo
        FROM proyectos p
        LEFT JOIN usuarios u ON p.responsable_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    $proyecto = $stmt->fetch();

    if (!$proyecto) {
        jsonError('El proyecto no existe.', 404);
    }

    // 2. Verificar permisos de visualización:
    // - administrador / jefe_proyecto: pueden ver todos.
    // - colaborador: solo ve si es miembro del proyecto.
    if ($usuario['rol'] === 'colaborador') {
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
        $stmtCheck->execute([$id, $usuario['id']]);
        if ($stmtCheck->fetchColumn() == 0) {
            jsonError('Acceso denegado. No eres miembro de este proyecto.', 403);
        }
    }

    // 3. Cargar fases ordenadas por orden ASC
    $stmtFases = $pdo->prepare("SELECT * FROM fases WHERE proyecto_id = ? ORDER BY orden ASC, id ASC");
    $stmtFases->execute([$id]);
    $fases = $stmtFases->fetchAll();

    // 4. Cargar miembros del proyecto (con sus datos de usuario asociados)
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
    $stmtMiembros->execute([$id]);
    $miembros = $stmtMiembros->fetchAll();

    // Responder con los datos agrupados
    jsonResponse([
        'proyecto' => $proyecto,
        'fases'    => $fases,
        'miembros' => $miembros
    ]);

} catch (PDOException $e) {
    jsonError('Error al recuperar detalles del proyecto: ' . $e->getMessage(), 500);
}
