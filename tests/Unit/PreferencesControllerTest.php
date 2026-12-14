<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\PreferencesController;
use App\Models\UserPreference;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class PreferencesControllerTest extends TestCase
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
                 notifications_enabled INTEGER NOT NULL DEFAULT 1,
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             );
             INSERT INTO users (id, nom) VALUES (1, "A");'
        );
    }

    public function testValidCsrfSavesLanguageAndNotificationChoiceForSessionUser(): void
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('user_id', 1)->set('csrf_token', 'valid-token');
        $app = $this->createMockApp((object) [
            'language' => 'en',
            'csrf_token' => 'valid-token',
        ]);
        $app->expects(self::once())->method('redirect')->with('/preferences');

        (new PreferencesController($app, $session, new UserPreference($this->db)))->update();

        self::assertSame(
            'en',
            (new UserPreference($this->db))->findForUser(1)
        );
    }

    public function testInvalidCsrfDoesNotSavePreferences(): void
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('user_id', 1)->set('csrf_token', 'valid-token');
        $app = $this->createMockApp((object) [
            'language' => 'en',
            'csrf_token' => 'wrong-token',
        ]);
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->onlyMethods(['status'])
            ->getMock();
        $response->expects(self::once())->method('status')->with(403);
        $app->method('response')->willReturn($response);

        (new PreferencesController($app, $session, new UserPreference($this->db)))->update();

        self::assertSame(
            'fr',
            (new UserPreference($this->db))->findForUser(1)
        );
    }

    /** @param object $data */
    private function createMockApp($data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'response'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => $data]);
        return $app;
    }
}
