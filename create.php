<?php
session_start();
$pageTitle = 'Nuovo Dipendente';
$pageHeading = 'Nuovo Dipendente';
require_once 'auth_check.php';

/* Regex originali di controllo input (shared con update.php) */
define('NAME_RE',    '/^[\p{L}][\p{L}\s\'\x{2019}.-]{1,99}$/u');
define('ADDRESS_RE', '/^(?=.*\d)[\p{L}0-9\s,.\'\x{2019}-]{5,255}$/u');
define('SALARY_RE',  '/^\d{1,7}(\.\d{1,2})?$/');
define('IMAGE_RE',   '/^(https?:\/\/\S+|uploads\/[\w.-]+)$/iu');

require_once "config.php";

$name = $address = $salary = $image = "";
$name_err = $address_err = $salary_err = $image_err = "";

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
        $sql = "INSERT INTO employees (name, address, salary, image) VALUES (?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssds", $p_name, $p_address, $p_salary, $p_image);
            $p_name = $name;
            $p_address = $address;
            $p_salary = $salary;
            $p_image = $image;
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($link);
                header("Location: index.php");
                exit;
            }
            mysqli_stmt_close($stmt);
        }
    }
    mysqli_close($link);
}
?>
<?php require_once 'header.php'; ?>
<div class="form-card">
    <h4><i class="fa fa-plus"></i> Nuovo Dipendente</h4>
    <p class="text-muted small">Tutti i campi sono controllati con <strong>regex originali</strong>: nome, indirizzo con numero civico, stipendio decimale, URL immagine.</p>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <div class="form-group">
            <label>Nome <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($name); ?>">
            <span class="invalid-feedback"><?php echo $name_err; ?></span>
        </div>
        <div class="form-group">
            <label>Indirizzo <span class="text-danger">*</span></label>
            <input type="text" name="address" class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>" placeholder="Via Roma 10" value="<?php echo htmlspecialchars($address); ?>">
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
        </div>
        <div class="form-group">
            <label>Oppure carica un'immagine (opzionale)</label>
            <input type="file" name="immagine" accept="image/*" class="form-control-file" onchange="uploadImage(this)">
            <img id="previewImg" class="preview-img" alt="Anteprima">
            <input type="hidden" name="image_uploaded" id="image_uploaded" value="">
        </div>
        <input type="submit" class="btn btn-primary" value="Salva">
        <a href="index.php" class="btn btn-secondary ml-2">Annulla</a>
    </form>
</div>
<script>
function uploadImage(input){
    if(input.files && input.files[0]){
        const fd = new FormData();
        fd.append("immagine", input.files[0]);
        fetch("upload.php", {method:"POST", body:fd})
        .then(r=>r.json()).then(data=>{
            if(data.success){
                document.getElementById("image_uploaded").value = data.path;
                document.querySelector("input[name=image]").value = data.path;
                const img=document.getElementById("previewImg");
                img.src=data.path; img.style.display="block";
            }else{ alert(data.error); }
        }).catch(()=>alert("Errore caricamento."));
    }
}
</script>
<?php require_once 'footer.php'; ?>
