<?php
// views/dashboard.php
// Panel de control resumen - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();
$usuario = getUsuarioActual();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Origami Projects</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/public/css/app.css" rel="stylesheet">

    <meta name="csrf-token" content="<?php echo generateCsrfToken(); ?>">

    <style>
    .metric-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .bg-info-light { background-color: #cffafe; color: #0891b2; }
    .bg-primary-light { background-color: #dbeafe; color: #2563eb; }
    .bg-warning-light { background-color: #fef3c7; color: #d97706; }
    .bg-success-light { background-color: #dcfce7; color: #16a34a; }
    .bg-secondary-light { background-color: #f3f4f6; color: #4b5563; }
    
    .status-indicator-bar {
        height: 4px;
        border-radius: 2px;
        background: var(--gray-200);
        margin-top: 6px;
        overflow: hidden;
    }
    .status-indicator-progress {
        height: 100%;
        border-radius: 2px;
    }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top navbar-glass">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="/index.php" style="font-size: 1.25rem;">
            <span style="font-weight: 700; color: #16a34a;">Origami</span> <span style="font-weight: 300; color: #121212;">Soluciones</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="bi bi-list fs-3 text-white"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 navbar-links-custom ms-4">
                <li class="nav-item">
                    <a class="nav-link active" href="/views/dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/views/projects/list.php">
                        <i class="bi bi-folder2-open"></i> Proyectos
                    </a>
                </li>
                <?php if ($usuario['rol'] === 'administrador'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="/views/admin/users.php">
                        <i class="bi bi-people"></i> Usuarios
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <div class="user-profile-badge">
                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellidos'], 0, 1)); ?>
                    </div>
                    <div class="user-details-text d-none d-sm-block">
                        <span class="user-name"><?php echo sanitizeInput($usuario['nombre'] . ' ' . $usuario['apellidos']); ?></span>
                        <span class="user-role-badge role-<?php echo $usuario['rol']; ?>">
                            <?php echo str_replace('_', ' ', ucwords($usuario['rol'])); ?>
                        </span>
                    </div>
                </div>

                <a href="#" id="logoutButton" class="btn btn-outline-logout" title="Cerrar Sesión">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="container-fluid px-4 py-4 animate-fade-in">

<div class="page-header mb-4">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-subtitle">Bienvenido de nuevo, <?php echo sanitizeInput($usuario['nombre']); ?>. Resumen de tu actividad y métricas.</p>
</div>

<!-- Tarjetas de Métricas KPI -->
<div class="row g-4 mb-4">
    <!-- Active Projects Card -->
    <div class="col-6 col-lg-3">
        <div class="card glass-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="metric-icon bg-info-light me-3">
                    <i class="bi bi-folder-check fs-4"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-white-50 mb-1"><small>Proyectos Activos</small></h6>
                    <h3 class="card-title fw-bold mb-0" id="countActive">-</h3>
                </div>
            </div>
        </div>
    </div>
    <!-- My Projects Card -->
    <div class="col-6 col-lg-3">
        <div class="card glass-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="metric-icon bg-primary-light me-3">
                    <i class="bi bi-person-workspace fs-4"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-white-50 mb-1"><small>Mis Proyectos</small></h6>
                    <h3 class="card-title fw-bold mb-0" id="countMyProjects">-</h3>
                </div>
            </div>
        </div>
    </div>
    <!-- En Curso Card -->
    <div class="col-6 col-lg-3">
        <div class="card glass-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="metric-icon bg-warning-light me-3">
                    <i class="bi bi-play-circle fs-4"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-white-50 mb-1"><small>En Curso</small></h6>
                    <h3 class="card-title fw-bold mb-0" id="countCurso">-</h3>
                </div>
            </div>
        </div>
    </div>
    <!-- Finalizados Card -->
    <div class="col-6 col-lg-3">
        <div class="card glass-card h-100">
            <div class="card-body d-flex align-items-center">
                <div class="metric-icon bg-success-light me-3">
                    <i class="bi bi-check-circle fs-4"></i>
                </div>
                <div>
                    <h6 class="card-subtitle text-white-50 mb-1"><small>Finalizados</small></h6>
                    <h3 class="card-title fw-bold mb-0" id="countFinalizado">-</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Columna Izquierda: Mis Proyectos -->
    <div class="col-lg-8">
        <div class="card glass-card h-100">
            <div class="card-header border-0 bg-transparent d-flex justify-content-between align-items-center pb-0 pt-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-folder-symlink me-2 text-primary"></i>Mis Proyectos Asignados</h5>
                <a href="/views/projects/list.php" class="btn btn-link btn-sm text-decoration-none">Ver todos los proyectos <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <div id="myProjectsList" class="list-group list-group-flush">
                    <p class="text-white-50 p-3">Cargando tus proyectos...</p>
                </div>
                <div id="noMyProjects" class="p-5 text-center d-none">
                    <i class="bi bi-journal-x display-4 text-white-50"></i>
                    <h6 class="mt-3 text-white-50">No estás asignado a ningún proyecto actualmente</h6>
                    <a href="/views/projects/list.php" class="btn btn-outline-primary btn-sm mt-3">Explorar Proyectos</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Columna Derecha: Resumen de Estados / Cuenta -->
    <div class="col-lg-4">
        <div class="card glass-card mb-4">
            <div class="card-header border-0 bg-transparent pb-0 pt-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-pie-chart me-2 text-primary"></i>Métricas por Estado</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50"><small>Planificación</small></span>
                            <span class="badge bg-info" id="badgePlan">-</span>
                        </div>
                        <div class="status-indicator-bar">
                            <div class="status-indicator-progress bg-info" id="barPlan" style="width: 0%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50"><small>En Curso</small></span>
                            <span class="badge bg-warning text-dark" id="badgeCurso">-</span>
                        </div>
                        <div class="status-indicator-bar">
                            <div class="status-indicator-progress bg-warning" id="barCurso" style="width: 0%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50"><small>Pausado</small></span>
                            <span class="badge bg-secondary" id="badgePausado">-</span>
                        </div>
                        <div class="status-indicator-bar">
                            <div class="status-indicator-progress bg-secondary" id="barPausado" style="width: 0%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-white-50"><small>Finalizado</small></span>
                            <span class="badge bg-success" id="badgeFinalizado">-</span>
                        </div>
                        <div class="status-indicator-bar">
                            <div class="status-indicator-progress bg-success" id="barFinalizado" style="width: 0%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card glass-card bg-primary-light border-0">
            <div class="card-body">
                <h6 class="fw-bold mb-2"><i class="bi bi-info-circle me-1"></i>Resumen de Cuenta</h6>
                <p class="mb-0 text-white-70" style="font-size: 0.85rem; line-height: 1.4;">
                    Estás autenticado con el rol de <strong><?php echo str_replace('_', ' ', ucwords($usuario['rol'])); ?></strong>.
                    <?php if ($usuario['rol'] === 'colaborador'): ?>
                    Puedes hacer seguimiento de tus fases y marcarlas como completadas para reportar avance.
                    <?php else: ?>
                    Tienes permisos para crear y modificar proyectos, gestionar fases y añadir colaboradores a tus equipos.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

</main>

<div id="globalLoader" class="loading-overlay d-none">
    <div class="spinner-glow-container">
        <div class="spinner-border text-primary" role="status"></div>
        <span class="mt-3 text-glow-loader">Cargando...</span>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="appToast" class="toast toast-custom border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header border-0 bg-transparent text-white justify-content-between">
            <strong id="toastTitle" class="me-auto"><i class="bi bi-info-circle-fill me-2"></i>Notificación</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div id="toastBody" class="toast-body text-white-50"></div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/public/js/app.js"></script>

<script>
$(function() {
    loadDashboardData();
});

function loadDashboardData() {
    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/dashboard',
        method: 'GET',
        success: function(resp) {
            if (!resp.error) {
                renderDashboard(resp.data);
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function() {
            showToast('Error al cargar datos del dashboard', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function renderDashboard(data) {
    const met = data.metricas;
    const projs = data.mis_proyectos;

    // Asignar contadores de KPIs
    $('#countActive').text(met.activos);
    $('#countMyProjects').text(met.cantidad_mis_proyectos);
    $('#countCurso').text(met.counts_by_estado.en_curso);
    $('#countFinalizado').text(met.counts_by_estado.finalizado);

    // Asignar etiquetas de desglose
    $('#badgePlan').text(met.counts_by_estado.planificacion);
    $('#badgeCurso').text(met.counts_by_estado.en_curso);
    $('#badgePausado').text(met.counts_by_estado.pausado);
    $('#badgeFinalizado').text(met.counts_by_estado.finalizado);

    // Calcular porcentajes de barra lateral
    const total = met.total || 1; // evitar división por cero
    $('#barPlan').css('width', ((met.counts_by_estado.planificacion / total) * 100) + '%');
    $('#barCurso').css('width', ((met.counts_by_estado.en_curso / total) * 100) + '%');
    $('#barPausado').css('width', ((met.counts_by_estado.pausado / total) * 100) + '%');
    $('#barFinalizado').css('width', ((met.counts_by_estado.finalizado / total) * 100) + '%');

    // Renderizar lista de "Mis Proyectos"
    const container = $('#myProjectsList');
    container.empty();

    if (!projs || projs.length === 0) {
        $('#noMyProjects').removeClass('d-none');
        return;
    }
    $('#noMyProjects').addClass('d-none');

    projs.forEach(p => {
        const estadoBadge = {
            planificacion: 'info',
            en_curso: 'warning',
            pausado: 'secondary',
            finalizado: 'success'
        }[p.estado] || 'info';

        const formattedEstado = p.estado.replace('_', ' ');
        const estadoText = formattedEstado.charAt(0).toUpperCase() + formattedEstado.slice(1);
        const progress = p.porcentaje_avance || 0;

        container.append(`
            <div class="list-group-item d-flex justify-content-between align-items-center py-3 px-0 border-white-10">
                <div class="flex-grow-1 me-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h6 class="fw-bold mb-0 text-white-90">${escapeHtml(p.nombre)}</h6>
                        <span class="badge bg-${estadoBadge}" style="font-size: 0.65rem;">${estadoText}</span>
                    </div>
                    <p class="text-white-50 mb-2" style="font-size: 0.85rem;">${escapeHtml(p.descripcion.substring(0, 90))}${p.descripcion.length > 90 ? '...' : ''}</p>
                    <div class="d-flex align-items-center gap-3">
                        <div class="progress" style="height: 5px; width: 140px;">
                            <div class="progress-bar bg-primary" style="width: ${progress}%"></div>
                        </div>
                        <span class="text-white-50" style="font-size: 0.75rem;">${progress}% avance</span>
                        <span class="text-white-50" style="font-size: 0.75rem;"><i class="bi bi-person me-1"></i>Resp: ${escapeHtml(p.responsable_nombre)}</span>
                    </div>
                </div>
                <div>
                    <a href="/views/projects/detail.php?id=${p.id}" class="btn btn-sm btn-outline-primary">
                        Gestionar
                    </a>
                </div>
            </div>
        `);
    });
}
</script>

</body>
</html>