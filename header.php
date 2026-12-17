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
        :root{ --ink:#382b35; --muted:#887985; --line:#f0dfe7; --paper:#fff; --canvas:#fff8fb; --accent:#c84f7d; --accent-dark:#a63a65; --accent-soft:#fff0f5; --rose:#f7dce7; }
        *{ box-sizing:border-box; }
        body{ min-height:100vh; background:radial-gradient(ellipse at 10% 0%,#fff0f5 0,transparent 34rem),var(--canvas); color:var(--ink); font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; -webkit-font-smoothing:antialiased; }
        .wrapper{ max-width:1200px; margin:0 auto; padding:0 28px 56px; }
        .brand{ display:inline-flex; align-items:center; gap:.55rem; margin:30px 0 16px; color:var(--accent-dark); font-size:.75rem; font-weight:750; letter-spacing:.12em; text-transform:uppercase; }
        .brand:before{ content:"♥"; display:inline-grid; width:27px; height:27px; place-items:center; border-radius:50%; background:#f9dce7; color:var(--accent); font-size:.85rem; letter-spacing:0; }
        .page-head{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:30px; padding:0 0 22px; border-bottom:1px solid var(--line); }
        .page-head h2{ margin:0; font-size:clamp(1.8rem,3.5vw,2.55rem); font-weight:720; letter-spacing:-.055em; }
        .page-head h2:after{ content:" ♥"; color:#e99bb7; font-size:.7em; }
        .account-bar{ display:flex; gap:.65rem; align-items:center; font-size:.9rem; }
        .account-name{ color:var(--muted); }
        .page-head .btn,.btn{ border-radius:8px; padding:.58rem .95rem; font-weight:650; }
        .btn-primary,.btn-search,.btn-add{ border-color:var(--accent); background:var(--accent); color:#fff; }
        .btn-primary:hover,.btn-search:hover,.btn-add:hover{ border-color:var(--accent-dark); background:var(--accent-dark); color:#fff; text-decoration:none; }
        .btn-outline-secondary,.btn-secondary{ border-color:#ead9e0; background:#fff; color:var(--ink); }
        .btn-outline-secondary:hover,.btn-secondary:hover{ border-color:#e6b7c9; background:var(--accent-soft); color:var(--accent-dark); }
        .flash{ margin:0 0 1rem; padding:.85rem 1rem; border:1px solid transparent; border-radius:10px; font-size:.93rem; }
        .flash-ok{ background:#f0f8f2; border-color:#d6eadb; color:#39744b; }
        .flash-err{ background:#fff0ef; border-color:#f2d6d3; color:#b63832; }
        .gallery-toolbar{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px; margin-bottom:24px; }
        .search-form{ display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:0; }
        .search-input,.import-select{ height:44px; padding:0 .9rem; border:1px solid #ecdce3; border-radius:9px; background:#fff; color:var(--ink); }
        .search-input{ width:min(340px,65vw); }
        .search-input:focus,.import-select:focus,.form-control:focus{ border-color:#db92ae; outline:0; box-shadow:0 0 0 3px rgba(200,79,125,.12); }
        .btn-search,.btn-import,.btn-add{ min-height:44px; display:inline-flex; align-items:center; justify-content:center; gap:.5rem; padding:0 1rem; border:1px solid; border-radius:9px; font-weight:650; white-space:nowrap; cursor:pointer; transition:background .18s ease,border-color .18s ease,transform .18s ease; }
        .btn-import{ border-color:#ead9e0; background:#fff; color:var(--ink); text-decoration:none; }
        .btn-import:hover{ border-color:#e6b7c9; background:var(--accent-soft); color:var(--accent-dark); text-decoration:none; }
        .btn-add{ text-decoration:none; }
        .import-select{ width:5.25rem; }
        .import-form{ display:flex; align-items:center; gap:8px; }
        .manage-actions{ display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
        .gallery-intro{ display:flex; align-items:center; justify-content:space-between; gap:1rem; margin:4px 0 17px; }
        .gallery-intro p{ margin:0; color:var(--muted); font-size:.92rem; }
        .gallery-intro strong{ color:var(--ink); }
        .heart-stamp{ display:grid; width:39px; height:39px; flex:none; place-items:center; border:1px solid #f3d9e3; border-radius:50%; background:#fff; color:#df81a3; font-size:1.05rem; box-shadow:0 5px 16px rgba(169,76,111,.08); }
        .profiles-grid{ display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:22px; }
        .lover-card{ min-width:0; overflow:hidden; border:1px solid var(--line); border-radius:16px; background:var(--paper); box-shadow:0 9px 26px rgba(112,63,82,.07); transition:transform .22s ease,box-shadow .22s ease; }
        .lover-card:hover{ transform:translateY(-4px); box-shadow:0 16px 34px rgba(112,63,82,.13); }
        .lover-photo{ position:relative; display:block; overflow:hidden; aspect-ratio:4/3; background:linear-gradient(135deg,#f9e3eb,#f8edf1); }
        .lover-photo img{ display:block; width:100%; height:100%; object-fit:cover; transition:transform .45s cubic-bezier(.2,.7,.2,1); }
        .lover-card:hover .lover-photo img{ transform:scale(1.07); }
        .photo-fallback{ position:absolute; inset:0; display:grid; place-items:center; background:linear-gradient(145deg,#fae8ef,#f4dce6); color:#d985a3; font-size:3rem; }
        .photo-fallback[hidden],.image-fallback[hidden]{ display:none!important; }
        .photo-heart{ position:absolute; top:13px; right:13px; display:grid; width:36px; height:36px; place-items:center; border:1px solid rgba(255,255,255,.72); border-radius:50%; background:rgba(255,255,255,.88); color:var(--accent); font-size:1rem; box-shadow:0 4px 14px rgba(58,30,42,.13); }
        .lover-info{ padding:17px 18px 16px; }
        .lover-heading{ display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
        .lover-heading h3{ min-width:0; margin:0; overflow-wrap:anywhere; font-size:1.15rem; font-weight:700; letter-spacing:-.025em; }
        .lover-id{ flex:none; padding:4px 8px; border-radius:999px; background:var(--accent-soft); color:var(--accent-dark); font-size:.72rem; font-weight:700; }
        .lover-address{ display:flex; align-items:flex-start; gap:7px; min-height:39px; margin:10px 0 12px; color:var(--muted); font-size:.88rem; line-height:1.45; }
        .lover-address i{ margin-top:3px; color:#d985a3; }
        .lover-footer{ display:flex; align-items:center; justify-content:space-between; gap:10px; padding-top:12px; border-top:1px solid #f5e9ee; }
        .salary-block{ display:flex; flex-direction:column; gap:2px; }
        .salary-label{ color:var(--muted); font-size:.68rem; font-weight:650; letter-spacing:.06em; text-transform:uppercase; }
        .lover-salary{ color:var(--accent-dark); font-size:.93rem; font-weight:700; white-space:nowrap; }
        .card-actions{ display:flex; align-items:center; gap:5px; }
        .card-actions a{ min-width:34px; height:34px; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:0 9px; border:1px solid #f0dfe7; border-radius:8px; background:#fff; color:var(--muted); font-size:.82rem; text-decoration:none; transition:all .18s ease; }
        .card-actions a:hover{ border-color:#e6b7c9; background:var(--accent-soft); color:var(--accent-dark); }
        .card-actions a.delete:hover{ border-color:#f1c7c3; background:#fff1f0; color:#bf4942; }
        .empty-state{ grid-column:1/-1; margin:0; padding:55px 20px; border:1px dashed #e8cbd7; border-radius:16px; background:rgba(255,255,255,.7); color:var(--muted); text-align:center; }
        .empty-heart{ display:block; margin-bottom:10px; color:#e99bb7; font-size:2rem; }
        .pager-wrap{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin:25px 0 10px; color:var(--muted); font-size:.9rem; }
        .pager{ display:flex; flex-wrap:wrap; gap:6px; margin:0; padding:0; list-style:none; }
        .pager li{ display:flex; }
        .pager a,.pager span{ min-width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; padding:0 11px; border:1px solid var(--line); border-radius:9px; background:#fff; color:var(--ink); font-size:.88rem; font-weight:650; text-decoration:none; }
        .pager a:hover{ border-color:#e6b7c9; background:var(--accent-soft); color:var(--accent-dark); }
        .pager .current{ border-color:var(--accent); background:var(--accent); color:#fff; }
        .pager .disabled{ color:#c6b8bf; }
        .form-card{ max-width:36rem; margin:1rem auto 2rem; padding:clamp(1.25rem,4vw,2rem); border:1px solid var(--line); border-radius:16px; background:#fff; box-shadow:0 9px 26px rgba(112,63,82,.07); }
        .form-card h4{ margin-bottom:1.25rem; font-weight:700; letter-spacing:-.025em; }
        .detail-card{ display:grid; grid-template-columns:minmax(260px,.9fr) minmax(0,1.1fr); gap:clamp(22px,4vw,42px); max-width:920px; margin:0 auto 2rem; padding:clamp(18px,3vw,30px); border:1px solid var(--line); border-radius:18px; background:#fff; box-shadow:0 9px 26px rgba(112,63,82,.07); }
        .detail-photo,.edit-image-preview{ position:relative; overflow:hidden; border:1px solid var(--line); border-radius:14px; background:linear-gradient(145deg,#fae8ef,#f4dce6); }
        .detail-photo{ min-height:300px; aspect-ratio:4/3; }
        .detail-photo img,.edit-image-preview img{ display:block; width:100%; height:100%; object-fit:cover; }
        .image-fallback{ position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; background:linear-gradient(145deg,#fae8ef,#f4dce6); color:#d985a3; text-align:center; }
        .image-fallback i{ font-size:2.5rem; }
        .image-fallback small{ color:var(--muted); font-size:.8rem; }
        .detail-info{ align-self:center; min-width:0; }
        .detail-kicker{ margin-bottom:8px; color:var(--accent); font-size:.75rem; font-weight:750; letter-spacing:.1em; text-transform:uppercase; }
        .detail-info h3{ margin:0 0 22px; overflow-wrap:anywhere; font-size:clamp(1.65rem,3vw,2.2rem); font-weight:750; letter-spacing:-.045em; }
        .detail-list{ margin:0 0 24px; }
        .detail-list > div{ padding:13px 0; border-top:1px solid #f5e9ee; }
        .detail-list dt{ margin-bottom:4px; color:var(--muted); font-size:.75rem; font-weight:650; letter-spacing:.06em; text-transform:uppercase; }
        .detail-list dd{ margin:0; overflow-wrap:anywhere; font-size:1rem; font-weight:600; }
        .detail-actions{ display:flex; flex-wrap:wrap; gap:9px; }
        .edit-image-preview{ width:100%; max-width:420px; aspect-ratio:16/10; margin:0 0 1rem; }
        .edit-image-preview .image-fallback{ padding:16px; }
        .form-control{ border-color:#ecdce3; border-radius:8px; }
        .form-group label{ font-size:.9rem; font-weight:600; }
        .is-invalid{ border-color:#c53d35; }
        .invalid-feedback{ color:#c53d35; font-size:.85rem; }
        .preview-img{ max-width:180px; max-height:180px; margin-top:.75rem; border:1px solid var(--line); border-radius:12px; display:none; object-fit:cover; }
        .csv-example{ overflow:auto; padding:.8rem; border:1px solid var(--line); border-radius:9px; background:#fff8fb; color:var(--ink); font-size:.82rem; }
        @media(max-width:900px){ .profiles-grid{ grid-template-columns:repeat(2,minmax(0,1fr)); gap:17px; } .detail-card{ grid-template-columns:1fr; max-width:620px; } .detail-photo{ min-height:0; max-height:430px; } }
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
            .profiles-grid{ grid-template-columns:1fr; gap:15px; }
            .lover-photo{ aspect-ratio:16/10; }
            .lover-info{ padding:15px; }
            .pager-wrap{ margin-top:20px; }
        }
        @media(prefers-reduced-motion:reduce){ *,*::before,*::after{ scroll-behavior:auto!important; transition:none!important; } }
    </style>
</head>
<body>
<div class="wrapper">
    <span class="brand">La collezione di Adam</span>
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
