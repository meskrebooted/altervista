<?php
session_start();
$pageTitle = 'Home';
$pageHeading = 'Amanti di Adam';
require_once 'header.php';
require_once "config.php";

$errors = [
    'key'   => 'Configura il secret MOCKAROO_API_KEY nelle impostazioni GitHub Actions e rilancia il deploy.',
    'api'   => 'Mockaroo non ha risposto correttamente. Verifica la chiave API.',
    'parse' => 'Il CSV ricevuto da Mockaroo non &egrave; valido.',
    'db'    => 'Errore durante il salvataggio nel database.',
    'auth'  => 'Accesso richiesto per importare dati.',
];
if(isset($_GET['imported'])){
    echo '<div class="flash flash-ok">' . (int) $_GET['imported'] . ' amanti di Adam importati da Mockaroo.</div>';
} elseif(isset($_GET['import_error']) && isset($errors[$_GET['import_error']])){
    echo '<div class="flash flash-err">' . $errors[$_GET['import_error']] . '</div>';
}

$perPage = 10;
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

<form action="" method="get" class="search-form d-flex align-items-center gap-2" role="search">
    <input type="search" name="search" class="search-input" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cerca per nome o indirizzo&hellip;" aria-label="Cerca per nome o indirizzo">
    <button type="submit" class="btn-search">Cerca</button>
    <?php if($search !== ''): ?>
        <a href="index.php" class="btn btn-outline-secondary">Annulla</a>
    <?php endif; ?>
</form>

<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
    <?php if ($isLogged): ?>
        <form action="mockaroo_import.php" method="post" class="import-form d-flex align-items-center gap-2">
            <input type="number" name="count" class="import-select" value="1000" min="1" max="1000" required aria-label="Numero di record da importare">
            <button type="submit" class="btn-import"><i class="fa fa-download" aria-hidden="true"></i> Importa da Mockaroo</button>
        </form>
        <a href="import.php" class="btn-import"><i class="fa fa-file-text-o" aria-hidden="true"></i> Importa da CSV</a>
        <a href="create.php" class="btn-add"><i class="fa fa-plus" aria-hidden="true"></i> Nuovo Amante di Adam</a>
    <?php else: ?>
        <a href="login.php" class="btn btn-primary">Accedi per gestire gli amanti di Adam</a>
    <?php endif; ?>
</div>

<div class="panel">
    <?php
    if($result && mysqli_num_rows($result) > 0){
        echo '<table class="table">';
            echo "<thead><tr><th>#</th><th>Immagine</th><th>Nome</th><th>Indirizzo</th><th>Stipendio</th><th>Azioni</th></tr></thead>";
            echo "<tbody>";
            while($row = mysqli_fetch_array($result)){
                $img = trim($row['image'] ?? '');
                $imageUrl = $img !== '' ? $img : 'https://i.pravatar.cc/200?u=' . urlencode($row['name']) . (int) $row['id'];
                echo "<tr>";
                    echo "<td>" . (int) $row['id'] . "</td>";
                    echo "<td><img src='" . htmlspecialchars($imageUrl) . "' class='img-thumb' alt='Foto di " . htmlspecialchars($row['name']) . "' title='Passa il mouse per ingrandire' loading='lazy'></td>";
                    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['address']) . "</td>";
                    echo "<td>" . number_format((float) $row['salary'], 2) . " &euro;</td>";
                    echo '<td class="actions">';
                        echo '<a href="read.php?id='. (int) $row['id'] .'" title="Visualizza" aria-label="Visualizza"><span class="fa fa-eye" aria-hidden="true"></span></a>';
                        if($isLogged){
                            echo '<a href="update.php?id='. (int) $row['id'] .'" title="Modifica" aria-label="Modifica"><span class="fa fa-pencil" aria-hidden="true"></span></a>';
                            echo '<a href="delete.php?id='. (int) $row['id'] .'" class="del" title="Elimina" aria-label="Elimina"><span class="fa fa-trash" aria-hidden="true"></span></a>';
                        }
                    echo "</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
            mysqli_free_result($result);
    } else{
        echo '<p class="empty-state">Nessun record trovato.</p>';
    }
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
    <div class="pager-info">Mostrando <strong><?php echo $from; ?></strong>&ndash;<strong><?php echo $to; ?></strong> di <strong><?php echo $total; ?></strong> amanti di Adam</div>
    <?php if($totalPages > 1): ?>
    <ul class="pager" aria-label="Paginazione">
        <?php if($page > 1): ?>
            <li><a href="?page=<?php echo $page - 1; ?><?php echo $searchParam; ?>" aria-label="Precedente"><i class="fa fa-chevron-left"></i></a></li>
        <?php else: ?>
            <li><span class="disabled"><i class="fa fa-chevron-left"></i></span></li>
        <?php endif; ?>

        <?php $prev = 0; foreach($pages as $p): ?>
            <?php if($prev && $p - $prev > 1): ?><li><span>&hellip;</span></li><?php endif; ?>
            <?php if($p == $page): ?>
                <li><span class="current"><?php echo $p; ?></span></li>
            <?php else: ?>
                <li><a href="?page=<?php echo $p; ?><?php echo $searchParam; ?>"><?php echo $p; ?></a></li>
            <?php endif; ?>
            <?php $prev = $p; ?>
        <?php endforeach; ?>

        <?php if($page < $totalPages): ?>
            <li><a href="?page=<?php echo $page + 1; ?><?php echo $searchParam; ?>" aria-label="Successivo"><i class="fa fa-chevron-right"></i></a></li>
        <?php else: ?>
            <li><span class="disabled"><i class="fa fa-chevron-right"></i></span></li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="text-center text-muted small mt-3">
    Totale registri: <strong><?php echo $total; ?></strong>
</div>

<?php require_once 'footer.php'; ?>
