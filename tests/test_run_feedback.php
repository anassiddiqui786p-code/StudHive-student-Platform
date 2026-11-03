<?php
// Test execution of feedback.php
require_once __DIR__ . '/../config.php';
$_SESSION['user_id'] = 1;
$_GET['exchange_id'] = 1;
$_GET['reviewee_id'] = 2;
$_SERVER['REQUEST_METHOD'] = 'GET';

ob_start();
require __DIR__ . '/../feedback.php';
$html = ob_get_clean();

if (strpos($html, 'Leave Feedback') !== false) {
    echo "FEEDBACK_LOADED_OK\n";
} else {
    echo "FAILED_TO_LOAD: " . substr($html, 0, 200) . "\n";
}
