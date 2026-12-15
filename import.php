<?php
session_start();
$pageTitle = 'Importa CSV';
$pageHeading = 'Importa da CSV';
require_once 'auth_check.php';
require_once "config.php";

$import_err = '';
$import_success = '';
$imported = 0;

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["csv_file"]) && $_FILES["csv_file"]["error"] == UPLOAD_ERR_OK){
    $file = $_FILES["csv_file"];
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    if($ext !== "csv"){
        $import_err = "Carica un file CSV valido (.csv).";
    } else{
        $handle = fopen($file["tmp_name"], "r");
        if($handle === false){
            $import_err = "Impossibile aprire il file.";
        } else{
            $header = fgetcsv($handle);
            if($header === false){
                $import_err = "File CSV vuoto o illeggibile.";
            } else{
                $header = array_map(fn($h) => trim(strtolower(preg_replace('/^\xEF\xBB\xBF/', '', $h))), $header);
                $findCol = function(array $names) use ($header) {
                    foreach($names as $name){
                        $idx = array_search($name, $header, true);
                        if($idx !== false) return $idx;
                    }
                    return false;
                };
                $nameIdx = $findCol(["name", "nome", "full name"]);
                $addressIdx = $findCol(["address", "indirizzo", "street address"]);
                $salaryIdx = $findCol(["salary", "stipendio"]);
                $imageIdx = $findCol(["image", "avatar", "immagine", "picture"]);

                if($nameIdx === false || $addressIdx === false || $salaryIdx === false){
                    $import_err = "Il CSV deve contenere le colonne: name, address, salary (image opzionale).";
                } else{
                    $sql = "INSERT INTO employees (name, address, salary, image) VALUES (?, ?, ?, ?)";
                    if($stmt = mysqli_prepare($link, $sql)){
                        mysqli_stmt_bind_param($stmt, "ssds", $p_name, $p_address, $p_salary, $p_image);
                        $i = 0;
                        while(($row = fgetcsv($handle)) !== false){
                            if(count($row) <= max($nameIdx, $addressIdx, $salaryIdx)){
                                continue;
                            }
                            $p_name = trim($row[$nameIdx]);
                            $p_address = trim($row[$addressIdx]);
                            $p_salary = trim($row[$salaryIdx]);
                            $i++;
                            if($p_name === "" && $p_address === "" && $p_salary === ""){
                                continue;
                            }
                            $p_image = $imageIdx !== false ? trim($row[$imageIdx]) : "";
                            if($p_image === ""){
                                $p_image = "https://i.pravatar.cc/200?u=" . md5($p_name . $i);
                            }
                            if(mysqli_stmt_execute($stmt)){
                                $imported++;
                            }
                        }
                        mysqli_stmt_close($stmt);
                        $import_success = "Importati $imported record con successo.";
                    } else{
                        $import_err = "Errore di preparazione query: " . mysqli_error($link);
                    }
                }
            }
            fclose($handle);
        }
    }

    mysqli_close($link);
}
?>

<?php require_once 'header.php'; ?>

<div class="form-card">
    <?php if($import_err): ?>
        <div class="flash flash-err"><?php echo $import_err; ?></div>
    <?php endif; ?>
    <?php if($import_success): ?>
        <div class="flash flash-ok"><?php echo $import_success; ?></div>
    <?php endif; ?>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="csv_file">Seleziona file CSV</label>
            <input type="file" name="csv_file" id="csv_file" class="form-control-file" accept=".csv" required>
            <small class="form-text text-muted">Colonne: name, address, salary, image (opzionale). Se image manca o &egrave; vuota viene generato un avatar random.</small>
        </div>
        <button type="submit" class="btn btn-primary">Importa</button>
        <a href="index.php" class="btn btn-secondary ml-2">Annulla</a>
    </form>
    <div class="mt-4">
        <h6>Esempio formato CSV:</h6>
        <pre style="background:#f8f9fa;padding:.6rem;border-radius:6px;border:1px solid #dee2e6;">name,address,salary,image
Mario Rossi,via roma 10,25000,https://robohash.org/mario.png
Laura Bianchi,via milano 22,30000,</pre>
    </div>
</div>

<?php require_once 'footer.php'; ?>
