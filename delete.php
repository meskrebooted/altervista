<?php
session_start();
$pageTitle = 'Rimuovi profilo';
$pageHeading = 'Rimuovi dalla collezione';
require_once 'auth_check.php';

$id = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (int) ($_POST['id'] ?? 0)
    : (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: error.php');
    exit;
}

require_once 'config.php';
$lookup = mysqli_prepare($link, 'SELECT id, name FROM employees WHERE id = ? LIMIT 1');
if (!$lookup) {
    mysqli_close($link);
    header('Location: error.php');
    exit;
}
mysqli_stmt_bind_param($lookup, 'i', $id);
if (!mysqli_stmt_execute($lookup)) {
    mysqli_stmt_close($lookup);
    mysqli_close($link);
    header('Location: error.php');
    exit;
}
$result = mysqli_stmt_get_result($lookup);
$employee = $result ? mysqli_fetch_assoc($result) : null;
if ($result) mysqli_free_result($result);
mysqli_stmt_close($lookup);

if (!$employee) {
    mysqli_close($link);
    header('Location: index.php');
    exit;
}

$deleteError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = mysqli_prepare($link, 'DELETE FROM employees WHERE id = ?');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_close($link);
            header('Location: index.php?deleted=1');
            exit;
        }
        mysqli_stmt_close($stmt);
    }
    $deleteError = 'Non è stato possibile eliminare il profilo. Riprova.';
}
mysqli_close($link);

require_once 'header.php';
?>
<div class="form-card">
    <h4>Vuoi davvero rimuovere questo profilo?</h4>
    <?php if ($deleteError !== ''): ?><div class="flash flash-err"><?php echo htmlspecialchars($deleteError); ?></div><?php endif; ?>
    <p>Il profilo di <strong><?php echo htmlspecialchars($employee['name']); ?></strong> verrà eliminato definitivamente dalla collezione.</p>
    <form action="delete.php" method="post" class="d-flex flex-wrap align-items-center">
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <button type="submit" class="btn btn-danger"><i class="fa fa-trash" aria-hidden="true"></i> Sì, elimina</button>
        <a href="index.php" class="btn btn-outline-secondary ml-2">Annulla</a>
    </form>
</div>
<?php require_once 'footer.php'; ?>
