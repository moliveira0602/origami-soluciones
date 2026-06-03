<?php
// includes/recalc_project.php
// Función de recálculo de porcentaje de avance y estado de un proyecto - Origami Soluciones

/**
 * Recalcula el porcentaje de avance y el estado de un proyecto basado en sus fases.
 * 
 * Reglas de estado:
 * - Si el estado actual es 'pausado' -> se mantiene 'pausado' y no se altera automáticamente.
 * - Si no está pausado:
 *   - Ninguna fase completa (o sin fases) -> 'planificacion'
 *   - Al menos 1 completa pero no todas -> 'en_curso'
 *   - Todas las fases completas -> 'finalizado'
 *
 * @param int $proyectoId ID del proyecto a recalcular
 * @param PDO $pdo Conexión a la base de datos
 */
function recalcularProyecto(int $proyectoId, PDO $pdo) {
    try {
        // 1. Obtener estado actual del proyecto
        $stmt = $pdo->prepare("SELECT estado FROM proyectos WHERE id = ?");
        $stmt->execute([$proyectoId]);
        $proyecto = $stmt->fetch();

        if (!$proyecto) {
            return; // El proyecto no existe
        }

        $estadoActual = $proyecto['estado'];

        // 2. Contar total de fases del proyecto
        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM fases WHERE proyecto_id = ?");
        $stmtTotal->execute([$proyectoId]);
        $totalFases = (int)$stmtTotal->fetchColumn();

        // 3. Contar fases completadas
        $stmtCompletadas = $pdo->prepare("SELECT COUNT(*) FROM fases WHERE proyecto_id = ? AND completada = 1");
        $stmtCompletadas->execute([$proyectoId]);
        $fasesCompletadas = (int)$stmtCompletadas->fetchColumn();

        // 4. Calcular porcentaje de avance (evitando división por cero)
        $porcentajeAvance = 0;
        if ($totalFases > 0) {
            $porcentajeAvance = (int)floor(($fasesCompletadas / $totalFases) * 100);
        }

        // 5. Determinar el nuevo estado
        $nuevoEstado = $estadoActual;
        if ($totalFases > 0 && $fasesCompletadas === $totalFases) {
            $nuevoEstado = 'finalizado';
        } elseif ($estadoActual !== 'pausado') {
            if ($totalFases === 0 || $fasesCompletadas === 0) {
                $nuevoEstado = 'planificacion';
            } else {
                $nuevoEstado = 'en_curso';
            }
        }

        // 6. Actualizar en base de datos
        $stmtUpdate = $pdo->prepare("UPDATE proyectos SET estado = ?, porcentaje_avance = ? WHERE id = ?");
        $stmtUpdate->execute([$nuevoEstado, $porcentajeAvance, $proyectoId]);
        
    } catch (PDOException $e) {
        // En caso de fallo, propagar o registrar
        error_log("Error al recalcular proyecto ID $proyectoId: " . $e->getMessage());
    }
}
