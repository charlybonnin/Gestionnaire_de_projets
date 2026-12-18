<?php
require_once('./include/init.php');

// déjà connecté : pas besoin de se reconnecter
if (User::connecte()) {
    header("Location: ./dashboard.php"); exit();
}

// messages renvoyés par sendLogin.php (le même pour un login ou un mot de passe faux)
$erreurs = [
    'identifiants' => 'Identifiant ou mot de passe incorrect.',
    'jeton'        => 'Votre session a expiré. Merci de vous reconnecter.',
];
$erreur = isset($_GET['erreur']) && is_string($_GET['erreur']) ? ($erreurs[$_GET['erreur']] ?? $erreurs['identifiants']) : null;

// login tapé avant l'erreur (gardé dans la session par sendLogin.php), affiché une seule fois
$loginSaisi = $erreur ? ($_SESSION['login_saisi'] ?? '') : '';
unset($_SESSION['login_saisi']);

$titrePage = 'Connexion';
include('header.php');
?>

<main class="auth-page">
    <h1>Connexion</h1>

    <?php if ($erreur) { ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($erreur) ?></div>
    <?php } elseif (isset($_GET['inscrit'])) { ?>
        <div class="alert alert-ok" role="status">Compte créé, vous pouvez vous connecter.</div>
    <?php } ?>

    <form action="sendLogin.php" method="post" class="auth-form">
        <?= csrfField() ?>
        <div class="form">
            <label for="login">Identifiant</label>
            <input type="text" name="login" id="login" autocomplete="username" maxlength="50" required
                   value="<?= htmlspecialchars($loginSaisi) ?>" <?= $loginSaisi === '' ? 'autofocus' : '' ?> />
        </div>
        <div class="form">
            <label for="password">Mot de passe</label>
            <input type="password" name="password" id="password" autocomplete="current-password" required <?= $loginSaisi !== '' ? 'autofocus' : '' ?> />
        </div>
        <button type="submit" class="add-button">Se connecter</button>
    </form>
    <p><a href="./register.php">Créer un compte</a></p>
</main>

<?php
include('footer.php');
?>
