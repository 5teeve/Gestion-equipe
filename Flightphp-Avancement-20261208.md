# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                       |
| ------------------------------------------- | -------------------------------------------- |
| Membre 1 (user git)                         | 5teeve                                       |
| ETU 1 (numéro étudiant du membre 1)         | 4130                                         |
| Membre 2 (user git)                         | Mihaja24                                     |
| ETU 2 (numéro étudiant du membre 2)         | 4167                                         |
| Contexte choisi (gargote, papeterie, autre) | papeterie                                    |
| Nom du projet                               | Gestion de papeterie                         |
| Adresse du dépôt Git                        | https://github.com/5teeve/Gestion-equipe.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `migrations/20261208120000_migration.sql` puis `migrations/20261208120000_seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| #   | Étape                                         | Statut   | Date de fin |
| --- | --------------------------------------------- | -------- | ----------- |
| 1   | Produits et catégories                        | Terminer | 08-12-26    |
| 2   | Commandes et lignes de commande               | Terminer | 08-12-26    |
| 3   | Tri, recherche et filtres                     | Terminer | 08-12-26    |
| 4   | Formulaires complets                          | Terminer | 08-12-26    |
| 5   | Suppression logique et suppression définitive | Terminer | 08-12-26    |
| 6   | Tableau de bord                               | Terminer | 08-12-26    |
| 7   | Profil et paramètres                          | Terminé  | 07-12-26    |
| 8   | Navigation et retours à l'utilisateur         | Terminer | 08-12-26    |
| 9   | Design finalisé                               | En cours | …           |
| 10  | Jalon final et démonstration                  | En cours | …           |

---

## Étape 1 : Produits et catégories

| Fonction                                                           | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------ | ---- | -------- | -------------------------------------- |
| Tables `Category` et `Product` ajoutées au schéma                  | [x]  | 08-12-26 | ETU 1                                  |
| Liste des produits avec leur catégorie                             | [x]  | 08-12-26 | ETU 2                                  |
| Détail d'un produit                                                | [x]  | 08-12-26 | ETU 2                                  |
| Création et modification d'un produit (prix, stock, catégorie)     | [x]  | 08-12-26 | ETU 2                                  |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x]  | 08-12-26 | ETU 1                                  |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

- Clés étrangères : elles garantissent que les commandes et leurs lignes pointent vers des données existantes, tout en préservant l’historique.
- Prix : les contraintes empêchent les prix et les totaux négatifs.
- Stock : la contrainte interdit un stock inférieur à zéro et la valeur par défaut est fixée à zéro.
  …

---

## Étape 2 : Commandes et lignes de commande

| Fonction                                                                  | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------- | ---- | -------- | -------------------------------------- |
| Tables `Order` et `OrderLine` ajoutées au schéma                          | [x]  | 08-12-26 | ETU 2                                  |
| Création d'une commande avec plusieurs lignes                             | [x]  | 08-12-26 | ETU 2                                  |
| Prix unitaire du produit copié dans chaque ligne (`prix_unitaire`)        | [x]  | 08-12-26 | ETU 2                                  |
| Total des lignes recalculé côté serveur à la création                     | [x]  | 08-12-26 | ETU 2                                  |
| Statuts (`en cours`, `payée`, `annulée`) et changements de statut          | [x]  | 08-12-26 | ETU 2                                  |
| Liste et détail d'une commande avec le client et les lignes               | [x]  | 08-12-26 | ETU 2                                  |
| Un utilisateur ne modifie que ses propres commandes                       | [x]  | 08-12-26 | ETU 2                                  |
| Annulation d'une commande par le gestionnaire                             | [x]  | 08-12-26 | ETU 2                                  |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**
Le total d’une commande est la somme des quantités multipliées par leur prix unitaire; ce prix est copié dans la ligne pour préserver le montant historique si le prix du produit change.
…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

- L'accès à la commande d'un autre utilisateur est refusé côté serveur. Un test de régression vérifie aussi qu'un utilisateur ne peut pas passer sa commande « en cours » au statut « payée ».

---

## Étape 3 : Tri, recherche et filtres

| Fonction                                                              | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------- | ---- | -------- | -------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)             | [x]  | 08-12-26 | ETU 2                                  |
| Recherche textuelle avec délai de déclenchement                       | [x]  | 08-12-26 | ETU 2                                  |
| Filtres (statut, date, catégorie)                                     | [x]  | 08-12-26 | ETU 2                                  |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 08-12-26 | ETU 2                                  |
| Message clair quand aucun résultat ne correspond                      | [x]  | 08-12-26 | ETU 1                                  |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

- Le filtre est envoyé dans les paramètres de l’URL depuis le formulaire de la page.
- Le contrôleur le lit, le valide et le transmet au modèle.
- Le modèle ajoute une condition SQL paramétrée, puis renvoie les résultats filtrés.
  …

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Aucun test de performance avec un grand nombre de lignes n'a été réalisé.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire                 | Règles de validation                                                                                                                                          | Message d'erreur affiché                                                                                                                              |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Connexion                  | E-mail et mot de passe requis; identifiants vérifiés côté serveur; limitation après plusieurs échecs.                                                         | « Identifiants incorrects. » ou « Trop de tentatives de connexion. Réessayez dans 15 minutes. »                                                       |
| Inscription                | Nom requis (255 caractères max.); e-mail valide et unique; mot de passe d'au moins 8 caractères et confirmation identique.                                    | Message sous le champ concerné : nom obligatoire, e-mail invalide/déjà utilisé ou mot de passe trop court/non identique.                              |
| Mot de passe oublié        | E-mail valide pour demander un lien; jeton à usage unique valable une heure; nouveau mot de passe d'au moins 8 caractères.                                  | Message générique après la demande; erreur si le lien est invalide ou expiré, ou si le nouveau mot de passe est trop court.                            |
| Profil                     | Nom requis (255 caractères max.); pour changer le mot de passe, nouveau mot de passe d'au moins 8 caractères et ancien mot de passe valide.                   | Message sous le champ concerné : nom invalide, mot de passe trop court ou ancien mot de passe manquant/incorrect.                                     |
| Client                     | Nom requis (255 caractères max.); téléphone limité à 50 caractères; e-mail facultatif, valide et limité à 255 caractères; adresse limitée à 5 000 caractères. | Message sous le champ concerné, par exemple « Saisissez une adresse e-mail valide. »                                                                  |
| Produit                    | Catégorie existante; nom requis (255 caractères max.); prix numérique positif ou nul; stock entier positif ou nul.                                            | Message sous le champ concerné, par exemple « Choisissez une catégorie valide. » ou « Le stock doit être un entier positif ou nul. »                  |
| Commande                   | Client actif; date valide; de 1 à 30 lignes; produits actifs; quantités entières d'au moins 1 et stock suffisant.                                             | Message sous le champ concerné, par exemple « Choisissez un client actif. », « La quantité doit être au moins égale à 1. » ou « Stock insuffisant… ». |
| Administration des comptes | Identifiant valide; rôle parmi utilisateur, gestionnaire et administrateur; changement de son propre rôle et désactivation de son propre compte interdits.    | « Ce changement de rôle est refusé. » ou « La désactivation de ce compte est refusée. »                                                               |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression normale déplace les clients, produits et commandes dans la corbeille en renseignant `deleted_at`. La suppression définitive d'un client lié à une commande ou d'un produit lié à une ligne est refusée pour conserver l'historique. La suppression définitive d'une commande supprime ses lignes et son historique grâce aux clés étrangères en cascade.

---

## Étape 6 : Tableau de bord

| Fonction                                 | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------- | ---- | -------- | -------------------------------------- |
| Commandes du jour                        | [x]  | 08-12-26 | ETU 1                                  |
| Chiffre d'affaires                       | [x]  | 08-12-26 | ETU 1                                  |
| Commandes en attente                     | [x]  | 08-12-26 | ETU 2                                  |
| Choix de la période                      | [x]  | 08-12-26 | ETU 1                                  |
| Graphique d'évolution adapté à la donnée | [x]  | 08-12-26 | ETU 2                                  |
| Totaux identiques à ceux des listes      | [x]  | 08-12-26 | ETU 2                                  |

**Type de graphique choisi et justification :**

Deux graphiques en barres sont utilisés : des barres verticales comparent le chiffre d'affaires par mois; des barres horizontales comparent le nombre de commandes par statut.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
…
SELECT COUNT(*) AS nombre_commandes,
       COALESCE(SUM(total), 0) AS chiffre_affaires
FROM orders
WHERE deleted_at IS NULL
  AND date_commande >= :date_debut
  AND date_commande < :date_fin;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Aucun test HTTP spécifique n'a été réalisé. À la relecture du code, `ProfileController` ne lit pas de champ `role` et les méthodes du modèle de profil ne modifient que le nom, l'e-mail ou le mot de passe.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Oui

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié (13,71:1 pour le texte `#1d2939` sur le fond `#f5f7fb`, calcul selon [WCAG 2.1, critère 1.4.3](https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum))
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Le test avec une personne extérieure au binôme n'a pas été réalisé; aucune remarque de testeur n'est disponible.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (contexte, installation, comptes, droits, choix techniques et e-mails)
- [x] Scripts de schéma et de seed SQLite/MySQL à jour (`migrations/20261208120000_*`)
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : https://github.com/5teeve/Gestion-equipe/commit/1f092946c049d4ce8dc4e62bfbb943071a713e39**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape                      | Outil utilisé | Demande faite (résumée)                                                                     | Vérification effectuée                                                                                   | Modifications apportées au résultat                                                               |
| -------------------------- | ------------- | ------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Cadrage                    | Claude        | Proposer un thème simple qui couvre les 10 besoins du cours, puis une TODO en Markdown      | Comparaison avec le cahier des charges : « tâches d'équipe » n'avait ni clients ni commandes             | Thème abandonné pour la papeterie ; TODO répartie entre les deux membres                          |
| Schéma SQL                 | Claude        | Relire notre schéma et ajouter `NOT NULL`, `DEFAULT`, `deleted_at` et `PRAGMA foreign_keys` | … (schéma exécuté sur SQLite, résultat : …)                                                              | `deleted_at` ajouté, `ancient_statut_id` renommé en `ancien_statut_id`, valeurs par défaut posées |
| Jeu de données             | Claude        | Générer un `seeds.sql` avec comptes de démonstration et hash bcrypt                         | Chargé dans une base SQLite vide (aucune erreur de clé étrangère) ; connexion avec un compte de démo : … | Remplacé par le jeu de données de la papeterie : …                                                |
| Authentification           | Claude        | Écrire un modèle `User` et un `AuthController` (inscription, connexion, déconnexion)        | … (inscription, connexion, mauvais mot de passe testés à la main : …)                                    | Namespace aligné sur `composer.json` ; routes déplacées dans `config/routes.php`                  |
| Démarrage de l'application | Claude        | Relire notre `index.php`                                                                    | …                                                                                                        | Correction du namespace du modèle enregistré dans `Flight::register`                              |
| Autorisation               | Gemini        | Corrige mon middleware                                                                      | Syntaxe PHP et PHPStan ciblé                                                                             | Droits vérifiés côté serveur ; menus limités aux écrans présents                                  |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Claude nous a d'abord indiqué de déclarer les routes dans `index.php`. Notre projet range ses routes dans `config/routes.php`, et nous l'avons remarqué en relisant la structure du dépôt. Plus tard, le modèle `User` fourni utilisait le namespace `App\Models` alors que notre `index.php` enregistre `\App\Model\User`. Cette différence d'un « s » aurait donné une erreur « Class not found » ; nous l'avons repérée en comparant le code avec `composer.json` (section `autoload`). Le thème proposé au départ (tâches d'équipe) ne correspondait pas non plus au cahier des charges, qui demande clients, produits et commandes. Dans les trois cas, la réponse était correcte pour un projet générique et fausse pour le nôtre.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Après une connexion réussie, on appelle `session_regenerate_id(true)`. Sans cela, quelqu'un qui connaît l'identifiant de session d'une personne avant sa connexion (fixation de session) garde l'accès une fois qu'elle est connectée. Changer l'identifiant au moment de la connexion rend l'ancien inutile. Nous avons aussi retenu que SQLite n'applique pas les clés étrangères par défaut : il faut exécuter `PRAGMA foreign_keys = ON` à chaque ouverture de connexion, sinon une commande peut pointer vers un client qui n'existe pas. Chacun de nous doit pouvoir expliquer ces deux points à l'oral et les montrer dans le code.

---

## Journal de séance

Une ligne par séance de travail.

| Date     | Durée | Réalisé                                                                                                                           | Reste à faire                                      | Blocages                                                                                   |
| -------- | ----- | --------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| 05-12-26 | …     | Choix du thème, première TODO, schéma de base, jeu de données de test, secrets dans `.env`                                        | Authentification                                   | Aucun                                                                                      |
| 06-12-26 | …     | Modèle `User`, inscription, connexion, déconnexion, session avec expiration                                                       | CSRF, limite de tentatives, mot de passe oublié    | Namespace du modèle différent entre `index.php` et le modèle                               |
| 07-12-26 | …     | CSRF, limite de tentatives, mot de passe oublié, profil et paramètres                                                             | Autorisation, passage à 4 rôles                    | Le thème « tâches » ne correspond pas au cahier des charges : changement vers la papeterie |
| 08-12-26 | …     | Produits, catégories, commandes et lignes, tri, recherche, filtres, formulaires, suppression logique, tableau de bord, navigation | Design final, maquettes, note de recherche, README | …                                                                                          |

---

## Bilan du binôme

**Points réussis :** L'authentification est complète : mot de passe haché, protection CSRF, limite de tentatives, mot de passe oublié, session qui expire. Les droits sont vérifiés côté serveur pour les quatre rôles. La suppression logique et le tableau de bord (dont les totaux concordent avec les listes) fonctionnent.

**Difficultés principales du projet :** Nous avons changé de thème en cours de route, après avoir lu le cahier des charges. Le passage de deux à quatre rôles a obligé à modifier la contrainte sur `users.role` et les comptes existants. Les namespaces, les chemins de l'autoload et les fichiers de routes devaient rester cohérents entre eux. … (ajoutez ici la difficulté qui vous a le plus coûté, par exemple le formulaire de commande à plusieurs lignes)

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route relie une adresse et une méthode HTTP à une action du contrôleur. Les données envoyées par un formulaire viennent du client, donc le serveur les valide toujours, et le rôle d'un utilisateur se lit en session, jamais dans la requête. L'accès à la base passe par des requêtes préparées, et `PRAGMA foreign_keys = ON` active les clés étrangères de SQLite.

**Points à reprendre avec l'enseignant :** La note de recherche et les maquettes ne sont pas terminées. Le test avec un grand nombre de lignes, le test HTTP du profil et le test avec une personne extérieure au binôme restent à faire. Les méthodes des jetons de récupération et de vérification d'e-mail manquent dans `App\\Models\\User` sur la branche actuelle.

---
