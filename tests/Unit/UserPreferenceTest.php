<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\UserPreference;
use PDO;
use PHPUnit\Framework\TestCase;

class UserPreferenceTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE users (id INTEGER PRIMARY KEY, nom TEXT NOT NULL);
             CREATE TABLE user_preferences (
                 user_id INTEGER PRIMARY KEY,
                 language VARCHAR(2) NOT NULL DEFAULT "fr",
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             );
             INSERT INTO users (id, nom) VALUES (1, "A"), (2, "B");'
        );
    }

    public function testMissingPreferenceDefaultsToFrench(): void
    {
        self::assertSame('fr', (new UserPreference($this->db))->findForUser(1));
    }

    public function testSavedLanguageRemainsIsolatedByUserAndRejectsUnknownLanguage(): void
    {
        $preferences = new UserPreference($this->db);

        self::assertTrue($preferences->saveForUser(1, 'en'));
        self::assertSame('en', $preferences->findForUser(1));
        self::assertSame('fr', $preferences->findForUser(2));
        self::assertFalse($preferences->saveForUser(1, 'mg'));
        self::assertSame('en', $preferences->findForUser(1));
    }
}
