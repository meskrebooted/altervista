<?php
session_start();
$pageTitle = 'Elimina Dipendente';
$pageHeading = 'Elimina Dipendente';
require_once 'auth_check.php';

require_once 'header.php';

if((isset($_GET["id"]) && is_numeric($_GET["id"])) || (isset($_POST["id"]) && is_numeric($_POST["id"]))){
    $id = (int) (isset($_POST["id"]) ? $_POST["id"] : $_GET["id"]);
} else{
    header("location: error.php");
    exit();
}
?>

<div class="form-card">
    <?php if($_SERVER["REQUEST_METHOD"] == "POST"): ?>
        <?php
        require_once "config.php";
        $sql = "DELETE FROM employees WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        if(mysqli_stmt_execute($stmt)){
            mysqli_stmt_close($stmt);
            mysqli_close($link);
            header("location: index.php");
            exit();
        }
        echo '<div class="flash flash-err">Errore durante l\'eliminazione. Riprova.</div>';
        mysqli_stmt_close($stmt);
        mysqli_close($link);
        ?>
    <?php endif; ?>
    <div class="flash flash-err">
        <p>Eliminare definitivamente il dipendente #<?php echo $id; ?>?</p>
        <form action="delete.php?id=<?php echo $id; ?>" method="post" style="display:inline;">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <input type="submit" value="S&igrave;, elimina" class="btn btn-danger">
            <a href="index.php" class="btn btn-secondary">No</a>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>
