# TODO — Gestion de tâches d'équipe

Tables : `users`, `tasks`, `comments` (+ `task_history`, `audit_log`)
Rôles : `admin` (voit tout), `membre` (ses tâches uniquement)

---

# PARTIE 1 — STEEVE

## 0. Socle
- [x] Choisir stack + créer le projet
- [x] Schéma BDD : `users(id, nom, email, mot_de_passe_hash, role, langue, email_verifie)` — `langue` et `email_verifie` restent à ajouter
- [x] Schéma BDD : `tasks(id, titre, description, statut, priorite, echeance, proprietaire_id, deleted_at)` — `priorite` manque encore
- [x] Schéma BDD : `comments(id, task_id, user_id, contenu, created_at)` — la migration utilise actuellement `tasks_id`
- [x] Schéma BDD : `task_history(id, task_id, user_id, ancien_statut, nouveau_statut, created_at)` — la migration utilise actuellement `tasks_id` et des IDs de statut
- [x] Schéma BDD : `audit_log(id, user_id, action, cible, created_at)`
- [x] Jeu de données de test (1 admin, 2 membres, ~30 tâches)
- [x] Secrets en variables d'environnement (jamais dans le code)

## 1. Authentification
- [x] Inscription (validation, e-mail unique)
- [x] Hash du mot de passe (bcrypt/argon2)
- [x] Connexion / déconnexion
- [x] Session avec expiration configurée par `SESSION_LIFETIME` dans `.env`
- [x] Routes et formulaires HTML/PHP de connexion et d'inscription, avec CSS séparé
- [x] Afficher / masquer le mot de passe sur les formulaires
- [x] Protection CSRF des formulaires d'authentification
- [x] Mot de passe oublié (lien à jeton temporaire)
- [x] Message d'erreur générique (« identifiants incorrects »)
- [x] Limite de tentatives de connexion

## 2. Autorisation
- [x] Rôles `admin` / `membre`
- [x] Pages protégées (redirection vers connexion)
- [x] Routes d'API protégées (middleware)
- [x] Droits par action (créer, modifier, supprimer, restaurer)
- [x] Propriété : un membre ne lit/modifie que ses tâches (contrôle serveur par id)
- [x] Rôle lu depuis la session, jamais envoyé par le client

## 3. Navigation
- [ ] Menu principal selon le rôle
- [x] Une route par écran
- [x] Page d'accueil
- [x] Fil d'Ariane
- [x] Page 404 (réponse 404 native de Flight)
- [x] Bouton retour cohérent, pas de liens morts

## 9. Profil et paramètres
- [x] Modifier le nom
- [ ] Modifier l'e-mail (e-mail re-vérifié)
- [x] Changer le mot de passe (ancien exigé)
- [ ] Langue
- [ ] Préférences (ex. nombre de lignes par page) conservées en base
- [x] Rôle non modifiable depuis le profil
- [x] Nom et mot de passe regroupés sur une page

## 10. Retour utilisateur
- [ ] Message de succès après chaque action
- [ ] Message d'erreur lisible (pas d'erreur technique brute)
- [ ] Indicateur de chargement (avec fin / timeout)
- [ ] État « liste vide »
- [ ] Notifications (toast) qui restent assez longtemps
- [ ] Ne pas signaler par la couleur seule (icône + texte)

## Recette finale
- [ ] Parcours admin complet (voir tout, corbeille, suppression définitive)
- [ ] Appel direct d'une route d'API sans droit refusé

---

# PARTIE 2 — MIHAJA

## 4. Liste des tâches
- [ ] Tableau (titre, statut, priorité, échéance, propriétaire)
- [ ] Tri par colonne (sur toutes les données, pas la page courante)
- [ ] Recherche (avec délai/debounce)
- [ ] Filtres : statut, priorité, propriétaire (admin)
- [ ] Pagination côté serveur
- [ ] Filtres conservés au retour depuis le détail
- [ ] Message « aucune tâche » si liste vide

## 5. Détail d'une tâche
- [ ] Informations principales
- [ ] Commentaires liés (ajout/liste)
- [ ] Historique des changements de statut
- [ ] Actions possibles selon les droits (modifier, supprimer)
- [ ] Retour vers la liste
- [ ] Gestion d'un id inexistant (404)
- [ ] Éviter le N+1 (charger tâche + commentaires + historique proprement)
- [ ] URL partageable

## 6. Formulaire (créer / modifier)
- [ ] Champs typés : titre, description, priorité (select), échéance (date), statut
- [ ] Valeurs par défaut (statut = « à faire », priorité = « moyenne »)
- [ ] Validation côté client **et** serveur
- [ ] Messages d'erreur précis par champ
- [ ] Saisie conservée après erreur
- [ ] Anti double envoi (bouton désactivé)
- [ ] Boutons Enregistrer / Annuler
- [ ] Écriture dans `task_history` si le statut change

## 7. Suppression
- [ ] Confirmation avant suppression
- [ ] Suppression logique (`deleted_at`)
- [ ] Corbeille (liste des tâches supprimées)
- [ ] Restauration
- [ ] Suppression définitive (admin seulement)
- [ ] Contrôle de droit côté serveur
- [ ] Gérer les commentaires liés (pas d'orphelins, cascade maîtrisée)
- [ ] Journal dans `audit_log`

## 8. Tableau de bord
- [ ] Indicateurs : total, à faire, en cours, terminées
- [ ] Tâches en retard
- [ ] Terminées cette semaine
- [ ] Graphique par statut (camembert ou barres)
- [ ] Choix de la période
- [ ] Alerte : échéances proches
- [ ] Raccourcis (nouvelle tâche, voir les retards)
- [ ] Totaux identiques à ceux de la liste
- [ ] Date de mise à jour affichée

## Recette finale
- [ ] Parcours membre complet (inscription → tâche → commentaire → suppression → restauration)
- [ ] Un membre ne peut pas ouvrir la tâche d'un autre via l'URL
- [ ] Rafraîchissement de page : état conservé
