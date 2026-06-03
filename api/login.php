<?php
// api/login.php
// API Endpoint para Autenticación y Logout - Origami Soluciones

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$pdo = require __DIR__ . '/../config/db.php';

// Si es una petición GET con ?logout=true, destruimos la sesión.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    
    // Si viene de AJAX devolvemos JSON, de lo contrario redireccionamos.
    if (isApiRequest()) {
        jsonResponse(['message' => 'Sesión cerrada exitosamente']);
    } else {
        header('Location: /views/login.php');
        exit;
    }
}

// Para iniciar sesión, requerimos POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido. Se requiere POST.', 405);
}

$input = getJsonInput();
$correo = $input['correo'] ?? '';
$contrasena = $input['contrasena'] ?? '';

if (empty($correo) || empty($contrasena)) {
    jsonError('El correo y la contraseña son campos obligatorios.', 400);
}

try {
    // Buscar usuario en base de datos
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($contrasena, $usuario['contrasena'])) {
        jsonError('Correo electrónico o contraseña incorrectos.', 401);
    }

    // Iniciar y regenerar sesión de forma segura
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario'] = [
        'id'          => $usuario['id'],
        'nombre'      => $usuario['nombre'],
        'apellidos'   => $usuario['apellidos'],
        'correo'      => $usuario['correo'],
        'rol'         => $usuario['rol'],
        'departamento'=> $usuario['departamento']
    ];
    session_regenerate_id(true);

    // Asegurar que exista un token CSRF
    generateCsrfToken();

    // Devolver datos del usuario (sin contraseña) y el token CSRF para almacenamiento en frontend
    jsonResponse([
        'usuario' => $_SESSION['usuario'],
        'csrf_token' => $_SESSION['csrf_token']
    ]);

} catch (PDOException $e) {
    jsonError('Error del servidor al intentar autenticar: ' . $e->getMessage(), 500);
}
