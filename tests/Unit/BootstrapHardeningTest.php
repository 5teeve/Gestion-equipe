<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Guards the security switches we expect in bootstrap for new projects.
 */
class BootstrapHardeningTest extends TestCase
{
    public function testBootstrapEnablesViewPathRestrictionAndDisablesMethodOverride(): void
    {
        $bootstrap = file_get_contents(dirname(__DIR__, 2) . '/app/config/bootstrap.php');
        $this->assertNotFalse($bootstrap);
        $this->assertStringContainsString("set('flight.allow_method_override', false)", $bootstrap);
        $this->assertStringContainsString("set('flight.views.restrict_to_path', true)", $bootstrap);
    }

    public function testFrontControllerRequiresSecretAndStartsWithSecureBootstrapSettings(): void
    {
        $index = file_get_contents(dirname(__DIR__, 2) . '/public/index.php');
        $this->assertNotFalse($index);
        $this->assertStringContainsString('Dotenv\\Dotenv::createImmutable($projectRoot)->safeLoad()', $index);
        $this->assertStringContainsString("trim(\$appSecret) === ''", $index);
        $this->assertStringContainsString("\$_ENV['SESSION_LIFETIME'] ?? 0", $index);
        $this->assertStringContainsString("'lifetime' => \$sessionLifetime", $index);
        $this->assertStringContainsString("'httponly' => true", $index);
        $this->assertStringContainsString("'samesite' => 'Lax'", $index);
        $this->assertStringContainsString("new PDO('sqlite:' . \$dbPath", $index);
        $this->assertStringContainsString("Flight::register('user'", $index);
        $this->assertStringContainsString('App\\Model\\User::class', $index);
        $this->assertTrue(class_exists(\App\Model\User::class));

        $registrationPosition = strpos($index, "Flight::register('user'");
        $bootstrapPosition = strpos($index, "require \$projectRoot . \$ds . 'app'");
        $this->assertNotFalse($registrationPosition);
        $this->assertNotFalse($bootstrapPosition);
        $this->assertLessThan($bootstrapPosition, $registrationPosition);
    }
}
