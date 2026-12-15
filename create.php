<?php
session_start();
$pageTitle = 'Nuovo Dipendente';
$pageHeading = 'Nuovo Dipendente';
require_once 'auth_check.php';

/* Nessuna regex di controllo: campi liberi */
require_once "config.php";

$name = $address = $salary = $image = "";
$name_err = $address_err = $salary_err = $image_err = "";
$save_err = "";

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
    if ($image !== "" && !filter_var($image, FILTER_VALIDATE_URL) && !preg_match('/^uploads\/[^\s]+$/i', $image)) {
        $image_err = "Immagine non valida: inserisci un URL http(s) oppure usa il caricamento locale.";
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
            $save_err = "Errore database durante il salvataggio: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $save_err = "Errore database durante la preparazione: " . mysqli_error($link);
        }
    }
    mysqli_close($link);
}
?>
<?php require_once 'header.php'; ?>
<div class="form-card">
    <h4><i class="fa fa-plus"></i> Nuovo Dipendente</h4>
    <p class="text-muted small">Campi liberi (nessun controllo regex).</p>
    <?php if ($save_err !== ""): ?>
        <div class="flash flash-err"><?php echo htmlspecialchars($save_err); ?></div>
    <?php endif; ?>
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
            <small class="form-text text-muted">Solo link, nessun BLOB.</small>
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
            }else{ alert(data.error || "Errore caricamento"); }
        }).catch(()=>alert("Errore caricamento."));
    }
}
</script>
<?php require_once 'footer.php'; ?>