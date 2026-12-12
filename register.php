<?php
session_start();
require_once "config.php";

/* Regex originali di controllo input:
   - username: 4-20 caratteri, solo lettere, numeri e underscore
   - password: almeno 8 caratteri, almeno una lettera e un numero */
define('USERNAME_RE', '/^[a-zA-Z0-9_]{4,20}$/');
define('PASSWORD_RE', '/^(?=.*[a-zA-Z])(?=.*\d).{8,}$/');

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $err = 'Inserisci nome utente e password.';
    } elseif (!preg_match(USERNAME_RE, $username)) {
        $err = 'Nome utente non valido: 4-20 caratteri, solo lettere, numeri e underscore (regex: ' . USERNAME_RE . ').';
    } elseif (!preg_match(PASSWORD_RE, $password)) {
        $err = 'Password non valida: almeno 8 caratteri con almeno una lettera e un numero (regex: ' . PASSWORD_RE . ').';
    } else {
        $stmt = mysqli_prepare($link, "SELECT id FROM utenti WHERE nomeutente = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        if (mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($res) > 0) {
                $err = 'Il nome utente &egrave; gi&agrave; in uso.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt2 = mysqli_prepare($link, "INSERT INTO utenti (nomeutente, password_hash) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt2, "ss", $username, $hash);
                if (mysqli_stmt_execute($stmt2)) {
                    mysqli_stmt_close($stmt2);
                    mysqli_stmt_close($stmt);
                    mysqli_close($link);
                    header("Location: login.php?registered=1");
                    exit();
                }
                $err = 'Errore durante la registrazione.';
                mysqli_stmt_close($stmt2);
            }
        } else {
            $err = 'Errore durante la registrazione.';
        }
        mysqli_stmt_close($stmt);
    }
}
mysqli_close($link);

$pageTitle = 'Registrazione';
require_once 'header.php';
?>
<div class="form-card">
    <h4>Registrati</h4>
    <?php if ($err): ?><div class="flash flash-err"><?php echo $err; ?></div><?php endif; ?>
    <form method="post">
        <div class="form-group"><label>Nome utente</label><input type="text" name="username" class="form-control" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <small class="form-text text-muted">Username: 4-20 caratteri (lettere, numeri, underscore). Password: minimo 8 caratteri con almeno una lettera e un numero. Salvata come hash, mai in chiaro.</small>
        <input type="submit" class="btn btn-primary" value="Registrati">
    </form>
    <p class="mt-3 text-center small">Hai gi&agrave; un account? <a href="login.php">Accedi</a></p>
</div>
<?php require_once 'footer.php'; ?>
