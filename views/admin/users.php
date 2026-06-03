<?php
// views/admin/users.php
// Gestión de usuarios - Apenas administradores - Origami Soluciones

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requireRole(['administrador']);
$usuario = getUsuarioActual();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Origami Projects</title>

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
                    <a class="nav-link" href="/views/projects/list.php">
                        <i class="bi bi-folder2-open"></i> Proyectos
                    </a>
                </li>
                <?php if ($usuario['rol'] === 'administrador'): ?>
                <li class="nav-item">
                    <a class="nav-link active" href="/views/admin/users.php">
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
    <h1 class="page-title">Usuarios del Sistema</h1>
    <p class="page-subtitle">Gestión y administración de cuentas</p>
</div>

<div class="card glass-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Lista de Usuarios</h5>
        <button class="btn btn-primary btn-sm" id="btnNuevoUsuario">
            <i class="bi bi-person-plus"></i> Nuevo Usuario
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0" id="usersTable">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Departamento</th>
                    <th>Creado</th>
                    <th width="120">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

</main>

<!-- Modal de Crear/Editar Usuario -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content glass-modal">
            <form id="userForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalTitle">Crear Nuevo Usuario</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="userId">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="userNombre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Apellidos</label>
                        <input type="text" class="form-control" id="userApellidos" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" class="form-control" id="userCorreo" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" id="passwordLabel">Contraseña</label>
                        <input type="password" class="form-control" id="userContrasena" placeholder="Mínimo 8 caracteres">
                        <small class="text-white-50 d-none" id="passwordHelp">Dejar en blanco para mantener la contraseña actual.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select class="form-select" id="userRol" required>
                            <option value="colaborador">Colaborador</option>
                            <option value="jefe_proyecto">Jefe de Proyecto</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Departamento</label>
                        <input type="text" class="form-control" id="userDepartamento">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="globalLoader" class="loading-overlay d-none">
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

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/public/js/app.js"></script>

<script>
let allUsers = [];
const currentAdminId = <?php echo $usuario['id']; ?>;

$(function() {
    loadUsers();

    $('#btnNuevoUsuario').on('click', function() {
        $('#userId').val('');
        $('#userForm')[0].reset();
        $('#userModalTitle').text('Crear Nuevo Usuario');
        $('#userContrasena').prop('required', true);
        $('#passwordHelp').addClass('d-none');
        $('#userModal').modal('show');
    });

    $('#userForm').on('submit', function(e) {
        e.preventDefault();
        saveUser();
    });
});

function loadUsers() {
    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/users',
        method: 'GET',
        success: function(resp) {
            allUsers = resp.data || [];
            renderUsers(allUsers);
        },
        error: function() {
            showToast('Error al cargar usuarios', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function renderUsers(users) {
    const tbody = $('#usersTable tbody');
    tbody.empty();

    users.forEach(u => {
        const isSelf = u.id === currentAdminId;
        const deleteBtn = isSelf 
            ? `<button class="btn btn-sm btn-outline-danger" disabled title="No puedes eliminarte a ti mismo"><i class="bi bi-trash"></i></button>`
            : `<button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${u.id})"><i class="bi bi-trash"></i></button>`;

        const badges = {
            administrador: 'danger',
            jefe_proyecto: 'warning',
            colaborador: 'info'
        };
        const badgeColor = badges[u.rol] || 'secondary';
        const formattedRole = u.rol.replace('_', ' ');

        const date = u.created_at ? new Date(u.created_at).toLocaleDateString() : '-';

        tbody.append(`
            <tr>
                <td>${escapeHtml(u.nombre)} ${escapeHtml(u.apellidos)}</td>
                <td>${escapeHtml(u.correo)}</td>
                <td><span class="badge bg-${badgeColor}">${formattedRole.charAt(0).toUpperCase() + formattedRole.slice(1)}</span></td>
                <td>${escapeHtml(u.departamento) || '-'}</td>
                <td>${date}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editUser(${u.id})"><i class="bi bi-pencil"></i></button>
                    ${deleteBtn}
                </td>
            </tr>
        `);
    });
}

function saveUser() {
    const id = $('#userId').val();
    const data = {
        nombre: $('#userNombre').val(),
        apellidos: $('#userApellidos').val(),
        correo: $('#userCorreo').val(),
        contrasena: $('#userContrasena').val(),
        rol: $('#userRol').val(),
        departamento: $('#userDepartamento').val()
    };

    const isEdit = !!id;
    const url = isEdit ? '/api/users/' + id : '/api/users';
    const method = isEdit ? 'PUT' : 'POST';

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: url,
        method: method,
        contentType: 'application/json',
        data: JSON.stringify(data),
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            if (!resp.error) {
                showToast(isEdit ? 'Usuario actualizado con éxito' : 'Usuario creado con éxito', 'success');
                $('#userModal').modal('hide');
                loadUsers();
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al guardar usuario', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}

function editUser(id) {
    const u = allUsers.find(user => user.id === id);
    if (!u) return;

    $('#userId').val(u.id);
    $('#userNombre').val(u.nombre);
    $('#userApellidos').val(u.apellidos);
    $('#userCorreo').val(u.correo);
    $('#userContrasena').val('').prop('required', false);
    $('#userRol').val(u.rol);
    $('#userDepartamento').val(u.departamento || '');

    $('#userModalTitle').text('Editar Usuario');
    $('#passwordHelp').removeClass('d-none');
    $('#userModal').modal('show');
}

function deleteUser(id) {
    if (!confirm('¿Estás seguro de que deseas eliminar este usuario?')) return;

    $('#globalLoader').removeClass('d-none');

    $.ajax({
        url: '/api/users/' + id,
        method: 'DELETE',
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') },
        success: function(resp) {
            if (!resp.error) {
                showToast('Usuario eliminado con éxito', 'success');
                loadUsers();
            } else {
                showToast(resp.message, 'error');
            }
        },
        error: function(xhr) {
            showToast(xhr.responseJSON?.message || 'Error al eliminar usuario', 'error');
        },
        complete: function() {
            $('#globalLoader').addClass('d-none');
        }
    });
}
</script>

</body>
</html>