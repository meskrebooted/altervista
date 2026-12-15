<?php
// mockaroo_import.php
// Importa fino a 1000 dipendenti dall'API Mockaroo nella tabella employees.
// Richiede l'autenticazione: solo utenti loggati possono modificare la tabella.

session_start();
if (empty($_SESSION['user_id'])) {
    header("Location: index.php?import_error=auth");
    exit;
}

require_once "config.php";

/* La chiave viene generata solo nel runner di deploy da un GitHub Secret. */
if (!is_file(__DIR__ . '/mockaroo_config.php')) {
    back("import_error=key");
}
require_once __DIR__ . '/mockaroo_config.php';
if (!defined('MOCKAROO_KEY') || MOCKAROO_KEY === '') {
    back("import_error=key");
}
const MAX_ROWS = 1000;

function back($query = ""){
    header("Location: index.php" . ($query ? "?" . $query : ""));
    exit;
}

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    back();
}

if(MOCKAROO_KEY === "" || MOCKAROO_KEY === "INSERISCI_LA_TUA_API_KEY"){
    back("import_error=key");
}

$count = isset($_POST["count"]) ? (int) $_POST["count"] : 1000;
$count = min(max($count, 1), MAX_ROWS);

/* Tipi Mockaroo (docs.mockaroo.com, oltre 150 tipi):
   - Full Name      -> nome completo
   - Street Address -> indirizzo con numero civico
   - Number         -> stipendio (min/max)
   - Avatar         -> URL di immagine profilo random presa dal web */
$fields = [
    ["name" => "name",    "type" => "Full Name"],
    ["name" => "address", "type" => "Street Address"],
    ["name" => "salary",  "type" => "Number", "min" => 20000, "max" => 90000, "decimals" => 0],
    ["name" => "image",   "type" => "Avatar"],
];

$url = "https://api.mockaroo.com/api/generate.json?key=" . urlencode(MOCKAROO_KEY) . "&count=" . $count . "&array=true";

$json = false;
$status = 0;

if(function_exists('curl_init')){
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($fields),
        CURLOPT_HTTPHEADER     => ["Content-Type: application/json", "Accept: application/json", "User-Agent: Mozilla/5.0"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $json = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
}

if(($json === false || $status !== 200) && ini_get('allow_url_fopen')){
    $ctx = stream_context_create(['http'=>[
        'method'=>'POST',
        'header'=>"Content-Type: application/json\r\nAccept: application/json\r\n",
        'content'=>json_encode($fields),
        'timeout'=>30,
        'ignore_errors'=>true,
    ]]);
    $json = @file_get_contents($url, false, $ctx);
    if(isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) $status=(int)$m[1];
}

if($json === false || $status !== 200){
    file_put_contents(__DIR__ . '/debug_mockaroo.txt', "Status: $status\nResponse:\n" . (is_string($json) ? substr($json, 0, 2000) : 'no response'));
    back("import_error=api");
}

$records = json_decode($json, true);
if(!is_array($records) || $records === []){
    file_put_contents(__DIR__ . '/debug_mockaroo.txt', "JSON received but not usable:\n" . substr($json, 0, 2000));
    back("import_error=parse");
}

$stmt = mysqli_prepare($link, "INSERT INTO employees (name, address, salary, image) VALUES (?, ?, ?, ?)");
if(!$stmt) back("import_error=db");
mysqli_stmt_bind_param($stmt, "ssds", $name, $address, $salary, $image);
mysqli_begin_transaction($link);
$inserted = 0;
foreach($records as $i => $record){
    $name = trim((string)($record['name'] ?? ''));
    $address = trim((string)($record['address'] ?? ''));
    $salary = (float)($record['salary'] ?? 0);
    $image = trim((string)($record['image'] ?? ''));
    if($name === '' && $address === '') continue;
    if($image === '') $image = 'https://i.pravatar.cc/200?u=' . md5($name . ($i + 1) . microtime());
    if(mysqli_stmt_execute($stmt)) $inserted++;
}
mysqli_commit($link);
mysqli_stmt_close($stmt);
mysqli_close($link);
back("imported=" . $inserted);
