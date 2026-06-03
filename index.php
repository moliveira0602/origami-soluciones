<?php
// index.php
// Dispatcher principal - Origami Soluciones

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: /views/dashboard.php');
} else {
    header('Location: /views/login.php');
}
exit;
