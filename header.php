<?php
$pageTitle = $pageTitle ?? 'Archivio';
$pageHeading = $pageHeading ?? $pageTitle;
if (session_status() === PHP_SESSION_NONE) session_start();
$isLoggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle); ?> · Nemici di Adam</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="wrapper">
    <div class="brand">
        <i class="fa fa-crosshairs" aria-hidden="true"></i>
        <span>Archivio<small>Adam</small></span>
    </div>
    <header class="page-head">
        <h2><?php echo htmlspecialchars($pageHeading); ?></h2>
        <nav class="account-bar" aria-label="Account">
            <?php if ($isLoggedIn): ?>
                <span class="account-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="btn btn-outline-secondary">Esci</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-secondary">Accedi</a>
                <a href="register.php" class="btn btn-primary">Registrati</a>
            <?php endif; ?>
        </nav>
    </header>
