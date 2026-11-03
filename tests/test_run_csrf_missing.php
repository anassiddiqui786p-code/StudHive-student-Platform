<?php
// Test rejection of missing CSRF token
require __DIR__ . '/../config.php';
$_SESSION['csrf_token'] = 'valid_token_12345678901234567890123456789012345678901234567890123456';
$_SERVER['REQUEST_METHOD'] = 'POST';
// No token provided
validateCsrfToken();
echo "SHOULD_NOT_REACH_HERE\n";

