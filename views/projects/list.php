<?php
// views/projects/list.php
// Listado general de proyectos - Origami Soluciones

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireLogin();
$usuario = getUsuarioActual();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyectos - Origami Projects</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/public/css/app.css" rel="stylesheet">

    <meta name="csrf-token" content="<?php echo generateCsrfToken(); ?>">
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
                    <a class="nav-link" href="/views/dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="/views/projects/list.php">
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

<div class="page-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1 class="page-title">Proyectos</h1>
        <p class="page-subtitle">Listado general de proyectos y estado de desarrollo</p>
    </div>
    <?php if ($usuario['rol'] !== 'colaborador'): ?>
    <button class="btn btn-primary" id="btnNuevoProyecto">
        <i class="bi bi-plus-circle me-2"></i> Nuevo Proyecto
    </button>
    <?php endif; ?>
</div>

<!-- Filtros y Búsqueda -->
<div class="card glass-card p-3 mb-4">
    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label text-white-50"><small>Buscar por nombre</small></label>
            <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control border-start-0" id="searchProjects" placeholder="Ej: Plataforma E-commerce...">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label text-white-50"><small>Estado</small></label>
            <select class="form-select" id="filterEstado">
                <option value="">Todos los estados</option>
                <option value="planificacion">Planificación</option>
                <option value="en_curso">En Curso</option>
                <option value="pausado">Pausado</option>
                <option value="finalizado">Finalizado</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label text-white-50"><small>Responsable</small></label>
            <select class="form-select" id="filterResponsable">
                <option value="">Todos los responsables</option>
            </select>
        </div>
    </div>
</div>

<!-- Contenedor de Proyectos (Tarjetas Premium) -->
<div class="row g-4" id="projectsGrid"></div>

<div id="noProjects" class="p-5 text-center d-none card glass-card">
    <i class="bi bi-folder-x display-3 text-white-50"></i>
    <h5 class="mt-3">No se encontraron proyectos</h5>
    <p class="text-white-50">Prueba cambiando los filtros o el término de búsqueda.</p>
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

<!-- Modal Crear Nuevo Proyecto -->
<div class="modal fade" id="createProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content glass-modal">
            <form id="createProjectForm">
                <div class="modal-header">
                    <h5 class="modal-title">Crear Nuevo Proyecto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre del Proyecto</label>
                        <input type="text" class="form-control" id="proyectoNombre" placeholder="Ej: Rediseño Móvil" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" id="proyectoDescripcion" rows="3" placeholder="Detalles de la meta del proyecto..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" id="proyectoFechaInicio" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha Entrega</label>
                        <input type="date" class="form-control" id="proyectoFechaEntrega" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Responsable</label>
                        <select class="form-select" id="proyectoResponsable" required>
                            <option value="">Seleccionar...</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Proyecto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/public/js/app.js"></script>

<script>
let responsables = [];

$(function() {
    loadProjects();
    loadResponsables();

    $('#btnNuevoProyecto').on('click', function() {
        $('#createProjectModal').modal('show');
    });

    $('#createProjectForm').on('submit', function(e) {
        e.preventDefault();
        createProject();
    });

    $('#searchProjects, #filterEstado, #filterResponsable').on('input change', function() {
        loadProjects();
    });
});

function loadProjects() {
    const q = $('#searchProjects').val();
    const estado = $('#filterEstado').val();
    const responsable_id = $('#filterResponsable').val();
    const params = new URLSearchParams({ q, estado, responsable_id });

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects?' + params,
        method: 'GET',
        success: function(resp) {
            renderProjects(resp.data);
        },
        error: function() {
            showToast('Error al cargar proyectos', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function renderProjects(projects) {
    const container = $('#projectsGrid');
    container.empty();

    if (!projects || projects.length === 0) {
        $('#noProjects').removeClass('d-none');
        return;
    }
    $('#noProjects').addClass('d-none');

    projects.forEach(p => {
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
            <div class="col-md-6 col-lg-4">
                <div class="card glass-card h-100 d-flex flex-column">
                    <div class="card-header border-0 bg-transparent d-flex justify-content-between align-items-center pb-0 pt-3">
                        <span class="badge bg-${estadoBadge}">${estadoText}</span>
                        <span class="text-white-50"><small><strong>${progress}%</strong></small></span>
                    </div>
                    <div class="card-body d-flex flex-column flex-grow-1">
                        <h5 class="card-title fw-bold mb-2">${escapeHtml(p.nombre)}</h5>
                        <p class="card-text text-white-50 flex-grow-1">${escapeHtml(p.descripcion.substring(0, 110))}${p.descripcion.length > 110 ? '...' : ''}</p>
                        
                        <hr class="my-2 border-white-10">

                        <div class="d-flex flex-column gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-calendar3 text-white-50"></i>
                                <span class="text-white-50"><small>${new Date(p.fecha_inicio).toLocaleDateString()} - ${new Date(p.fecha_entrega).toLocaleDateString()}</small></span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-person-badge text-white-50"></i>
                                <span class="text-white-50"><small>Responsable: <strong>${escapeHtml(p.responsable_nombre)} ${escapeHtml(p.responsable_apellidos)}</strong></small></span>
                            </div>
                        </div>

                        <div class="progress mb-3" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: ${progress}%"></div>
                        </div>
                        
                        <a href="/views/projects/detail.php?id=${p.id}" class="btn btn-outline-primary w-100 mt-auto">
                            Ver Detalles
                        </a>
                    </div>
                </div>
            </div>
        `);
    });
}

function loadResponsables() {
    $.ajax({
        url: '/api/users?rol=jefe_proyecto',
        method: 'GET',
        success: function(resp) {
            responsables = resp.data || [];
            
            // Cargar lista de selección para la creación del responsable
            const selectCreate = $('#proyectoResponsable');
            selectCreate.empty().append('<option value="">Seleccionar...</option>');
            responsables.forEach(r => {
                selectCreate.append(`<option value="${r.id}">${r.nombre} ${r.apellidos}</option>`);
            });

            // Cargar lista de selección de filtro del responsable
            const selectFilter = $('#filterResponsable');
            selectFilter.empty().append('<option value="">Todos los responsables</option>');
            responsables.forEach(r => {
                selectFilter.append(`<option value="${r.id}">${r.nombre} ${r.apellidos}</option>`);
            });
        }
    });
}

function createProject() {
    const data = {
        nombre: $('#proyectoNombre').val(),
        descripcion: $('#proyectoDescripcion').val(),
        fecha_inicio: $('#proyectoFechaInicio').val(),
        fecha_entrega: $('#proyectoFechaEntrega').val(),
        responsable_id: $('#proyectoResponsable').val()
    };

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(data),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            if (!resp.error) {
                showToast('Proyecto creado con éxito', 'success');
                $('#createProjectModal').modal('hide');
                $('#createProjectForm')[0].reset();
                loadProjects();
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al crear proyecto', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}
</script>

</body>
</html>