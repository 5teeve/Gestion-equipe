# Préférences utilisateur Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Persister par compte le choix français/anglais afin de le retrouver après reconnexion dans un autre navigateur, sans changer la langue des libellés de l’application.

**Architecture:** Une table `user_preferences` liée à `users` conserve l’option de langue. Un modèle dédié gère cette ligne et `/preferences` permet à l’utilisateur connecté de changer son choix. La sélection Français/Anglais est mémorisée, mais les libellés de l’application restent en français.

**Tech Stack:** PHP 8, FlightPHP, PDO/SQLite et MySQL, vues PHP, PHPUnit.

## Global Constraints

- Utiliser des requêtes SQL préparées et conserver les préférences par identifiant de compte, jamais seulement en session.
- Mettre à jour les schémas complets SQLite et MySQL appariés; ne pas ajouter de migration incrémentale.
- Réutiliser le jeton CSRF de session pour la sauvegarde des préférences.
- Ne pas traduire les données métier saisies par les utilisateurs.
- L’utilisateur réalise lui-même les commits.

---

## Fichiers concernés

- `migrations/20261208120000_migration.sql` et `migrations/20261208120000_migration.mysql.sql` : table des préférences et contraintes.
- `app/Models/UserPreference.php` : lecture/écriture du choix par `user_id`, valeur française par défaut et validation.
- `app/Controllers/PreferencesController.php` : affichage et sauvegarde authentifiés avec validation CSRF.
- `app/config/routes.php` : routes authentifiées pour afficher et sauvegarder les préférences.
- `app/views/preferences.php` et les deux menus de navigation : formulaire de préférences et lien vers la page.
- `Avancement_binome_niveau3_partie2.md` : statut de l’étape 3 et explication du choix de langue mémorisé.
- Tests temporaires sous `tests/Unit/` : supprimés après la vérification, conformément à la demande antérieure de l’utilisateur.

### Task 1: Persist preferences by account

**Files:**
- Modify: `migrations/20261208120000_migration.sql`
- Modify: `migrations/20261208120000_migration.mysql.sql`
- Create: `app/Models/UserPreference.php`
- Create then remove after verification: `tests/Unit/UserPreferenceTest.php`

**Interface:**
- `UserPreference::findForUser(int $userId): array{language: string, notifications_enabled: bool}` returns French and enabled defaults when no row exists.
- `UserPreference::saveForUser(int $userId, string $language, bool $notificationsEnabled): bool` accepts only `fr` or `en`, and writes only the identified account’s row.

- [ ] **Step 1: Write the failing model tests.** Create an in-memory SQLite database with `users` and `user_preferences`; assert missing preferences default to `fr`, saved language values round-trip, invalid language is rejected, and two user IDs remain isolated.
- [ ] **Step 2: Run the focused test and confirm the expected failure.** Run `vendor/bin/phpunit tests/Unit/UserPreferenceTest.php`; expected failure is the missing `UserPreference` class/methods.
- [ ] **Step 3: Add paired schema tables.** Use `user_id` as primary key and foreign key with `ON DELETE CASCADE`; constrain language to `fr`/`en` and default it to `fr`.
- [ ] **Step 4: Implement `UserPreference`.** Extend `flight\ActiveRecord`, keep the injected PDO connection for prepared queries, return defaults for absent rows, validate IDs and language, then insert or update the account row.
- [ ] **Step 5: Run the focused test and confirm it passes.** Run `vendor/bin/phpunit tests/Unit/UserPreferenceTest.php`; expected result: all preference persistence assertions pass.

### Task 2: Create the authenticated preferences page

**Files:**
- Create: `app/Controllers/PreferencesController.php`
- Create: `app/views/preferences.php`
- Modify: `app/config/routes.php`
- Modify: `app/views/partials/navbar.php`
- Modify: `app/views/home.php`
- Create then remove after verification: `tests/Unit/PreferencesControllerTest.php`

**Interface:**
- `PreferencesController::show(): void` renders the current account’s persisted language choice.
- `PreferencesController::update(): void` validates CSRF, accepts `language` values `fr`/`en`, saves by the session user ID, then redirects with a status message.

- [ ] **Step 1: Write failing controller tests.** With an injected Engine, Session, and UserPreference model, assert the form uses the current account’s value, a bad CSRF token prevents writes, and a valid POST saves only the session account’s language.
- [ ] **Step 2: Run focused tests and confirm failure.** Run `vendor/bin/phpunit tests/Unit/PreferencesControllerTest.php`; expected failure is the missing controller.
- [ ] **Step 3: Add authenticated GET/POST routes.** Register `/preferences` and POST `/preferences` inside the existing authenticated route group.
- [ ] **Step 4: Implement the controller and view.** Reuse the profile controller’s session CSRF pattern; escape output; include French and English options and accessible success/error text. State clearly that the selected option is saved while interface labels stay French.
- [ ] **Step 5: Add the preferences link.** Add it to the shared navbar and the separately rendered dashboard navbar, with the current-page indicator where available.
- [ ] **Step 6: Run focused tests and confirm they pass.** Run `vendor/bin/phpunit tests/Unit/PreferencesControllerTest.php`.

### Task 3: Update progress document and verify

**Files:**
- Modify: `Avancement_binome_niveau3_partie2.md`
- Remove after verification: `tests/Unit/UserPreferenceTest.php`, `tests/Unit/PreferencesControllerTest.php`

- [ ] **Step 1: Fill only the Step 3 checklist fields.** Set the overview to `En cours`; mark table creation and server storage complete with the actual completion date and ETU 1; leave translated-label, notification, and cross-browser verification items unchecked; state that the French/English choice is saved but labels remain French.
- [ ] **Step 2: Run all project checks.** Run `composer test`, then `composer analyse`; report any unrelated baseline failures without changing unrelated password-reset behavior.
- [ ] **Step 3: Perform the persistence check.** Save English for one user and French for another, start fresh sessions, and confirm each account retrieves its own value.
- [ ] **Step 4: Remove only the temporary test files requested for cleanup.** Delete the two tests created in Tasks 1–2 after their successful runs; retain all production changes.
- [ ] **Step 5: Check final state.** Run `git diff --check`, inspect `git status --short --branch`, and leave all changes uncommitted for the user.
