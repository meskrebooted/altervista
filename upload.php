<?php
session_start();
if (empty($_SESSION['user_id'])) {
    http_response_code(403);
    header("Content-Type: application/json");
    echo json_encode(["success"=>false, "error"=>"Non autorizzato"]);
    exit;
}

require_once "config.php";

$uploadDir = __DIR__ . "/uploads/";
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

$response = ["success"=>false, "path"=>"", "error"=>""];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["immagine"]) && $_FILES["immagine"]["error"] === UPLOAD_ERR_OK) {
    $file = $_FILES["immagine"];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);
    $allowed = ["image/jpeg"=>"jpg", "image/png"=>"png", "image/gif"=>"gif", "image/webp"=>"webp"];

    if (!isset($allowed[$mime])) {
        $response["error"] = "Formato non supportato (solo JPEG, PNG, GIF, WEBP).";
    } elseif ($file["size"] > 2*1024*1024) {
        $response["error"] = "File troppo grande (max 2 MB).";
    } else {
        $ext = $allowed[$mime];
        $name = uniqid("img_", true) . "." . $ext;
        $dest = $uploadDir . $name;
        if (move_uploaded_file($file["tmp_name"], $dest)) {
            $response["success"] = true;
            $response["path"] = "uploads/" . $name;
            $response["url"] = rtrim((isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https://" : "http://", "/") . "://";
            $host = $_SERVER["HTTP_HOST"] ?? "";
            $base = rtrim(dirname($_SERVER["SCRIPT_NAME"] ?? "/"), "/");
            $response["url"] = ((isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https://" : "http://") . $host . ($base === "" ? "" : $base) . "/" . $response["path"];
        } else {
            $response["error"] = "Errore salvataggio file.";
        }
    }
} else {
    $response["error"] = "Nessun file ricevuto.";
}

header("Content-Type: application/json");
echo json_encode($response);
exit;
?>
