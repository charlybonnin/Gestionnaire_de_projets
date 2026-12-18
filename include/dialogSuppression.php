<?php
    // ===== Boîte de confirmation avant de supprimer une tâche (remplace confirm()) =====
    // Fonctionne avec tout formulaire de suppression qui a la classe "js-delete-form" et un attribut data-titre.
    // Le formulaire garde son jeton CSRF : la boîte ne fait que demander confirmation avant de l'envoyer.
    // Sans JavaScript, le formulaire est envoyé directement (comme avant avec confirm()).
?>
<dialog id="dialog-suppression" class="confirm-dialog" aria-labelledby="dialog-suppression-titre" aria-describedby="dialog-suppression-texte">
    <form method="dialog">
        <h2 id="dialog-suppression-titre">Supprimer la tâche ?</h2>
        <p id="dialog-suppression-texte">
            La tâche « <strong id="dialog-suppression-nom"></strong> » et tous ses commentaires seront supprimés définitivement.
        </p>
        <div class="dialog-actions">
            <!-- "Annuler" en premier et focus par défaut : une validation trop rapide ne supprime rien -->
            <button type="submit" value="annuler" class="small-button secondary-button" autofocus>Annuler</button>
            <button type="submit" value="supprimer" class="danger">Supprimer</button>
        </div>
    </form>
</dialog>
<script>
    (function () {
        var dialog = document.getElementById('dialog-suppression');
        if (!dialog || typeof dialog.showModal !== 'function') {
            return;                                   // navigateur trop ancien : envoi direct du formulaire
        }
        var formulaireEnAttente = null;
        var boutonDeDepart = null;

        document.querySelectorAll('.js-delete-form').forEach(function (formulaire) {
            formulaire.addEventListener('submit', function (e) {
                if (formulaire.dataset.confirme === '1') { return; }   // déjà confirmé : on laisse partir
                e.preventDefault();
                formulaireEnAttente = formulaire;
                boutonDeDepart = formulaire.querySelector('button[type=submit]');
                // textContent (et pas innerHTML) : le titre est affiché comme du texte, jamais comme du HTML
                document.getElementById('dialog-suppression-nom').textContent = formulaire.dataset.titre || '';
                dialog.returnValue = '';
                dialog.showModal();                   // Échap ferme la boîte, le focus reste dedans
            });
        });

        // clic sur « Supprimer » ou « Annuler » dans la boîte (e.submitter = le bouton cliqué)
        dialog.querySelector('form').addEventListener('submit', function (e) {
            if (e.submitter && e.submitter.value === 'supprimer' && formulaireEnAttente) {
                formulaireEnAttente.dataset.confirme = '1';
                formulaireEnAttente.submit();         // envoie le vrai formulaire, avec son jeton CSRF
            }
        });

        // fermeture sans suppression (« Annuler » ou Échap) : on rend le focus au bouton de départ
        dialog.addEventListener('close', function () {
            if (dialog.returnValue !== 'supprimer' && boutonDeDepart) {
                boutonDeDepart.focus();
            }
        });
    })();
</script>
