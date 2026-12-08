CREATE TABLE IF NOT EXISTS statut (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    val VARCHAR(255) NOT NULL UNIQUE
);

INSERT OR IGNORE INTO statut (id, val) VALUES
    (1, 'en cours'),
    (2, 'payée'),
    (3, 'annulée');
