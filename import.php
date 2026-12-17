<?php 
session_start();
$pageTitle = 'Importa nemici';
$pageHeading = 'Importa nemici da CSV';
require_once 'auth_check.php';
require_once 'config.php';
require_once 'db_helpers.php';

$importError = '';
$imported = 0;
$skipped = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['csv_file'])) {
        $importError = 'Seleziona un file CSV da importare.';
    } elseif ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $importError = 'Il caricamento del CSV non è riuscito. Riprova.';
    } else {
        $file = $_FILES['csv_file'];
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
            $importError = 'Carica un file CSV valido (.csv).';
        } else {
            $handle = fopen($file['tmp_name'], 'r');
            if ($handle === false) {
                $importError = 'Impossibile aprire il file CSV.';
            } else {
                $header = fgetcsv($handle);
                if ($header === false) {
                    $importError = 'Il file CSV è vuoto o illeggibile.';
                } else {
                    $header = array_map(function ($value) {
                        return trim(strtolower(preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)));
                    }, $header);
                    $findColumn = function (array $names) use ($header) {
                        foreach ($names as $name) {
                            $index = array_search($name, $header, true);
                            if ($index !== false) return $index;
                        }
                        return false;
                    };
                    $nameIndex = $findColumn(['name', 'nome', 'full name']);
                    $addressIndex = $findColumn(['address', 'indirizzo', 'street address']);
                    $salaryIndex = $findColumn(['salary', 'stipendio']);
                    $imageIndex = $findColumn(['image', 'avatar', 'immagine', 'picture']);

                    if ($nameIndex === false || $addressIndex === false || $salaryIndex === false) {
                        $importError = 'Il CSV deve contenere name, address e salary (image è facoltativa).';
                    } elseif (!resetEmployeeAutoIncrementIfEmpty($link)) {
                        $importError = 'Archivio vuoto: il server non consente di ripristinare la numerazione degli ID. Controlla i permessi ALTER del database.';
                    } else {
                        $stmt = mysqli_prepare($link, 'INSERT INTO employees (name, address, salary, image) VALUES (?, ?, ?, ?)');
                        if (!$stmt) {
                            $importError = 'Non è stato possibile preparare l’importazione.';
                        } else {
                            mysqli_stmt_bind_param($stmt, 'ssds', $name, $address, $salary, $image);
                            mysqli_begin_transaction($link);
                            $requiredIndex = max($nameIndex, $addressIndex, $salaryIndex, $imageIndex === false ? 0 : $imageIndex);
                            $failed = false;
                            while (($row = fgetcsv($handle)) !== false) {
                                if (count($row) <= $requiredIndex) {
                                    $skipped++;
                                    continue;
                                }
                                $name = trim((string) $row[$nameIndex]);
                                $address = trim((string) $row[$addressIndex]);
                                $salaryValue = trim((string) $row[$salaryIndex]);
                                if ($name === '' && $address === '' && $salaryValue === '') continue;
                                if ($name === '' || $address === '' || !is_numeric($salaryValue)) {
                                    $skipped++;
                                    continue;
                                }
                                $salary = (float) $salaryValue;
                                $image = $imageIndex !== false ? trim((string) $row[$imageIndex]) : '';
                                if ($image === '') $image = 'https://i.pravatar.cc/600?u=' . md5($name . $imported);
                                if (!mysqli_stmt_execute($stmt)) {
                                    $failed = true;
                                    break;
                                }
                                $imported++;
                            }
                            mysqli_stmt_close($stmt);
                            if ($failed) {
                                mysqli_rollback($link);
                                $imported = 0;
                                $importError = 'Si è verificato un errore durante l’importazione; nessun record è stato salvato.';
                            } else {
                                mysqli_commit($link);
                                if ($imported === 0) $importError = 'Nel CSV non ci sono righe valide da importare.';
                            }
                        }
                    }
                }
                fclose($handle);
            }
        }
    }

    mysqli_close($link);
    if ($importError === '' && $imported > 0) {
        $query = http_build_query(['imported' => $imported, 'skipped' => $skipped]);
        header('Location: index.php?' . $query);
        exit;
    }
} else {
    mysqli_close($link);
}

require_once 'header.php';
?>
<div class="form-card">
    <?php if ($importError !== ''): ?><div class="flash flash-err"><?php echo htmlspecialchars($importError); ?></div><?php endif; ?>
    <p class="text-muted">Scegli un CSV per aggiungere nemici all’archivio.</p>
    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="csv_file">File CSV</label>
            <input type="file" name="csv_file" id="csv_file" class="form-control-file" accept=".csv,text/csv" required>
            <small class="form-text text-muted">Colonne obbligatorie: name, address, salary. La colonna image è facoltativa.</small>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa fa-upload" aria-hidden="true"></i> Importa CSV</button>
        <a href="index.php" class="btn btn-outline-secondary ml-2">Annulla</a>
    </form>
    <div class="mt-4">
        <h6>Esempio di formato</h6>
        <pre class="csv-example">name,address,salary,image
Mario Rossi,via Roma 10,25000,https://example.com/mario.jpg
Laura Bianchi,via Milano 22,30000,</pre>
    </div>
</div>
<?php require_once 'footer.php'; ?>
