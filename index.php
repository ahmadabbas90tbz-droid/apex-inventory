<?php
/**
 * Root Router / Entry Point for Apache & XAMPP Hosting
 * Apex Inventory Management System
 */

$uri = $_SERVER['REQUEST_URI'] ?? '';

// Route API calls to server.php
if (strpos($uri, '/api') !== false) {
    require_once __DIR__ . '/server.php';
    exit;
}

// Route web visitors directly to public/index.php
require_once __DIR__ . '/public/index.php';
exit;
