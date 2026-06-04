<?php
// Router para PHP built-in server
// Suporte para rotas amigáveis em ambiente de desenvolvimento

$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);

// Rotas da API
$routes = [
    // Projects
    'GET' => [
        ['~^/api/projects/(\d+)$~', '/api/projects_detail.php'],
        ['~^/api/projects$~', '/api/projects.php'],
        ['~^/api/projects/(\d+)/phases$~', '/api/phases.php'],
        ['~^/api/projects/(\d+)/members$~', '/api/members.php'],
        ['~^/api/users$~', '/api/users.php'],
        ['~^/api/dashboard$~', '/api/dashboard.php'],
    ],
    'POST' => [
        ['~^/api/projects$~', '/api/projects.php'],
        ['~^/api/login$~', '/api/login.php'],
        ['~^/api/projects/(\d+)/phases$~', '/api/phases.php'],
        ['~^/api/projects/(\d+)/members$~', '/api/members.php'],
        ['~^/api/users$~', '/api/users.php'],
    ],
    'PUT' => [
        ['~^/api/projects/(\d+)$~', '/api/projects.php'],
        ['~^/api/phases/(\d+)$~', '/api/phases.php'],
        ['~^/api/users/(\d+)$~', '/api/users.php'],
    ],
    'DELETE' => [
        ['~^/api/projects/(\d+)$~', '/api/projects.php'],
        ['~^/api/phases/(\d+)$~', '/api/phases.php'],
        ['~^/api/projects/(\d+)/members/(\d+)$~', '/api/members.php'],
        ['~^/api/users/(\d+)$~', '/api/users.php'],
    ],
];

// Verifica rota dinâmica
$handled = false;
foreach ($routes[$request_method] ?? [] as $route) {
    $pattern = $route[0];
    $file = $route[1];
    if (preg_match($pattern, $request_uri, $matches)) {
        // Extrai IDs das rotas
        if (isset($matches[1])) $_GET['id'] = $matches[1];
        if (isset($matches[2])) $_GET['user_id'] = $matches[2];
        if (isset($matches[1]) && strpos($file, 'phases.php') !== false && strpos($request_uri, '/projects/') !== false) $_GET['project_id'] = $matches[1];

        require __DIR__ . $file;
        $handled = true;
        exit;
    }
}

// Rota de logout via GET
if ($request_method === 'GET' && strpos($request_uri, '/api/login') !== false) {
    require __DIR__ . '/api/login.php';
    $handled = true;
    exit;
}

// Arquivos estáticos
$mimeMap = [
    '.css' => 'text/css',
    '.js' => 'application/javascript',
    '.png' => 'image/png',
    '.jpg' => 'image/jpeg',
    '.jpeg' => 'image/jpeg',
    '.gif' => 'image/gif',
    '.ico' => 'image/x-icon',
    '.svg' => 'image/svg+xml',
];

foreach ($mimeMap as $ext => $mime) {
    if (str_ends_with($request_uri, $ext)) {
        $file = __DIR__ . $request_uri;
        if (file_exists($file)) {
            header('Content-Type: ' . $mime);
            readfile($file);
            exit;
        }
    }
}

// Views PHP
if (preg_match('/\.php$/', $request_uri) && file_exists(__DIR__ . $request_uri)) {
    require __DIR__ . $request_uri;
    $handled = true;
    exit;
}

// Index.php
if ($request_uri === '/' || $request_uri === '') {
    require __DIR__ . '/index.php';
    $handled = true;
    exit;
}

if (!$handled) {
    http_response_code(404);
    echo json_encode(['error' => true, 'message' => 'Not found']);
}