<?php

define('APP_NAME', 'HomeWeb');
define('APP_BASE_URL', '/HomeWeb');
define('APP_DATA_PATH', __DIR__ . '/data');

define('SESSION_IDLE_TIMEOUT', 60 * 60 * 8);
define('RECYCLE_BIN_NAME', '.recycle-bin');

// Admin login
define('ADMIN_USERNAME', getenv('HOME_SERVER_ADMIN_USERNAME') ?: 'admin');
define('ADMIN_PASSWORD', getenv('HOME_SERVER_ADMIN_PASSWORD') ?: 'admin123');
