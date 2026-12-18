<?php
require_once('./include/init.php');
include_once('./include/tasks.php');

// si l'utilisateur est pas connecté on le renvoie sur le login
$utilisateur = User::exigerConnexion();

// [Projet] liste des projets pour la liste déroulante
$projets = Projet::tous();

// erreurs et valeurs déjà tapées, renvoyées par sendTask.php (affichées une seule fois)
$retourFormulaire = $_SESSION['form_tache'] ?? null;
unset($_SESSION['form_tache']);
$erreurs = $retourFormulaire['erreurs'] ?? [];
$v = $retourFormulaire['valeurs'] ?? [];

// valeurs par défaut : projet de la liste d'où l'on vient (?projet=3), priorité Normale, statut Nouveau
$projetDefaut = isset($_GET['projet']) && is_string($_GET['projet']) ? $_GET['projet'] : '';
$valeurs = [
    'project_id'  => (string)($v['project_id'] ?? $projetDefaut),
    'title'       => $v['title'] ?? '',
    'description' => $v['description'] ?? '',
    'priority'    => (string)($v['priority'] ?? '2'),
    'status'      => $v['status'] ?? 'new',
    'start_date'  => $v['start_date'] ?? '',
    'due_date'    => $v['due_date'] ?? '',
];

$titrePage = 'Nouvelle tâche';
$pageActive = 'ajout';
include('header.php');
?>

<main class="form-page">
    <h1>Nouvelle tâche</h1>

    <?php if (count($erreurs) > 0) { ?>
        <div class="alert alert-error" role="alert">
            <p>La tâche n'a pas été enregistrée :</p>
            <ul>
                <?php foreach ($erreurs as $erreur) { ?><li><?= htmlspecialchars($erreur) ?></li><?php } ?>
            </ul>
        </div>
    <?php } ?>

    <form action="sendTask.php" method="post" class="task-form" id="form-tache">
        <?= csrfField() ?>
        <p class="muted">Les champs marqués d'un <span aria-hidden="true">*</span><span class="sr-only">astérisque</span> sont obligatoires.</p>

        <div class="form">
            <label for="title">Titre <span aria-hidden="true">*</span></label>
            <input type="text" name="title" id="title" maxlength="<?= Tache::TITRE_MAX ?>" required
                   value="<?= htmlspecialchars($valeurs['title']) ?>" <?= count($erreurs) == 0 ? 'autofocus' : '' ?> />
        </div>

        <div class="form">
            <label for="project_id">Projet</label>
            <select name="project_id" id="project_id">
                <option value="">Aucun projet</option>
                <?php foreach ($projets as $projet) { ?>
                    <option value="<?= $projet->getId() ?>" <?= $valeurs['project_id'] === (string)$projet->getId() ? 'selected' : '' ?>><?= htmlspecialchars($projet->getName()) ?></option>
                <?php } ?>
            </select>
        </div>

        <div class="form">
            <label for="description">Description</label>
            <textarea name="description" id="description" rows="4"><?= htmlspecialchars($valeurs['description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form">
                <label for="priority">Priorité</label>
                <select name="priority" id="priority">
                    <?php foreach (Tache::PRIORITES as $valeur => $texte) { ?>
                        <option value="<?= $valeur ?>" <?= $valeurs['priority'] === (string)$valeur ? 'selected' : '' ?>><?= $texte ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form">
                <label for="status">Statut</label>
                <select name="status" id="status">
                    <?php foreach (Tache::STATUTS as $valeur => $texte) { ?>
                        <option value="<?= $valeur ?>" <?= $valeurs['status'] === $valeur ? 'selected' : '' ?>><?= $texte ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form">
                <label for="start_date">Date de début</label>
                <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($valeurs['start_date']) ?>"
                       aria-describedby="start_date-aide" />
                <small id="start_date-aide">Vide : remplie automatiquement quand la tâche passe « En cours ».</small>
            </div>
            <div class="form">
                <label for="due_date">Date d'échéance</label>
                <input type="date" name="due_date" id="due_date" value="<?= htmlspecialchars($valeurs['due_date']) ?>"
                       min="<?= htmlspecialchars($valeurs['start_date']) ?>" aria-describedby="due_date-aide due_date-erreur" />
                <small id="due_date-aide">Le même jour ou après la date de début.</small>
                <small id="due_date-erreur" class="field-error" aria-live="polite"></small>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="add-button">Ajouter la tâche</button>
            <a href="<?= htmlspecialchars(urlTaches(['projet' => $valeurs['project_id']])) ?>">Annuler</a>
        </div>
    </form>
</main>

<script>
    // vérification côté navigateur (pour aider) : le serveur revérifie tout dans sendTask.php
    (function () {
        var debut = document.getElementById('start_date');
        var echeance = document.getElementById('due_date');
        var message = document.getElementById('due_date-erreur');

        function verifierDates() {
            echeance.min = debut.value;                         // le calendrier grise les jours avant le début
            var erreur = debut.value && echeance.value && echeance.value < debut.value
                ? "L'échéance doit être le même jour ou après la date de début." : '';
            echeance.setCustomValidity(erreur);
            echeance.setAttribute('aria-invalid', erreur ? 'true' : 'false');
            message.textContent = erreur;
            return !erreur;
        }
        // "input" : vérifié pendant la saisie, donc avant la validation du navigateur à l'envoi
        debut.addEventListener('input', verifierDates);
        echeance.addEventListener('input', verifierDates);
        verifierDates();
    })();
</script>

<?php
include('footer.php');
?>
