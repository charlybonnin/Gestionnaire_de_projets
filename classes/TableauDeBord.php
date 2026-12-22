<?php
/**
 * Objet TableauDeBord
 * --------------------
 * Requêtes du tableau de bord (dashboard.php) pour UN utilisateur connecté :
 * ses projets (ceux dont il est membre, table project_members) et leur avancement.
 * Les chiffres sont recalculés à chaque affichage à partir de la base.
 * Comme les autres objets, les requêtes passent par BDD (requêtes préparées).
 */
class TableauDeBord
{
    private $utilisateur;           // objet User connecté

    public function __construct($utilisateur)
    {
        $this->utilisateur = $utilisateur;
    }

    /**
     * Les projets dont l'utilisateur est membre, par ordre alphabétique.
     * Chaque projet : ['id' => 3, 'nom' => ..., 'total' => 10, 'terminees' => 4, 'pourcent' => 40]
     */
    public function projets()
    {
        $sql = "SELECT projects.id, projects.name,
                       COUNT(tasks.id) AS total,
                       SUM(tasks.status = 'done') AS terminees
                FROM projects
                JOIN project_members ON project_members.project_id = projects.id AND project_members.user_id = :moi
                LEFT JOIN tasks ON tasks.project_id = projects.id
                GROUP BY projects.id, projects.name
                ORDER BY projects.name";

        $projets = [];
        foreach (BDD::lignes($sql, ['moi' => $this->utilisateur->getId()]) as $ligne) {
            $total = (int)$ligne['total'];
            $terminees = (int)$ligne['terminees'];          // SUM() vaut NULL quand le projet n'a pas de tâche -> 0
            $projets[] = [
                'id'        => (int)$ligne['id'],
                'nom'       => $ligne['name'],
                'total'     => $total,
                'terminees' => $terminees,
                'pourcent'  => $total > 0 ? (int)round($terminees * 100 / $total) : 0,
            ];
        }
        return $projets;
    }
}
?>
