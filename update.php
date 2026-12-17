<?php
session_start();
$pageTitle = 'Modifica profilo';
$pageHeading = 'Modifica un profilo';
require_once 'auth_check.php';
require_once 'config.php';

$name = $address = $salary = $image = '';
$name_err = $address_err = $salary_err = $image_err = $save_err = '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    $id = (int) ($_POST['id'] ?? 0);
}
if ($id < 1) {
    mysqli_close($link);
    header('Location: error.php');
    exit;
}

if ($isPost) {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $salary = trim($_POST['salary'] ?? '');
    $image = trim($_POST['image'] ?? '');

    if ($name === '') $name_err = 'Inserisci il nome.';
    if ($address === '') $address_err = "Inserisci l'indirizzo.";
    if ($salary === '' || !is_numeric($salary)) $salary_err = 'Inserisci uno stipendio numerico valido.';
    $imageScheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
    $isHttpImage = filter_var($image, FILTER_VALIDATE_URL) && in_array($imageScheme, ['http', 'https'], true);
    $isLocalImage = preg_match('/^uploads\/[A-Za-z0-9._-]+$/i', $image);
    if ($image !== '' && !$isHttpImage && !$isLocalImage) {
        $image_err = 'Inserisci un URL http(s) valido oppure carica un’immagine.';
    }

    if ($name_err === '' && $address_err === '' && $salary_err === '' && $image_err === '') {
        $stmt = mysqli_prepare($link, 'UPDATE employees SET name = ?, address = ?, salary = ?, image = ? WHERE id = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssdsi', $name, $address, $salary, $image, $id);
            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) >= 0) {
                mysqli_stmt_close($stmt);
                mysqli_close($link);
                header('Location: index.php?saved=1');
                exit;
            }
            $save_err = 'Non è stato possibile salvare le modifiche. Riprova.';
            mysqli_stmt_close($stmt);
        } else {
            $save_err = 'Non è stato possibile preparare il salvataggio.';
        }
    }
    mysqli_close($link);
} else {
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
    if ($result) mysqli_free_result($result);
    mysqli_stmt_close($stmt);
    mysqli_close($link);
    if (!$row) {
        header('Location: error.php');
        exit;
    }
    $name = (string) $row['name'];
    $address = (string) $row['address'];
    $salary = (string) $row['salary'];
    $image = trim((string) ($row['image'] ?? ''));
}

$previewImageUrl = $image;
if (stripos($previewImageUrl, 'http://') === 0) $previewImageUrl = 'https://' . substr($previewImageUrl, 7);
require_once 'header.php';
?>
<div class="form-card">
    <h4><i class="fa fa-pencil" aria-hidden="true"></i> Modifica profilo <span style="color:#c84f7d;">♥</span></h4>
    <p class="text-muted small">Aggiorna i dati e controlla l’anteprima della foto prima di salvare.</p>
    <?php if ($save_err !== ''): ?><div class="flash flash-err"><?php echo htmlspecialchars($save_err); ?></div><?php endif; ?>
    <form action="update.php" method="post">
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <div class="edit-image-preview">
            <img id="previewImg" src="<?php echo htmlspecialchars($previewImageUrl); ?>" alt="Anteprima di <?php echo htmlspecialchars($name); ?>" <?php echo $image !== '' ? '' : 'hidden'; ?> onerror="showImageFallback()">
            <div id="previewFallback" class="image-fallback" <?php echo $image !== '' ? 'hidden' : ''; ?>><i class="fa fa-heart-o" aria-hidden="true"></i><small>Seleziona o inserisci una foto</small></div>
        </div>
        <div class="form-group">
            <label for="name">Nome <span class="text-danger">*</span></label>
            <input id="name" type="text" name="name" class="form-control <?php echo $name_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($name); ?>" required>
            <?php if ($name_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($name_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="address">Indirizzo <span class="text-danger">*</span></label>
            <input id="address" type="text" name="address" class="form-control <?php echo $address_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($address); ?>" required>
            <?php if ($address_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($address_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="salary">Stipendio (&euro;) <span class="text-danger">*</span></label>
            <input id="salary" type="number" name="salary" step="0.01" min="0" class="form-control <?php echo $salary_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($salary); ?>" required>
            <?php if ($salary_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($salary_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="imageInput">Indirizzo immagine (facoltativo)</label>
            <input type="text" name="image" id="imageInput" class="form-control <?php echo $image_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($image); ?>" placeholder="https://…" oninput="previewImageUrl(this.value)">
            <?php if ($image_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($image_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="imageFile">Oppure carica una foto</label>
            <input type="file" id="imageFile" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control-file" onchange="uploadImage(this)">
            <small class="form-text text-muted">JPEG, PNG, GIF o WEBP (massimo 2 MB).</small>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-4">
            <button type="submit" class="btn btn-primary"><i class="fa fa-heart" aria-hidden="true"></i> Salva modifiche</button>
            <a href="index.php" class="btn btn-outline-secondary ml-2">Annulla</a>
        </div>
    </form>
</div>
<script>
function showImageFallback(){
    document.getElementById('previewImg').hidden = true;
    document.getElementById('previewFallback').hidden = false;
}
function previewImageUrl(value){
    const image = document.getElementById('previewImg');
    let url = value.trim();
    if(!url){ showImageFallback(); return; }
    if(/^http:\/\//i.test(url)) url = url.replace(/^http:/i, 'https:');
    image.hidden = false;
    document.getElementById('previewFallback').hidden = true;
    image.src = url;
}
function uploadImage(input){
    if(!input.files || !input.files[0]) return;
    const formData = new FormData();
    formData.append('immagine', input.files[0]);
    fetch('upload.php', {method:'POST', body:formData})
      .then(async response => ({ok:response.ok, data:await response.json()}))
      .then(result => {
        if(!result.ok || !result.data.success){ alert(result.data.error || 'Errore durante il caricamento.'); return; }
        document.getElementById('imageInput').value = result.data.path;
        previewImageUrl(result.data.path);
      })
      .catch(() => alert('Errore durante il caricamento. Riprova.'));
}
</script>
<?php require_once 'footer.php'; ?>
