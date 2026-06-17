<?php
/**
 * Common initialization for all view pages
 * Sets up required authentication and variables
 */

require_once __DIR__ . '/../policies/Auth.php';

// Get the authenticated user ID
$uid = Auth::userId();

// Handle case where user is not authenticated
if ($uid === null) {
    Auth::requireAuth();
}
