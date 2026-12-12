<?php
$pageTitle = 'Dettaglio Dipendente';
$pageHeading = 'Dettaglio Dipendente';

if(!isset($_GET["id"]) || !is_numeric($_GET["id"])){
    header("location: error.php");
    exit();
}

require_once "config.php";

$sql = "SELECT * FROM employees WHERE id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $param_id);
$param_id = (int) $_GET["id"];

if(mysqli_stmt_execute($stmt)){
    $result = mysqli_stmt_get_result($stmt);
    if(mysqli_num_rows($result) == 1){
        $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
    } else{
        mysqli_stmt_close($stmt);
        mysqli_close($link);
        header("location: error.php");
        exit();
    }
} else{
    mysqli_stmt_close($stmt);
    mysqli_close($link);
    header("location: error.php");
    exit();
}

mysqli_stmt_close($stmt);
mysqli_close($link);

require_once 'header.php';
?>

<div class="form-card">
    <?php $img = trim($row["image"] ?? ''); ?>
    <?php if($img !== ''): ?>
        <div class="form-group" style="text-align:center;">
            <img src="<?php echo htmlspecialchars($img); ?>" alt="Foto di <?php echo htmlspecialchars($row["name"]); ?>" style="width:120px; height:120px; object-fit:cover; border-radius:50%; border:1px solid #e1e5ea;">
        </div>
    <?php endif; ?>
    <div class="form-group">
        <label>Nome</label>
        <p><b><?php echo htmlspecialchars($row["name"]); ?></b></p>
    </div>
    <div class="form-group">
        <label>Indirizzo</label>
        <p><b><?php echo htmlspecialchars($row["address"]); ?></b></p>
    </div>
    <div class="form-group">
        <label>Stipendio</label>
        <p><b><?php echo number_format((float) $row["salary"], 2); ?> &euro;</b></p>
    </div>
    <div class="form-group">
        <label>Immagine (link/path, non BLOB)</label>
        <p><b><?php echo $img !== '' ? htmlspecialchars($img) : '&mdash;'; ?></b></p>
    </div>
    <p><a href="index.php" class="btn btn-primary">Indietro</a></p>
</div>

<?php require_once 'footer.php'; ?>
