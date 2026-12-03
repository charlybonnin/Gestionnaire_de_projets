# Présentation E6 – Pagination et tri des tâches (≈ 15 min)

*Environ 2 000 mots, soit à peu près 15 minutes à l'oral à un rythme posé. Les durées de chaque partie sont indiquées entre crochets.*

---

## Introduction [1 min]

Bonjour. Je vais vous présenter la solution que je propose pour faire évoluer mon application de gestion de tâches.

La demande comporte deux fonctionnalités. La première est la **pagination** de la liste des tâches : l'utilisateur choisit d'afficher 10, 20 ou 30 tâches par page. La seconde est le **tri** croissant ou décroissant de la liste, selon trois critères : l'identifiant, la date de début et le statut.

Ma présentation se déroule en cinq parties. Je commence par le contexte et l'analyse de l'existant. Je présente ensuite l'ergonomie que je prévois, puis la solution technique, avec un point sur la sécurité. Je termine par les tests que je vais réaliser, puis par les améliorations possibles si j'ai le temps.

---

## Partie 1 : Contexte et analyse de l'existant [3 min]

Mon application est un gestionnaire de tâches développé en **PHP 8** avec **PDO** et une base **MySQL**, qui tourne sous MAMP.

Aujourd'hui, elle permet de :
- s'inscrire et se connecter, avec des mots de passe hachés par `password_hash` ;
- créer, consulter, modifier et supprimer des tâches, chacune avec un statut, une priorité et une échéance ;
- commenter une tâche et répondre aux commentaires ;
- filtrer la liste par priorité, statut, personne et intervalle d'échéance. Ces filtres sont **cumulatifs**.

Il y a deux rôles. Un utilisateur normal ne voit que ses propres tâches. L'administrateur voit les tâches de tout le monde et peut filtrer par personne.

Quand j'analyse l'existant, je vois deux limites :
1. **Toutes les tâches s'affichent sur une seule page.** Pour l'administrateur, qui voit les tâches de tout le monde, la liste devient vite très longue et difficile à lire.
2. **L'ordre d'affichage est figé.** Dans la fonction `selectTasksFiltered`, l'ordre est écrit en dur : `ORDER BY tasks.id`, et `ORDER BY users.username` pour l'administrateur. L'utilisateur ne peut pas le changer.

J'ai aussi un point d'appui important. **Mes filtres passent déjà par l'URL**, avec la méthode GET. Je vais réutiliser ce principe pour le tri et la pagination. La solution reste ainsi cohérente avec ce qui existe déjà.

Avant de commencer, j'ai fait **deux choix** que je souhaite vous expliquer.

- **La date de début.** Ma table `tasks` n'a pas de colonne « date de début ». J'aurais pu prendre la date de création, `created_at`, mais une tâche créée n'est pas forcément commencée. J'ajoute donc une colonne `start_date`, de type `DATETIME`, qui peut être vide. Elle est **synchronisée avec le statut** : quand la tâche passe de « Nouveau » à « En cours », la date du jour est enregistrée automatiquement, car c'est le moment où la tâche commence vraiment. Si la tâche passe ensuite « En attente » puis revient « En cours », on garde la première date. Si elle repasse « Nouveau », la date est effacée, puisque la tâche n'est plus considérée comme commencée. L'utilisateur n'a rien à saisir : il ne peut donc pas oublier de la remplir.
- **Le tri par statut.** Le statut est stocké dans un champ de type **ENUM**. MySQL trie un ENUM dans l'ordre où les valeurs sont déclarées, pas dans l'ordre alphabétique. Le tri suit donc le cycle de vie d'une tâche : Nouveau, En cours, En attente, Terminé, puis Abandonné. C'est plus logique pour l'utilisateur qu'un tri alphabétique.

---

## Partie 2 : L'ergonomie [3 min]

On me demande une solution **simple et ergonomique**. Voici comment l'écran va se présenter.

**Pour la pagination :**
- Dans la barre de filtres, j'ajoute une liste déroulante « Afficher 10 / 20 / 30 par page ». Par défaut, on affiche 10 tâches.
- Sous le tableau, j'affiche une barre de navigation avec les boutons « Précédent » et « Suivant » et les numéros de page. La page courante est mise en évidence.
- J'affiche aussi la position dans la liste, par exemple « Tâches 11 à 20 sur 47 ». L'utilisateur sait ainsi toujours où il se trouve.

**Pour le tri :**
- Je fais le choix le plus intuitif : **les en-têtes des colonnes deviennent cliquables**. C'est ce qu'on trouve dans la plupart des logiciels, par exemple dans un explorateur de fichiers ou un tableur.
- Un premier clic sur « Statut » trie par ordre croissant, un second clic inverse l'ordre.
- Une petite flèche ▲ ou ▼ à côté du titre de la colonne indique le tri en cours et son sens.
- La colonne « N° » affiche un **numéro sans trous** : 1, 2, 3… même si des tâches ont été supprimées. Je ne modifie pas les identifiants en base, car c'est la clé primaire et les commentaires y sont rattachés. Le numéro est calculé dans la requête : c'est le nombre de tâches visibles dont l'id est inférieur ou égal à celui de la tâche. Un utilisateur voit donc ses tâches numérotées de 1 à son nombre de tâches, et chaque tâche garde son numéro quand on trie ou qu'on filtre.
- J'ajoute une colonne « N° » et une colonne « Début » au tableau. Une tâche pas encore commencée affiche un tiret, et sur la page de détail on lit « Pas encore commencée ».
- Lors d'un tri par date de début, les tâches pas encore commencées sont **toujours placées à la fin**, quel que soit le sens du tri. Sinon, MySQL les placerait en tête du tri croissant, ce qui n'aurait pas de sens pour l'utilisateur.

**Les règles de fonctionnement** que je me fixe :
- **Tout est conservé d'une page à l'autre.** Si je filtre sur le statut « En cours », que je trie par date et que je passe à la page 2, le filtre et le tri restent actifs. Comme tout est dans l'URL, le bouton « Retour » du navigateur fonctionne, et on peut même enregistrer un lien vers une vue précise.
- **On revient à la page 1 quand on change un filtre, le tri ou le nombre par page.** Sinon, on pourrait se retrouver sur une page qui n'existe plus. Par exemple, on est sur la page 5, on passe à 30 par page, et il ne reste plus que 2 pages.
- **Par défaut, le comportement actuel est conservé** : tri par identifiant croissant. Un utilisateur qui ne touche à rien ne voit pas de différence.
- **Une page hors limites est corrigée** : si quelqu'un tape `page=99` dans l'URL, on le ramène à la dernière page existante.
- **S'il n'y a aucune tâche**, on garde le message « Aucune tâche » et on n'affiche pas de barre de pagination.

---

## Partie 3 : La solution technique [5 min]

### 3.1 Les paramètres d'URL

J'ajoute quatre paramètres GET, en plus des filtres existants :

| Paramètre | Valeurs acceptées | Par défaut |
|---|---|---|
| `sort` | `id`, `debut`, `statut` | `id` |
| `order` | `asc`, `desc` | `asc` |
| `limit` | 10, 20, 30 | 10 |
| `page` | entier supérieur ou égal à 1 | 1 |

Exemple d'URL : `index.php?status=doing&sort=statut&order=desc&limit=20&page=2`

### 3.2 La sécurité : liste blanche pour le tri

C'est le point technique le plus important. Dans mon application, toutes les requêtes sont préparées avec des paramètres liés, du type `:status`, pour se protéger des injections SQL. Mais **un nom de colonne dans un `ORDER BY` ne peut pas être un paramètre lié** : un paramètre préparé ne remplace qu'une valeur, jamais un nom de colonne ou un mot-clé SQL.

Si j'écrivais directement `ORDER BY $_GET['sort']`, j'ouvrirais une **faille d'injection SQL**. J'utilise donc une **liste blanche** :

```php
$colonnesTri = [
    'id'     => 'tasks.id',
    'debut'  => 'tasks.start_date',
    'statut' => 'tasks.status',
];
$colonne = $colonnesTri[$_GET['sort'] ?? ''] ?? 'tasks.id';
$sens = ($_GET['order'] ?? '') === 'desc' ? 'DESC' : 'ASC';
```

L'utilisateur n'envoie qu'un **mot-clé** (`id`, `debut` ou `statut`). C'est moi qui choisis le vrai nom de colonne dans le tableau. Toute autre valeur est remplacée par le tri par défaut. Même chose pour le sens : soit `DESC`, soit `ASC`, rien d'autre.

J'ajoute aussi un **tri secondaire** sur `tasks.id`. Plusieurs tâches peuvent avoir le même statut ou la même date. Sans tri secondaire, leur ordre pourrait changer d'un chargement à l'autre, et une tâche pourrait apparaître sur deux pages ou sur aucune.

Pour le nombre par page, je vérifie que la valeur est bien 10, 20 ou 30 avec `in_array`. Le numéro de page est converti en entier. Dans la requête, je les lie avec `bindValue` et le type `PDO::PARAM_INT`, car `LIMIT` et `OFFSET` attendent des nombres.

### 3.3 Les requêtes SQL

Pour paginer, j'ai besoin de **deux requêtes** qui appliquent **exactement les mêmes filtres** :

1. **Une requête de comptage** : `SELECT COUNT(*)` avec les mêmes jointures et le même `WHERE`. Elle donne le nombre total de tâches et donc le nombre de pages.
2. **La requête d'affichage** : la requête actuelle, avec le tri choisi et `LIMIT :limit OFFSET :offset` à la fin.

Les calculs :
- nombre de pages = `max(1, ceil(total / limit))` ;
- la page est ramenée entre 1 et le nombre de pages ;
- offset = `(page − 1) × limit`. Par exemple, page 3 avec 20 par page donne un offset de 40, donc les tâches 41 à 60.

Pour ne pas **dupliquer le code** des filtres, je sors la construction du `WHERE` de `selectTasksFiltered` et je la place dans une fonction dédiée, par exemple `buildTaskWhere($filtres, $user_id)`. Elle renvoie le morceau de SQL et le tableau des paramètres. Elle sert aux deux requêtes. L'intérêt est double :
- le code n'est écrit qu'une fois, donc il est plus facile à maintenir ;
- **les droits sont appliqués de façon identique**. Un utilisateur normal ne compte et ne voit que ses propres tâches, et le total affiché correspond toujours à ce qu'il a le droit de voir.

### 3.4 Conserver l'état dans les liens

Pour que les filtres, le tri et la page restent actifs, je crée une petite fonction qui construit les liens à partir de l'URL actuelle :

```php
function urlListe($changements) {
    return './index.php?' . http_build_query(array_merge($_GET, $changements));
}
```

- Lien vers la page 3 : `urlListe(['page' => 3])`.
- Lien de l'en-tête « Statut » : `urlListe(['sort' => 'statut', 'order' => ..., 'page' => 1])`. Le sens est inversé si on trie déjà sur cette colonne.

`http_build_query` encode correctement les valeurs, et j'applique `htmlspecialchars` au moment de l'affichage dans le `href`, pour éviter une faille XSS.

Enfin, dans le formulaire de filtres, j'ajoute deux champs cachés, `sort` et `order`. Quand on clique sur « Filtrer », le tri choisi est conservé.

### 3.5 La date de début dans la base

Une seule modification de la base, dans le script `sql/01_ajout_start_date.sql` :

```sql
ALTER TABLE tasks ADD COLUMN start_date DATETIME NULL DEFAULT NULL AFTER due_date;
```

La synchronisation avec le statut se fait dans la fonction `updateTask`. Selon le nouveau statut, déjà vérifié dans la liste des statuts, je choisis le morceau de SQL à utiliser pour `start_date` :
- « En cours » : `IFNULL(start_date, NOW())`. La date du jour est enregistrée seulement si la tâche n'en avait pas déjà une ;
- « Nouveau » : `NULL` ;
- les autres statuts : `start_date`, c'est-à-dire qu'on garde la valeur actuelle.

J'utilise `NOW()`, l'heure de MySQL, comme pour `created_at`, pour que toutes les dates viennent de la même horloge. Tout se fait dans une seule requête `UPDATE`.

### 3.6 Les fichiers modifiés

1. **`sql/01_ajout_start_date.sql`** : l'ajout de la colonne `start_date` ;
2. **`include/tasks.php`** : `updateTask`, qui remplit la date de début ; la nouvelle fonction `buildTaskWhere` ; `countTasksFiltered` ; la liste blanche `getColonnesTri` ; et `selectTasksFiltered`, qui reçoit le tri, la limite et l'offset ;
3. **`allTasks.php`** : la lecture et la validation des paramètres, le calcul des pages, les en-têtes cliquables, la liste déroulante et la barre de pagination ;
4. **`task.php`** : l'affichage de la date de début sur la page de détail ;
5. **`style.css`** : le style de la barre de pagination et des flèches de tri.

---

## Partie 4 : Les tests [1 min 30]

Pour tester, je prépare un **jeu d'essai d'une cinquantaine de tâches**, insérées par un script SQL, avec des statuts et des dates variés et réparties sur plusieurs utilisateurs.

Les cas que je vais vérifier :
- **Pagination** : avec 47 tâches à 10 par page, j'obtiens 5 pages, et la dernière contient 7 tâches.
- **Changement du nombre par page** : en passant de 10 à 30, je reviens sur la page 1 avec 30 lignes.
- **Tri** : un clic sur « Statut » trie dans l'ordre croissant, un second clic inverse l'ordre, et la flèche change.
- **Combinaison** : un filtre, un tri et la page 2 en même temps. Le filtre est conservé et le total est juste.
- **Droits** : un utilisateur normal ne voit et ne compte que ses propres tâches.
- **Saisies malveillantes dans l'URL** : `sort=password`, `limit=1000`, `page=-3` ou du texte. Les valeurs par défaut sont appliquées, sans erreur SQL et sans fuite d'information.
- **Liste vide** : le message « Aucune tâche » s'affiche, sans barre de pagination.
- **Date de début** : une tâche « Nouveau » passée « En cours » reçoit la date du jour. Si elle passe « En attente » puis revient « En cours », elle garde sa première date. Si elle repasse « Nouveau », la date est effacée.
- **Tri par date de début** : les tâches pas encore commencées restent à la fin, en ordre croissant comme en ordre décroissant.

---

## Partie 5 : Améliorations si j'ai le temps, et conclusion [1 min 30]

Si le temps le permet, voici les améliorations que j'ajouterais, de la plus simple à la plus longue :

1. **Trier aussi par priorité et par échéance.** Grâce à la liste blanche, il suffit d'ajouter une ligne dans le tableau `$colonnesTri` et de rendre l'en-tête cliquable. Pour l'échéance, il faut penser aux tâches sans date, avec `due_date IS NULL`, et les placer en fin de liste.
2. **Mémoriser les préférences en session.** Le nombre par page et le tri choisis seraient conservés quand l'utilisateur revient sur la liste, même après être passé par le détail d'une tâche.
3. **Améliorer la barre de pagination** quand il y a beaucoup de pages : afficher seulement les pages proches de la page courante avec des « … », par exemple « 1 … 4 5 6 … 20 ».
4. **Remplir la date de début des anciennes tâches.** Les tâches déjà « En cours » ou « Terminé » avant la mise à jour n'ont pas de date de début. On pourrait leur donner une valeur approchée, par exemple leur date de dernière modification, avec une requête `UPDATE`.
5. **Charger les pages sans recharger tout l'écran**, avec du JavaScript (`fetch`). C'est plus fluide, mais plus complexe. La version actuelle reste la base fonctionnelle.

**En conclusion**, la solution que je propose est :
- **simple** : quatre paramètres dans l'URL, deux requêtes et une fonction réutilisée pour les filtres ;
- **ergonomique** : clic sur les en-têtes pour trier, choix de 10, 20 ou 30 tâches par page, et position dans la liste toujours affichée ;
- **sécurisée** : liste blanche pour le tri, entiers contrôlés pour la pagination, et droits d'accès inchangés ;
- **cohérente avec l'existant** : elle fonctionne avec les filtres déjà en place, et la base ne reçoit qu'une colonne de plus, `start_date`, remplie automatiquement selon le statut.

Je vous remercie de votre attention. Je suis prêt à répondre à vos questions.
