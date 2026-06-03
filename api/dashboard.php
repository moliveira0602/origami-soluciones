<?php
// api/dashboard.php
// API Endpoint para Métricas y Resumen del Dashboard - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$pdo = require __DIR__ . '/../config/db.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido. Se requiere GET.', 405);
}

$usuario = getUsuarioActual();
$uid = $usuario['id'];

try {
    // 1. Obtener lista de "Mis Proyectos" (en los que participa o es responsable)
    $stmtMisProyectos = $pdo->prepare("
        SELECT DISTINCT p.*, 
               u.nombre as responsable_nombre, 
               u.apellidos as responsable_apellidos
        FROM proyectos p
        LEFT JOIN usuarios u ON p.responsable_id = u.id
        LEFT JOIN proyecto_miembro pm ON p.id = pm.proyecto_id
        WHERE p.responsable_id = ? OR pm.usuario_id = ?
        ORDER BY p.id DESC
    ");
    $stmtMisProyectos->execute([$uid, $uid]);
    $misProyectos = $stmtMisProyectos->fetchAll();

    // 2. Calcular métricas generales según el rol
    if ($usuario['rol'] === 'colaborador') {
        // Para colaborador, las métricas son de los proyectos en los que participa
        $stmtMetrics = $pdo->prepare("
            SELECT p.estado, COUNT(DISTINCT p.id) as qty
            FROM proyectos p
            INNER JOIN proyecto_miembro pm ON p.id = pm.proyecto_id
            WHERE pm.usuario_id = ?
            GROUP BY p.estado
        ");
        $stmtMetrics->execute([$uid]);
    } else {
        // Para admin y jefe, las métricas son generales de todos los proyectos de la empresa
        $stmtMetrics = $pdo->prepare("
            SELECT estado, COUNT(*) as qty
            FROM proyectos
            GROUP BY estado
        ");
        $stmtMetrics->execute();
    }
    
    $metricsRaw = $stmtMetrics->fetchAll();
    
    // Inicializar contadores
    $counts = [
        'planificacion' => 0,
        'en_curso'      => 0,
        'pausado'       => 0,
        'finalizado'    => 0
    ];
    
    $totalProyectos = 0;
    $proyectosActivos = 0;
    
    foreach ($metricsRaw as $m) {
        $counts[$m['estado']] = (int)$m['qty'];
        $totalProyectos += (int)$m['qty'];
        if ($m['estado'] !== 'finalizado') {
            $proyectosActivos += (int)$m['qty'];
        }
    }

    jsonResponse([
        'mis_proyectos' => $misProyectos,
        'metricas' => [
            'counts_by_estado' => $counts,
            'total'            => $totalProyectos,
            'activos'          => $proyectosActivos,
            'cantidad_mis_proyectos' => count($misProyectos)
        ]
    ]);

} catch (PDOException $e) {
    jsonError('Error al cargar datos del dashboard: ' . $e->getMessage(), 500);
}
