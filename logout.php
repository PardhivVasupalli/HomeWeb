<?php

require_once 'config.php';
require_once 'includes/storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hasValidCsrfToken()) {
    header('Location: index.php');
    exit();
}

auditEvent('logout');
$_SESSION = [];
session_destroy();
session_write_close();
startSecureSession();
flashMessage('success', 'Logged out.');

header("Location: index.php");
exit();
