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
        :root{ --ink:#202631; --muted:#737b88; --line:#e7e9ed; --paper:#fff; --canvas:#f7f7f5; --accent:#315c4b; --accent-soft:#edf3ef; }
        *{ box-sizing:border-box; }
        body{ min-height:100vh; background:var(--canvas); color:var(--ink); font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; -webkit-font-smoothing:antialiased; }
        .wrapper{ max-width:1160px; margin:0 auto; padding:0 28px 48px; }
        .brand{ display:inline-block; margin:34px 0 18px; color:var(--accent); font-size:.78rem; font-weight:700; letter-spacing:.09em; text-transform:uppercase; }
        .page-head{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:34px; padding-bottom:22px; border-bottom:1px solid var(--line); }
        .page-head h2{ margin:0; font-size:clamp(1.7rem,3vw,2.25rem); font-weight:650; letter-spacing:-.045em; }
        .page-head > div{ display:flex; gap:.65rem; align-items:center; font-size:.9rem; }
        .page-head .btn{ border-radius:7px; padding:.48rem .8rem; font-weight:600; }
        .page-head .btn-primary,.btn-primary,.btn-search{ border-color:var(--accent); background:var(--accent); color:#fff; }
        .page-head .btn-primary:hover,.btn-primary:hover,.btn-search:hover{ border-color:#254638; background:#254638; color:#fff; }
        .page-head .btn-outline-secondary,.btn-secondary{ border-color:#dfe2e6; background:#fff; color:var(--ink); }
        .panel,.form-card{ background:var(--paper); border:1px solid var(--line); border-radius:12px; box-shadow:0 8px 28px rgba(32,38,49,.035); }
        .panel{ overflow:visible; }
        .empty-state{ margin:0; padding:3rem 1rem; color:var(--muted); text-align:center; }
        .table{ margin:0; color:var(--ink); }
        .table thead th{ padding:15px 18px; border:0; border-bottom:1px solid var(--line); background:#fbfbfa; color:var(--muted); font-size:.7rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; white-space:nowrap; }
        .table td{ padding:14px 18px; border-top:1px solid #f0f1f2; vertical-align:middle; }
        .table tbody tr{ transition:background .18s ease; }
        .table tbody tr:hover{ background:#fcfcfb; }
        .table tbody tr:first-child td{ border-top:0; }
        .table td:nth-child(3){ font-weight:600; }
        .table td:nth-child(5){ white-space:nowrap; font-variant-numeric:tabular-nums; }
        .img-thumb{ position:relative; display:block; width:68px; height:68px; object-fit:cover; border-radius:10px; border:1px solid rgba(32,38,49,.08); background:#f1f2ef; box-shadow:0 2px 6px rgba(32,38,49,.08); transition:transform .22s ease, box-shadow .22s ease; }
        .img-thumb:hover{ z-index:5; transform:scale(1.85); box-shadow:0 10px 28px rgba(20,25,32,.24); }
        .actions{ white-space:nowrap; }
        .actions a{ width:2.15rem; height:2.15rem; display:inline-flex; align-items:center; justify-content:center; border-radius:7px; color:var(--muted); margin-right:.2rem; transition:background .18s ease,color .18s ease; }
        .actions a:hover{ background:var(--accent-soft); color:var(--accent); text-decoration:none; }
        .actions a.del:hover{ background:#fff0ef; color:#c53d35; }
        .btn-add{ display:inline-flex; align-items:center; gap:.5rem; padding:.62rem 1rem; border:1px solid var(--accent); border-radius:7px; background:var(--accent); color:#fff; font-weight:600; text-decoration:none; transition:background .18s ease; }
        .btn-add:hover{ background:#254638; color:#fff; text-decoration:none; }
        .flash{ margin:0 0 1rem; padding:.8rem 1rem; border:1px solid transparent; border-radius:8px; font-size:.92rem; }
        .flash-ok{ background:var(--accent-soft); border-color:#d9e7dc; color:var(--accent); }
        .flash-err{ background:#fff0ef; border-color:#f2d6d3; color:#b63832; }
        .pager-wrap{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin:1.25rem 0 2rem; color:var(--muted); font-size:.9rem; }
        .pager{ display:flex; flex-wrap:wrap; gap:.35rem; margin:0; padding:0; list-style:none; }
        .pager li{ display:flex; }
        .pager a,.pager span{ min-width:2.3rem; height:2.3rem; display:inline-flex; align-items:center; justify-content:center; padding:0 .65rem; border:1px solid var(--line); border-radius:7px; background:#fff; color:var(--ink); font-size:.88rem; font-weight:600; text-decoration:none; }
        .pager a:hover{ border-color:var(--accent); background:var(--accent-soft); color:var(--accent); }
        .pager .current{ border-color:var(--accent); background:var(--accent); color:#fff; }
        .pager .disabled{ color:#aeb3ba; }
        .search-form{ margin-bottom:1rem; }
        .search-input,.import-select{ height:42px; padding:0 .85rem; border:1px solid #dfe2e6; border-radius:7px; background:#fff; color:var(--ink); }
        .search-input{ width:min(340px,65vw); }
        .search-input:focus,.import-select:focus,.form-control:focus{ border-color:#91aa9c; outline:0; box-shadow:0 0 0 3px rgba(49,92,75,.1); }
        .btn-search,.btn-import{ min-height:42px; padding:0 1rem; border:1px solid var(--line); border-radius:7px; font-weight:600; cursor:pointer; transition:all .18s ease; }
        .btn-import{ background:#fff; color:var(--ink); }
        .btn-import:hover{ border-color:#c8d8cc; background:var(--accent-soft); color:var(--accent); text-decoration:none; }
        .import-select{ width:5.5rem; }
        .form-card{ max-width:36rem; margin:1rem auto 2rem; padding:clamp(1.25rem,4vw,2rem); }
        .form-card h4{ margin-bottom:1.25rem; font-weight:650; letter-spacing:-.025em; }
        .form-control{ border-color:#dfe2e6; border-radius:7px; }
        .form-group label{ font-size:.9rem; font-weight:600; }
        .is-invalid{ border-color:#c53d35; }
        .invalid-feedback{ color:#c53d35; font-size:.85rem; }
        .preview-img{ max-width:180px; max-height:180px; margin-top:.75rem; border-radius:10px; border:1px solid var(--line); display:none; object-fit:cover; }
        @media(max-width:700px){
            .wrapper{ padding:0 16px 32px; }
            .brand{ margin-top:24px; }
            .page-head{ margin-bottom:24px; padding-bottom:18px; }
            .panel{ padding:4px 12px; }
            .table,.table tbody{ display:block; }
            .table thead{ display:none; }
            .table tbody tr{ display:grid; grid-template-columns:62px minmax(0,1fr) auto; align-items:center; gap:0 12px; padding:12px 0; border-top:1px solid #f0f1f2; }
            .table tbody tr:first-child{ border-top:0; }
            .table td{ min-width:0; padding:3px 0; border:0; }
            .table td:nth-child(1){ display:none; }
            .table td:nth-child(2){ grid-column:1; grid-row:1 / span 3; }
            .table td:nth-child(3){ grid-column:2 / 4; grid-row:1; }
            .table td:nth-child(4){ grid-column:2 / 4; grid-row:2; overflow:hidden; color:var(--muted); font-size:.86rem; text-overflow:ellipsis; white-space:nowrap; }
            .table td:nth-child(5){ grid-column:2; grid-row:3; font-size:.88rem; }
            .table td:nth-child(6){ grid-column:3; grid-row:3; justify-self:end; }
            .img-thumb{ width:54px; height:54px; }
            .img-thumb:hover{ transform:none; }
            .search-form{ align-items:stretch!important; }
            .search-input{ flex:1; min-width:0; }
            .import-form{ flex-wrap:wrap; }
            .pager-wrap{ margin-bottom:1.25rem; }
        }
        @media(prefers-reduced-motion:reduce){ *,*::before,*::after{ scroll-behavior:auto!important; transition:none!important; } }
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
