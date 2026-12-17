<?php
$pageTitle = 'Dossier nemico';
$pageHeading = 'Dossier nemico';

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id < 1) {
    header('Location: error.php');
    exit;
}

require_once 'config.php';
$stmt = mysqli_prepare($link, 'SELECT id, name, address, salary, image FROM employees WHERE id = ? LIMIT 1');
if (!$stmt) {
    mysqli_close($link);
    header('Location: error.php');
    exit;
}
mysqli_stmt_bind_param($stmt, 'i', $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($link);
    header('Location: error.php');
    exit;
}
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
if ($result) {
    mysqli_free_result($result);
}
mysqli_stmt_close($stmt);
mysqli_close($link);

if (!$row) {
    header('Location: error.php');
    exit;
}

$pageTitle = 'Dossier: ' . $row['name'];
$pageHeading = 'Nemico di Adam';
$image = trim((string) ($row['image'] ?? ''));
$imageUrl = $image !== '' ? $image : 'https://i.pravatar.cc/900?u=' . urlencode($row['name']) . (int) $row['id'];
if (stripos($imageUrl, 'http://') === 0) $imageUrl = 'https://' . substr($imageUrl, 7);
require_once 'header.php';
?>

<section class="detail-card" aria-label="Dossier del nemico">
    <div class="detail-photo">
        <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="Foto di <?php echo htmlspecialchars($row['name']); ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
        <div class="image-fallback" hidden><i class="fa fa-crosshairs" aria-hidden="true"></i><small>Foto del dossier non disponibile</small></div>
    </div>
    <div class="detail-info">
        <div class="detail-kicker">DOSSIER #<?php echo (int) $row['id']; ?> · archivio nemici</div>
        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
        <dl class="detail-list">
            <div>
                <dt>Ultimo indirizzo noto</dt>
                <dd><?php echo htmlspecialchars($row['address']); ?></dd>
            </div>
            <div>
                <dt>Taglia</dt>
                <dd><?php echo number_format((float) $row['salary'], 2); ?> &euro;</dd>
            </div>
        </dl>
        <div class="detail-actions">
            <a href="index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left" aria-hidden="true"></i> Torna all’archivio</a>
            <?php if ($isLoggedIn): ?>
                <a href="update.php?id=<?php echo (int) $row['id']; ?>" class="btn btn-primary"><i class="fa fa-pencil" aria-hidden="true"></i> Modifica dossier</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>
