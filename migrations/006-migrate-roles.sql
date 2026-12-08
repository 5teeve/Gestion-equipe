PRAGMA foreign_keys = OFF;

CREATE TABLE users_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mdp VARCHAR(1000) NOT NULL,
    role VARCHAR(255) NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur'))
);

INSERT INTO users_new (id, nom, email, mdp, role)
SELECT id, nom, email, mdp,
    CASE role
        WHEN 'admin' THEN 'administrateur'
        WHEN 'membre' THEN 'utilisateur'
        ELSE role
    END
FROM users;

DROP TABLE users;
ALTER TABLE users_new RENAME TO users;

PRAGMA foreign_keys = ON;
