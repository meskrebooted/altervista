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
        $err = 'Nome utente non valido: usa da 4 a 20 lettere, numeri o underscore.';
    } elseif (!preg_match(PASSWORD_RE, $password)) {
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
<div class="form-card">
    <h4>Registrati</h4>
    <section class="regex-demo" aria-labelledby="regex-title">
        <div class="regex-heading">
            <h5 id="regex-title"><i class="fa fa-code" aria-hidden="true"></i> Validazione con espressioni regolari</h5>
            <span class="regex-badge">REGEX PHP</span>
        </div>
        <p>Questi controlli usano <code>preg_match()</code> e le costanti <code>USERNAME_RE</code> e <code>PASSWORD_RE</code> definite in <code>register.php</code>.</p>
        <div class="regex-rule"><strong>Nome utente</strong><code>/^[a-zA-Z0-9_]{4,20}$/</code><small>Da 4 a 20 caratteri: lettere, numeri o underscore.</small></div>
        <div class="regex-rule"><strong>Password</strong><code>/^(?=.*[a-zA-Z])(?=.*\d).{8,}$/</code><small>Almeno 8 caratteri, una lettera e un numero.</small></div>
    </section>
    <?php if ($err): ?><div class="flash flash-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
    <form method="post">
        <div class="form-group"><label>Nome utente</label><input type="text" name="username" class="form-control" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <small class="form-text text-muted">La password viene salvata come hash, mai in chiaro.</small>
        <input type="submit" class="btn btn-primary" value="Registrati">
    </form>
    <p class="mt-3 text-center small">Hai gi&agrave; un account? <a href="login.php">Accedi</a></p>
</div>
<?php require_once 'footer.php'; ?>
