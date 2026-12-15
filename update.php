<?php
session_start();
$pageTitle = 'Modifica Amante di Adam';
$pageHeading = 'Modifica Amante di Adam';
require_once 'auth_check.php';
require_once 'config.php';

$name = $address = $salary = $image = '';
$name_err = $address_err = $salary_err = $image_err = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
}
if ($id < 1) {
    header('Location: error.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $salary = trim($_POST['salary'] ?? '');
    $image = trim($_POST['image'] ?? '');

    if ($name === '') $name_err = "Inserisci il nome.";
    if ($address === '') $address_err = "Inserisci l'indirizzo.";
    if ($salary === '') $salary_err = "Inserisci lo stipendio.";

    if ($image !== '' && !filter_var($image, FILTER_VALIDATE_URL) && !preg_match('/^uploads\/[^\s]+$/i', $image)) {
        $image_err = 'Inserisci un URL valido oppure usa il caricamento locale.';
    }

    if (!$name_err && !$address_err && !$salary_err && !$image_err) {
        $sql = 'UPDATE employees SET name=?, address=?, salary=?, image=? WHERE id=?';
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, 'ssdsi', $name, $address, $salary, $image, $id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($link);
                header('Location: index.php');
                exit;
            }
            $image_err = 'Errore durante il salvataggio.';
            mysqli_stmt_close($stmt);
        }
    }
} else {
    // Usa la stessa query preparata della pagina Dettaglio: i record esistenti
    // devono essere caricati prima di mostrare il modulo di modifica.
    $stmt = mysqli_prepare($link, 'SELECT * FROM employees WHERE id = ?');
    if (!$stmt) {
        mysqli_close($link);
        header('Location: error.php');
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result && mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            $name = (string)$row['name'];
            $address = (string)$row['address'];
            $salary = (string)$row['salary'];
            $image = (string)($row['image'] ?? '');
            mysqli_free_result($result);
        } else {
            if ($result) mysqli_free_result($result);
            mysqli_stmt_close($stmt);
            mysqli_close($link);
            header('Location: error.php');
            exit;
        }
    } else {
        mysqli_stmt_close($stmt);
        mysqli_close($link);
        header('Location: error.php');
        exit;
    }
    mysqli_stmt_close($stmt);
}
?>
<?php require_once 'header.php'; ?>
<div class="form-card">
    <h4><i class="fa fa-pencil"></i> Modifica Amante di Adam</h4>
    <form action="update.php" method="post">
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <div class="form-group">
            <label>Nome *</label>
            <input type="text" name="name" class="form-control <?php echo $name_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($name); ?>">
            <span class="invalid-feedback"><?php echo $name_err; ?></span>
        </div>
        <div class="form-group">
            <label>Indirizzo *</label>
            <input type="text" name="address" class="form-control <?php echo $address_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($address); ?>">
            <span class="invalid-feedback"><?php echo $address_err; ?></span>
        </div>
        <div class="form-group">
            <label>Stipendio *</label>
            <input type="text" name="salary" class="form-control <?php echo $salary_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($salary); ?>">
            <span class="invalid-feedback"><?php echo $salary_err; ?></span>
        </div>
        <div class="form-group">
            <label>URL immagine o immagine locale</label>
            <input type="text" name="image" id="imageInput" class="form-control <?php echo $image_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($image); ?>">
            <span class="invalid-feedback"><?php echo $image_err; ?></span>
        </div>
        <div class="form-group">
            <label>Oppure carica un'immagine</label>
            <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control-file" onchange="uploadImage(this)">
            <img id="previewImg" src="<?php echo htmlspecialchars($image); ?>" class="preview-img" style="<?php echo $image ? 'display:block' : ''; ?>" alt="Anteprima">
        </div>
        <button type="submit" class="btn btn-primary">Salva modifiche</button>
        <a href="index.php" class="btn btn-secondary ml-2">Annulla</a>
    </form>
</div>
<script>
function uploadImage(input){
    if(!input.files || !input.files[0]) return;
    const fd = new FormData();
    fd.append('immagine', input.files[0]);
    fetch('upload.php', {method:'POST', body:fd})
      .then(async r => ({ok:r.ok, data:await r.json()}))
      .then(res => {
        if(res.data.success){
          document.getElementById('imageInput').value=res.data.path;
          const img=document.getElementById('previewImg');
          img.src=res.data.path; img.style.display='block';
        } else alert(res.data.error || 'Errore caricamento');
      })
      .catch(()=>alert('Errore durante il caricamento'));
}
</script>
<?php require_once 'footer.php'; ?>