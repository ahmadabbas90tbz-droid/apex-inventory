<?php
/**
 * User Logout Handler
 * Apex Inventory Management System
 * Phase 1 — Secure Authentication & Security Foundation
 */

require_once dirname(__DIR__) . '/config/security.php';

terminateSession();

header("Location: index.php");
exit;
