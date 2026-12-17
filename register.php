<?php
session_start();
require_once "config.php";

// Regex semplici: username ammesso e requisiti base della password.
define('USERNAME_RE', '/^[a-zA-Z0-9_]{4,20}$/');
define('PASSWORD_LENGTH_RE', '/^.{8,}$/');
define('PASSWORD_LETTER_RE', '/[a-zA-Z]/');
define('PASSWORD_NUMBER_RE', '/[0-9]/');

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $err = 'Inserisci nome utente e password.';
    } elseif (!preg_match(USERNAME_RE, $username)) {
        $err = 'Nome utente non valido: usa da 4 a 20 lettere, numeri o underscore.';
    } elseif (
        !preg_match(PASSWORD_LENGTH_RE, $password)
        || !preg_match(PASSWORD_LETTER_RE, $password)
        || !preg_match(PASSWORD_NUMBER_RE, $password)
    ) {
        $err = 'Password non valida: minimo 8 caratteri, con almeno una lettera e un numero.';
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
<div class="register-layout">
    <div class="form-card register-card">
        <h4>Registrati</h4>
        <?php if ($err): ?><div class="flash flash-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group"><label for="username">Nome utente</label><input id="username" type="text" name="username" class="form-control" required></div>
            <div class="form-group"><label for="password">Password</label><input id="password" type="password" name="password" class="form-control" required></div>
            <small class="form-text text-muted">La password viene salvata come hash, mai in chiaro.</small>
            <input type="submit" class="btn btn-primary mt-3" value="Registrati">
        </form>
        <p class="mt-3 mb-0 text-center small">Hai già un account? <a href="login.php">Accedi</a></p>
    </div>
    <aside class="validation-note" aria-label="Controlli del modulo">
        <h5><i class="fa fa-code" aria-hidden="true"></i> Controlli</h5>
        <p><strong>Regex PHP</strong> (<code>preg_match()</code> in <code>register.php</code>)</p>
        <ul>
            <li>Username: <code>/^[a-zA-Z0-9_]{4,20}$/</code></li>
            <li>Password: <code>/^.{8,}$/</code>, <code>/[a-zA-Z]/</code> e <code>/[0-9]/</code></li>
        </ul>
        <p class="validation-extra"><strong>Altri controlli nel sito:</strong> campi obbligatori, username univoco nel database e verifica di immagini e CSV.</p>
    </aside>
</div>
<?php require_once 'footer.php'; ?>
