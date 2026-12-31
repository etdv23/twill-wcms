<?php

namespace Etdv\Wcms\Tests;

use A17\Twill\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use PDO;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private static bool $databaseEnsured = false;

    /**
     * Boots the host application and refuses to continue unless the default
     * connection targets a dedicated `_testing` database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_testing')) {
            throw new RuntimeException("Refusing to run the twill-wcms suite against [{$database}]: the database name must end in _testing.");
        }

        if (! self::$databaseEnsured) {
            $this->ensureDatabaseExists($connection, $database);
            self::$databaseEnsured = true;
        }

        return $app;
    }

    protected function actingAsTwillSuperadmin(): User
    {
        $user = User::query()->forceCreate([
            'name' => 'WCMS test admin',
            'email' => 'wcms-test-'.strtolower(str()->random(12)).'@example.com',
            'role' => 'SUPERADMIN',
            'published' => true,
            'registered_at' => now(),
        ]);

        $this->actingAs($user, 'twill_users');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function twillRequest(string $method, string $uri, array $data = [], bool $json = true): TestResponse
    {
        $url = '/'.trim((string) config('twill.admin_app_path'), '/').'/'.ltrim($uri, '/');

        return $json
            ? $this->json($method, $url, $data, ['X-Requested-With' => 'XMLHttpRequest'])
            : $this->call($method, $url, $data, [], [], ['HTTP_ACCEPT' => 'text/html']);
    }

    /**
     * Twill controllers capture the request when constructed, so every request needs fresh controllers.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        foreach ($this->app['router']->getRoutes()->getRoutes() as $route) {
            $route->flushController();
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function ensureDatabaseExists(string $connection, string $database): void
    {
        $config = config("database.connections.{$connection}");
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s', $config['host'], $config['port']),
            $config['username'],
            $config['password'],
        );
        $pdo->exec(sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s', $database, $config['charset'], $config['collation']));
    }
}
