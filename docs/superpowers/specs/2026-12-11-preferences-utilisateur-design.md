# Conception : préférences utilisateur

## Objectif

Permettre à chaque compte authentifié de choisir une option de langue (français ou anglais). Le choix doit survivre à la déconnexion et à une reconnexion depuis un autre navigateur.

## Décisions

- Stocker une ligne par compte dans `user_preferences`, avec une clé étrangère vers `users` supprimée en cascade et une langue (`fr` ou `en`) par défaut à `fr`.
- Ajouter une page et une route authentifiées `/preferences`. Son formulaire POST utilise le jeton CSRF déjà employé par les formulaires de profil.
- Proposer Français et Anglais dans un sélecteur et conserver le choix en base. Le choix ne change pas la langue des libellés de l’interface, qui restent en français.
- Rendre le lien Préférences visible dans la navigation connectée. La page affiche les deux choix et conserve les valeurs après sauvegarde et reconnexion.
- Mettre à jour les deux schémas complets, SQLite et MySQL, selon les conventions du dépôt.

## Portée de langue

Le formulaire permet de choisir Français ou Anglais et enregistre cette préférence par compte. L’application continue d’afficher ses libellés en français, quelle que soit l’option choisie. Les données métier saisies par les utilisateurs ne sont pas modifiées.

## Validation

- Tests PHPUnit pour la valeur par défaut, la lecture et l’enregistrement isolé du choix de langue par utilisateur, les langues autorisées et la sauvegarde protégée par CSRF.
- Vérification manuelle que deux comptes ont des préférences distinctes et que les choix sont conservés après une nouvelle session.
- Exécuter `composer test` et `composer analyse`, conformément aux instructions du dépôt.

## Hors périmètre

- Traduction des contenus métier et des courriels de sécurité.
