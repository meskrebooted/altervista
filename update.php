<?php
session_start();
$pageTitle = 'Modifica Dipendente';
$pageHeading = 'Modifica Dipendente';
require_once 'auth_check.php';

/* Nessuna regex di controllo: campi liberi */
require_once "config.php";

$name = $address = $salary = $image = "";
$name_err = $address_err = $salary_err = $image_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"] ?? "");
    if ($name === "") {
        $name_err = "Inserisci il nome.";
    }

    $address = trim($_POST["address"] ?? "");
    if ($address === "") {
        $address_err = "Inserisci l'indirizzo.";
    }

    $salary = trim($_POST["salary"] ?? "");
    if ($salary === "") {
        $salary_err = "Inserisci lo stipendio.";
    }

    $image = trim($_POST["image"] ?? "");
    // Accetta URL http(s) O path uploads/ (da caricamento locale)
    $isValidImage = false;
    if ($image !== "") {
        if (filter_var($image, FILTER_VALIDATE_URL)) {
            $isValidImage = true;
        }
        // Accetta anche path uploads/ come https://... o uploads/filename
        if (preg_match("/^uploads\//i", $image)) {
            $isValidImage = true;
        }
    }
    if ($image !== "" && !$isValidImage) {
        $image_err = "Immagine non valida: inserisci un URL http(s) o un path uploads/.";
    }

    if ($name_err === "" && $address_err === "" && $salary_err === "" && $image_err === "") {
        $sql = "UPDATE employees SET name = ?, address = ?, salary = ?, image = ? WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssdis", $p_name, $p_address, $p_salary, $p_image, $p_id);
            $p_name = $name;
            $p_address = $address;
            $p_salary = $salary;
            $p_image = $image;
            $p_id = (int)$_POST["id"] ?? 0;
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
    <h4><i class="fa fa-pencil"></i> Modifica Dipendente</h4>
    <p class="text-muted small">Campi liberi (nessun controllo regex).</p>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <input type="hidden" name="id" value="">
        <div class="form-group">
            <label>Nome <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="">
            <span class="invalid-feedback"><?php echo $name_err; ?></span>
        </div>
        <div class="form-group">
            <label>Indirizzo <span class="text-danger">*</span></label>
            <input type="text" name="address" class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>" placeholder="Via Roma 10">
            <span class="invalid-feedback"><?php echo $address_err; ?></span>
        </div>
        <div class="form-group">
            <label>Stipendio <span class="text-danger">*</span></label>
            <input type="text" name="salary" class="form-control <?php echo (!empty($salary_err)) ? 'is-invalid' : ''; ?>" placeholder="25000.00">
            <span class="invalid-feedback"><?php echo $salary_err; ?></span>
        </div>
        <div class="form-group">
            <label>URL Immagine corrente</label>
            <input type="text" name="image" class="form-control" value="" readonly>
            <span class="text-muted">Lascia vuoto per mantenere l'immagine attuale.</span>
        </div>
        <div class="form-group">
            <label>Nuova URL Immagine (opzionale)</label>
            <input type="text" name="image_new" class="form-control" placeholder="https://robohash.org/mario.png">
            <span class="invalid-feedback"><?php echo $image_err; ?></span>
            <small class="form-text text-muted">Solo link, nessun BLOB.</small>
        </div>
        <input type="submit" class="btn btn-primary" value="Salva modifiche">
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
                document.querySelector("input[name=image_new]").value = data.path;
            }else{ alert(data.error); }
        }).catch(()=>alert("Errore caricamento."));
    }
}
</script>
<?php require_once 'footer.php'; ?>