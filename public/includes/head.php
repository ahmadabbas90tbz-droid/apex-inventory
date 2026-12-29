<?php
/**
 * Global Head Partial
 * Apex Inventory Management System
 */
$pageTitle = $pageTitle ?? 'Apex Inventory Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <?php if (!empty($extraHead)) echo $extraHead . "\n"; ?>
    <!-- Stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="light-theme">
    <div id="app-shell" class="app-shell">
