<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // lit un champ texte du formulaire ('' s'il est absent ou si ce n'est pas un texte)
    function champ($nom){
        return isset($_POST[$nom]) && is_string($_POST[$nom]) ? $_POST[$nom] : '';
    }

    // on crée l'objet Tache à partir du formulaire, puis il vérifie lui-même ses données
    $tache = new Tache($utilisateur->getId(), champ('title'), champ('description'));
    $tache->setProjet(Projet::trouver(champ('project_id')));   // [Projet] projet inexistant -> aucun
    $tache->setPriority(champ('priority') !== '' ? champ('priority') : 2);   // inconnue -> Normale
    $tache->changerStatut(champ('status'));                     // inconnu -> Nouveau ; "En cours" -> début = aujourd'hui
    $tache->setStartDate(champ('start_date'));                  // une date choisie remplace la date automatique
    $tache->setDueDate(champ('due_date'));

    $erreurs = [];
    if (champ('start_date') !== '' && Tache::dateValide(champ('start_date')) === null) {
        $erreurs[] = "La date de début n'est pas valide";
    }
    if (champ('due_date') !== '' && Tache::dateValide(champ('due_date')) === null) {
        $erreurs[] = "La date d'échéance n'est pas valide";
    }
    // titre obligatoire (150 caractères max) et échéance >= début (vérifié aussi en JavaScript, mais le HTML peut être contourné)
    $erreurs = array_merge($tache->valider(), $tache->validerDates(), $erreurs);

    if (count($erreurs) > 0) {
        // on revient sur le formulaire avec les erreurs et ce qui avait été tapé (gardés dans la session, affichés une fois)
        $_SESSION['form_tache'] = [
            'erreurs' => $erreurs,
            'valeurs' => [
                'project_id'  => champ('project_id'),
                'title'       => champ('title'),
                'description' => champ('description'),
                'priority'    => champ('priority'),
                'status'      => champ('status'),
                'start_date'  => champ('start_date'),
                'due_date'    => champ('due_date'),
            ],
        ];
        header("Location: ./addTask.php"); exit();
    }

    $tache->ajouter();
    // on affiche la tâche créée
    header("Location: ./task.php?id=".$tache->getId()."&cree=1"); exit();
?>
