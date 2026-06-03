<?php
// includes/auth.php
// Sistema de autenticación y roles - Origami Soluciones

// Enforce security headers globally for all pages that include auth.php
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
}

if (session_status() === PHP_SESSION_NONE) {
    // Secure session cookie settings (mitigate cookie theft via script)
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

/**
 * Verifica si el usuario está autenticado.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['usuario_id']);
}

/**
 * Obtiene los datos del usuario actual de la sesión.
 */
function getUsuarioActual(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return $_SESSION['usuario'] ?? null;
}

/**
 * Determina si la petición actual es para la API.
 */
function isApiRequest(): bool {
    // Si contiene /api/ en la URL o si la cabecera Accept o Content-Type es JSON
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($uri, '/api/') !== false) {
        return true;
    }
    $headers = getallheaders();
    if (isset($headers['Accept']) && strpos($headers['Accept'], 'application/json') !== false) {
        return true;
    }
    return false;
}

/**
 * Exige que el usuario esté logueado. Si no lo está, redirige al login o devuelve 401 en la API.
 */
function requireLogin() {
    if (!isLoggedIn()) {
        if (isApiRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(401);
            echo json_encode([
                'error' => true,
                'message' => 'Sesión expirada o no autenticada.'
            ]);
            exit;
        } else {
            // Intentamos volver al login.php buscando la ruta correcta.
            // Para asegurar, redirigimos a una ruta relativa simple o absoluta.
            header('Location: /views/login.php');
            exit;
        }
    }
}

/**
 * Exige que el usuario tenga uno de los roles autorizados.
 */
function requireRole(array $roles) {
    requireLogin();
    $usuario = getUsuarioActual();
    
    if (!$usuario || !in_array($usuario['rol'], $roles)) {
        if (isApiRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode([
                'error' => true,
                'message' => 'Permisos insuficientes para realizar esta acción.'
            ]);
            exit;
        } else {
            header('Location: /views/dashboard.php?error=no_permission');
            exit;
        }
    }
}

/**
 * Genera un token CSRF seguro y lo almacena en la sesión del usuario.
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica si el token CSRF es válido.
 */
function validateCsrfToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Valida el CSRF token recibido en la petición actual para acciones de escritura.
 */
function validateRequestCsrf() {
    $token = null;
    
    // Buscar en cabeceras HTTP (para peticiones AJAX)
    $headers = getallheaders();
    if (isset($headers['X-CSRF-Token'])) {
        $token = $headers['X-CSRF-Token'];
    } elseif (isset($headers['x-csrf-token'])) {
        $token = $headers['x-csrf-token'];
    } elseif (isset($_POST['csrf_token'])) {
        $token = $_POST['csrf_token'];
    } else {
        // En peticiones con payload JSON
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['csrf_token'])) {
            $token = $input['csrf_token'];
        }
    }

    if (!validateCsrfToken($token)) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode([
            'error' => true,
            'message' => 'Petición rechazada: Token de seguridad CSRF no válido.'
        ]);
        exit;
    }
}
