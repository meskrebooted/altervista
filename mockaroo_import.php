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

/* Inserisci qui la tua API Key di Mockaroo (mockaroo.com -> API key) */
const MOCKAROO_KEY = "fe7132a0";
const MAX_ROWS     = 1000;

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

$url = "https://api.mockaroo.com/api/generate.csv?key=" . urlencode(MOCKAROO_KEY) . "&count=" . $count;

$csv = false;
$status = 0;

if(function_exists('curl_init')){
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($fields),
        CURLOPT_HTTPHEADER     => ["Content-Type: application/json", "User-Agent: Mozilla/5.0"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $csv    = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // Debug: salva risposta per investigare
    if($status !== 200 && $csv !== false){
        file_put_contents("debug_mockaroo.txt", "Status: $status\nRaw response:\n$csv");
    }
    curl_close($ch);
}

if(($csv === false || $status !== 200) && ini_get('allow_url_fopen')){
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\nUser-Agent: Mozilla/5.0\r\n",
            'content' => json_encode($fields),
            'timeout' => 30,
        ],
    ]);
    $csv = @file_get_contents($url, false, $ctx);
    $status = $csv === false ? 0 : 200;
    // Debug: salva risposta per investigare
    if($status !== 200 && $csv !== false && $csv !== ''){
        file_put_contents("debug_mockaroo.txt", "Status: $status\nRaw response:\n$csv");
    }
}

if($csv === false || $status !== 200){
    // Debug aggiuntivo
    if($csv !== false){
        file_put_contents("debug_mockaroo.txt", "Status: $status\nCSV length: " . strlen($csv) . "\nFirst 500 chars:\n" . substr($csv, 0, 500));
    }
    back("import_error=api");
}

$stream = fopen("php://temp", "r+");
fwrite($stream, $csv);
rewind($stream);

$header = fgetcsv($stream);
if(!$header){
    back("import_error=parse");
}
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
$col = array_flip(array_map("trim", $header));

foreach(["name", "address", "salary"] as $needed){
    if(!isset($col[$needed])){
        back("import_error=parse");
    }
}
$hasImage = isset($col["image"]);

$stmt = mysqli_prepare($link, "INSERT INTO employees (name, address, salary, image) VALUES (?, ?, ?, ?)");
if(!$stmt){
    back("import_error=db");
}
mysqli_stmt_bind_param($stmt, "ssds", $name, $address, $salary, $image);

mysqli_begin_transaction($link);
$inserted = 0;
$i = 0;

while(($row = fgetcsv($stream)) !== false){
    if(count($row) < count($header)){
        continue;
    }
    $name    = trim($row[$col["name"]]);
    $address = trim($row[$col["address"]]);
    $salary  = (float) $row[$col["salary"]];
    $i++;

    /* Immagine: usa quella di Mockaroo se presente, altrimenti genera
       un avatar random dal web (pravatar.cc) ancorato al record */
    $image = $hasImage ? trim($row[$col["image"]]) : "";
    if($image === ""){
        $image = "https://i.pravatar.cc/200?u=" . md5($name . $i . microtime());
    }

    mysqli_stmt_execute($stmt);
    $inserted++;
}

mysqli_commit($link);
mysqli_stmt_close($stmt);

fclose($stream);
mysqli_close($link);

back("imported=" . $inserted);
