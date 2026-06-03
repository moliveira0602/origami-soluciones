<?php
// includes/helpers.php
// Funciones auxiliares globales y layouts del sistema - Origami Soluciones

/**
 * Envía las cabeceras básicas de seguridad para la API REST.
 */
function sendApiHeaders() {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
}

/**
 * Devuelve una respuesta JSON exitosa.
 */
function jsonResponse($data, $statusCode = 200) {
    sendApiHeaders();
    http_response_code($statusCode);
    echo json_encode([
        'error' => false,
        'data' => $data
    ]);
    exit;
}

/**
 * Devuelve un error formateado en JSON.
 */
function jsonError($message, $statusCode = 400) {
    sendApiHeaders();
    http_response_code($statusCode);
    echo json_encode([
        'error' => true,
        'message' => $message
    ]);
    exit;
}

/**
 * Sanea datos de entrada recursivamente para evitar XSS.
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Obtiene y decodifica el payload JSON enviado en el cuerpo del request.
 */
function getJsonInput(): array {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

/**
 * Renderiza la cabecera HTML común para las vistas.
 */
function renderHeader(string $title, string $activePage = '') {
    $usuario = getUsuarioActual();
    $csrfToken = generateCsrfToken();
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo sanitizeInput($title); ?> - Origami Projects</title>
        
        <!-- Google Fonts: Plus Jakarta Sans (Premium Sans-Serif) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        
        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
        
        <!-- CSS Propio con Estilos Premium -->
        <link href="/public/css/app.css" rel="stylesheet">
        
        <!-- CSRF Token Meta para jQuery AJAX -->
        <meta name="csrf-token" content="<?php echo $csrfToken; ?>">
    </head>
    <body>
        
        <!-- Navbar Superior de Diseño Premium -->
        <nav class="navbar navbar-expand-lg sticky-top navbar-glass">
            <div class="container-fluid px-4">
                <a class="navbar-brand" href="/index.php">
                    <span class="brand-glowing-dot"></span>
                    <span class="brand-text">Origami <span class="text-gradient">Projects</span></span>
                </a>
                
                <?php if ($usuario): ?>
                    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="bi bi-list fs-3 text-white"></span>
                    </button>
                    
                    <div class="collapse navbar-collapse" id="mainNavbar">
                        <ul class="navbar-nav me-auto mb-2 mb-lg-0 navbar-links-custom ms-4">
                            <li class="nav-item">
                                <a class="nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="/views/dashboard.php">
                                    <i class="bi bi-speedometer2"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $activePage === 'projects' ? 'active' : ''; ?>" href="/views/projects/list.php">
                                    <i class="bi bi-folder2-open"></i> Proyectos
                                </a>
                            </li>
                            <?php if ($usuario['rol'] === 'administrador'): ?>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo $activePage === 'users' ? 'active' : ''; ?>" href="/views/admin/users.php">
                                        <i class="bi bi-people"></i> Usuarios
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                        
                        <!-- Perfil del Usuario y Cierre de Sesión -->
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
                <?php endif; ?>
            </div>
        </nav>
        
        <!-- Contenedor Principal con Animación de Entrada -->
        <main class="container-fluid px-4 py-4 animate-fade-in">
    <?php
}

/**
 * Renderiza el pie de página HTML común para las vistas.
 */
function renderFooter() {
    ?>
        </main>
        
        <!-- Spinner Global de Carga (Cargando...) -->
        <div id="globalLoader" class="loading-overlay d-none">
            <div class="spinner-glow-container">
                <div class="spinner-border text-primary" role="status"></div>
                <span class="mt-3 text-glow-loader">Cargando...</span>
            </div>
        </div>

        <!-- Toast de Notificación Global para el Feedback -->
        <div class="toast-container position-fixed bottom-0 end-0 p-3">
            <div id="appToast" class="toast toast-custom border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header border-0 bg-transparent text-white justify-content-between">
                    <strong id="toastTitle" class="me-auto"><i class="bi bi-info-circle-fill me-2"></i>Notificación</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div id="toastBody" class="toast-body text-white-50">
                    Mensaje de prueba.
                </div>
            </div>
        </div>

        <!-- jQuery CDN -->
        <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
        <!-- Bootstrap 5 Bundle JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        <!-- JS Propio -->
        <script src="/public/js/app.js"></script>
    </body>
    </html>
    <?php
}
