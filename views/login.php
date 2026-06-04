<?php
// views/login.php
// Página de login - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

// Se já está logado, redireciona para dashboard
if (isLoggedIn()) {
    header('Location: /views/dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Origami Projects</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/public/css/app.css" rel="stylesheet">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo" style="font-size: 2rem;">
                <span style="font-weight: 700; color: #16a34a;">Origami</span> <span style="font-weight: 300; color: #121212;">Soluciones</span>
            </div>
            <p class="auth-subtitle">Accede a tu panel de gestión</p>
        </div>

        <form id="loginForm" class="auth-form">
            <div class="mb-3">
                <label for="correo" class="form-label">Correo Electrónico</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-envelope"></i></span>
                    <input type="email" class="form-control border-start-0" id="correo" name="correo" placeholder="tu@empresa.com" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="contrasena" class="form-label">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control border-start-0" id="contrasena" name="contrasena" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-lg">Entrar</button>
        </form>

        <div id="loginAlert" class="alert alert-danger mt-3 d-none" role="alert"></div>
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
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div id="toastBody" class="toast-body text-muted"></div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/public/js/app.js"></script>

<script>
$(function() {
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();

        const correo = $('#correo').val();
        const contrasena = $('#contrasena').val();

        if (!correo || !contrasena) {
            showToast('Correo y contraseña son obligatorios', 'error');
            return;
        }

        $('#globalLoader').removeClass('d-none');

        $.ajax({
            url: '/api/login',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ correo, contrasena }),
            success: function(resp) {
                if (!resp.error) {
                    window.location.href = '/views/dashboard.php';
                } else {
                    showToast(resp.message, 'error');
                    $('#globalLoader').addClass('d-none');
                }
            },
            error: function(xhr) {
                const resp = xhr.responseJSON || { message: 'Error de conexión' };
                showToast(resp.message, 'error');
                $('#globalLoader').addClass('d-none');
            }
        });
    });
});
</script>

</body>
</html>