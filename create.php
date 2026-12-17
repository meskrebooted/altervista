<?php
session_start();
$pageTitle = 'Aggiungi nemico';
$pageHeading = 'Nuovo bersaglio';
require_once 'auth_check.php';
require_once 'config.php';
require_once 'db_helpers.php';

$name = $address = $salary = $image = '';
$name_err = $address_err = $salary_err = $image_err = $save_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $salary = trim($_POST['salary'] ?? '');
    $image = trim($_POST['image'] ?? '');

    if ($name === '') $name_err = 'Inserisci il nome.';
    if ($address === '') $address_err = "Inserisci l'indirizzo.";
    if ($salary === '' || !is_numeric($salary)) $salary_err = 'Inserisci una taglia numerica valida.';
    $imageScheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
    $isHttpImage = filter_var($image, FILTER_VALIDATE_URL) && in_array($imageScheme, ['http', 'https'], true);
    $isLocalImage = preg_match('/^uploads\/[A-Za-z0-9._-]+$/i', $image);
    if ($image !== '' && !$isHttpImage && !$isLocalImage) {
        $image_err = 'Inserisci un URL http(s) valido oppure carica un’immagine.';
    }

    if ($name_err === '' && $address_err === '' && $salary_err === '' && $image_err === '') {
        if (!resetEmployeeAutoIncrementIfEmpty($link)) {
            $save_err = 'Archivio vuoto: il server non consente di ripristinare la numerazione degli ID. Controlla i permessi ALTER del database.';
        } else {
            $stmt = mysqli_prepare($link, 'INSERT INTO employees (name, address, salary, image) VALUES (?, ?, ?, ?)');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssds', $name, $address, $salary, $image);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    mysqli_close($link);
                    header('Location: index.php?saved=1');
                    exit;
                }
                $save_err = 'Non è stato possibile salvare il dossier. Riprova.';
                mysqli_stmt_close($stmt);
            } else {
                $save_err = 'Non è stato possibile preparare il salvataggio.';
            }
        }
    }
    mysqli_close($link);
}

$previewImageUrl = $image;
if (stripos($previewImageUrl, 'http://') === 0) $previewImageUrl = 'https://' . substr($previewImageUrl, 7);
require_once 'header.php';
?>
<div class="form-card">
    <h4><i class="fa fa-crosshairs" aria-hidden="true"></i> Nuovo dossier</h4>
    <p class="text-muted small">Registra un nemico nell’archivio operativo.</p>
    <?php if ($save_err !== ''): ?><div class="flash flash-err"><?php echo htmlspecialchars($save_err); ?></div><?php endif; ?>
    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
        <div class="edit-image-preview">
            <img id="previewImg" src="<?php echo htmlspecialchars($previewImageUrl); ?>" alt="Anteprima immagine" <?php echo $image !== '' ? '' : 'hidden'; ?> onerror="showImageFallback()">
            <div id="previewFallback" class="image-fallback" <?php echo $image !== '' ? 'hidden' : ''; ?>><i class="fa fa-crosshairs" aria-hidden="true"></i><small>L’anteprima del dossier apparirà qui</small></div>
        </div>
        <div class="form-group">
            <label for="name">Nome del nemico <span class="text-danger">*</span></label>
            <input id="name" type="text" name="name" class="form-control <?php echo $name_err ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($name); ?>" required>
            <?php if ($name_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($name_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="address">Indirizzo <span class="text-danger">*</span></label>
            <input id="address" type="text" name="address" class="form-control <?php echo $address_err ? 'is-invalid' : ''; ?>" placeholder="Via Roma 10" value="<?php echo htmlspecialchars($address); ?>" required>
            <?php if ($address_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($address_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="salary">Taglia (&euro;) <span class="text-danger">*</span></label>
            <input id="salary" type="number" name="salary" step="0.01" min="0" class="form-control <?php echo $salary_err ? 'is-invalid' : ''; ?>" placeholder="25000.00" value="<?php echo htmlspecialchars($salary); ?>" required>
            <?php if ($salary_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($salary_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="imageInput">Indirizzo immagine (facoltativo)</label>
            <input type="text" name="image" id="imageInput" class="form-control <?php echo $image_err ? 'is-invalid' : ''; ?>" placeholder="https://…" value="<?php echo htmlspecialchars($image); ?>" oninput="previewImageUrl(this.value)">
            <?php if ($image_err): ?><span class="invalid-feedback d-block"><?php echo htmlspecialchars($image_err); ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="imageFile">Oppure carica una foto</label>
            <input type="file" id="imageFile" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control-file" onchange="uploadImage(this)">
            <small class="form-text text-muted">JPEG, PNG, GIF o WEBP (massimo 2 MB).</small>
        </div>
        <div class="d-flex flex-wrap align-items-center mt-4">
            <button type="submit" class="btn btn-primary"><i class="fa fa-crosshairs" aria-hidden="true"></i> Salva dossier</button>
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
