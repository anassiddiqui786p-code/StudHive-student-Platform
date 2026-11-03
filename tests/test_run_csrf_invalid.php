<?php
// Test rejection of invalid CSRF token
require __DIR__ . '/../config.php';
$_SESSION['csrf_token'] = 'valid_token_12345678901234567890123456789012345678901234567890123456';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['csrf_token'] = 'invalid_tampered_token';
validateCsrfToken();
echo "SHOULD_NOT_REACH_HERE\n";

