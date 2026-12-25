<?php

require_once '../config.php';
require_once '../includes/storage.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

echo json_encode([
    'success' => true,
    'authenticated' => isAdmin(),
    'csrfToken' => isAdmin() ? csrfToken() : null
]);
