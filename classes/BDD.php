<?php
/**
 * Objet BDD
 * ----------
 * Remplace les lignes "new PDO($dsn, $user, $pass, $options)" qui étaient dans chaque script.
 *   - les RÉGLAGES de connexion sont écrits à un seul endroit (les constantes ci-dessous)
 *   - la connexion est ouverte UNE seule fois par page, au premier besoin, puis réutilisée
 *   - les requêtes sont toujours PRÉPARÉES (protection contre l'injection SQL)
 *   - une erreur SQL est écrite dans le journal et l'utilisateur voit un message simple
 *
 * Toutes les méthodes sont "static" : on écrit BDD::requete(...) sans créer d'objet,
 * car il n'y a qu'une seule base pour tout le site.
 */
class BDD
{
    // ===================================================================
    //  RÉGLAGES DE CONNEXION (à changer ici seulement)
    // ===================================================================
    const HOTE         = '127.0.0.1';
    const BASE         = 'mon_app';
    const UTILISATEUR  = 'root';
    const MOT_DE_PASSE = 'root';
    const CHARSET      = 'utf8mb4';         // utf8mb4 : les accents (et emojis) sont bien enregistrés

    // la connexion PDO partagée (null tant qu'on ne s'en est pas servi)
    private static $pdo = null;

    // constructeur privé : on ne fait jamais "new BDD()", on passe par BDD::connexion()
    private function __construct() {}

    // ===================================================================
    //  CONNEXION
    // ===================================================================

    // renvoie la connexion PDO (l'ouvre la première fois)
    public static function connexion()
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host='.self::HOTE.';dbname='.self::BASE.';charset='.self::CHARSET;
            try {
                self::$pdo = new PDO($dsn, self::UTILISATEUR, self::MOT_DE_PASSE, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // erreur SQL -> exception
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // résultats en tableaux ['colonne' => valeur]
                    PDO::ATTR_EMULATE_PREPARES   => false,                    // vraies requêtes préparées par MySQL
                ]);
            } catch (PDOException $e) {
                self::erreur($e);
            }
        }
        return self::$pdo;
    }

    // ===================================================================
    //  REQUÊTES
    // ===================================================================

    /**
     * Prépare et exécute une requête, renvoie le PDOStatement.
     * $params : ['nom' => valeur] pour chaque ":nom" de la requête.
     * Un entier est envoyé comme entier (obligatoire pour LIMIT / OFFSET), null comme NULL.
     */
    public static function requete($sql, $params = [])
    {
        try {
            $req = self::connexion()->prepare($sql);
            foreach ($params as $nom => $valeur) {
                if (is_int($valeur)) {
                    $type = PDO::PARAM_INT;
                } elseif ($valeur === null) {
                    $type = PDO::PARAM_NULL;
                } else {
                    $type = PDO::PARAM_STR;
                }
                $req->bindValue(':'.$nom, $valeur, $type);
            }
            $req->execute();
            return $req;
        } catch (PDOException $e) {
            self::erreur($e);
        }
    }

    // une seule ligne (tableau) ou null si rien n'est trouvé
    public static function ligne($sql, $params = [])
    {
        $ligne = self::requete($sql, $params)->fetch();
        return $ligne === false ? null : $ligne;
    }

    // toutes les lignes (tableau de tableaux, vide si rien n'est trouvé)
    public static function lignes($sql, $params = [])
    {
        return self::requete($sql, $params)->fetchAll();
    }

    // une seule valeur, ex : SELECT COUNT(*)
    public static function valeur($sql, $params = [])
    {
        return self::requete($sql, $params)->fetchColumn();
    }

    // id de la dernière ligne ajoutée (après un INSERT)
    public static function dernierId()
    {
        return (int)self::connexion()->lastInsertId();
    }

    // ===================================================================
    //  ERREURS
    // ===================================================================

    // le détail technique va dans le journal, jamais à l'écran (il pourrait aider un pirate)
    private static function erreur($e)
    {
        error_log($e->getMessage());
        die("Erreur de connexion à la base de données.");
    }
}
?>
