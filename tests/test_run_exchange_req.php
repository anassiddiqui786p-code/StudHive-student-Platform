<?php
// Test execution of exchange_request.php
require_once __DIR__ . '/../config.php';
$_SESSION['user_id'] = 1;
$_GET['receiver_id'] = 2;
$_SERVER['REQUEST_METHOD'] = 'GET';

ob_start();
require __DIR__ . '/../exchange_request.php';
$html = ob_get_clean();

if (strpos($html, 'Propose a skill exchange with') !== false) {
    echo "EXCHANGE_REQUEST_LOADED_OK\n";
} else {
    echo "FAILED_TO_LOAD: " . substr($html, 0, 200) . "\n";
}
