<?php
    // ===== Petits morceaux d'affichage communs (liste, tableau de bord, détail d'une tâche) =====

    // badge coloré d'un statut : la couleur aide, mais le TEXTE est toujours écrit (accessibilité)
    function badgeStatut($statut){
        $texte = Tache::STATUTS[$statut] ?? $statut;
        return '<span class="badge badge-status-'.htmlspecialchars($statut).'">'.htmlspecialchars($texte).'</span>';
    }

    // badge coloré d'une priorité (1 Basse, 2 Normale, 3 Haute)
    function badgePriorite($priorite){
        $texte = Tache::PRIORITES[(int)$priorite] ?? $priorite;
        return '<span class="badge badge-prio-'.(int)$priorite.'">'.htmlspecialchars($texte).'</span>';
    }

    // date au format français, ou « — » si elle est absente (avec un texte lu par les lecteurs d'écran)
    function dateCourte($date, $format = 'd/m/Y'){
        if (empty($date)) {
            return '<span aria-hidden="true">—</span><span class="sr-only">Aucune date</span>';
        }
        return date($format, strtotime($date));
    }
?>
