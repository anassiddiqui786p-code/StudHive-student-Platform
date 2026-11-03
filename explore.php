<?php
/**
 * StudHive — Legacy Explore Redirect
 * Redirects to the student dashboard.
 */
require_once 'config.php';
requireLogin();

header("Location: dashboard.php");
exit;
