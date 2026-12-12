<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Dashboard';
$pageHeading = isset($pageHeading) ? $pageHeading : $pageTitle;
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle); ?> · Adam Meskaoui</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <style>
        body{ background:#f6f7f9; color:#0f1722; font-family:"Inter","Segoe UI",sans-serif; }
        .wrapper{ max-width:72rem; margin:0 auto; padding:0 1rem; }
        .brand{ display:inline-block; margin:2rem 0 .5rem; padding:.2rem .7rem; border-radius:999px; background:#e8eefc; color:#1d4ed8; font-size:.8rem; font-weight:600; }
        .page-head{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.5rem; }
        .panel{ background:#fff; border:1px solid #e1e5ea; border-radius:12px; overflow:hidden; }
        .table{ margin:0; color:#0f1722; }
        .table thead th{ padding:.9rem 1rem; border-bottom:1px solid #e1e5ea; background:#e8eefc; color:#5b6675; font-size:.75rem; font-weight:600; text-transform:uppercase; }
        .table td{ padding:.9rem 1rem; border-top:1px solid #e1e5ea; vertical-align:middle; }
        .img-thumb{ width:48px; height:48px; object-fit:cover; border-radius:8px; border:1px solid #e1e5ea; }
        .actions a{ width:2rem; height:2rem; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; color:#5b6675; margin-right:.25rem; }
        .actions a:hover{ background:#e8eefc; color:#1d4ed8; text-decoration:none; }
        .actions a.del:hover{ background:rgba(220,38,38,.12); color:#dc2626; }
        .btn-add{ display:inline-flex; align-items:center; gap:.5rem; padding:.55rem 1.1rem; border-radius:8px; border:1px solid #1d4ed8; background:#1d4ed8; color:#fff; font-weight:600; text-decoration:none; }
        .btn-add:hover{ background:#1a41b0; color:#fff; }
        .flash{ margin:0 0 1rem; padding:.8rem 1rem; border-radius:8px; font-size:.95rem; }
        .flash-ok{ background:#e8eefc; border-color:#1d4ed8; color:#1d4ed8; }
        .flash-err{ background:rgba(220,38,38,.1); border-color:#dc2626; color:#dc2626; }
        .pager-wrap{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin:1.25rem 0 3rem; }
        .pager{ display:flex; gap:.35rem; margin:0; padding:0; list-style:none; }
        .pager a, .pager span{ min-width:2.25rem; height:2.25rem; padding:0 .7rem; border:1px solid #e1e5ea; border-radius:8px; background:#fff; color:#0f1722; font-size:.9rem; font-weight:600; text-decoration:none; }
        .pager a:hover{ border-color:#1d4ed8; background:#e8eefc; color:#1d4ed8; }
        .pager .current{ background:#1d4ed8; border-color:#1d4ed8; color:#fff; }
        .search-input{ height:2.4rem; padding:0 .7rem; border:1px solid #e1e5ea; border-radius:8px; width:14rem; }
        .btn-search{ height:2.4rem; padding:0 .9rem; border:1px solid #1d4ed8; border-radius:8px; background:#1d4ed8; color:#fff; font-weight:600; cursor:pointer; }
        .btn-import{ height:2.4rem; padding:0 1rem; border:1px solid #e1e5ea; border-radius:8px; background:#fff; color:#0f1722; font-weight:600; cursor:pointer; }
        .btn-import:hover{ border-color:#1d4ed8; background:#e8eefc; color:#1d4ed8; }
        .import-select{ height:2.4rem; padding:0 .6rem; border:1px solid #e1e5ea; border-radius:8px; width:5.5rem; }
        .form-card{ max-width:34rem; margin:2rem auto; padding:2rem; background:#fff; border:1px solid #e1e5ea; border-radius:12px; }
        .is-invalid{border-color:#dc2626;}
        .invalid-feedback{color:#dc2626; font-size:.85rem;}
        .preview-img{max-width:150px; margin-top:.5rem; border-radius:8px; border:1px solid #e1e5ea; display:none;}
    </style>
</head>
<body>
<div class="wrapper">
    <span class="brand">Sito di Adam Meskaoui</span>
    <div class="page-head">
        <h2><?php echo htmlspecialchars($pageHeading); ?></h2>
        <div style="display:flex; gap:.75rem; align-items:center; font-size:.9rem;">
            <?php if ($isLoggedIn): ?>
                <span style="color:#5b6675;"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="btn btn-danger btn-sm">Esci</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-secondary btn-sm">Accedi</a>
                <a href="register.php" class="btn btn-primary btn-sm">Registrati</a>
            <?php endif; ?>
        </div>
    </div>
