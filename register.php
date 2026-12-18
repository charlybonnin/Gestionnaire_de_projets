<?php
require_once('./include/init.php');

// déjà connecté : pas besoin de créer un compte
if (User::connecte()) {
    header("Location: ./dashboard.php"); exit();
}

// si sendRegister.php nous renvoie ici avec une erreur
$erreurs = [
    'login'    => 'Le login doit faire de 3 à 50 caractères (lettres, chiffres, . _ -)',
    'email'    => "L'adresse email n'est pas valide",
    'password' => 'Le mot de passe doit faire au moins 8 caractères',
    'existe'   => 'Ce login ou cet email est déjà utilisé',
];
$erreur = isset($_GET['erreur']) && is_string($_GET['erreur']) ? ($erreurs[$_GET['erreur']] ?? null) : null;

$titrePage = 'Créer un compte';
include('header.php');
?>

<main class="auth-page">
    <h1>Créer un compte</h1>

    <?php if ($erreur) { ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($erreur) ?></div>
    <?php } ?>

    <form action="sendRegister.php" method="post" class="auth-form">
        <?= csrfField() ?>
        <div class="form">
            <label for="login">Identifiant</label>
            <input type="text" name="login" id="login" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+" required
                   aria-describedby="login-aide" />
            <small id="login-aide">3 à 50 caractères : lettres, chiffres, . _ -</small>
        </div>
        <div class="form">
            <label for="email">Adresse email</label>
            <input type="email" name="email" id="email" autocomplete="email" maxlength="100" required />
        </div>
        <div class="form">
            <label for="password">Mot de passe</label>
            <input type="password" name="password" id="password" autocomplete="new-password" minlength="8" required
                   aria-describedby="password-aide" />
            <small id="password-aide">8 caractères minimum</small>
        </div>
        <button type="submit" class="add-button">Créer le compte</button>
    </form>
    <p><a href="./login.php">Retour à la connexion</a></p>
</main>

<?php
include('footer.php');
?>
