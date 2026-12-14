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
| Nom du projet | Gestion Equipes |
| Adresse du dépôt Git | https://github.com/5teeve/Gestion-equipe.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminer | 07-12-26 |
| 2 | Vérification de l'adresse e-mail | Terminer | 11-12-26 |
| 3 | Journal des actions sensibles | En cours (table/modèle et quelques écritures ; écran absent) | — |
| 4 | Historique des changements de statut des commandes | En cours (code et tests présents ; parcours HTTP à vérifier) | — |
| 5 | Tests de sécurité de la partie 1 | En cours (tests existants, cas demandés incomplets) | — |
| 6 | Jalon de la partie 1 | À faire | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11-12-26 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11-12-26 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11-12-26 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 11-12-26 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 11-12-26 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 11-12-26 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11-12-26 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure, pour limiter le temps d'utilisation d'un lien de réinitialisation intercepté.
- Jeton stocké en clair ou haché, avec la raison : haché avec SHA-256 ; le jeton brut n'est transmis que dans le lien et ne reste pas en base.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé dans `app/log/email-reset-password.log` en développement ; `mail()` en production.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un jeton qui expire réduit la période pendant laquelle un lien intercepté peut être utilisé.
Un jeton à usage unique empêche une seconde modification du mot de passe avec le même lien.
Le hachage évite qu'une fuite de la base fournisse directement des liens valides.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11-12-26 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | 11-12-26 | ETU 1 |
| Renvoi possible du lien | [x] | 11-12-26 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11-12-26 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11-12-26 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11-12-26 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Avant confirmation, l'utilisateur ne peut pas se connecter ni accéder aux fonctions de l'application. Il peut demander un nouvel e-mail depuis la page de connexion. L'adresse active n'est remplacée qu'après validation du lien envoyé à la nouvelle adresse.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 05-12-26 | ETU 1 |
| Connexions échouées enregistrées | [x] | 11-12-26 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 08-12-26 | ETU 1 |
| Changements de rôle enregistrés | [x] | 11-12-26 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11-12-26 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11-12-26 | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11-12-26 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| product.delete | Effacer une produit |
| customer.delete | Effacer une client |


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
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refuser (410): "Ce lien de réinitialisation a expiré. Il ne permet plus de modifier votre mot de passe. Demandez un nouveau lien" |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé (410): "Ce lien de reinitialisation est deja utilisé.  Il ne permet plus de modifier votre mot de passe. Demandez un nouveau lien" et le formulaire est masqué|
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Meme message et statut 200: "Si un compte correspond a cette addresse, un lien de reinitialisation sera envoyé." |
| Plusieurs demandes rapprochées | Limite appliquée | Les 3 premieres demandes passent, la 4 eme et les suivantes sont bloqués pendant 15 minutes |
| Accès au journal avec un compte non administrateur | Refus (403) | HTTP 403 |
| Changement de statut non autorisé par un utilisateur | Refus | Refus: un simple utilisateur ne peux pas marquer la commande comme paye |

**Autres tests réalisés :**
---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | ChatGPT | Aide sur la vérification et la confirmation d'une nouvelle adresse | Verification manuel | Jeton stocké haché, envoi simulé dans le journal local en développement et `mail()` en production |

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

**Points réussis :** l’application démarre, les pages publiques de connexion/inscription et le formulaire « mot de passe oublié » s’affichent ; les 14 tests PHPUnit passent ; historique de statut et quelques traces d’audit déjà présents.

**Difficultés principales :** le formulaire de récupération demande l’ancien mot de passe ; vérification d’adresse et écran de journal absents ; PHPStan échoue (140 erreurs). Parcours authentifiés non testés en HTTP.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Les tokens pour la changement de mot de passe, qui peut etre envoyer par mail

**Points à reprendre avec l'enseignant :** accès avant validation e-mail, durée et stockage du jeton, mode d’envoi, portée du journal et transitions de statut autorisées.
