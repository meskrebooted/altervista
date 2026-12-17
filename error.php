<?php
$pageTitle = 'Pagina non disponibile';
$pageHeading = 'Ops, qualcosa non torna';
require_once 'header.php';
?>
<div class="form-card text-center">
    <span class="empty-heart" aria-hidden="true">♡</span>
    <h4>Non troviamo questa pagina o questo profilo.</h4>
    <p class="text-muted">Torna alla galleria e riprova.</p>
    <a href="index.php" class="btn btn-primary"><i class="fa fa-arrow-left" aria-hidden="true"></i> Torna alla galleria</a>
</div>
<?php require_once 'footer.php'; ?>
