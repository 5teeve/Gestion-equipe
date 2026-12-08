# TODO — Gestion d'une papeterie (clients, produits, commandes)

Contexte : une petite papeterie vend des articles (cahiers, stylos, ramettes…) à des clients (élèves, écoles, entreprises). Un employé saisit les commandes.

Stack : Flight PHP + SQLite
Rôles : `visiteur` (non connecté), `utilisateur` (employé), `gestionnaire`, `administrateur`
Entités : `User`, `Customer`, `Category`, `Product`, `Order`, `OrderLine` (+ `AuditLog`)

---

## Modèle de données (à valider avant de coder)

| Table | Colonnes | Remarques |
|---|---|---|
| `users` | id, nom, email (unique), mdp, role | `role` ∈ utilisateur, gestionnaire, administrateur |
| `customers` | id, nom, telephone, email, adresse, deleted_at | suppression logique |
| `categories` | id, nom (unique) | |
| `products` | id, category_id, nom, prix, stock, deleted_at | `prix` ≥ 0, `stock` ≥ 0 (CHECK) |
| `statut` | id, val | « en cours », « payée », « annulée » |
| `orders` | id, customer_id, user_id, id_statut, date_commande, total, deleted_at | `user_id` = employé qui saisit |
| `order_lines` | id, order_id, product_id, quantite, prix_unitaire | le prix est copié dans la ligne, pour ne pas changer d'anciens totaux |
| `order_history` | id, order_id, user_id, ancien_statut_id, nouveau_statut_id, created_at | historique (niveau 3) |
| `audit_log` | id, user_id, action, cible, created_at | journal des actions (niveau 3) |

Relations : un client a plusieurs commandes ; une commande a plusieurs lignes ; chaque ligne concerne un produit ; un produit appartient à une catégorie.

## Droits par rôle (proposition à valider)

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir connexion / inscription | oui | non | non | non |
| Clients : voir, créer, modifier | non | oui | oui | oui |
| Clients : supprimer / restaurer | non | non | oui | oui |
| Produits et catégories : voir | non | oui | oui | oui |
| Produits et catégories : créer, modifier, supprimer | non | non | oui | oui |
| Commandes : créer, voir, modifier (en cours) | non | oui (les siennes) | oui (toutes) | oui (toutes) |
| Commandes : supprimer / restaurer | non | non | oui | oui |
| Tableau de bord | non | non | oui | oui |
| Gestion des comptes et des droits | non | non | non | oui |
| Suppression définitive, journal des actions | non | non | non | oui |

---

# PARTIE 1 — STEEVE

## 0. Socle
- [x] Créer le projet sur github
- [x] Schéma BDD : `users(id, nom, email, mdp, role)`
- [x] Secrets en variables d'environnement (jamais dans le code)
- [x] Remplacer les tables `tasks`, `comments`, `task_history` par `customers`, `categories`, `products`, `orders`, `order_lines`, `order_history`
- [x] Garder `audit_log` et `statut` (nouvelles valeurs de statut)
- [x] Contraintes : `NOT NULL`, `UNIQUE`, `CHECK`, `FOREIGN KEY` (+ `PRAGMA foreign_keys = ON`)
- [ ] Schéma du modèle de données (diagramme)
- [x] Nouveau `seeds.sql` : 1 administrateur, 1 gestionnaire, 2 utilisateurs, ~15 clients, 6 catégories, ~40 produits, ~25 commandes avec lignes
- [x] Modèles : `Customer`, `Category`, `Product`, `Order` (avec ses lignes)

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
- [ ] Mot de passe oublié **par e-mail** (niveau 3) : envoi SMTP, ou mode local justifié dans le README

## 2. Autorisation
- [x] Rôles `admin` / `membre`
- [x] Pages protégées (redirection vers connexion)
- [x] Routes d'API protégées (middleware)
- [x] Droits par action (créer, modifier, supprimer, restaurer)
- [x] Rôle lu depuis la session, jamais envoyé par le client
- [x] Passer à **4 rôles** : changer le `CHECK` de `users.role`, migrer les comptes existants, inscription = `utilisateur`
- [x] Pages d’authentification réservées aux visiteurs; comptes réservés aux administrateurs
- [x] Appliquer les droits aux routes clients, produits, commandes et tableau de bord dans le middleware
- [x] Propriété : un utilisateur ne modifie que ses commandes en cours (contrôle serveur par id)
- [x] Page **gestion des comptes** (administrateur) : liste et changement de rôle
- [x] Désactivation de compte
- [x] Un administrateur ne peut pas se retirer son propre rôle

## 3. Navigation
- [ ] Menu principal selon les 4 rôles
- [x] Une route par écran
- [x] Page d'accueil
- [x] Fil d'Ariane
- [x] Page 404 (réponse 404 native de Flight)
- [x] Bouton retour cohérent, pas de liens morts

## 9. Profil et paramètres
- [x] Modifier le nom
- [x] Changer le mot de passe (ancien exigé)
- [x] Rôle non modifiable depuis le profil
- [x] Nom et mot de passe regroupés sur une page
- [ ] Décider et justifier : changer l'e-mail demande-t-il une vérification supplémentaire ?

## 10. Retour utilisateur
- [x] Messages de succès et d'erreur pour les actions d'authentification et de profil
- [x] Erreurs lisibles avec indication textuelle
- [x] Indicateur de chargement réactivé après 12 secondes
- [x] Toast de succès visible 7 secondes, fermeture manuelle possible
- [x] Icône et texte accompagnent la couleur des messages
- [ ] États « liste vide » pour clients, produits et commandes
- [ ] Pour chaque écran : chargement, vide, succès, erreur
- [ ] Aucun détail technique affiché en erreur hors développement

## Recette finale
- [ ] Parcours administrateur complet (comptes, corbeille, suppression définitive, journal)
- [ ] Appel direct d'une route d'API sans droit refusé
- [ ] Démonstration : s'inscrire → créer un client et une commande → filtrer une liste → tenter une action interdite → supprimer avec confirmation → consulter le tableau de bord

---

# PARTIE 2 — MIHAJA

## 4. Liste (clients, produits, commandes)
- [x] Liste des **clients** (niveau 1) : tableau, pagination serveur, recherche
- [x] Liste des **produits** : tri par colonne, filtre par catégorie, recherche
- [x] Liste des **commandes** : tri, filtre par statut, client et période
- [x] Tri sur toutes les données (pas la page courante)
- [x] Recherche avec délai (debounce)
- [ ] Filtres conservés au retour depuis le détail
- [x] Message « aucun résultat » si liste vide

## 5. Détail
- [ ] Fiche **client** avec ses commandes
- [ ] Fiche **commande** avec ses lignes, le total et l'historique des statuts
- [ ] Fiche **produit** (catégorie, prix, stock)
- [ ] Gestion d'un id inexistant (404)
- [ ] Éviter le N+1 : lignes et produits d'une commande chargés en une requête
- [ ] Actions affichées selon les droits
- [ ] Retour vers la liste, URL partageable

## 6. Formulaire (créer / modifier)
- [ ] Formulaire client (nom, téléphone, e-mail, adresse)
- [ ] Formulaire produit (catégorie, nom, prix, stock)
- [ ] Formulaire commande avec **plusieurs lignes** : ajout/retrait de lignes, total recalculé **côté serveur**
- [ ] Vérifier le stock disponible à l'enregistrement d'une commande
- [ ] Valeurs par défaut (statut = « en cours », date du jour)
- [ ] Validation côté client **et** serveur, messages d'erreur précis par champ
- [ ] Saisie conservée après erreur
- [ ] Anti double envoi (bouton désactivé)
- [ ] Boutons Enregistrer / Annuler
- [ ] Écriture dans `order_history` quand le statut change

## 7. Suppression
- [ ] Confirmation avant suppression
- [ ] Suppression logique (`deleted_at`) pour clients, produits et commandes
- [ ] Corbeille et restauration (niveau 3)
- [ ] Suppression définitive (administrateur seulement)
- [ ] Décider et justifier : un client qui a des commandes → suppression logique ou refus
- [ ] Décider et justifier : un produit déjà présent dans des commandes → suppression logique ou refus
- [ ] Contrôle de droit côté serveur
- [ ] Journal dans `audit_log`

## 8. Tableau de bord
- [ ] Indicateurs : chiffre d'affaires du mois, nombre de commandes, produits en rupture ou presque, nouveaux clients
- [ ] Un graphique (ex. chiffre d'affaires par mois en barres) et un second si utile (commandes par statut)
- [ ] Choix de la période
- [ ] Alerte : produits sous un seuil de stock
- [ ] Raccourcis (nouvelle commande, nouveau client)
- [ ] Totaux identiques à ceux des listes
- [ ] Date de mise à jour affichée
- [ ] Justifier le type de graphique choisi

## Recette finale
- [ ] Parcours utilisateur complet (inscription → client → commande → suppression → restauration)
- [ ] Un utilisateur ne peut pas ouvrir ni modifier la commande d'un autre via l'URL
- [ ] Rafraîchissement de page : état conservé

---

# PARTIE COMMUNE — livrables du binôme

Les deux membres participent à tout et doivent savoir présenter l'ensemble.

## Dépôt et code
- [ ] README : contexte, installation, comptes de démo, tableau des droits, choix techniques justifiés
- [ ] Script SQL du schéma + jeu de données de démonstration
- [ ] Application fonctionnelle (niveaux 1 et 2 minimum, niveau 3 si le temps le permet)

## Note de recherche
- [ ] 3 à 5 lignes par piste du cahier, avec au moins une source fiable
- [ ] Chaque valeur chiffrée (taille, contraste, durée) appuyée sur une source citée
- [ ] Chaque choix technique justifié (Flight, SQLite, PDO, bcrypt, sessions…)
- [ ] Section « points ouverts ou non résolus »

## Design d'interface
- [ ] Persona et parcours utilisateur (ex. employé qui saisit une commande au comptoir)
- [ ] Organisation du menu
- [ ] Charte graphique, grille, échelle d'espacement, hiérarchie typographique
- [ ] Contraste minimal et taille des zones tactiles (avec source)
- [ ] Mini design system et états des composants
- [ ] Maquettes de l'interface
- [ ] Test d'usage avec quelques utilisateurs
