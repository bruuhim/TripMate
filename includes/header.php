<?php
// Shared page header. The including page defines $pageTitle first.
// Distinct variable names are used here so page variables are not overwritten.
require_once __DIR__ . '/helpers.php';

$loggedInUser = currentUser();
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($pageTitle) ?> | TripMate</title>
    <link rel="stylesheet" href="/public/css/styles.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/public/index.php">Trip<span>Mate.</span></a>
            <nav class="site-nav">
                <a href="/public/index.php">Excursions</a>
                <a href="/public/statistics.php">Statistics</a>
                <?php if ($loggedInUser): ?>
                    <a href="/pages/member/index.php">My Excursions</a>
                    <a href="/pages/member/reservations.php">My Reservations</a>
                    <a href="/pages/member/profile.php">Profile</a>
                    <?php if ($loggedInUser['role'] === 'admin'): ?>
                        <a href="/pages/admin/destinations.php">Destinations</a>
                    <?php endif; ?>
                    <a href="/auth/logout.php">Sign Out</a>
                <?php else: ?>
                    <a href="/auth/login.php">Sign In</a>
                    <a class="btn btn-small" href="/auth/register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container page">
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success"><?= escapeHtml($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-error"><?= escapeHtml($flashError) ?></div>
        <?php endif; ?>
