# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | 5teeve |
| ETU 1 (numéro étudiant du membre 1) | 4130 |
| Membre 2 (nom, prénom) | Mihaja24 |
| ETU 2 (numéro étudiant du membre 2) | 4167 |
| Contexte choisi (gargote, papeterie, autre) | gestion de travaille en equipe |
| Nom du projet | Gestion Equipes |
| Adresse du dépôt Git | https://github.com/5teeve/Gestion-equipe.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 05-12-26 |
| 2 | Environnement installé | Terminé | 05-12-26 |
| 3 | Premier « Hello » avec Flight | Terminé | 05-12-26 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 05-12-26 |
| 5 | Modèle de données et base SQLite | En cours | 05-12-26 |
| 6 | Première entité métier de bout en bout | À faire | — |
| 7 | Authentification et rôles | En cours | 06-12-26 |
| 8 | Maquettes et retours visuels | En cours | 07-12-26 |
| 9 | Jalon de fin de séance | À faire | — |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** 
- ETU 1 et ETU 2: Contexte et nom du projet choisis
- ETU 1: creation du depot git et partage du depot git
- ETU 1: creation du .gitignore
- ETU 1: Regle de travail ecrite

**Difficultés rencontrées :** creation du .gitignore

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.6)
- [x] Composer installé (version : 2.7.1)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Aucune

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
- Navigateur : Envoie une requête HTTP au serveur.
- Route : Le serveur reçoit la requête, identifie la route correspondante et exécute le traitement associé.
- Réponse : Le serveur renvoie une réponse HTTP que le navigateur interprète et affiche à l'utilisateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Droits visés pour les quatre rôles définis dans le tableau
- [ ] Quatre rôles distincts implémentés (seuls `membre` et `admin` existent dans le code)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur (`membre`) | Gestionnaire | Administrateur (`admin`) | État |
|---|---|---|---|---|---|
| Consulter les tâches | Non | Ses tâches | Tâches de l'équipe | Toutes les tâches | Écrans absents |
| Créer une tâche | Non | Oui, pour soi | Oui, pour l'équipe | Oui | Politique seule, route absente |
| Modifier une tâche | Non | Ses tâches | Tâches de l'équipe | Toutes les tâches | Route absente |
| Supprimer ou restaurer | Non | Ses tâches | Tâches de l'équipe | Toutes les tâches | Routes absentes |
| Supprimer définitivement | Non | Non | Non | Oui | Non implémenté |
| Gérer les comptes et les rôles | Non | Non | Non | Oui | Non implémenté |


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Routage et autorisation | Flight associe les méthodes HTTP et les URL à des actions de contrôleur. Les middlewares de groupe peuvent protéger plusieurs routes avant l'exécution de leur action. Les routes de tâches et leur contrôle de propriété restent à créer dans ce projet. | Gemini |
| Authentification et mots de passe | PHP fournit `password_hash()` et `password_verify()` pour hacher et vérifier les mots de passe. La connexion et les sessions sont en place. La réinitialisation par e-mail avec jeton n'est pas implémentée : le formulaire actuel demande l'ancien mot de passe. | Gemini |
| Accès à SQLite | Les requêtes de modèles utilisent PDO et des paramètres préparés pour les valeurs saisies. Le schéma et les données de démonstration sont définis dans les migrations SQLite. Les listes métier avec tri, recherche et pagination ne sont pas disponibles. | Gemini |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné
- [x] Migration SQL du schéma écrite (`migrations/001-migration-05-12-26.sql`)
- [x] Données de démonstration dans `migrations/002-seeds-05-12-26.sql`
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le projet adapte le sujet à la gestion d'équipe : les entités présentes sont `users`, `statut`, `tasks`, `comments`, `task_history` et `audit_log`. Les relations utilisent des clés étrangères; les tâches ont un champ `deleted_at` prévu pour la suppression logique. Les entités client, produit et commande du cahier des charges générique ne sont pas dans ce modèle.

**Difficultés rencontrées :** garder les noms de colonnes et les relations cohérents entre le schéma, les migrations et le code applicatif.

---

## Étape 6 : Première entité métier de bout en bout (tâches)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07-12-26 | ETU 2 |
| Pagination | [ ] | — | ETU 2 |
| Détail | [ ] | — | ETU 2 |
| Page 404 pour un identifiant inexistant | [ ] | — | ETU 2 |
| Formulaire de création avec validation côté serveur | [ ] | — | ETU 2 |
| Modification | [ ] | — | ETU 2 |
| Suppression avec confirmation | [ ] | — | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Ces choix sont prévus pour l'entité tâche, mais ses contrôleurs et ses écrans ne sont pas encore présents dans `dev`.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 05-12-26 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 05-12-26 | ETU 1 |
| Déconnexion | [x] | 05-12-26 | ETU 1 |
| Réinitialisation du mot de passe par e-mail avec jeton | [x] | — | ETU 1 |
| Protection des pages connectées contre les visiteurs | [x] | 05-12-26 | ETU 1 |
| Pages réservées par rôle (`membre` / `admin`) | [x] | — | ETU 1 |
| Contrôle des droits sur chaque route métier | [x] | 05-12-26 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Ce test reste à faire : aucune route de détail de tâche n'existe encore. Le middleware d'authentification protège les pages présentes et la politique d'accès aux tâches n'est pas reliée à un contrôleur.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents sur auth/profil
- [ ] État « liste vide » présent (liste de tâches absente)
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** écrans d'authentification et de profil en Arial sans-serif, fond gris clair (`#f3f4f6`), cartes blanches, boutons bleus (`#2563eb`), messages d'erreur rouges (`#b91c1c`) et de succès verts (`#166534`). Composants présents : cartes, champs avec labels, boutons, œil du mot de passe, toasts et indicateur de chargement. Les maquettes des écrans métier ne sont pas ajoutées.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre (rapport et `todo.md` à commiter)
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [ ] Liste des tâches affichée depuis la base (pas encore implémentée)

**Adresse du dernier commit :** https://github.com/5teeve/Gestion-equipe/commit/4c1b94d

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 05-12-26 | 6h | Projet Flight, schéma SQLite, seeds et authentification initiale | Écrans de tâches | Durée non suivie |
| 06-12-26 | 2h | Middlewares et règles d'accès de base | Rôles et routes métier | Quatre rôles non implémentés |
| 07-12-26 | 3h | Profil, retours sur auth/profil et mise à jour du rapport | Maquettes, tâches et tableau de bord | Écrans métier absents |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Authentification, autorisation, navigation, profil et parametre, retour utilisateur |
| Membre 2 | Développement prévu des listes, détails, formulaires, suppressions, tableau de bord et recette des tâches; ces fonctions ne sont pas encore présentes dans `dev`. |

---

## Bilan du binôme

**Points réussis :** le dépôt contient le squelette FlightPHP, une base SQLite avec données de démonstration, l'inscription, la connexion, la déconnexion, les protections CSRF et les écrans de profil. Des middlewares et une politique de droits réutilisable sont également présents.

**Difficultés principales du projet :** coordonner les branches Git, résoudre les conflits et aligner les rôles avec les écrans métier qui restent à développer.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route dirige une requête vers un contrôleur; les données de formulaires doivent être validées; les modèles accèdent à SQLite avec PDO et des requêtes préparées.

**Points à reprendre avec l'enseignant :** confirmer le périmètre adapté (gestion de tâches plutôt que clients/commandes) et le besoin d'un rôle `Gestionnaire` distinct; l'application définit actuellement `admin` et `membre`.
