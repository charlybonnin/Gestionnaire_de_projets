<?php
    // ===== [Membres] panneau « Membres du projet », à droite du tableau des tâches =====
    // inclus par allTasks.php seulement quand un projet est choisi
    // variables reçues : $projetChoisi (objet Projet) et $utilisateur (objet User connecté)

    $membres = Membre::parProjet($projetChoisi->getId());                  // seulement les membres de CE projet
    $peutGerer = Membre::peutGerer($utilisateur, $projetChoisi->getId());  // admin ou chef de ce projet
    $disponibles = $peutGerer ? Membre::utilisateursDisponibles($projetChoisi->getId()) : [];
    $rolesProposes = $peutGerer ? Membre::rolesDuProjet($projetChoisi->getId()) : [];

    // message laissé par sendMember / updateMember / deleteMember (affiché une seule fois)
    $messageMembres = $_SESSION['membres_message'] ?? null;
    unset($_SESSION['membres_message']);

    // pour revenir sur la même page de la liste après une action (filtres, tri, page)
    $retourListe = $_GET;
    unset($retourListe['projet']);
    $retourListe = http_build_query($retourListe);
?>
<aside class="members-panel" id="membres" aria-labelledby="membres-titre">
    <div class="members-header">
        <h2 id="membres-titre">Membres du projet <span class="members-count"><?= count($membres) ?></span></h2>
        <?php if ($peutGerer) { ?>
            <button type="button" class="icon-button add-button" data-toggle="membre-ajout"
                    aria-expanded="false" aria-controls="membre-ajout" title="Ajouter un membre" aria-label="Ajouter un membre">+</button>
        <?php } ?>
    </div>

    <?php if ($messageMembres) { ?>
        <p class="members-message <?= $messageMembres['type'] === 'ok' ? 'is-ok' : 'is-error' ?>" role="status"><?= htmlspecialchars($messageMembres['texte']) ?></p>
    <?php } ?>

    <?php if ($peutGerer) { ?>
        <!-- liste des rôles proposés (on peut aussi écrire un autre rôle) -->
        <datalist id="roles-projet">
            <?php foreach ($rolesProposes as $role) { ?>
                <option value="<?= htmlspecialchars($role) ?>"></option>
            <?php } ?>
        </datalist>

        <!-- formulaire d'ajout, caché jusqu'au clic sur « + » -->
        <form action="sendMember.php" method="post" class="member-form" id="membre-ajout" hidden>
            <?= csrfField() ?>
            <input type="hidden" name="project_id" value="<?= $projetChoisi->getId() ?>" />
            <input type="hidden" name="retour" value="<?= htmlspecialchars($retourListe) ?>" />
            <p class="member-form-title">Ajouter un membre</p>
            <?php if (count($disponibles) == 0) { ?>
                <p class="members-empty">Tous les utilisateurs font déjà partie du projet.</p>
            <?php } else { ?>
                <label for="m-user">Utilisateur</label>
                <select name="user_id" id="m-user" required>
                    <option value="">Choisir…</option>
                    <?php foreach ($disponibles as $personne) { ?>
                        <option value="<?= $personne->getId() ?>"><?= htmlspecialchars($personne->getUsername()) ?></option>
                    <?php } ?>
                </select>
                <label for="m-role">Rôle dans le projet</label>
                <input type="text" name="role" id="m-role" list="roles-projet" maxlength="<?= Membre::ROLE_MAX ?>" placeholder="ex : Développeur" required />
                <div class="member-form-actions">
                    <button type="submit" class="small-button">Ajouter</button>
                    <button type="button" class="link-button" data-toggle="membre-ajout">Annuler</button>
                </div>
            <?php } ?>
        </form>
    <?php } ?>

    <?php if (count($membres) == 0) { ?>
        <p class="members-empty">Aucun membre dans ce projet pour le moment.</p>
    <?php } else { ?>
        <!-- seule cette liste défile quand il y a beaucoup de membres -->
        <ul class="member-list">
            <?php foreach ($membres as $membre) { ?>
                <li class="member" id="membre-<?= $membre->getId() ?>">
                    <!-- pas de photo de profil dans l'application : pastille avec les initiales -->
                    <span class="avatar avatar-<?= $membre->getUserId() % 6 ?>" aria-hidden="true"><?= htmlspecialchars($membre->getInitiales()) ?></span>
                    <span class="member-info">
                        <span class="member-name"><?= htmlspecialchars($membre->getUsername()) ?></span>
                        <span class="member-role<?= $membre->estChef() ? ' is-chef' : '' ?>"><?= htmlspecialchars($membre->getRole()) ?></span>
                    </span>

                    <?php if ($peutGerer) { ?>
                        <span class="member-actions">
                            <button type="button" class="icon-button" data-toggle="membre-modif-<?= $membre->getId() ?>"
                                    aria-expanded="false" aria-controls="membre-modif-<?= $membre->getId() ?>"
                                    title="Modifier le rôle" aria-label="Modifier le rôle de <?= htmlspecialchars($membre->getUsername()) ?>">✎</button>
                            <!-- formulaire POST + jeton (protection CSRF), avec confirmation avant de retirer -->
                            <form action="deleteMember.php" method="post" class="inline-form"
                                  onsubmit="return confirm(<?= htmlspecialchars(json_encode('Retirer '.$membre->getUsername().' du projet ?')) ?>)">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= $membre->getId() ?>" />
                                <input type="hidden" name="retour" value="<?= htmlspecialchars($retourListe) ?>" />
                                <button type="submit" class="icon-button danger" title="Retirer du projet" aria-label="Retirer <?= htmlspecialchars($membre->getUsername()) ?> du projet">✕</button>
                            </form>
                        </span>

                        <!-- modification du rôle, cachée jusqu'au clic sur le crayon -->
                        <form action="updateMember.php" method="post" class="member-form member-edit" id="membre-modif-<?= $membre->getId() ?>" hidden>
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= $membre->getId() ?>" />
                            <input type="hidden" name="retour" value="<?= htmlspecialchars($retourListe) ?>" />
                            <label for="m-role-<?= $membre->getId() ?>">Rôle de <?= htmlspecialchars($membre->getUsername()) ?></label>
                            <input type="text" name="role" id="m-role-<?= $membre->getId() ?>" list="roles-projet" maxlength="<?= Membre::ROLE_MAX ?>"
                                   value="<?= htmlspecialchars($membre->getRole()) ?>" required />
                            <div class="member-form-actions">
                                <button type="submit" class="small-button">Enregistrer</button>
                                <button type="button" class="link-button" data-toggle="membre-modif-<?= $membre->getId() ?>">Annuler</button>
                            </div>
                        </form>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</aside>

<?php if ($peutGerer) { ?>
    <!-- sans JavaScript, les formulaires restent affichés -->
    <noscript><style>.member-form[hidden] { display: flex; } .members-panel [data-toggle] { display: none; }</style></noscript>
    <script>
        // ouvre / ferme le formulaire indiqué par data-toggle (bouton « + », crayon, « Annuler »)
        document.querySelectorAll('.members-panel [data-toggle]').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                var id = bouton.getAttribute('data-toggle');
                var formulaire = document.getElementById(id);
                var ouvrir = formulaire.hidden;
                formulaire.hidden = !ouvrir;
                document.querySelectorAll('.members-panel [aria-controls="' + id + '"]').forEach(function (b) {
                    b.setAttribute('aria-expanded', ouvrir ? 'true' : 'false');
                });
                if (ouvrir) {
                    var champ = formulaire.querySelector('select, input[type=text]');
                    if (champ) { champ.focus(); }
                }
            });
        });
    </script>
<?php } ?>
<!-- ===== fin [Membres] ===== -->
