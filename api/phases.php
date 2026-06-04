<?php
// api/phases.php
// API Endpoint para Gestión de Fases del Proyecto - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/recalc_project.php';
$pdo = require __DIR__ . '/../config/db.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;
$id = isset($_GET['id']) ? (int)$_GET['id'] : null; // Para PUT y DELETE
$usuario = getUsuarioActual();

// Caso A: Operaciones agrupadas por Proyecto (GET listado, POST creación)
if ($project_id !== null) {
    // Validar existencia del proyecto
    $stmt = $pdo->prepare("SELECT * FROM proyectos WHERE id = ?");
    $stmt->execute([$project_id]);
    $proyecto = $stmt->fetch();

    if (!$proyecto) {
        jsonError('El proyecto no existe.', 404);
    }

    if ($method === 'GET') {
        // Colaboradores: verificar membresía
        if ($usuario['rol'] === 'colaborador') {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
            $stmtCheck->execute([$project_id, $usuario['id']]);
            if ($stmtCheck->fetchColumn() == 0) {
                jsonError('Acceso denegado. No perteneces a este proyecto.', 403);
            }
        }

        // Obtener fases
        $stmtFases = $pdo->prepare("SELECT * FROM fases WHERE proyecto_id = ? ORDER BY orden ASC, id ASC");
        $stmtFases->execute([$project_id]);
        $fases = $stmtFases->fetchAll();

        jsonResponse($fases);

    } elseif ($method === 'POST') {
        validateRequestCsrf();

        // Control de permisos para creación de fases
        if ($usuario['rol'] === 'colaborador') {
            jsonError('Acceso denegado. Los colaboradores no pueden crear fases.', 403);
        }
        if ($usuario['rol'] === 'jefe_proyecto' && (int)$proyecto['responsable_id'] !== $usuario['id']) {
            jsonError('Acceso denegado. Solo el responsable del proyecto puede añadir fases.', 403);
        }

        $input = getJsonInput();
        $nombre = $input['nombre'] ?? '';
        $descripcion = $input['descripcion'] ?? '';

        if (empty(trim($nombre))) {
            jsonError('El nombre de la fase es obligatorio.', 400);
        }

        try {
            // Autoasignar orden: MAX(orden) + 1
            $stmtMax = $pdo->prepare("SELECT MAX(orden) FROM fases WHERE proyecto_id = ?");
            $stmtMax->execute([$project_id]);
            $maxOrden = (int)$stmtMax->fetchColumn();
            $nuevoOrden = $maxOrden + 1;

            $stmtInsert = $pdo->prepare("
                INSERT INTO fases (proyecto_id, nombre, descripcion, orden, completada)
                VALUES (?, ?, ?, ?, 0)
            ");
            $stmtInsert->execute([$project_id, trim($nombre), trim($descripcion), $nuevoOrden]);

            // Recalcular estado y porcentaje del proyecto
            recalcularProyecto($project_id, $pdo);

            jsonResponse(['message' => 'Fase añadida con éxito.'], 201);

        } catch (PDOException $e) {
            jsonError('Error al crear la fase: ' . $e->getMessage(), 500);
        }
    } else {
        jsonError('Método no permitido.', 405);
    }

// Caso B: Operaciones individuales por Fase (PUT modificación, DELETE eliminación)
} elseif ($id !== null) {
    try {
        // Cargar fase y datos relevantes del proyecto
        $stmt = $pdo->prepare("
            SELECT f.*, p.responsable_id, p.estado as proyecto_estado
            FROM fases f
            INNER JOIN proyectos p ON f.proyecto_id = p.id
            WHERE f.id = ?
        ");
        $stmt->execute([$id]);
        $fase = $stmt->fetch();

        if (!$fase) {
            jsonError('La fase no existe.', 404);
        }

        $project_id = (int)$fase['proyecto_id'];
        $responsable_id = (int)$fase['responsable_id'];
        $proyecto_estado = $fase['proyecto_estado'];

        if ($method === 'PUT') {
            validateRequestCsrf();
            $input = getJsonInput();

            // 1. Si es reordenamiento (move_up / move_down)
            if (isset($input['action']) && in_array($input['action'], ['move_up', 'move_down'])) {
                // Verificar si tiene permiso para reordenar
                $is_authorized = false;
                if ($usuario['rol'] === 'administrador') {
                    $is_authorized = true;
                } elseif ($usuario['rol'] === 'jefe_proyecto' && $responsable_id === $usuario['id']) {
                    $is_authorized = true;
                } else {
                    // Verificar pertenencia al proyecto
                    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
                    $stmtCheck->execute([$project_id, $usuario['id']]);
                    if ($stmtCheck->fetchColumn() > 0) {
                        $is_authorized = true;
                    }
                }

                if (!$is_authorized) {
                    jsonError('Acceso denegado. No tienes permisos para reordenar fases en este proyecto.', 403);
                }

                // Normalizar/secuenciar el orden de todas las fases del proyecto
                $stmtAll = $pdo->prepare("SELECT id FROM fases WHERE proyecto_id = ? ORDER BY orden ASC, id ASC");
                $stmtAll->execute([$project_id]);
                $allFases = $stmtAll->fetchAll(PDO::FETCH_COLUMN);

                $currentIndex = array_search($id, $allFases);

                if ($currentIndex !== false) {
                    $targetIndex = null;
                    if ($input['action'] === 'move_up' && $currentIndex > 0) {
                        $targetIndex = $currentIndex - 1;
                    } elseif ($input['action'] === 'move_down' && $currentIndex < count($allFases) - 1) {
                        $targetIndex = $currentIndex + 1;
                    }

                    if ($targetIndex !== null) {
                        $temp = $allFases[$currentIndex];
                        $allFases[$currentIndex] = $allFases[$targetIndex];
                        $allFases[$targetIndex] = $temp;

                        $pdo->beginTransaction();
                        try {
                            $idx = 1;
                            foreach ($allFases as $fid) {
                                $stmtUpdateOrder = $pdo->prepare("UPDATE fases SET orden = ? WHERE id = ?");
                                $stmtUpdateOrder->execute([$idx++, $fid]);
                            }
                            $pdo->commit();
                            jsonResponse(['message' => 'Fases reordenadas exitosamente.']);
                        } catch (PDOException $e) {
                            $pdo->rollBack();
                            jsonError('Error al guardar el nuevo orden: ' . $e->getMessage(), 500);
                        }
                    } else {
                        jsonResponse(['message' => 'No es posible mover más allá en esa dirección.']);
                    }
                }
                jsonError('Fase no encontrada en el proyecto.', 400);
            }

            // 2. Si es una actualización normal (marcar completada o edición de campos)
            if ($usuario['rol'] === 'colaborador') {
                // Verificar membresía
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM proyecto_miembro WHERE proyecto_id = ? AND usuario_id = ?");
                $stmtCheck->execute([$project_id, $usuario['id']]);
                if ($stmtCheck->fetchColumn() == 0) {
                    jsonError('Acceso denegado. No perteneces a este proyecto.', 403);
                }

                if (!isset($input['completada'])) {
                    jsonError('Como colaborador, solo tienes permisos para marcar o desmarcar la fase como completada.', 403);
                }

                $completada = $input['completada'] ? 1 : 0;
                $fecha_completado = $completada ? date('Y-m-d H:i:s') : null;

                $stmtUpdate = $pdo->prepare("
                    UPDATE fases 
                    SET completada = ?, fecha_completado = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([$completada, $fecha_completado, $id]);

                // Recalcular proyecto tras marcar/desmarcar
                recalcularProyecto($project_id, $pdo);

                jsonResponse(['message' => 'Fase actualizada exitosamente (estado completada).']);
            } 
            
            // Administrador / Jefe Proyecto (responsable): pueden editar todos los campos
            else {
                if ($usuario['rol'] === 'jefe_proyecto' && $responsable_id !== $usuario['id']) {
                    jsonError('Acceso denegado. Solo el responsable del proyecto puede editar esta fase.', 403);
                }

                $nombre = $input['nombre'] ?? $fase['nombre'];
                $descripcion = $input['descripcion'] ?? $fase['descripcion'];
                $orden = isset($input['orden']) ? (int)$input['orden'] : (int)$fase['orden'];
                $completada = isset($input['completada']) ? ($input['completada'] ? 1 : 0) : (int)$fase['completada'];

                // Determinar fecha_completado si cambia el valor
                $fecha_completado = $fase['fecha_completado'];
                if ($completada !== (int)$fase['completada']) {
                    $fecha_completado = $completada ? date('Y-m-d H:i:s') : null;
                }

                if (empty(trim($nombre))) {
                    jsonError('El nombre de la fase no puede estar vacío.', 400);
                }

                $stmtUpdate = $pdo->prepare("
                    UPDATE fases 
                    SET nombre = ?, descripcion = ?, orden = ?, completada = ?, fecha_completado = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([trim($nombre), trim($descripcion), $orden, $completada, $fecha_completado, $id]);

                // Recalcular proyecto
                recalcularProyecto($project_id, $pdo);

                jsonResponse(['message' => 'Fase actualizada de manera completa.']);
            }

        } elseif ($method === 'DELETE') {
            validateRequestCsrf();

            // Permisos de eliminación
            if ($usuario['rol'] === 'colaborador') {
                jsonError('Acceso denegado. Los colaboradores no pueden eliminar fases.', 403);
            }
            if ($usuario['rol'] === 'jefe_proyecto' && $responsable_id !== $usuario['id']) {
                jsonError('Acceso denegado. Solo el responsable del proyecto puede eliminar fases.', 403);
            }

            // Regla: Prohibido eliminar si el estado del proyecto es 'finalizado'
            if ($proyecto_estado === 'finalizado') {
                jsonError('Operación denegada: No se pueden eliminar fases de un proyecto que ya ha sido finalizado.', 403);
            }

            // Eliminar fase
            $stmtDelete = $pdo->prepare("DELETE FROM fases WHERE id = ?");
            $stmtDelete->execute([$id]);

            // Normalizar orden de las fases restantes del proyecto
            $stmtRemaining = $pdo->prepare("SELECT id FROM fases WHERE proyecto_id = ? ORDER BY orden ASC, id ASC");
            $stmtRemaining->execute([$project_id]);
            $remainingFases = $stmtRemaining->fetchAll();
            
            $idx = 1;
            foreach ($remainingFases as $rf) {
                $stmtOrder = $pdo->prepare("UPDATE fases SET orden = ? WHERE id = ?");
                $stmtOrder->execute([$idx++, $rf['id']]);
            }

            // Recalcular estado y porcentaje
            recalcularProyecto($project_id, $pdo);

            jsonResponse(['message' => 'Fase eliminada con éxito del proyecto.']);
        } else {
            jsonError('Método no permitido.', 405);
        }

    } catch (PDOException $e) {
        jsonError('Error del servidor: ' . $e->getMessage(), 500);
    }

} else {
    jsonError('ID de fase o proyecto no proporcionado.', 400);
}
