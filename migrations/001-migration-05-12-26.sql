PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mdp VARCHAR(1000) NOT NULL,
    role VARCHAR(255) NOT NULL DEFAULT 'membre'
        CHECK (role IN ('admin', 'membre'))
);

CREATE TABLE statut (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    val VARCHAR(255) NOT NULL UNIQUE
);

CREATE TABLE tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre VARCHAR(255) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    id_statut INTEGER NOT NULL DEFAULT 1,
    echeance DATETIME NULL,
    proprietaire_id INTEGER NOT NULL,
    deleted_at DATETIME NULL,

    FOREIGN KEY (proprietaire_id) REFERENCES users(id),
    FOREIGN KEY (id_statut) REFERENCES statut(id)
);

CREATE TABLE comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tasks_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    contenu VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (tasks_id) REFERENCES tasks(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE task_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tasks_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    ancien_statut_id INTEGER NULL,
    nouveau_statut_id INTEGER NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (tasks_id) REFERENCES tasks(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (ancien_statut_id) REFERENCES statut(id),
    FOREIGN KEY (nouveau_statut_id) REFERENCES statut(id)
);

CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    action VARCHAR(255) NOT NULL,
    cible VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
);

INSERT INTO statut (val) VALUES ('à faire'), ('en cours'), ('terminée');