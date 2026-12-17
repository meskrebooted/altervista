<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Archivio';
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
    <title><?php echo htmlspecialchars($pageTitle); ?> · Nemici di Adam</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <style>
        :root{ --ink:#eceee9; --muted:#a1a8a4; --line:#363d40; --paper:#242a2d; --canvas:#171b1d; --accent:#d34a40; --accent-dark:#ad342d; --accent-soft:#382523; --metal:#d3b56c; }
        *{ box-sizing:border-box; }
        body{ min-height:100vh; background:radial-gradient(ellipse at 82% 0%,rgba(87,46,42,.22) 0,transparent 34rem),var(--canvas); color:var(--ink); font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; -webkit-font-smoothing:antialiased; }
        .wrapper{ max-width:1200px; margin:0 auto; padding:0 28px 56px; }
        .brand{ display:inline-flex; align-items:center; gap:.65rem; margin:30px 0 16px; color:#f08a7f; font-size:.75rem; font-weight:750; letter-spacing:.12em; text-transform:uppercase; }
        .brand:before{ content:"🔫"; display:inline-grid; width:31px; height:31px; place-items:center; border:1px solid #59413c; border-radius:9px; background:#292526; font-size:1rem; letter-spacing:0; }
        .page-head{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:30px; padding:0 0 22px; border-bottom:1px solid var(--line); }
        .page-head h2{ margin:0; font-size:clamp(1.8rem,3.5vw,2.55rem); font-weight:720; letter-spacing:-.055em; }
        .page-head h2:after{ content:"  •"; color:var(--accent); font-size:.75em; }
        .account-bar{ display:flex; gap:.65rem; align-items:center; font-size:.9rem; }
        .account-name{ color:var(--muted); }
        .page-head .btn,.btn{ border-radius:8px; padding:.58rem .95rem; font-weight:650; }
        .btn-primary,.btn-search,.btn-add{ border-color:var(--accent); background:var(--accent); color:#fff; }
        .btn-primary:hover,.btn-search:hover,.btn-add:hover{ border-color:var(--accent-dark); background:var(--accent-dark); color:#fff; text-decoration:none; }
        .btn-outline-secondary,.btn-secondary{ border-color:#454d50; background:#2a3033; color:var(--ink); }
        .btn-outline-secondary:hover,.btn-secondary:hover{ border-color:#687174; background:#353d40; color:#fff; }
        .btn-danger{ border-color:#a92d29; background:#a92d29; }
        .flash{ margin:0 0 1rem; padding:.85rem 1rem; border:1px solid transparent; border-radius:10px; font-size:.93rem; }
        .flash-ok{ background:#26372e; border-color:#3a5746; color:#b6dfc3; }
        .flash-err{ background:#3a2524; border-color:#68403c; color:#f0aaa3; }
        .gallery-toolbar{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px; margin-bottom:24px; }
        .search-form{ display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:0; }
        .search-input,.import-select{ height:44px; padding:0 .9rem; border:1px solid #41494c; border-radius:9px; background:#22282a; color:var(--ink); }
        .search-input{ width:min(340px,65vw); }
        .search-input::placeholder{ color:#87908c; }
        .search-input:focus,.import-select:focus,.form-control:focus{ border-color:#d1685f; outline:0; box-shadow:0 0 0 3px rgba(211,74,64,.18); }
        .btn-search,.btn-import,.btn-add{ min-height:44px; display:inline-flex; align-items:center; justify-content:center; gap:.5rem; padding:0 1rem; border:1px solid; border-radius:9px; font-weight:650; white-space:nowrap; cursor:pointer; transition:background .18s ease,border-color .18s ease,transform .18s ease; }
        .btn-import{ border-color:#454d50; background:#2a3033; color:var(--ink); text-decoration:none; }
        .btn-import:hover{ border-color:#687174; background:#353d40; color:#fff; text-decoration:none; }
        .btn-add{ text-decoration:none; }
        .import-select{ width:5.25rem; }
        .import-form{ display:flex; align-items:center; gap:8px; }
        .manage-actions{ display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
        .gallery-intro{ display:flex; align-items:center; justify-content:space-between; gap:1rem; margin:4px 0 17px; }
        .gallery-intro p{ margin:0; color:var(--muted); font-size:.92rem; }
        .gallery-intro strong{ color:var(--ink); }
        .weapon-stamp{ position:relative; display:grid; width:42px; height:42px; flex:none; place-items:center; border:1px solid #4a3e36; border-radius:10px; background:#292725; color:var(--metal); font-size:1.05rem; }
        .ammo-dot{ position:absolute; right:-3px; bottom:-4px; width:5px; height:12px; border:1px solid #866d36; border-radius:4px 4px 2px 2px; background:var(--metal); transform:rotate(42deg); }
        .enemies-grid{ display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:22px; }
        .enemy-card{ min-width:0; overflow:hidden; border:1px solid var(--line); border-radius:16px; background:var(--paper); box-shadow:0 10px 28px rgba(0,0,0,.18); transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease; }
        .enemy-card:hover{ transform:translateY(-4px); border-color:#555d60; box-shadow:0 17px 36px rgba(0,0,0,.3); }
        .enemy-photo{ position:relative; display:block; overflow:hidden; aspect-ratio:4/3; background:linear-gradient(135deg,#31383a,#262b2d); }
        .enemy-photo img{ display:block; width:100%; height:100%; object-fit:cover; transition:transform .45s cubic-bezier(.2,.7,.2,1); }
        .enemy-card:hover .enemy-photo img{ transform:scale(1.07); }
        .photo-fallback{ position:absolute; inset:0; display:grid; place-items:center; background:radial-gradient(circle,#3c302d,#252a2c 68%); color:#d7655b; font-size:3rem; }
        .photo-fallback[hidden],.image-fallback[hidden]{ display:none!important; }
        .photo-mark{ position:absolute; top:13px; right:13px; display:grid; width:37px; height:37px; place-items:center; border:1px solid rgba(255,255,255,.2); border-radius:50%; background:rgba(25,29,30,.82); color:#f08a7f; font-size:1rem; box-shadow:0 4px 14px rgba(0,0,0,.25); }
        .enemy-info{ padding:17px 18px 16px; }
        .enemy-heading{ display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
        .enemy-heading h3{ min-width:0; margin:0; overflow-wrap:anywhere; font-size:1.15rem; font-weight:700; letter-spacing:-.025em; }
        .enemy-id{ flex:none; padding:4px 8px; border:1px solid #5b4536; border-radius:999px; background:#342d27; color:var(--metal); font-size:.72rem; font-weight:700; }
        .enemy-id:before{ content:"• "; color:var(--accent); font-size:1.2em; }
        .enemy-address{ display:flex; align-items:flex-start; gap:7px; min-height:39px; margin:10px 0 12px; color:var(--muted); font-size:.88rem; line-height:1.45; }
        .enemy-address i{ margin-top:3px; color:#dc7167; }
        .enemy-footer{ display:flex; align-items:center; justify-content:space-between; gap:10px; padding-top:12px; border-top:1px solid #383e40; }
        .bounty-block{ display:flex; flex-direction:column; gap:2px; }
        .bounty-label{ color:var(--muted); font-size:.68rem; font-weight:650; letter-spacing:.06em; text-transform:uppercase; }
        .enemy-bounty{ color:#f08a7f; font-size:.93rem; font-weight:700; white-space:nowrap; }
        .card-actions{ display:flex; align-items:center; gap:5px; }
        .card-actions a{ min-width:34px; height:34px; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:0 9px; border:1px solid #41494c; border-radius:8px; background:#2a3033; color:#bec5c1; font-size:.82rem; text-decoration:none; transition:all .18s ease; }
        .card-actions a:hover{ border-color:#76504b; background:#392c2b; color:#f08a7f; }
        .card-actions a.delete:hover{ border-color:#8b3c37; background:#3a2524; color:#f08a7f; }
        .empty-state{ grid-column:1/-1; margin:0; padding:55px 20px; border:1px dashed #454d50; border-radius:16px; background:rgba(36,42,45,.8); color:var(--muted); text-align:center; }
        .empty-mark{ display:block; margin-bottom:10px; color:#e06a5f; font-size:2rem; }
        .pager-wrap{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin:25px 0 10px; color:var(--muted); font-size:.9rem; }
        .pager{ display:flex; flex-wrap:wrap; gap:6px; margin:0; padding:0; list-style:none; }
        .pager li{ display:flex; }
        .pager a,.pager span{ min-width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; padding:0 11px; border:1px solid var(--line); border-radius:9px; background:#242a2d; color:var(--ink); font-size:.88rem; font-weight:650; text-decoration:none; }
        .pager a:hover{ border-color:#76504b; background:#392c2b; color:#f08a7f; }
        .pager .current{ border-color:var(--accent); background:var(--accent); color:#fff; }
        .pager .disabled{ color:#68716e; }
        .form-card{ max-width:36rem; margin:1rem auto 2rem; padding:clamp(1.25rem,4vw,2rem); border:1px solid var(--line); border-radius:16px; background:var(--paper); box-shadow:0 10px 28px rgba(0,0,0,.18); }
        .form-card h4{ margin-bottom:1.25rem; font-weight:700; letter-spacing:-.025em; }
        .regex-demo{ margin:0 0 1.25rem; padding:1rem; border:1px solid #6b4841; border-left:3px solid var(--accent); border-radius:10px; background:#1d2224; }
        .regex-heading{ display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:8px; }
        .regex-heading h5{ margin:0; color:var(--ink); font-size:.95rem; font-weight:700; }
        .regex-heading i{ margin-right:5px; color:#f08a7f; }
        .regex-badge{ flex:none; padding:4px 7px; border:1px solid #76504b; border-radius:5px; color:#f08a7f; font-size:.62rem; font-weight:750; letter-spacing:.08em; }
        .regex-demo p{ margin:0 0 10px; color:var(--muted); font-size:.8rem; line-height:1.5; }
        .regex-demo code{ color:var(--metal); }
        .regex-rule{ display:grid; grid-template-columns:100px minmax(0,1fr); align-items:center; gap:6px 10px; padding:9px 0; border-top:1px solid #343a3c; }
        .regex-rule strong{ color:var(--ink); font-size:.8rem; }
        .regex-rule code{ overflow-wrap:anywhere; color:#e4c77e; font-family:Consolas,Monaco,monospace; font-size:.76rem; }
        .regex-rule small{ grid-column:1/-1; color:var(--muted); font-size:.75rem; }
        .detail-card{ display:grid; grid-template-columns:minmax(260px,.9fr) minmax(0,1.1fr); gap:clamp(22px,4vw,42px); max-width:920px; margin:0 auto 2rem; padding:clamp(18px,3vw,30px); border:1px solid var(--line); border-radius:18px; background:var(--paper); box-shadow:0 10px 28px rgba(0,0,0,.18); }
        .detail-photo,.edit-image-preview{ position:relative; overflow:hidden; border:1px solid var(--line); border-radius:14px; background:linear-gradient(145deg,#31383a,#262b2d); }
        .detail-photo{ min-height:300px; aspect-ratio:4/3; }
        .detail-photo img,.edit-image-preview img{ display:block; width:100%; height:100%; object-fit:cover; }
        .image-fallback{ position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; background:radial-gradient(circle,#3c302d,#252a2c 68%); color:#e06a5f; text-align:center; }
        .image-fallback i{ font-size:2.5rem; }
        .image-fallback small{ color:var(--muted); font-size:.8rem; }
        .detail-info{ align-self:center; min-width:0; }
        .detail-kicker{ margin-bottom:8px; color:#f08a7f; font-size:.75rem; font-weight:750; letter-spacing:.1em; text-transform:uppercase; }
        .detail-info h3{ margin:0 0 22px; overflow-wrap:anywhere; font-size:clamp(1.65rem,3vw,2.2rem); font-weight:750; letter-spacing:-.045em; }
        .detail-list{ margin:0 0 24px; }
        .detail-list > div{ padding:13px 0; border-top:1px solid #383e40; }
        .detail-list dt{ margin-bottom:4px; color:var(--muted); font-size:.75rem; font-weight:650; letter-spacing:.06em; text-transform:uppercase; }
        .detail-list dd{ margin:0; overflow-wrap:anywhere; font-size:1rem; font-weight:600; }
        .detail-actions{ display:flex; flex-wrap:wrap; gap:9px; }
        .edit-image-preview{ width:100%; max-width:420px; aspect-ratio:16/10; margin:0 0 1rem; }
        .edit-image-preview .image-fallback{ padding:16px; }
        .form-control{ border-color:#41494c; border-radius:8px; background:#202628; color:var(--ink); }
        .form-control:focus{ background:#202628; color:var(--ink); }
        .form-control::placeholder{ color:#87908c; }
        .form-control-file{ color:var(--muted); }
        .form-group label{ font-size:.9rem; font-weight:600; }
        .form-text,.text-muted{ color:#a1a8a4!important; }
        .is-invalid{ border-color:#c9534a; }
        .invalid-feedback{ color:#f08a7f; font-size:.85rem; }
        .preview-img{ max-width:180px; max-height:180px; margin-top:.75rem; border:1px solid var(--line); border-radius:12px; display:none; object-fit:cover; }
        .csv-example{ overflow:auto; padding:.8rem; border:1px solid var(--line); border-radius:9px; background:#1b2022; color:var(--ink); font-size:.82rem; }
        @media(max-width:900px){ .enemies-grid{ grid-template-columns:repeat(2,minmax(0,1fr)); gap:17px; } .detail-card{ grid-template-columns:1fr; max-width:620px; } .detail-photo{ min-height:0; max-height:430px; } }
        @media(max-width:620px){
            .wrapper{ padding:0 16px 36px; }
            .brand{ margin-top:22px; }
            .page-head{ margin-bottom:22px; padding-bottom:17px; }
            .account-bar{ gap:6px; }
            .gallery-toolbar{ align-items:stretch; }
            .search-form{ display:grid; grid-template-columns:minmax(0,1fr) auto; }
            .search-input{ width:100%; min-width:0; }
            .search-form .btn-outline-secondary{ grid-column:1/-1; justify-self:start; }
            .manage-actions{ display:grid; grid-template-columns:1fr 1fr; }
            .manage-actions .btn-add{ grid-column:1/-1; }
            .import-form{ grid-column:1/-1; }
            .import-form .btn-import{ flex:1; }
            .enemies-grid{ grid-template-columns:1fr; gap:15px; }
            .enemy-photo{ aspect-ratio:16/10; }
            .enemy-info{ padding:15px; }
            .pager-wrap{ margin-top:20px; }
        }
        @media(prefers-reduced-motion:reduce){ *,*::before,*::after{ scroll-behavior:auto!important; transition:none!important; } }
    </style>
</head>
<body>
<div class="wrapper">
    <span class="brand">ARCHIVIO NEMICI DI ADAM</span>
    <div class="page-head">
        <h2><?php echo htmlspecialchars($pageHeading); ?></h2>
        <div class="account-bar">
            <?php if ($isLoggedIn): ?>
                <span class="account-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="btn btn-outline-secondary">Esci</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-secondary">Accedi</a>
                <a href="register.php" class="btn btn-primary">Registrati</a>
            <?php endif; ?>
        </div>
    </div>
