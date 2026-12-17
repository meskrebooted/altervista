<?php
$pageTitle = 'Pagina non disponibile';
$pageHeading = 'Ops, qualcosa non torna';
require_once 'header.php';
?>
<div class="form-card text-center">
    <span class="empty-mark" aria-hidden="true"><i class="fa fa-crosshairs"></i></span>
    <h4>Non troviamo questo dossier.</h4>
    <p class="text-muted">Torna all’archivio e riprova.</p>
    <a href="index.php" class="btn btn-primary"><i class="fa fa-arrow-left" aria-hidden="true"></i> Torna all’archivio</a>
</div>
<?php require_once 'footer.php'; ?>
