# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | 5teeve |
| ETU 1 (numéro étudiant du membre 1) | 4130 |
| Membre 2 (user git) | Mihaja24 |
| ETU 2 (numéro étudiant du membre 2) | 4167 |
| Contexte choisi (gargote, papeterie, autre) | Papeterie |
| Nom du projet | Gestion de papeterie |
| Adresse du dépôt Git | https://github.com/5teeve/Gestion-equipe.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts SQLite/MySQL du schéma et des seeds sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | — |
| 2 | Vérification de l'adresse e-mail | En cours | — |
| 3 | Journal des actions sensibles | Terminé (route, écran paginé et filtres présents) | — |
| 4 | Historique des changements de statut des commandes | Terminé (modèle, affichage et tests unitaires présents) | — |
| 5 | Tests de sécurité de la partie 1 | En cours (tests existants, cas demandés incomplets) | — |
| 6 | Jalon de la partie 1 | À faire | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11-12-26 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [ ] | — | — |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ ] | — | — |
| Page de saisie du nouveau mot de passe | [x] | 11-12-26 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [ ] | — | — |
| Message identique que le compte existe ou non | [ ] | — | — |
| Limite du nombre de demandes par adresse ou par période | [ ] | — | — |

**Choix à justifier :**

- Durée de validité prévue : une heure, pour limiter le temps d'utilisation d'un lien intercepté. Le parcours n'est pas fonctionnel tant que les méthodes de jeton manquent dans `App\\Models\\User`.
- Stockage prévu : haché avec SHA-256 ; le jeton brut serait transmis dans le lien sans être conservé en base. Ce choix n'est pas encore appliqué au modèle.
- Envoi prévu : simulé dans `app/log/email-reset-password.log` en développement ; `mail()` en production. L'appel d'envoi existe, mais la génération du jeton manque.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un jeton qui expire réduit la période pendant laquelle un lien intercepté peut être utilisé.
Un jeton à usage unique empêche une seconde modification du mot de passe avec le même lien.
Le hachage évite qu'une fuite de la base fournisse directement des liens valides.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11-12-26 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [ ] | — | — |
| Renvoi possible du lien | [ ] | — | — |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11-12-26 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | — | — |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | — | — |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Le modèle vérifie `email_verified_at` à la connexion, ce qui bloque un compte non vérifié. L'envoi et la confirmation du lien ne sont pas opérationnels, car les méthodes de jeton manquent dans `App\\Models\\User`; le changement d'adresse n'est donc pas démontrable.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 05-12-26 | ETU 1 |
| Connexions échouées enregistrées | [x] | 11-12-26 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 08-12-26 | ETU 1 |
| Changements de rôle enregistrés | [x] | 11-12-26 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11-12-26 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11-12-26 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11-12-26 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| product.delete | Tracer les suppressions de produits |
| customer.delete | Tracer les suppressions de clients |
| login.failed | Repérer les tentatives de connexion échouées |
| user.role.update | Garder une trace des changements de rôle |


---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 08-12-26 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [x] | 08-12-26 | EUT 1 |
| Affichage chronologique dans le détail d'une commande | [x] | 08-12-26 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11-12-26 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| en cours | payée, annulée | utilisateur, gestionnaire, administrateur |
| payée | aucune | aucun |
| annulée | aucune | aucun |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Non vérifiable : méthode de jeton absente dans `App\\Models\\User`; le test PHPUnit correspondant échoue. |
| Jeton de réinitialisation déjà utilisé | Refusé | Non vérifiable : méthode de jeton absente dans `App\\Models\\User`; le test PHPUnit correspondant échoue. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Non vérifié : le test de récupération ne passe pas car la méthode de jeton est absente. |
| Plusieurs demandes rapprochées | Limite appliquée | La limite de connexion existe; aucune limite de demandes de réinitialisation n'est implémentée ni vérifiée. |
| Accès au journal avec un compte non administrateur | Refus (403) | Route réservée au groupe admin dans `app/config/routes.php`; test HTTP de refus à exécuter. |
| Changement de statut non autorisé par un utilisateur | Refus | Test unitaire ajouté : un utilisateur ne peut pas passer sa commande de « en cours » à « payée »; le test ciblé passe. |

**Autres tests réalisés :** le test PHPUnit ciblé des transitions de statut passe (9 tests, 34 assertions). La suite complète compte 25 tests et 87 assertions, avec 3 erreurs sur les tests de récupération car `User::issuePasswordReset()` manque. `composer analyse` ne peut pas ouvrir son socket local; en mode debug, PHPStan s'exécute et signale notamment les méthodes de jeton absentes.
---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] Scripts SQLite/MySQL de schéma et de seed présents; compte de démonstration gestionnaire ajouté
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration : récupération et vérification e-mail bloquées par les méthodes de jeton manquantes; journal présent.

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | ChatGPT | certaines fonctions de vérification d'e-mail et de réinitialisation | Relecture du modèle et des contrôleurs; méthodes de jeton manquantes | Les cases non fonctionnelles ont été décochées et l'état réel précisé |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11-12-26 | 4h | Verification email, journal des actions sensibles, update mot de passe oublier, test de securite | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | verification email, update mot de passe oublier |
| Membre 2 (ETU 2) | journal des actions sensibles, test de securite |

---

## Bilan de la partie 1

**Points réussis :** les pages publiques de connexion/inscription et le formulaire « mot de passe oublié » s’affichent; le journal d'audit et l'historique des statuts sont présents. Le garde-fou contre le paiement par un utilisateur est couvert par un test unitaire.

**Difficultés principales :** les méthodes de jetons manquent dans `App\\Models\\User`, donc les parcours de récupération et de vérification d'adresse ne sont pas fonctionnels; les tests de récupération échouent. Les tests HTTP authentifiés restent incomplets.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Les tokens pour la changement de mot de passe, qui peut etre envoyer par mail

**Points à reprendre avec l'enseignant :** terminer les méthodes de jetons et vérifier en HTTP l'accès avant validation e-mail; confirmer le choix d'une heure et du hachage du jeton.
