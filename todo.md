# TODO — Gestion de tâches d'équipe

Tables : `users`, `tasks`, `comments` (+ `task_history`, `audit_log`)
Rôles : `admin` (voit tout), `membre` (ses tâches uniquement)

---

## 0. Socle
- [x] Stack : Flight PHP + SQLite — installer Flight (composer), créer la structure (routes, contrôleurs, vues, modèles)
- [x] Fichier SQLite + script de création des tables
- [x] Schéma BDD : `users(id, nom, email, mot_de_passe_hash, role, langue, email_verifie)`
- [x] Schéma BDD : `tasks(id, titre, description, statut, priorite, echeance, proprietaire_id, deleted_at)`
- [x] Schéma BDD : `comments(id, task_id, user_id, contenu, created_at)`
- [x] Schéma BDD : `task_history(id, task_id, user_id, ancien_statut, nouveau_statut, created_at)`
- [x] Schéma BDD : `audit_log(id, user_id, action, cible, created_at)`
- [x] Jeu de données de test (1 admin, 2 membres, ~30 tâches)
- [ ] Secrets en variables d'environnement (jamais dans le code)

## 1. Authentification
- [ ] Inscription (validation, e-mail unique)
- [ ] Hash du mot de passe (bcrypt/argon2)
- [ ] Connexion / déconnexion
- [ ] Session ou JWT **avec expiration**
- [ ] Mot de passe oublié (lien à jeton temporaire)
- [ ] Vérification de l'e-mail
- [ ] Message d'erreur générique (« identifiants incorrects »)
- [ ] Limite de tentatives de connexion

## 2. Autorisation
- [ ] Rôles `admin` / `membre`
- [ ] Pages protégées (redirection vers connexion)
- [ ] Routes d'API protégées (middleware)
- [ ] Droits par action (créer, modifier, supprimer, restaurer)
- [ ] Propriété : un membre ne lit/modifie que ses tâches (contrôle serveur par id)
- [ ] Rôle lu depuis la session, jamais envoyé par le client

## 3. Navigation
- [ ] Menu principal selon le rôle
- [ ] Une route par écran
- [ ] Page d'accueil
- [ ] Fil d'Ariane
- [ ] Page 404
- [ ] Bouton retour cohérent, pas de liens morts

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

## 9. Profil et paramètres
- [ ] Modifier nom / e-mail (e-mail re-vérifié)
- [ ] Changer le mot de passe (ancien exigé)
- [ ] Langue
- [ ] Préférences (ex. nombre de lignes par page) conservées en base
- [ ] Rôle non modifiable depuis le profil
- [ ] Tout regroupé sur une seule page

## 10. Retour utilisateur
- [ ] Message de succès après chaque action
- [ ] Message d'erreur lisible (pas d'erreur technique brute)
- [ ] Indicateur de chargement (avec fin / timeout)
- [ ] État « liste vide »
- [ ] Notifications (toast) qui restent assez longtemps
- [ ] Ne pas signaler par la couleur seule (icône + texte)

---

## Recette finale
- [ ] Parcours membre complet (inscription → tâche → commentaire → suppression → restauration)
- [ ] Parcours admin complet (voir tout, corbeille, suppression définitive)
- [ ] Un membre ne peut pas ouvrir la tâche d'un autre via l'URL
- [ ] Appel direct d'une route d'API sans droit refusé
- [ ] Rafraîchissement de page : état conservé