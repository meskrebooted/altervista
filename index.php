<?php
session_start();
$pageTitle = 'Nemici di Adam';
$pageHeading = 'Nemici di Adam';
require_once 'header.php';
require_once "config.php";

$errors = [
    'key'   => 'Configura il secret MOCKAROO_API_KEY nelle impostazioni GitHub Actions e rilancia il deploy.',
    'api'   => 'Mockaroo non ha risposto correttamente. Verifica la chiave API.',
    'parse' => 'Il CSV ricevuto da Mockaroo non &egrave; valido.',
    'db'    => 'Errore durante il salvataggio nel database.',
    'auth'  => 'Accesso richiesto per importare dati.',
    'sequence' => 'Archivio vuoto: il server non ha permesso di reimpostare la numerazione degli ID. Nessun nemico è stato importato.',
];
if(isset($_GET['imported'])){
    $skipped = isset($_GET['skipped']) ? (int) $_GET['skipped'] : 0;
    $importMessage = (int) $_GET['imported'] . ' nemici aggiunti all’archivio.';
    if ($skipped > 0) $importMessage .= ' ' . $skipped . ' righe non valide ignorate.';
    echo '<div class="flash flash-ok">' . $importMessage . '</div>';
} elseif(isset($_GET['saved'])){
    echo '<div class="flash flash-ok">Dossier aggiornato con successo.</div>';
} elseif(isset($_GET['deleted'])){
    echo '<div class="flash flash-ok">Nemico rimosso dall’archivio.</div>';
    if (isset($_GET['sequence_error'])) echo '<div class="flash flash-err">Nemico rimosso, ma il server non ha permesso di azzerare il contatore ID.</div>';
} elseif(isset($_GET['import_error']) && isset($errors[$_GET['import_error']])){
    echo '<div class="flash flash-err">' . $errors[$_GET['import_error']] . '</div>';
}

$perPage = 12;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where  = '';
$types  = '';
$params = [];
$searchParam = '';
if($search !== ''){
    $where = " WHERE name LIKE ? OR address LIKE ?";
    $like = '%' . $search . '%';
    $types = 'ss';
    $params = [$like, $like];
    $searchParam = '&search=' . urlencode($search);
}

$total = 0;
$stmt = mysqli_prepare($link, "SELECT COUNT(*) AS n FROM employees" . $where);
if($types){ mysqli_stmt_bind_param($stmt, $types, ...$params); }
if(mysqli_stmt_execute($stmt)){
    mysqli_stmt_bind_result($stmt, $n);
    mysqli_stmt_fetch($stmt);
    $total = (int) $n;
}
mysqli_stmt_close($stmt);

$totalPages = max(1, (int) ceil($total / $perPage));
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$page = min(max($page, 1), $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = mysqli_prepare($link, "SELECT * FROM employees" . $where . " ORDER BY id LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, $types . 'ii', ...array_merge($params, [$perPage, $offset]));
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$isLogged = !empty($_SESSION['user_id']);
?>

<main class="archive-main">
    <section class="gallery-toolbar" aria-label="Strumenti archivio">
        <form action="" method="get" class="search-form" role="search">
            <input type="search" name="search" class="search-input" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cerca nome o indirizzo" aria-label="Cerca per nome o indirizzo">
            <button type="submit" class="btn-search">Cerca</button>
            <?php if($search !== ''): ?><a href="index.php" class="btn btn-outline-secondary">Azzera</a><?php endif; ?>
        </form>

        <?php if ($isLogged): ?>
            <div class="manage-actions">
                <form action="mockaroo_import.php" method="post" class="import-form">
                    <label class="sr-only" for="import-count">Numero di nemici da importare</label>
                    <input type="number" id="import-count" name="count" class="import-select" value="1000" min="1" max="1000" required>
                    <button type="submit" class="btn-import">Importa da Mockaroo</button>
                </form>
                <a href="import.php" class="btn-import">Carica CSV</a>
                <a href="create.php" class="btn-add"><i class="fa fa-crosshairs" aria-hidden="true"></i> Nuovo dossier</a>
            </div>
        <?php endif; ?>
    </section>

    <div class="archive-summary">
        <div>
            <span class="eyebrow">Schedario / Nemici</span>
            <p><strong><?php echo $total; ?> <?php echo $total === 1 ? 'voce' : 'voci'; ?></strong> nell’archivio</p>
        </div>
        <span class="archive-mark" aria-hidden="true"><i class="fa fa-crosshairs"></i></span>
    </div>

    <div class="enemies-list">
        <?php if($result && mysqli_num_rows($result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
                <?php
                    $img = trim($row['image'] ?? '');
                    $imageUrl = $img !== '' ? $img : 'https://i.pravatar.cc/600?u=' . urlencode($row['name']) . (int) $row['id'];
                    if (stripos($imageUrl, 'http://') === 0) $imageUrl = 'https://' . substr($imageUrl, 7);
                    $employeeId = (int) $row['id'];
                    $employeeName = (string) $row['name'];
                ?>
                <article class="enemy-row">
                    <a class="enemy-photo" href="read.php?id=<?php echo $employeeId; ?>" aria-label="Apri il dossier di <?php echo htmlspecialchars($employeeName); ?>">
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="Foto di <?php echo htmlspecialchars($employeeName); ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                        <span class="photo-fallback" hidden><i class="fa fa-crosshairs" aria-hidden="true"></i></span>
                    </a>
                    <div class="enemy-copy">
                        <p class="entry-ref">Dossier #<?php echo $employeeId; ?></p>
                        <h3><?php echo htmlspecialchars($employeeName); ?></h3>
                        <p class="enemy-address"><i class="fa fa-map-marker" aria-hidden="true"></i><span><?php echo htmlspecialchars($row['address']); ?></span></p>
                    </div>
                    <div class="enemy-reward">
                        <span>Taglia</span>
                        <strong><?php echo number_format((float) $row['salary'], 2); ?> &euro;</strong>
                    </div>
                    <div class="entry-actions" aria-label="Azioni dossier">
                        <a href="read.php?id=<?php echo $employeeId; ?>" title="Apri dossier" aria-label="Apri dossier"><i class="fa fa-crosshairs" aria-hidden="true"></i><span>Dossier</span></a>
                        <?php if($isLogged): ?>
                            <a href="update.php?id=<?php echo $employeeId; ?>" title="Modifica dossier" aria-label="Modifica dossier"><i class="fa fa-pencil" aria-hidden="true"></i></a>
                            <a href="delete.php?id=<?php echo $employeeId; ?>" class="delete" title="Elimina dossier" aria-label="Elimina dossier"><i class="fa fa-trash" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
            <?php mysqli_free_result($result); ?>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-mark" aria-hidden="true"><i class="fa fa-crosshairs"></i></span>
                <strong><?php echo $search !== '' ? 'Nessun nemico trovato' : 'Archivio vuoto'; ?></strong>
                <div><?php echo $search !== '' ? 'Prova con un altro nome o indirizzo.' : 'Non ci sono ancora voci da mostrare.'; ?></div>
                <?php if($search !== ''): ?><a href="index.php" class="btn btn-outline-secondary mt-3">Mostra tutto</a><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php
        mysqli_stmt_close($stmt);
        mysqli_close($link);
        ?>
    </div>

<?php if($total > 0): ?>
<?php
    $from = $offset + 1;
    $to = min($offset + $perPage, $total);
    $pages = [];
    for($i = 1; $i <= $totalPages; $i++){
        if($i == 1 || $i == $totalPages || abs($i - $page) <= 2){
            $pages[] = $i;
        }
    }
?>
<div class="pager-wrap">
    <div class="pager-info">Nemici <strong><?php echo $from; ?>–<?php echo $to; ?></strong> di <strong><?php echo $total; ?></strong></div>
    <?php if($totalPages > 1): ?>
    <ul class="pager" aria-label="Paginazione">
        <?php if($page > 1): ?>
            <li><a href="?page=<?php echo $page - 1; ?><?php echo $searchParam; ?>" aria-label="Pagina precedente"><i class="fa fa-chevron-left" aria-hidden="true"></i></a></li>
        <?php else: ?>
            <li><span class="disabled"><i class="fa fa-chevron-left" aria-hidden="true"></i></span></li>
        <?php endif; ?>

        <?php $prev = 0; foreach($pages as $p): ?>
            <?php if($prev && $p - $prev > 1): ?><li><span>&hellip;</span></li><?php endif; ?>
            <?php if($p == $page): ?>
                <li><span class="current" aria-current="page"><?php echo $p; ?></span></li>
            <?php else: ?>
                <li><a href="?page=<?php echo $p; ?><?php echo $searchParam; ?>"><?php echo $p; ?></a></li>
            <?php endif; ?>
            <?php $prev = $p; ?>
        <?php endforeach; ?>

        <?php if($page < $totalPages): ?>
            <li><a href="?page=<?php echo $page + 1; ?><?php echo $searchParam; ?>" aria-label="Pagina successiva"><i class="fa fa-chevron-right" aria-hidden="true"></i></a></li>
        <?php else: ?>
            <li><span class="disabled"><i class="fa fa-chevron-right" aria-hidden="true"></i></span></li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>
</div>
<?php endif; ?>
</main>

<?php require_once 'footer.php'; ?>
