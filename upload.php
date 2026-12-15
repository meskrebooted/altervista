<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function uploadResponse($success, $error = '', $path = '') {
    $response = ['success' => $success, 'error' => $error, 'path' => $path];
    if ($success) {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
        $response['url'] = $scheme . '://' . $host . ($base !== '' ? $base : '') . '/' . $path;
    }
    echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    uploadResponse(false, 'Sessione scaduta: accedi di nuovo e riprova.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    uploadResponse(false, 'Metodo non supportato.');
}
if (!isset($_FILES['immagine'])) {
    http_response_code(400);
    uploadResponse(false, 'Il browser non ha inviato il file. Riprova selezionandolo di nuovo.');
}

$file = $_FILES['immagine'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'File troppo grande per il limite configurato sul server.',
        UPLOAD_ERR_FORM_SIZE => 'File troppo grande per il limite del modulo.',
        UPLOAD_ERR_PARTIAL => 'Caricamento interrotto: il file è arrivato solo parzialmente.',
        UPLOAD_ERR_NO_FILE => 'Seleziona prima un’immagine.',
        UPLOAD_ERR_NO_TMP_DIR => 'Cartella temporanea upload mancante sul server.',
        UPLOAD_ERR_CANT_WRITE => 'Il server non riesce a scrivere il file temporaneo.',
        UPLOAD_ERR_EXTENSION => 'Un’estensione PHP ha bloccato il caricamento.',
    ];
    http_response_code(400);
    uploadResponse(false, $uploadErrors[$file['error']] ?? 'Errore PHP durante la ricezione del file.');
}

if (!is_uploaded_file($file['tmp_name'])) {
    http_response_code(400);
    uploadResponse(false, 'Il file ricevuto non è un upload valido.');
}
if ($file['size'] > 2 * 1024 * 1024) {
    http_response_code(400);
    uploadResponse(false, 'Immagine troppo grande: il massimo è 2 MB.');
}

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    http_response_code(500);
    uploadResponse(false, 'Non riesco a creare la cartella uploads. Creala dal File Manager di AlterVista.');
}
if (!is_writable($uploadDir)) {
    http_response_code(500);
    uploadResponse(false, 'La cartella uploads esiste ma non è scrivibile dal server. Controlla i permessi nel File Manager AlterVista.');
}

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];
$mime = false;
if (class_exists('finfo')) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
}
if (!$mime && function_exists('getimagesize')) {
    $imageInfo = @getimagesize($file['tmp_name']);
    $mime = $imageInfo['mime'] ?? false;
}
if (!isset($allowed[$mime])) {
    http_response_code(400);
    uploadResponse(false, 'Formato non supportato o file non immagine. Usa JPEG, PNG, GIF o WEBP.');
}

try {
    $filename = 'img_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
} catch (Throwable $e) {
    $filename = 'img_' . uniqid('', true) . '.' . $allowed[$mime];
}
$destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    http_response_code(500);
    uploadResponse(false, 'PHP ha ricevuto il file ma non riesce a salvarlo in uploads. Verifica i permessi della cartella.');
}

uploadResponse(true, '', 'uploads/' . $filename);
?>
