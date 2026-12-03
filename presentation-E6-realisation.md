# Présentation E6 – Ce que j'ai réalisé (≈ 15 min)

*Environ 2 000 mots, soit à peu près 15 minutes à l'oral à un rythme posé. Les durées sont indiquées entre crochets. Les passages entre crochets en italique, comme *[montrer …]*, sont des indications pour toi : ils ne se lisent pas à voix haute.*

---

## Introduction [1 min]

Bonjour. Lors de ma première présentation, je vous ai expliqué comment je comptais ajouter deux fonctionnalités à mon gestionnaire de tâches. La première est la **pagination** de la liste, avec le choix de 10, 20 ou 30 tâches par page. La seconde est le **tri croissant ou décroissant** sur le numéro, la date de début et le statut.

Aujourd'hui, je vais vous montrer ce que j'ai réellement réalisé et vous expliquer pourquoi je l'ai fait de cette façon.

Je vais d'abord vous dire ce qui a changé par rapport à ce que j'avais prévu. Ensuite, je vous ferai une démonstration de l'application. Puis je vous présenterai le code, fichier par fichier. Je terminerai par les tests que j'ai réalisés et par un bilan.

---

## Partie 1 : Ce qui a changé par rapport à ma première présentation [2 min]

Je tiens à le dire clairement : **je n'ai pas changé la solution que je vous avais présentée**, sauf sur un seul point, **la date de début**.

Tout le reste a été réalisé comme prévu :
- les paramètres dans l'URL : `sort`, `order`, `limit` et `page` ;
- la liste blanche pour sécuriser le tri ;
- les deux requêtes, une pour compter et une pour afficher, qui partagent les mêmes filtres ;
- les en-têtes de colonnes cliquables avec une flèche ;
- le choix de 10, 20 ou 30 tâches par page ;
- la barre de pagination.

**Pourquoi la date de début a changé.** Dans ma première présentation, je pensais utiliser la colonne `created_at`, c'est-à-dire la date de création de la tâche. En y réfléchissant, ce n'était pas juste. **Une tâche créée n'est pas forcément commencée.** On peut créer une tâche aujourd'hui et ne la commencer que dans deux semaines. Trier par date de création n'aurait donc pas répondu à la demande, qui parle bien de date de **début**.

J'ai donc ajouté une vraie colonne `start_date` dans la table des tâches. Elle est **synchronisée avec le statut**. Quand une tâche passe de « Nouveau » à « En cours », la date est enregistrée automatiquement, parce que c'est vraiment le moment où la tâche commence.

J'ai aussi ajouté un petit compléments qui ne changent rien au principe de la solution :
- un **jeu d'essai** de 25 tâches pour pouvoir tester et vous faire la démonstration.

---

## Partie 2 : Démonstration [3 min]

*[ouvrir l'application, connecté avec le compte gestionProjet]*

Je suis connecté avec l'utilisateur **gestionProjet**, qui a 11 tâches.

**La pagination.** Par défaut, j'affiche 10 tâches par page. Au-dessus du tableau, on lit « Tâches 1 à 10 sur 11 ». En bas, il y a la barre de pagination. Le bouton « Précédent » est grisé, puisque je suis sur la première page. Je clique sur « 2 » ou sur « Suivant » : j'arrive sur la tâche 11, et c'est maintenant « Suivant » qui est grisé.

*[changer la liste « Afficher » à 20 par page]*

Dans la liste « Afficher », je choisis 20 par page. La liste se recharge tout de suite, sans que j'aie besoin de cliquer sur « Filtrer ». Les 11 tâches tiennent sur une seule page, donc la barre de pagination disparaît.

**Le tri.** Les trois en-têtes qu'on peut trier ont une petite double flèche : N°, Statut et Début.

*[cliquer sur « Statut »]*

Je clique sur « Statut » : les tâches sont triées dans l'ordre du cycle de vie, Nouveau, En cours, En attente, Terminé, Abandonné, et une flèche ▲ apparaît. Je clique une deuxième fois : l'ordre s'inverse et la flèche devient ▼.

*[cliquer sur « Début »]*

Je clique sur « Début » : les tâches sont triées par date de début. Les tâches « Nouveau », qui n'ont pas encore commencé, restent **toujours à la fin**, dans un sens comme dans l'autre.

**Tout se combine.** *[choisir le filtre Statut « En cours », puis trier par Début]* Je filtre sur « En cours », puis je trie par date de début. Le filtre est conservé quand je trie, et le tri est conservé quand je change de page. Tout est dans l'URL : le bouton « Retour » du navigateur fonctionne.

**La date de début automatique.** *[ouvrir une tâche « Nouveau », cliquer sur Modifier, passer en « En cours », enregistrer]* J'ouvre une tâche « Nouveau ». Sur la gauche, on lit « Pas encore commencée ». Je la passe « En cours » et j'enregistre : la date et l'heure du jour apparaissent dans « Commencée le ».

**L'administrateur.** *[si possible, se connecter en logan_admin]* L'administrateur voit les 25 tâches, sur 3 pages à 10 par page, avec une colonne « Personne » en plus.

---

## Partie 3 : Le code [6 min]

Tout le code que j'ai ajouté ou modifié est repéré par le commentaire **`[E6]`**, ce qui permet de le retrouver avec une simple recherche. Je vais suivre l'ordre logique : la base de données, puis les fonctions d'accès aux données, puis l'écran.

### 3.1 La base de données

*[montrer sql/01_ajout_start_date.sql]*

Une seule modification de structure :

```sql
ALTER TABLE tasks ADD COLUMN start_date DATETIME NULL DEFAULT NULL;
```

J'ai choisi `DATETIME` pour garder aussi l'heure, comme pour `created_at`. La colonne peut être vide (`NULL`), parce qu'une tâche « Nouveau » n'a pas encore commencé.

### 3.2 La date de début synchronisée avec le statut

*[montrer include/tasks.php, ligne 39, fonction updateTask]*

La date de début est gérée dans la fonction `updateTask`, qui enregistre les modifications d'une tâche. Selon le nouveau statut, je choisis ce qu'on écrit dans `start_date` :
- **« En cours »** : `IFNULL(start_date, NOW())`. Si la tâche n'a pas de date, on met la date du jour. Si elle en a déjà une, on la garde. Une tâche qui passe « En attente » puis revient « En cours » garde donc sa vraie date de début.
- **« Nouveau »** : `NULL`. Si on revient en arrière, la tâche n'est plus considérée comme commencée.
- **Les autres statuts** : on garde la valeur actuelle.

**Pourquoi j'ai fait comme ça :**
- c'est **automatique** : l'utilisateur n'a rien à saisir, donc il ne peut pas oublier ;
- j'utilise `NOW()`, l'heure de MySQL, comme pour `created_at`, pour que toutes les dates viennent de la même horloge ;
- tout se fait dans **une seule requête `UPDATE`**, sans relire la tâche avant ;
- c'est **sécurisé** : le statut est déjà vérifié par rapport à la liste des statuts autorisés, et les trois morceaux de SQL sont écrits en dur dans le code. Aucune valeur saisie par l'utilisateur n'arrive dans le SQL.

### 3.3 Les filtres dans une fonction commune

*[montrer include/tasks.php, ligne 94, buildTaskWhere]*

Avant, la construction du `WHERE` avec les filtres se trouvait à l'intérieur de la fonction qui affiche les tâches. Je l'ai sortie dans une fonction `buildTaskWhere`. Elle renvoie le morceau de SQL et les paramètres.

**Pourquoi :** pour la pagination, j'ai besoin de **deux requêtes**, une pour compter et une pour afficher, et elles doivent appliquer **exactement les mêmes filtres et les mêmes droits**. Avec une seule fonction, il n'y a pas de copier-coller et pas de risque d'oubli. Un utilisateur normal ne compte et ne voit que ses propres tâches.

### 3.4 Le comptage

*[montrer ligne 135, countTasksFiltered]*

`countTasksFiltered` fait un `SELECT COUNT(*)` avec ce `WHERE`. Le résultat sert à calculer le nombre de pages.

### 3.5 La liste blanche du tri

*[montrer ligne 146, getColonnesTri]*

C'est le point de sécurité le plus important. Dans une requête préparée, un paramètre comme `:status` ne peut remplacer qu'une **valeur**, jamais un **nom de colonne**. Je ne peux donc pas protéger le `ORDER BY` avec un paramètre. Si j'écrivais directement la valeur de l'URL dans le SQL, j'ouvrirais une **injection SQL**.

J'utilise donc une liste blanche. L'URL contient seulement un mot-clé, `id`, `debut` ou `statut`, et c'est le code qui choisit la vraie colonne dans le tableau. Toute autre valeur donne le tri par défaut.

### 3.6 La requête d'affichage

*[montrer ligne 160, selectTasksFiltered]*

La fonction `selectTasksFiltered` reçoit maintenant le tri, le sens, le nombre par page et l'offset. Quatre points à noter :

1. **Le sens** ne peut être que `ASC` ou `DESC`. Toute autre valeur est remplacée.
2. **Les tâches sans date de début à la fin** *(ligne 191)* : `ORDER BY start_date IS NULL, start_date`. L'expression `start_date IS NULL` vaut 0 pour les tâches commencées et 1 pour les autres, donc ces dernières passent après. Sans ça, MySQL les mettrait en tête du tri croissant, ce qui n'a pas de sens pour l'utilisateur.
3. **Un tri secondaire sur l'id**. Quand deux tâches ont le même statut, leur ordre reste stable d'une page à l'autre. Sinon, une tâche pourrait apparaître sur deux pages, ou sur aucune.
4. **`LIMIT` et `OFFSET`** *(ligne 197)* sont liés avec `PDO::PARAM_INT`, car ce sont des nombres entiers.

**Le numéro sans trous** *(ligne 173)*. Dans la colonne N°, je n'affiche pas l'id. Quand des tâches sont supprimées, les id ont des trous : 1, 2, 3, 5, 6. Je ne renumérote pas les id en base, parce que c'est la clé primaire et que les commentaires y sont rattachés. À la place, je calcule un numéro avec une sous-requête : le nombre de tâches visibles dont l'id est inférieur ou égal à celui de la tâche. On obtient 1, 2, 3, 4, 5. Un utilisateur voit ses tâches numérotées de 1 à son nombre de tâches, et chaque tâche garde son numéro quand on trie ou qu'on filtre. Les liens, eux, utilisent toujours le vrai id.

### 3.7 L'écran : allTasks.php

*[montrer allTasks.php]*

- **Ligne 7, `paramGet`** : je lis les paramètres de l'URL avec cette petite fonction, qui n'accepte que du texte. Si quelqu'un envoie `?sort[]=x`, PHP reçoit un tableau, et certaines fonctions plantent. Avec `paramGet`, on obtient simplement la valeur par défaut.
- **Lignes 26 et 32** : la lecture et la validation du tri et de la pagination. Le nombre par page doit être 10, 20 ou 30, et la page un nombre entier.
- **Ligne 42** : le calcul. Nombre de pages = total divisé par le nombre par page, arrondi au-dessus. La page est ramenée entre 1 et le nombre de pages, donc `page=99` renvoie à la dernière. Offset = (page − 1) × nombre par page.
- **Ligne 59, `urlListe` et `lienTri`** : les liens sont construits à partir de l'URL actuelle avec `http_build_query`, en modifiant seulement ce qui change. C'est ce qui conserve les filtres, le tri et la page d'un clic à l'autre. Les liens sont passés dans `htmlspecialchars`, pour éviter une faille XSS.
- **Ligne 86** : deux champs cachés gardent le tri quand on clique sur « Filtrer ». La page, elle, revient à 1, ce qui évite d'arriver sur une page qui n'existe plus.
- **Ligne 132** : la liste « 10 / 20 / 30 par page », envoyée automatiquement au changement grâce à `onchange`.
- **Ligne 207** : la barre de pagination, affichée seulement s'il y a plus d'une page.

Le style des en-têtes et de la pagination est dans `style.css`, à partir de la ligne 152.

---

## Partie 4 : Les tests [2 min]

**Le jeu d'essai.** Pour tester, j'ai écrit le script `sql/02_jeu_essai.sql`, qui ajoute des tâches pour arriver à **25 tâches**, dont **11 pour gestionProjet**. Les statuts, les priorités et les dates sont variés. Les tâches qui existaient avant l'ajout de la colonne n'avaient pas de date de début. Le script `sql/03_dates_debut_existantes.sql` leur donne une date approchée, quelques jours après leur création. Les tâches « Nouveau » restent sans date.

**Ce que j'ai vérifié :**
- **Pagination** : 25 tâches à 10 par page donnent 3 pages, et la dernière contient les tâches 21 à 25. À 30 par page, tout tient sur une page et la barre disparaît.
- **Page hors limites** : `page=99` renvoie à la dernière page, et `page=-3` à la première.
- **Tri par statut** : dans l'ordre Nouveau → Abandonné, puis l'inverse.
- **Tri par date de début** : dans les deux sens, avec les tâches non commencées toujours à la fin.
- **Numéros** : l'administrateur voit 1 à 25 sans trous, gestionProjet voit 1 à 11.
- **Date de début** : une tâche passée « En cours » reçoit la date du jour. Elle la garde si elle passe « En attente » puis revient « En cours », et la perd si elle repasse « Nouveau ».
- **Sécurité** : j'ai essayé des URL malveillantes, comme `sort=password`, `sort=id;DROP TABLE…`, `limit=1000` et des paramètres envoyés en tableau. Aucune erreur, et le résultat par défaut s'affiche.
- **Droits** : un utilisateur normal ne voit et ne compte que ses propres tâches.

---

## Partie 5 : Bilan [1 min]

Pour conclure, j'ai réalisé la solution que je vous avais présentée, avec une seule modification : la date de début. Je l'ai changée parce que la date de création ne correspondait pas vraiment au début d'une tâche.

La solution est :
- **simple** : quatre paramètres dans l'URL, deux requêtes et une colonne en plus dans la base ;
- **ergonomique** : clic sur les en-têtes pour trier, choix du nombre de tâches par page, position dans la liste toujours affichée, et date de début remplie toute seule ;
- **sécurisée** : liste blanche pour le tri, entiers contrôlés pour la pagination, et droits d'accès inchangés.

Si j'avais plus de temps, voici ce que j'ajouterais :
- le tri par priorité et par échéance, qui ne demande qu'une ligne de plus dans la liste blanche ;
- la mémorisation des préférences en session ;
- une barre de pagination avec des « … » quand il y a beaucoup de pages.

Je vous remercie de votre attention. Je suis prêt à répondre à vos questions.
