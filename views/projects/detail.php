<?php
// views/projects/detail.php
// Detalhe do projeto - Origami Soluciones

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
    <title>Detalle del Proyecto - Origami Projects</title>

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
        <h1 class="page-title" id="projectTitle">Cargando...</h1>
        <div class="page-subtitle" id="projectDesc"></div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm d-none" id="btnEditarProyecto">
            <i class="bi bi-pencil"></i> Editar Proyecto
        </button>
        <a href="/views/dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<ul class="nav nav-tabs mb-3" id="projectTabs">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabFases">Fases</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMiembros">Equipo</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabFases">
        <div class="card glass-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Fases del Proyecto</h5>
                <button class="btn btn-primary btn-sm d-none" id="btnNuevaFase">
                    <i class="bi bi-plus-circle"></i> Añadir Fase
                </button>
            </div>
            <div class="card-body p-0" id="fasesContainer">
                <p class="p-3 text-white-50">Cargando fases...</p>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabMiembros">
        <div class="card glass-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Equipo del Proyecto</h5>
                <button class="btn btn-primary btn-sm d-none" id="btnNuevoMiembro">
                    <i class="bi bi-person-plus"></i> Añadir Miembro
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="miembrosTable">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Rol en Proyecto</th>
                            <th>Departamento</th>
                            <th>Fecha Asignación</th>
                            <th width="100" class="actions-header d-none">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</main>

<div id="globalLoader" class="loading-overlay">
    <div class="spinner-glow-container">
        <div class="spinner-border text-primary" role="status"></div>
        <span class="mt-3 text-glow-loader">Cargando...</span>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="appToast" class="toast toast-custom border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header border-0 bg-transparent justify-content-between">
            <strong id="toastTitle" class="me-auto"><i class="bi bi-info-circle-fill me-2"></i>Notificación</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div id="toastBody" class="toast-body text-white-50"></div>
    </div>
</div>

<!-- Modal Crear Nueva Fase -->
<div class="modal fade" id="createPhaseModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content glass-modal" id="createPhaseForm">
            <div class="modal-header">
                <h5 class="modal-title">Crear Nueva Fase</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="faseNombre" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Descripción</label>
                    <textarea class="form-control" id="faseDescripcion" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Proyecto -->
<div class="modal fade" id="editProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content glass-modal">
            <form id="editProjectForm">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Proyecto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="editProyectoNombre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" id="editProyectoDescripcion" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" id="editProyectoFechaInicio" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha Entrega</label>
                        <input type="date" class="form-control" id="editProyectoFechaEntrega" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Responsable</label>
                        <select class="form-select" id="editProyectoResponsable" required>
                            <option value="">Seleccionar...</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Estado</label>
                        <select class="form-select" id="editProyectoEstado" required>
                            <option value="planificacion">Planificación</option>
                            <option value="en_curso">En Curso</option>
                            <option value="pausado">Pausado</option>
                            <option value="finalizado">Finalizado</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Añadir Miembro -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content glass-modal">
            <form id="addMemberForm">
                <div class="modal-header">
                    <h5 class="modal-title">Añadir Miembro al Equipo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Usuario</label>
                        <select class="form-select" id="memberUserId" required>
                            <option value="">Seleccionar usuario...</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol en el Proyecto</label>
                        <input type="text" class="form-control" id="memberRolEnProyecto" placeholder="Ej: Analista, Desarrollador, Tester" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Añadir</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/public/js/app.js"></script>

<script>
const urlParams = new URLSearchParams(window.location.search);
const projectId = urlParams.get('id');
let responsables = [];
let currentProyecto = null;
let currentMiembros = [];
let isManager = false;

const currentUser = {
    id: <?php echo $usuario['id']; ?>,
    rol: '<?php echo $usuario['rol']; ?>'
};

$(function() {
    if (!projectId) {
        showToast('ID de proyecto no especificado', 'error');
        window.location.href = '/views/dashboard.php';
        return;
    }

    loadResponsables().then(() => loadProjectDetail());

    $('#btnNuevaFase').on('click', function() {
        $('#createPhaseModal').modal('show');
    });

    $('#createPhaseForm').on('submit', function(e) {
        e.preventDefault();
        createPhase();
    });

    $('#btnEditarProyecto').on('click', function() {
        if (!currentProyecto) return;

        // Cargar opciones del responsable
        const select = $('#editProyectoResponsable');
        select.empty().append('<option value="">Seleccionar...</option>');
        const pmUsers = responsables.filter(r => r.rol === 'jefe_proyecto');
        pmUsers.forEach(r => {
            select.append(`<option value="${r.id}">${r.nombre} ${r.apellidos}</option>`);
        });

        // Asignar valores del formulario
        $('#editProyectoNombre').val(currentProyecto.nombre);
        $('#editProyectoDescripcion').val(currentProyecto.descripcion);
        $('#editProyectoFechaInicio').val(currentProyecto.fecha_inicio);
        $('#editProyectoFechaEntrega').val(currentProyecto.fecha_entrega);
        $('#editProyectoResponsable').val(currentProyecto.responsable_id);
        $('#editProyectoEstado').val(currentProyecto.estado);

        $('#editProjectModal').modal('show');
    });

    $('#editProjectForm').on('submit', function(e) {
        e.preventDefault();
        updateProject();
    });

    $('#btnNuevoMiembro').on('click', function() {
        const select = $('#memberUserId');
        select.empty().append('<option value="">Seleccionar usuario...</option>');
        
        // Excluir usuarios que ya forman parte del proyecto
        const currentMemberIds = currentMiembros.map(m => parseInt(m.usuario_id));
        const availableUsers = responsables.filter(r => !currentMemberIds.includes(r.id));

        availableUsers.forEach(u => {
            const formattedRole = u.rol.replace('_', ' ');
            select.append(`<option value="${u.id}">${u.nombre} ${u.apellidos} (${formattedRole.charAt(0).toUpperCase() + formattedRole.slice(1)})</option>`);
        });

        $('#memberRolEnProyecto').val('');
        $('#addMemberModal').modal('show');
    });

    $('#addMemberForm').on('submit', function(e) {
        e.preventDefault();
        addMember();
    });
});

function loadResponsables() {
    return $.ajax({
        url: '/api/users',
        method: 'GET',
        success: function(resp) {
            responsables = resp.data || [];
        }
    });
}

function loadProjectDetail() {
    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects/' + projectId,
        method: 'GET',
        success: function(resp) {
            const p = resp.data.proyecto;
            const fases = resp.data.fases || [];
            const miembros = resp.data.miembros || [];

            currentProyecto = p;
            currentMiembros = miembros;

            // Verificar permisos
            isManager = currentUser.rol === 'administrador' || (currentUser.rol === 'jefe_proyecto' && parseInt(p.responsable_id) === currentUser.id);

            if (isManager) {
                $('#btnEditarProyecto').removeClass('d-none');
                $('#btnNuevaFase').removeClass('d-none');
                $('#btnNuevoMiembro').removeClass('d-none');
                $('.actions-header').removeClass('d-none');
            } else {
                $('#btnEditarProyecto').addClass('d-none');
                $('#btnNuevaFase').addClass('d-none');
                $('#btnNuevoMiembro').addClass('d-none');
                $('.actions-header').addClass('d-none');
            }

            $('#projectTitle').text(p.nombre);
            
            const estadoBadge = {
                planificacion: 'info',
                en_curso: 'warning',
                pausado: 'secondary',
                finalizado: 'success'
            }[p.estado] || 'info';

            const formattedEstado = p.estado.replace('_', ' ');
            const estadoText = formattedEstado.charAt(0).toUpperCase() + formattedEstado.slice(1);

            // Renderizar detalles de la cabecera
            $('#projectDesc').html(`
                <p class="mb-3">${escapeHtml(p.descripcion)}</p>
                <div class="d-flex align-items-center gap-3 mt-2 flex-wrap">
                    <span class="badge bg-${estadoBadge}">${estadoText}</span>
                    <span class="badge bg-secondary text-dark">${p.porcentaje_avance}% de avance</span>
                    <span class="text-white-50"><i class="bi bi-calendar3 me-1"></i>${new Date(p.fecha_inicio).toLocaleDateString()} al ${new Date(p.fecha_entrega).toLocaleDateString()}</span>
                    <span class="text-white-50"><i class="bi bi-person-badge me-1"></i>Responsable: ${escapeHtml(p.responsable_nombre)} ${escapeHtml(p.responsable_apellidos)}</span>
                </div>
                <div class="progress mt-3" style="height: 8px; max-width: 500px;">
                    <div class="progress-bar bg-primary animate-fade-in" style="width: ${p.porcentaje_avance}%"></div>
                </div>
            `);

            renderFases(fases);
            renderMiembros(miembros);
        },
        error: function() {
            showToast('Error al cargar proyecto', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function renderFases(fases) {
    const container = $('#fasesContainer');
    if (!fases.length) {
        container.html('<p class="p-3 text-white-50">No hay fases definidas.</p>');
        return;
    }

    let html = '<div class="list-group list-group-flush">';
    fases.forEach((f, index) => {
        const checked = f.completada ? 'checked' : '';
        const fecha = f.fecha_completado ? new Date(f.fecha_completado).toLocaleDateString() + ' ' + new Date(f.fecha_completado).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : '';

        // Deshabilitar botón de subir si es la primera fase, y de bajar si es la última
        const upDisabled = index === 0 ? 'disabled' : '';
        const downDisabled = index === fases.length - 1 ? 'disabled' : '';

        const isMember = currentMiembros.some(m => parseInt(m.usuario_id) === currentUser.id);
        const canReorder = isManager || isMember;

        let actionsHtml = '';
        if (canReorder) {
            actionsHtml = `
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-secondary" ${upDisabled} onclick="movePhase(${f.id}, 'move_up')" title="Subir">
                        <i class="bi bi-arrow-up"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" ${downDisabled} onclick="movePhase(${f.id}, 'move_down')" title="Bajar">
                        <i class="bi bi-arrow-down"></i>
                    </button>
                    ${isManager ? `
                    <button class="btn btn-sm btn-outline-danger" onclick="deletePhase(${f.id})" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                    ` : ''}
                </div>
            `;
        }

        html += `
            <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                <div class="form-check flex-grow-1">
                    <input class="form-check-input phase-checkbox" type="checkbox" data-id="${f.id}" ${checked}>
                    <label class="form-check-label w-100">
                        <strong>${escapeHtml(f.nombre)}</strong>
                        <small class="d-block text-white-50">${escapeHtml(f.descripcion) || ''}</small>
                        ${f.fecha_completado ? `<small class="text-success"><i class="bi bi-check2-all me-1"></i>Completada el ${fecha}</small>` : ''}
                    </label>
                </div>
                ${actionsHtml}
            </div>
        `;
    });
    html += '</div>';
    container.html(html);

    $('.phase-checkbox').on('change', function() {
        const id = $(this).data('id');
        const completada = $(this).is(':checked');
        updatePhaseStatus(id, completada);
    });
}

function renderMiembros(miembros) {
    const tbody = $('#miembrosTable tbody');
    tbody.empty();

    if (!miembros.length) {
        tbody.html('<tr><td colspan="5" class="text-center text-white-50 p-3">No hay miembros asignados.</td></tr>');
        return;
    }

    miembros.forEach(m => {
        let actionBtn = '';
        if (isManager) {
            // Solo el responsable o admin pueden eliminar miembros, y no se permite auto-eliminación
            const isResp = m.usuario_id === parseInt(currentProyecto.responsable_id);
            const disabledAttr = (isResp && currentUser.rol !== 'administrador') ? 'disabled title="No se puede remover al responsable del proyecto"' : '';
            actionBtn = `
                <td>
                    <button class="btn btn-sm btn-outline-danger" ${disabledAttr} onclick="removeMember(${m.usuario_id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;
        }

        tbody.append(`
            <tr>
                <td>${escapeHtml(m.nombre)} ${escapeHtml(m.apellidos)} <br><small class="text-white-50">${escapeHtml(m.correo)}</small></td>
                <td><span class="badge bg-secondary text-dark">${escapeHtml(m.rol_en_proyecto)}</span></td>
                <td>${escapeHtml(m.departamento) || '-'}</td>
                <td>${new Date(m.fecha_asignacion).toLocaleDateString()}</td>
                ${actionBtn}
            </tr>
        `);
    });
}

function updateProject() {
    const data = {
        nombre: $('#editProyectoNombre').val(),
        descripcion: $('#editProyectoDescripcion').val(),
        fecha_inicio: $('#editProyectoFechaInicio').val(),
        fecha_entrega: $('#editProyectoFechaEntrega').val(),
        responsable_id: $('#editProyectoResponsable').val(),
        estado: $('#editProyectoEstado').val()
    };

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects/' + projectId,
        method: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify(data),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            if (!resp.error) {
                showToast('Proyecto actualizado con éxito', 'success');
                $('#editProjectModal').modal('hide');
                loadProjectDetail();
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al actualizar proyecto', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function addMember() {
    const data = {
        usuario_id: $('#memberUserId').val(),
        rol_en_proyecto: $('#memberRolEnProyecto').val()
    };

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects/' + projectId + '/members',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(data),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            if (!resp.error) {
                showToast('Miembro añadido con éxito', 'success');
                $('#addMemberModal').modal('hide');
                loadProjectDetail();
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al añadir miembro', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function createPhase() {
    const data = {
        nombre: $('#faseNombre').val(),
        descripcion: $('#faseDescripcion').val()
    };

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects/' + projectId + '/phases',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(data),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            if (!resp.error) {
                showToast('Fase creada con éxito', 'success');
                $('#createPhaseModal').modal('hide');
                $('#createPhaseForm')[0].reset();
                loadProjectDetail();
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al crear fase', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function updatePhaseStatus(id, completada) {
    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/phases/' + id,
        method: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify({ completada }),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            showToast('Fase actualizada', 'success');
            loadProjectDetail();
        },
        error: function() {
            showToast('Error al actualizar fase', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function movePhase(phaseId, action) {
    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/phases/' + phaseId,
        method: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify({ action: action }),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            showToast('Fases reordenadas con éxito', 'success');
            loadProjectDetail();
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al mover fase', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function deletePhase(id) {
    if (!confirm('¿Eliminar esta fase?')) return;

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/phases/' + id,
        method: 'DELETE',
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function() {
            showToast('Fase eliminada', 'success');
            loadProjectDetail();
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al eliminar fase', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function removeMember(userId) {
    if (!confirm('¿Eliminar miembro del proyecto?')) return;

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/projects/' + projectId + '/members/' + userId,
        method: 'DELETE',
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function() {
            showToast('Miembro removido con éxito', 'success');
            loadProjectDetail();
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al remover miembro', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}
</script>

</body>
</html>