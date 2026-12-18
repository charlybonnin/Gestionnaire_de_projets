<?php
include('header.php');

// si sendRegister.php nous renvoie ici avec une erreur
$erreurs = [
    'login'    => 'Le login doit faire de 3 à 50 caractères (lettres, chiffres, . _ -)',
    'email'    => "L'adresse email n'est pas valide",
    'password' => 'Le mot de passe doit faire au moins 8 caractères',
    'existe'   => 'Ce login ou cet email est déjà utilisé',
];
if (isset($_GET['erreur']) && isset($erreurs[$_GET['erreur']])) {
    echo '<p>'.$erreurs[$_GET['erreur']].'</p>';
}
?>

<form action="sendRegister.php" method="post">
    <?= csrfField() ?>
    <div class="form">
        <label for="login">login</label>
        <input type="text" name="login" id="login" minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+" required />
    </div>
    <div class="form">
        <label for="email">email</label>
        <input type="email" name="email" id="email" maxlength="100" required />
    </div>
    <div class="form">
        <label for="password">mot de passe (8 caractères minimum)</label>
        <input type="password" name="password" id="password" minlength="8" required />
    </div>
    <input type="submit" value="Créer le compte" />
</form>
<a href="./login.php">Retour</a>

<?php
include('footer.php');
?>
