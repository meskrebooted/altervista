<?php
session_start();
$pageTitle = 'Modifica Dipendente';
$pageHeading = 'Modifica Dipendente';
require_once 'auth_check.php';

/* Regex originali di controllo input (shared con create.php) */
define('NAME_RE',    '/^[\p{L}][\p{L}\s\'\x{2019}.-]{1,99}$/u');
define('ADDRESS_RE', '/^(?=.*\d)[\p{L}0-9\s,.\'\x{2019}-]{5,255}$/u');
define('SALARY_RE',  '/^\d{1,7}(\.\d{1,2})?$/');
define('IMAGE_RE',   '/^(https?:\/\/\S+|uploads\/[\w.-]+)$/iu');

require_once "config.php";

if(!isset($_GET["id"]) || !is_numeric($_GET["id"])){
    mysqli_close($link);
    header("location: error.php");
    exit();
}
$id = (int) $_GET["id"];

$name = $address = $salary = $image = "";
$name_err = $address_err = $salary_err = $image_err = "";
$db_error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"] ?? "");
    if ($name === "") {
        $name_err = "Inserisci il nome.";
    } elseif (!preg_match(NAME_RE, $name)) {
        $name_err = "Nome non valido: almeno 2 caratteri, solo lettere, spazi, apostrofi e punti (regex: " . NAME_RE . ").";
    }

    $address = trim($_POST["address"] ?? "");
    if ($address === "") {
        $address_err = "Inserisci l'indirizzo.";
    } elseif (!preg_match(ADDRESS_RE, $address)) {
        $address_err = "Indirizzo non valido: deve contenere almeno un numero civico (regex: " . ADDRESS_RE . ").";
    }

    $salary = trim($_POST["salary"] ?? "");
    if ($salary === "") {
        $salary_err = "Inserisci lo stipendio.";
    } elseif (!preg_match(SALARY_RE, $salary)) {
        $salary_err = "Stipendio non valido: massimo 2 decimali, es. 25000.00 (regex: " . SALARY_RE . ").";
    }

    $image = trim($_POST["image"] ?? "");
    if ($image !== "" && !preg_match(IMAGE_RE, $image)) {
        $image_err = "Immagine non valida: solo URL http(s) o path uploads/ (regex: " . IMAGE_RE . ").";
    }

    if ($name_err === "" && $address_err === "" && $salary_err === "" && $image_err === "") {
        $sql = "UPDATE employees SET name=?, address=?, salary=?, image=? WHERE id=?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssdsi", $p_name, $p_address, $p_salary, $p_image, $p_id);
            $p_name = $name;
            $p_address = $address;
            $p_salary = $salary;
            $p_image = $image;
            $p_id = $id;
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($link);
                header("Location: index.php");
                exit();
            }
            $db_error = "Errore DB: " . mysqli_error($link);
            mysqli_stmt_close($stmt);
        } else {
            $db_error = "Errore preparazione query: " . mysqli_error($link);
        }
    }
} else {
    $sql = "SELECT * FROM employees WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $p_id);
        $p_id = $id;
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($result) == 1) {
                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
                $name = $row["name"];
                $address = $row["address"];
                $salary = $row["salary"];
                $image = $row["image"] ?? "";
            } else {
                mysqli_stmt_close($stmt);
                mysqli_close($link);
                header("location: error.php");
                exit();
            }
        }
        mysqli_stmt_close($stmt);
    }
}
mysqli_close($link);
?>
<?php require_once 'header.php'; ?>
<div class="form-card">
    <h4><i class="fa fa-pencil"></i> Modifica Dipendente #<?php echo $id; ?></h4>
    <p class="text-muted small">Stessi controlli <strong>regex</strong> della creazione: nome, indirizzo con numero civico, stipendio decimale, URL immagine.</p>

    <?php if($db_error): ?>
        <div class="flash flash-err"><?php echo htmlspecialchars($db_error); ?></div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>?id=<?php echo $id; ?>" method="post">
        <div class="form-group">
            <label>Nome <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($name); ?>">
            <span class="invalid-feedback"><?php echo $name_err; ?></span>
        </div>
        <div class="form-group">
            <label>Indirizzo <span class="text-danger">*</span></label>
            <input type="text" name="address" class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($address); ?>">
            <span class="invalid-feedback"><?php echo $address_err; ?></span>
        </div>
        <div class="form-group">
            <label>Stipendio <span class="text-danger">*</span></label>
            <input type="text" name="salary" class="form-control <?php echo (!empty($salary_err)) ? 'is-invalid' : ''; ?>" placeholder="25000.00" value="<?php echo htmlspecialchars($salary); ?>">
            <span class="invalid-feedback"><?php echo $salary_err; ?></span>
        </div>
        <div class="form-group">
            <label>URL Immagine (opzionale)</label>
            <input type="text" name="image" class="form-control <?php echo (!empty($image_err)) ? 'is-invalid' : ''; ?>" placeholder="https://robohash.org/mario.png" value="<?php echo htmlspecialchars($image); ?>">
            <span class="invalid-feedback"><?php echo $image_err; ?></span>
            <small class="form-text text-muted">Solo link/path, nessun BLOB.</small>
            <?php if(trim($image) !== ''): ?>
                <img src="<?php echo htmlspecialchars($image); ?>" class="preview-img" alt="Anteprima" style="display:block;">
            <?php endif; ?>
        </div>
        <input type="submit" class="btn btn-primary" value="Aggiorna">
        <a href="index.php" class="btn btn-secondary ml-2">Annulla</a>
    </form>
</div>
<?php require_once 'footer.php'; ?>
