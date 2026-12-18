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

    // ===== Tableau de bord : jauges circulaires et grands chiffres =====

    // couleur d'une jauge selon son remplissage : peu = vert, moyen = orange, beaucoup = rouge
    function couleurNiveau($pourcent){
        return $pourcent <= 33 ? 'green' : ($pourcent <= 66 ? 'orange' : 'red');
    }

    /**
     * Jauge circulaire cliquable : un anneau rempli à $pourcent, le $nombre au centre, le $libelle à côté.
     * $couleur : green, orange, red, blue, teal, grey ; $detail : texte sous le libellé (facultatif).
     * Le dessin est caché aux lecteurs d'écran (aria-hidden) : le lien contient le chiffre et le texte.
     */
    function jauge($nombre, $pourcent, $couleur, $libelle, $lien, $detail = ''){
        $pourcent = max(0, min(100, (int)$pourcent));
        $circonference = 2 * M_PI * 52;                         // rayon 52 dans un carré de 120
        $rempli = round($circonference * $pourcent / 100, 2);
        return '<a class="gauge-item" href="'.htmlspecialchars($lien).'">'
             .'<span class="gauge gauge-'.$couleur.'">'
             .'<svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">'
             .'<circle class="gauge-track" cx="60" cy="60" r="52" />'
             .($pourcent > 0 ? '<circle class="gauge-value" cx="60" cy="60" r="52" stroke-dasharray="'.$rempli.' '.round($circonference, 2).'" />' : '')
             .'</svg>'
             .'<span class="gauge-number'.(mb_strlen((string)$nombre) > 3 ? ' is-long' : '').'">'.htmlspecialchars((string)$nombre).'</span>'
             .'</span>'
             .'<span class="gauge-text"><span class="gauge-label">'.htmlspecialchars($libelle).'</span>'
             .($detail !== '' ? '<span class="gauge-detail">'.htmlspecialchars($detail).'</span>' : '')
             .'</span></a>';
    }

    // grand chiffre cliquable avec son libellé dessous ; $alerte = true : en rouge quand il n'est pas nul
    function grandChiffre($nombre, $libelle, $lien, $alerte = false){
        $classe = $alerte && $nombre > 0 ? ' is-alert' : '';
        return '<a class="big-stat'.$classe.'" href="'.htmlspecialchars($lien).'">'
             .'<span class="big-stat-number">'.(int)$nombre.'</span>'
             .'<span class="big-stat-label">'.htmlspecialchars($libelle).'</span></a>';
    }

    // en-tête d'un panneau : titre + bouton « Actualiser » (voir le script de dashboard.php)
    function enTetePanneau($id, $titre){
        return '<div class="panel-header"><h2 id="'.$id.'-titre">'.htmlspecialchars($titre).'</h2>'
             .'<button type="button" class="icon-button refresh-button" data-refresh="'.$id.'" '
             .'aria-label="Actualiser « '.htmlspecialchars($titre).' »" title="Actualiser">'
             .'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 11a8 8 0 0 0-14.3-4.9L4 8M4 4v4h4M4 13a8 8 0 0 0 14.3 4.9L20 16m0 4v-4h-4" /></svg>'
             .'</button></div>';
    }

    // date au format français, ou « — » si elle est absente (avec un texte lu par les lecteurs d'écran)
    function dateCourte($date, $format = 'd/m/Y'){
        if (empty($date)) {
            return '<span aria-hidden="true">—</span><span class="sr-only">Aucune date</span>';
        }
        return date($format, strtotime($date));
    }
?>
