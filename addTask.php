<?php
include('header.php');
include('./include/tasks.php');

// si l'utilisateur est pas connecté on le renvoie sur le login
if (!isset($_SESSION['id'])) {
    header("Location: ./login.php"); exit();
}

// [Projet] liste des projets pour la liste déroulante
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $projets = Projet::tous($pdo);
} catch (\PDOException $e) {
    error_log($e->getMessage());
    die("Erreur de connexion à la base de données.");
}
// projet déjà sélectionné si on vient de la liste filtrée sur un projet (?projet=3)
$projetDefaut = isset($_GET['projet']) && is_string($_GET['projet']) ? (int)$_GET['projet'] : 0;
?>

<form action="sendTask.php" method="post">
    <?= csrfField() ?>
    <div class="form">
        <label for="project_id">projet</label>
        <select name="project_id" id="project_id">
            <option value="">Aucun projet</option>
            <?php foreach ($projets as $projet) { ?>
                <option value="<?= $projet->getId() ?>" <?= $projetDefaut === $projet->getId() ? 'selected' : '' ?>><?= htmlspecialchars($projet->getName()) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="form">
        <label for="title">titre</label>
        <input type="text" name="title" id="title" maxlength="150" required />
    </div>
    <div class="form">
        <label for="description">description</label>
        <textarea name="description" id="description"></textarea>
    </div>
    <input type="submit" value="Ajouter" />
</form>
<a href="./index.php<?= $projetDefaut ? '?projet='.$projetDefaut : '' ?>">Retour</a>

<?php
include('footer.php');
?>
