<?php
session_start();
require_once "config.php";

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $err = 'Inserisci nome utente e password.';
    } else {
        $stmt = mysqli_prepare($link, "SELECT id, nomeutente, password_hash FROM utenti WHERE nomeutente = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        if (mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            if ($user = mysqli_fetch_assoc($res)) {
                if (password_verify($password, $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['username'] = $user['nomeutente'];
                    mysqli_stmt_close($stmt);
                    mysqli_close($link);
                    header("Location: index.php");
                    exit();
                }
            }
            $err = 'Credenziali non valide.';
        } else {
            $err = 'Errore durante il login.';
        }
        mysqli_stmt_close($stmt);
    }
}
mysqli_close($link);

$pageTitle = 'Login';
require_once 'header.php';
?>
<div class="form-card">
    <h4>Accedi</h4>
    <?php if (isset($_GET['registered'])): ?><div class="flash flash-ok">Account creato. Ora puoi accedere.</div><?php endif; ?>
    <?php if ($err): ?><div class="flash flash-err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
    <form method="post">
        <div class="form-group"><label>Nome utente</label><input type="text" name="username" class="form-control" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <input type="submit" class="btn btn-primary" value="Accedi">
    </form>
    <p class="mt-3 text-center small">Non hai un account? <a href="register.php">Registrati</a></p>
</div>
<?php require_once 'footer.php'; ?>
