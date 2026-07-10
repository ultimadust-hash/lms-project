# Documentation technique — LMS (Learning Management System)

Ce document explique **comment fonctionne chaque partie du code** : le rôle de chaque fichier, et pour les fichiers PHP contenant des fonctions réutilisables, le rôle de **chaque fonction**.

---

## 1. Vue d'ensemble de l'architecture

Le projet suit une architecture simple, sans framework, organisée par rôle et par responsabilité :

```
lms/
├── config/        → configuration globale + connexion base de données
├── includes/      → fonctions communes (auth, helpers), header/footer HTML
├── auth/          → pages publiques : connexion, inscription, candidature
├── admin/         → pages reservees au role "admin"
├── enseignant/    → pages reservees au role "enseignant"
├── etudiant/      → pages reservees au role "etudiant"
├── ajax/          → endpoints appeles en JavaScript (fetch), retournent du JSON
├── assets/        → CSS, JS, fichiers uploades (pdf, videos, cv, certificats)
├── database/      → scripts SQL
└── index.php      → redirige vers la bonne page selon l'etat de connexion
```

### Principe general de fonctionnement d'une page protegee

Chaque page dans `admin/`, `enseignant/` ou `etudiant/` suit toujours le meme schema :

```php
require_once __DIR__ . '/../includes/auth.php';   // (1) demarre la session, charge les fonctions d'auth
require_role(['admin']);                           // (2) bloque l'acces si le role ne correspond pas

// ... (3) logique PHP : recuperer/enregistrer des donnees en base ...

require_once __DIR__ . '/../includes/header.php'; // (4) affiche le HTML commun (navbar, etc.)

// ... (5) HTML specifique a la page ...

require_once __DIR__ . '/../includes/footer.php'; // (6) ferme le HTML commun
```

Cette structure garantit qu'**aucune page protegee ne peut etre affichee sans avoir verifie le role de l'utilisateur** (etape 2), puisque cette verification a lieu avant tout affichage HTML.

---

## 2. Base de donnees (`database/lms_database.sql`)

### Tables principales et leurs relations

| Table | Role | Cle(s) etrangere(s) |
|---|---|---|
| `users` | Les 3 types d'utilisateurs (etudiant/enseignant/admin), distingues par la colonne `role` | — |
| `candidatures_enseignants` | Fiche de candidature d'un enseignant (domaine, motivation, CV) | `user_id` → `users.id` |
| `modules` | Regroupements de cours, crees par l'admin | `admin_id` → `users.id` |
| `cours` | Cours crees par un enseignant, rattaches a un module | `module_id` → `modules.id`, `enseignant_id` → `users.id` |
| `lecons` | Contenu pedagogique (PDF ou video) d'un cours | `cours_id` → `cours.id` |
| `evaluations` | Le quiz de fin de lecon (1 evaluation max par lecon) | `lecon_id` → `lecons.id` (UNIQUE) |
| `questions` | Les questions d'une evaluation | `evaluation_id` → `evaluations.id` |
| `reponses` | Les choix de reponse possibles pour une question | `question_id` → `questions.id` |
| `inscriptions` | Lien etudiant ↔ module (l'etudiant s'inscrit a un module entier) | `etudiant_id` → `users.id`, `module_id` → `modules.id` |
| `suivi_lecons` | Statut de lecture d'une lecon par un etudiant (non_commence / en_cours / termine) | `etudiant_id` → `users.id`, `lecon_id` → `lecons.id` |
| `resultats` | Historique des tentatives d'evaluation (une ligne par tentative) | `etudiant_id`, `evaluation_id` |
| `resultats_details` | Le detail des reponses choisies pour une tentative donnee | `resultat_id`, `question_id`, `reponse_id` |
| `certificats` | Certificat obtenu quand un module est valide a 100% | `etudiant_id` → `users.id`, `module_id` → `modules.id` |

### Pourquoi une seule table `users` pour les 3 roles ?

Plutot que 3 tables separees (`admins`, `enseignants`, `etudiants`), une seule table `users` avec une colonne `role` (ENUM) simplifie l'authentification : la page de connexion n'a besoin d'interroger qu'**une seule table** pour savoir qui se connecte et avec quel role, sans avoir a deviner dans quelle table chercher.

### Les 2 vues SQL : le coeur du calcul de progression

Ce sont les pieces les plus importantes du schema, car **elles evitent de stocker une valeur de progression qui se desynchroniserait des vraies donnees**. A chaque appel, elles recalculent la progression a partir des tables `lecons`, `suivi_lecons`, `evaluations` et `resultats`.

**`vue_progression_cours`** — calcule, pour un etudiant et un cours donnes :
```
pourcentage = (nombre de lecons validees / nombre total de lecons du cours) * 100
```
Une lecon est consideree "validee" si :
- elle n'a **pas** d'evaluation → il suffit que `suivi_lecons.statut = 'termine'`
- elle **a** une evaluation → il faut qu'il existe un `resultats.reussi = 1` pour cette evaluation et cet etudiant

**`vue_progression_module`** — fait la moyenne des `pourcentage_progression` de `vue_progression_cours` pour tous les cours d'un module. C'est cette vue qui determine si un certificat doit etre delivre (quand la moyenne atteint 100%).

Ces deux vues sont interrogees depuis PHP via les fonctions `get_progression_cours()` et `get_progression_module()` (voir section `includes/functions.php`).

### Table `candidatures_enseignants` (ajoutee apres coup)

Cree via `database/migration_candidatures.sql` pour les bases existantes. Stocke le `domaine_expertise`, la `motivation` (texte libre) et le `cv_fichier` (nom du PDF uploade, optionnel) d'un candidat enseignant. Separee de `users` car ce sont des informations **specifiques a la candidature**, pas au compte lui-meme (un etudiant n'a pas ces champs).

---

## 3. `config/config.php` — Constantes globales

Ce fichier ne contient aucune logique, uniquement des `define()`. Il centralise tout ce qui pourrait changer selon l'environnement (developpement local vs serveur en ligne), pour eviter d'avoir a chercher ces valeurs dans tout le code :

| Constante | Role |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Identifiants de connexion MySQL |
| `BASE_URL` | URL racine du projet, utilisee pour construire tous les liens (`<a href="<?= BASE_URL ?>/...">`) |
| `UPLOAD_PDF_DIR` / `UPLOAD_VIDEO_DIR` / `UPLOAD_CV_DIR` / `UPLOAD_CERTIF_DIR` | Chemins **serveur** (filesystem) ou sont physiquement stockes les fichiers uploades |
| `UPLOAD_PDF_URL` / `UPLOAD_VIDEO_URL` / `UPLOAD_CV_URL` / `UPLOAD_CERTIF_URL` | URLs **publiques** correspondantes, utilisees dans le HTML (`<a href="...">`, `<video src="...">`) |
| `MAX_PDF_SIZE`, `MAX_VIDEO_SIZE` | Tailles maximales autorisees a l'upload (en octets) |
| `ALLOWED_PDF_TYPES`, `ALLOWED_VIDEO_TYPES` | Types MIME reellement acceptes (verifies via `finfo`, pas juste l'extension du fichier) |

Ce fichier configure aussi `error_reporting` (affiche les erreurs PHP seulement si `APP_ENV = 'development'`) et le fuseau horaire.

---

## 4. `config/database.php` — Connexion à MySQL

Contient une seule classe : `Database`.

**`Database::getConnection()`**
Retourne un objet **PDO** (l'interface PHP standard pour parler a une base de donnees) connecte a MySQL. Utilise le pattern *singleton* : la premiere fois qu'on l'appelle, elle cree la connexion et la garde en memoire dans `self::$instance` ; tous les appels suivants (dans la meme requete HTTP) reutilisent cette meme connexion au lieu d'en ouvrir une nouvelle a chaque fois.

Options importantes activees :
- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` — toute erreur SQL declenche une exception PHP (plutot que de continuer silencieusement avec un resultat vide)
- `PDO::ATTR_EMULATE_PREPARES => false` — utilise les **vraies requetes preparees** de MySQL plutot que leur simulation par PHP, ce qui renforce la protection contre les injections SQL

C'est cette fonction qui est appelee au debut de (presque) toutes les pages : `$pdo = Database::getConnection();`

---

## 5. `includes/functions.php` — Boîte à outils commune

### Fonctions d'affichage et de navigation

**`redirect(string $path)`**
Envoie un en-tete HTTP `Location:` vers `BASE_URL . '/' . $path` puis arrete immediatement le script (`exit`). Utilisee partout pour rediriger apres un traitement (ex : apres une connexion reussie, `redirect('admin/index.php')`).

**`e(string $value)`**
Raccourci pour `htmlspecialchars()`. Toute donnee affichee dans le HTML qui provient de l'utilisateur ou de la base **doit** passer par cette fonction (`<?= e($nom) ?>`), pour empecher qu'un texte contenant `<script>` ne soit interprete comme du code par le navigateur (protection XSS).

**`set_flash(string $type, string $message)` / `get_flash()`**
Systeme de "message a usage unique" : `set_flash()` enregistre un message en session (ex : "Compte cree avec succes") juste avant une redirection ; `get_flash()` le recupere **et le supprime** de la session au chargement de la page suivante, pour qu'il ne s'affiche qu'une seule fois. C'est la fonction qui permet d'afficher les bandeaux verts/rouges en haut des pages apres une action.

### Securite

**`csrf_token()`**
Genere (si besoin) et retourne un jeton aleatoire stocke en session. Ce jeton est insere dans un champ cache de chaque formulaire (`<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">`).

**`csrf_verify(?string $token)`**
Compare le jeton recu (du formulaire ou de la requete Ajax) avec celui stocke en session, via `hash_equals()` (comparaison resistante aux attaques par mesure de temps). Si les jetons ne correspondent pas, le formulaire est refuse.

*Pourquoi c'est necessaire :* sans cela, un site malveillant pourrait forcer le navigateur d'un utilisateur deja connecte a soumettre un formulaire a son insu (attaque CSRF — Cross-Site Request Forgery). Le jeton, connu seulement du vrai formulaire affiche par le LMS, empeche ca.

**`get_json_input()`**
Les endpoints Ajax (`ajax/*.php`) recoivent leurs donnees en JSON dans le corps de la requete (via `fetch()`), pas en `$_POST` classique. Cette fonction lit le corps brut de la requete (`php://input`) et le decode en tableau PHP.

**`json_response(array $data, int $statusCode = 200)`**
Fixe le code HTTP, l'en-tete `Content-Type: application/json`, encode `$data` en JSON, l'affiche, puis arrete le script. C'est la fonction de sortie standard de **tous** les fichiers `ajax/*.php`.

### Gestion des fichiers uploades

**`handle_upload(array $file, string $type)`**
Fonction centrale pour tout upload de fichier (lecon PDF, video, ou CV de candidature). Etapes :
1. Verifie que l'upload n'a pas echoue (`$file['error'] === UPLOAD_ERR_OK`)
2. Determine le **vrai type MIME** du fichier avec `finfo_file()` — **pas** en se fiant a l'extension du nom de fichier, qui peut etre falsifiee (un `.pdf` pourrait en realite etre un script)
3. Verifie que ce type MIME correspond aux types autorises pour `pdf`, `video` ou `cv`, et que la taille ne depasse pas la limite
4. Genere un nom de fichier unique avec `uniqid()` (pour eviter qu'un etudiant ne devine le nom d'un fichier d'un autre, et pour eviter les collisions si deux enseignants uploadent un fichier du meme nom)
5. Deplace le fichier avec `move_uploaded_file()` vers le bon dossier (`UPLOAD_PDF_DIR`, `UPLOAD_VIDEO_DIR` ou `UPLOAD_CV_DIR`)
6. Retourne le nom du fichier genere (a stocker en base), ou lance une `RuntimeException` avec un message clair en cas de probleme

### Calcul de progression

**`get_progression_cours(PDO $pdo, int $etudiantId, int $coursId)`**
Interroge la vue SQL `vue_progression_cours` pour un etudiant et un cours precis, et retourne le pourcentage (0.0 si aucune ligne trouvee, ce qui arrive si l'etudiant n'a pas encore commence ce cours).

**`get_progression_module(PDO $pdo, int $etudiantId, int $moduleId)`**
Meme principe, mais interroge `vue_progression_module` pour obtenir la moyenne sur l'ensemble des cours d'un module.

Ces deux fonctions sont ce qui alimente **toutes** les barres de progression affichees cote etudiant (`etudiant/cours.php`, `etudiant/cours_detail.php`, `etudiant/progression.php`), ainsi que la logique de generation automatique des certificats (`etudiant/certificats.php`).

---

## 6. `includes/auth.php` — Authentification et contrôle des rôles

Ce fichier demarre la session PHP (`session_start()`) et regroupe toutes les fonctions liees a "qui est connecte et a quoi a-t-il droit".

### Connexion / Inscription / Deconnexion

**`login(string $email, string $password)`**
1. Cherche l'utilisateur par email en base
2. Verifie le mot de passe avec `password_verify()` (qui compare le mot de passe saisi au hash stocke — **jamais** de comparaison directe de mots de passe en clair)
3. Si c'est un enseignant dont le `statut` n'est pas `'valide'`, refuse la connexion avec un message explicatif (candidature en attente, ou rejetee)
4. Si tout est bon : `session_regenerate_id(true)` (change l'identifiant de session pour eviter une attaque par "fixation de session"), puis stocke `user_id`, `role`, `nom`, `prenom` en session
5. Retourne `true`/`false`

**`register_etudiant(string $nom, string $prenom, string $email, string $password)`**
Cree directement un compte avec `role = 'etudiant'` et `statut = 'valide'` (acces immediat). Verifie d'abord que l'email n'est pas deja utilise. Le mot de passe est hache avec `password_hash()` avant d'etre stocke — **jamais** stocke en clair.

**`submit_candidature_enseignant(...)`**
Version enseignant de l'inscription, plus riche : cree le compte avec `role = 'enseignant'` et `statut = 'en_attente'`, **et** insere en meme temps la fiche dans `candidatures_enseignants` (domaine, motivation, CV). Les deux insertions (`users` + `candidatures_enseignants`) sont enveloppees dans une **transaction** (`beginTransaction()` / `commit()` / `rollBack()`) : si l'insertion de la candidature echoue apres que le compte a ete cree, tout est annule — on ne se retrouve jamais avec un compte "orphelin" sans fiche de candidature.

**`logout()`**
Vide le tableau `$_SESSION` et detruit la session cote serveur.

### Verification d'acces

**`is_logged_in()`** — retourne `true` si `$_SESSION['user_id']` existe.

**`current_role()` / `current_user_id()`** — raccourcis pour lire le role/l'id de l'utilisateur connecte depuis la session.

**`require_login()`**
Si l'utilisateur n'est pas connecte, enregistre un message flash et redirige vers `auth/login.php`. Appelee au debut de `require_role()`.

**`require_role(array $roles)`**
La fonction la plus utilisee du projet. Appelle d'abord `require_login()`, puis verifie que `current_role()` fait partie du tableau `$roles` passe en parametre. Si ce n'est pas le cas → code HTTP 403 + redirection. C'est cette seule ligne, placee en haut de chaque fichier, qui protege l'integralite des espaces admin/enseignant/etudiant :
```php
require_role(['admin']);                    // page admin/*.php
require_role(['enseignant']);               // page enseignant/*.php
require_role(['etudiant']);                 // page etudiant/*.php
```

---

## 7. `includes/header.php` et `includes/footer.php`

**`header.php`** est inclus juste apres la logique PHP de chaque page protegee. Il :
- Ouvre le `<html>`, charge `style.css` et `ajax.js`
- Ajoute une classe `role-admin` / `role-enseignant` / `role-etudiant` sur `<body>`, qui determine la couleur d'accent de toute la page via une variable CSS (`--role-color`) — c'est ce qui fait que l'espace enseignant est teal, l'espace etudiant est or, etc.
- Affiche la barre de navigation, dont les liens changent selon `current_role()`
- Affiche le message flash courant (`get_flash()`) s'il y en a un
- Ouvre la balise `<div class="dashboard-container">` qui sera fermee par `footer.php`

**`footer.php`** ferme simplement cette `div` et les balises `</body></html>`.

Toute page qui les utilise suit donc le schema : `require auth.php` → logique PHP → `require header.php` → contenu HTML propre a la page → `require footer.php`.

---

## 8. Dossier `auth/` — Pages publiques

**`choix_profil.php`**
Simple page de choix (aucune logique metier) : deux liens, l'un vers `register.php`, l'autre vers `postuler.php`. Sert de point d'entree unique avant toute creation de compte.

**`register.php`**
Formulaire d'inscription **etudiant uniquement**. Valide les champs (nom/prenom/email non vides, email valide, mot de passe ≥ 8 caracteres, confirmation identique), puis appelle `register_etudiant()`. En cas de succes : message flash + redirection vers `login.php`.

**`postuler.php`**
Formulaire de candidature **enseignant**. Memes validations que `register.php`, plus : `domaine_expertise` obligatoire, `motivation` d'au moins 30 caracteres, et un CV PDF optionnel gere via `handle_upload($_FILES['cv'], 'cv')`. Appelle `submit_candidature_enseignant()`. Le compte cree a `statut = 'en_attente'` : il ne pourra pas se connecter avant validation par un admin.

**`login.php`**
Affiche le formulaire de connexion et appelle `login()` au POST. Si deja connecte, redirige automatiquement vers le tableau de bord du role courant (evite qu'un utilisateur connecte revoie le formulaire de connexion).

**`logout.php`**
Ne contient aucun HTML : appelle directement `logout()` puis `redirect('auth/login.php')`.

---

## 9. Dossier `admin/` — Espace administrateur

**`index.php`**
Tableau de bord : affiche 3 tuiles avec des compteurs en direct (`COUNT(*)` sur les enseignants en attente, les modules, les certificats) qui renvoient vers les 3 pages ci-dessous.

**`enseignants.php`**
Liste chaque candidature enseignant sous forme de fiche detaillee (jointure `users` + `candidatures_enseignants`), avec boutons **Valider / Rejeter** qui declenchent un appel Ajax (`ajaxPost('valider_enseignant.php', ...)`) sans recharger la page. Le tri (`ORDER BY FIELD(statut, 'en_attente', 'valide', 'rejete')`) place toujours les candidatures en attente en premier.

**`modules.php`**
Deux blocs : un formulaire de creation de module (insertion directe apres validation du titre), et un tableau listant tous les modules existants avec des sous-requetes comptant leurs cours (`nb_cours`) et inscriptions (`nb_inscrits`).

**`module_view.php`**
Detail d'un module specifique : recupere son `id` en `GET`, puis liste tous les cours qui lui sont rattaches, avec le nom de l'enseignant (jointure `cours` + `users`) et le nombre de lecons de chacun.

**`certificats.php`**
Liste en lecture seule **tous** les certificats delivres dans le systeme (toutes promotions confondues), avec l'etudiant, le module, la date et le code de verification unique.

---

## 10. Dossier `enseignant/` — Espace enseignant

**`index.php`**
Tableau de bord avec le nombre de cours de l'enseignant connecte (`WHERE enseignant_id = current_user_id()`).

**`cours.php`**
Liste les cours de l'enseignant connecte uniquement (jamais ceux des autres enseignants), avec leur statut et leur nombre de lecons.

**`cours_edit.php`**
Formulaire unique qui gere **a la fois** la creation et la modification d'un cours, selon la presence d'un parametre `?id=` en `GET` :
- Si `id` present : charge le cours **en verifiant qu'il appartient bien a l'enseignant connecte** (`WHERE id = :id AND enseignant_id = :ens_id`) — cette double condition empeche un enseignant de modifier le cours d'un collegue en changeant simplement l'URL
- Le menu deroulant "Module" ne propose que les modules crees par l'admin (`WHERE statut = 'actif'`)

**`lecons.php`**
Liste les lecons d'un cours (`?cours_id=`), avec pour chacune un indicateur "Evaluation configuree / Aucune" (via une jointure `LEFT JOIN evaluations`), et des liens vers `lecon_edit.php` et `evaluation_edit.php`.

**`lecon_edit.php`**
Creation/modification d'une lecon. Point important : le fichier n'est **obligatoire qu'a la creation** (`if (!$leconId && !$fileUploaded)`) — en modification, l'enseignant peut changer seulement le titre sans re-uploader le fichier. L'upload passe par `handle_upload($_FILES['fichier'], $lecon['type_contenu'])`.

**`evaluation_edit.php`**
Le fichier le plus complexe du projet. Cote PHP :
- Charge l'evaluation existante (s'il y en a une) **avec** ses questions et leurs reponses, pour pre-remplir le formulaire
- Au POST, valide chaque question (enonce non vide, au moins 2 reponses, au moins 1 reponse correcte)
- Si valide : **supprime toutes les anciennes questions** (`DELETE FROM questions WHERE evaluation_id = ...`) puis reinsere tout depuis zero, dans une transaction. Cette approche "on efface et on refait" est plus simple et plus fiable que d'essayer de comparer question par question ce qui a change

Cote JavaScript : un systeme de `<template>` HTML permet d'ajouter/supprimer des blocs "question" et des lignes "reponse" dynamiquement, sans recharger la page. Chaque champ est nomme `questions[INDEX][enonce]`, `questions[INDEX][reponses][INDEX][texte]`, etc. — cette notation en tableau PHP permet de recuperer directement `$_POST['questions']` comme un tableau structure cote serveur.

---

## 11. Dossier `etudiant/` — Espace étudiant

**`index.php`**
Tableau de bord avec 3 compteurs (modules inscrits, progression, certificats obtenus).

**`modules.php`**
Liste tous les modules actifs. Pour chacun, une sous-requete verifie si l'etudiant y est deja inscrit (`inscription_id`) : si oui, affiche un lien "Continuer" ; sinon, un bouton "S'inscrire" qui appelle `ajaxPost('inscription.php', ...)`.

**`cours.php`**
Liste les cours d'un module (`?module_id=`) **apres avoir verifie l'inscription** de l'etudiant a ce module. Affiche la progression globale du module (barre + %) via `get_progression_module()`, et la progression de chaque cours individuellement via `get_progression_cours()`. Si la progression module atteint 100%, affiche un lien direct vers le certificat.

**`cours_detail.php`**
Liste les lecons d'un cours avec un statut calcule pour chacune (`A commencer` / `Evaluation a faire` / `Validee`), en combinant le statut de `suivi_lecons` et le resultat de `resultats.reussi` pour l'evaluation associee (s'il y en a une).

**`lecon.php`**
Affiche le contenu (PDF dans une `<iframe>`, ou video dans une balise `<video>`). Cree automatiquement une ligne `suivi_lecons` avec `statut = 'en_cours'` a la premiere visite. Pour un PDF, un bouton manuel "J'ai termine la lecture" declenche l'appel Ajax de marquage ; pour une video, l'evenement JavaScript `ended` (fin de lecture automatique) declenche ce meme appel sans action de l'utilisateur.

**`evaluation.php`**
Affiche les questions et leurs reponses **sans jamais reveler laquelle est correcte** (la requete SQL ne selectionne que `id, enonce, type` pour les questions et `id, texte` pour les reponses — la colonne `est_correcte` n'est jamais recuperee ici). Verifie avant affichage que la lecon a bien ete marquee "terminee", et que le nombre de tentatives maximum n'est pas atteint. La soumission se fait en Ajax vers `soumettre_evaluation.php`.

**`progression.php`**
Vue d'ensemble : pour chaque module inscrit, affiche la progression globale puis le detail cours par cours, en reutilisant les memes fonctions `get_progression_module()` / `get_progression_cours()` que les autres pages.

**`certificats.php`**
Avant d'afficher la liste, **parcourt tous les modules inscrits de l'etudiant et genere automatiquement un certificat pour ceux qui atteignent 100%** et n'en ont pas encore un (verification via une requete `SELECT` avant l'`INSERT`, pour ne jamais en creer deux fois — la contrainte `UNIQUE (etudiant_id, module_id)` en base agit aussi comme filet de securite). Le code de verification est genere avec `bin2hex(random_bytes(6))`.

**`certificat_view.php`**
Page HTML autonome (n'utilise pas `header.php`/`footer.php`, car destinee a l'impression) affichant le certificat avec un design dedie. Le bouton "Imprimer / Enregistrer en PDF" appelle simplement `window.print()` — le navigateur genere le PDF, aucune librairie serveur n'est necessaire.

---

## 12. Dossier `ajax/` — Endpoints appelés en JavaScript

Chaque fichier de ce dossier suit exactement le meme schema :
1. `require auth.php` puis verification manuelle du role (car `require_role()` redirige vers une page HTML, ce qui n'a pas de sens pour une requete Ajax — ici on utilise plutot `json_response([...], 403)` en cas de probleme)
2. Lecture des donnees envoyees via `get_json_input()`
3. Verification du jeton CSRF avec `csrf_verify()`
4. Verification metier (l'utilisateur a-t-il le droit de faire cette action sur cette ressource precise ?)
5. Execution de la requete SQL
6. `json_response([...])` pour renvoyer le resultat

**`inscription.php`** — inscrit l'etudiant connecte a un module. S'appuie sur la contrainte `UNIQUE (etudiant_id, module_id)` de la table `inscriptions` : si l'insertion echoue avec une erreur de cle dupliquee (capturee via `catch (PDOException $e)`), renvoie "Vous etes deja inscrit" plutot qu'une erreur technique.

**`marquer_lecon_terminee.php`** — marque une lecon comme terminee pour l'etudiant connecte, apres avoir verifie qu'il est bien inscrit au module correspondant. Utilise `INSERT ... ON DUPLICATE KEY UPDATE` : cree la ligne de suivi si elle n'existe pas encore, ou met a jour son statut si elle existe deja — en une seule requete.

**`soumettre_evaluation.php`** — le plus complexe. Pour chaque question de l'evaluation :
1. Recupere l'ensemble des reponses **officiellement correctes** en base
2. Compare cet ensemble a l'ensemble des reponses **choisies par l'etudiant**
3. La question est comptee comme reussie seulement si les deux ensembles sont **strictement identiques** (via `sort()` sur les deux tableaux puis `===`) — ce qui fonctionne aussi bien pour une question a choix unique que pour une question a choix multiple, sans avoir besoin de deux algorithmes differents

Le score final est `(nombre de questions reussies / nombre total de questions) * 100`, compare a `evaluations.note_min_reussite` pour determiner `reussi`. Le resultat et le detail de chaque reponse choisie sont enregistres dans une transaction (`resultats` + `resultats_details`).

**`valider_enseignant.php`** — reserve au role admin. Met a jour `users.statut` en `'valide'` ou `'rejete'` selon l'action recue, apres avoir verifie que l'utilisateur cible est bien un enseignant (`role = 'enseignant'`).

---

## 13. `assets/js/ajax.js` — Fonction Ajax générique

**`ajaxPost(endpoint, payload)`**
Fonction unique reutilisee par toutes les pages qui font un appel Ajax. Elle :
1. Lit le jeton CSRF depuis la balise `<meta name="csrf-token">` (inseree par `header.php`)
2. Envoie une requete `POST` en JSON vers `/ajax/{endpoint}`, en ajoutant automatiquement le jeton CSRF au `payload`
3. Parse la reponse JSON
4. Si le code HTTP n'est pas `2xx`, lance une exception JavaScript avec le message d'erreur renvoye par le serveur (`data.message`)

Chaque page appelante fait simplement :
```javascript
try {
    const data = await ajaxPost('nom_endpoint.php', { cle: valeur });
    // succes : data contient la reponse
} catch (err) {
    // echec : err.message contient le message d'erreur
}
```

**`showAlert(type, message)`**
Insere dynamiquement un bandeau `.alert` en haut du `.dashboard-container`, qui disparait automatiquement apres 4 secondes. Utilisee pour afficher les resultats des appels Ajax sans recharger la page.

---

## 14. `create_admin.php` — Bootstrap du premier compte admin

Script autonome place a la racine (hors de `admin/`, car un admin n'existe pas encore au moment ou on l'utilise). Se desactive automatiquement dès qu'un compte `role = 'admin'` existe deja en base (`SELECT COUNT(*) FROM users WHERE role = 'admin'`), pour eviter qu'il reste exploitable indefiniment. **A supprimer manuellement du serveur une fois utilise** — c'est indique a l'ecran.

---

## 15. Recapitulatif du flux complet

```
1. ADMIN cree un module                         → modules.php (admin)
2. ENSEIGNANT postule                            → postuler.php
3. ADMIN valide la candidature                   → enseignants.php + valider_enseignant.php (ajax)
4. ENSEIGNANT cree un cours dans le module        → cours_edit.php (enseignant)
5. ENSEIGNANT ajoute des lecons (PDF/video)       → lecon_edit.php (enseignant)
6. ENSEIGNANT ajoute une evaluation par lecon     → evaluation_edit.php (enseignant)
7. ETUDIANT s'inscrit au module                   → modules.php (etudiant) + inscription.php (ajax)
8. ETUDIANT lit une lecon                         → lecon.php + marquer_lecon_terminee.php (ajax)
9. ETUDIANT passe l'evaluation                    → evaluation.php + soumettre_evaluation.php (ajax)
10. La progression se recalcule automatiquement   → vues SQL vue_progression_cours / vue_progression_module
11. A 100% sur le module, le certificat apparait   → certificats.php (etudiant) - generation automatique
```

Chaque etape s'appuie sur les etapes precedentes via des contraintes en base (cle etrangere, `require_role`, verification d'inscription) qui empechent de "sauter" une etape en manipulant simplement l'URL.

