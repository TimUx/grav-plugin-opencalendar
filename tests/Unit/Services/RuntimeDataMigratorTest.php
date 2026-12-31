<?php

declare(strict_types=1);

namespace Grav\Plugin\OpenCalendar\Tests\Unit\Services;

use Grav\Plugin\OpenCalendar\Services\Container;
use Grav\Plugin\OpenCalendar\Services\PluginConfigPatcher;
use Grav\Plugin\OpenCalendar\Services\RuntimeDataMigrator;
use PHPUnit\Framework\TestCase;

final class RuntimeDataMigratorTest extends TestCase
{
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/oc-migrate-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/plugin/data', 0777, true);
        mkdir($this->root . '/user-data', 0777, true);
        mkdir($this->root . '/config', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testMovesSqliteAndCalendarFilesOutOfPlugin(): void
    {
        $plugin = $this->root . '/plugin';
        $userData = $this->root . '/user-data';

        file_put_contents($plugin . '/data/opencalendar.db', 'db');
        file_put_contents($plugin . '/data/opencalendar.db-wal', 'wal');
        file_put_contents($plugin . '/data/station.ics', "BEGIN:VCALENDAR\nEND:VCALENDAR\n");

        // First test only checks file moves + config rewrite (no SQLite open).
        $migrator = new RuntimeDataMigrator($plugin, $userData);
        $result = $migrator->migrate([
            'storage' => ['path' => 'data/opencalendar.db'],
            'sources' => [
                [
                    'name' => 'Station',
                    'type' => 'local',
                    'url' => 'data/station.ics',
                    'enabled' => true,
                ],
            ],
        ]);

        self::assertTrue($result['migrated']);
        self::assertTrue($result['storage_rewritten']);
        self::assertSame(1, $result['sources_rewritten']);
        self::assertSame(
            'user-data://opencalendar/opencalendar.db',
            $result['config']['storage']['path']
        );
        self::assertSame('station.ics', $result['config']['sources'][0]['url']);
        self::assertFileExists($userData . '/opencalendar/opencalendar.db');
        self::assertFileExists($userData . '/opencalendar/opencalendar.db-wal');
        self::assertFileExists($userData . '/opencalendar/station.ics');
        self::assertFileDoesNotExist($plugin . '/data/opencalendar.db');
        self::assertFileDoesNotExist($plugin . '/data/station.ics');
    }

    public function testContainerResolvesRelativeStorageUnderUserData(): void
    {
        $plugin = $this->root . '/plugin';
        $userData = $this->root . '/user-data';

        $container = new Container(
            config: ['storage' => ['path' => 'data/opencalendar.db']],
            pluginPath: $plugin,
            userDataPath: $userData,
        );
        $container->boot();

        self::assertSame(
            $userData . '/opencalendar/opencalendar.db',
            $container->database()->path()
        );
        self::assertSame(
            [$userData . '/opencalendar'],
            $container->localSourceBases()
        );
        self::assertNotContains($plugin, $container->localSourceBases());
    }

    public function testConfigPatcherPersistsCanonicalStoragePath(): void
    {
        $configFile = $this->root . '/config/opencalendar.yaml';
        file_put_contents($configFile, "enabled: true\nstorage:\n  path: data/opencalendar.db\n");

        $plugin = $this->root . '/plugin';
        $userData = $this->root . '/user-data';
        $pdo = new \PDO('sqlite:' . $plugin . '/data/opencalendar.db');
        $pdo->exec('CREATE TABLE probe (id INTEGER PRIMARY KEY)');
        $pdo = null;

        $container = new Container(
            config: [
                'enabled' => true,
                'storage' => ['path' => 'data/opencalendar.db', 'wal_mode' => false],
            ],
            pluginPath: $plugin,
            userDataPath: $userData,
            configFilePath: $configFile,
        );
        $container->boot();

        $patcher = new PluginConfigPatcher($configFile);
        $saved = $patcher->read();
        self::assertSame('user-data://opencalendar/opencalendar.db', $saved['storage']['path']);
        self::assertFileExists($userData . '/opencalendar/opencalendar.db');
        self::assertFileDoesNotExist($plugin . '/data/opencalendar.db');
    }

    public function testKeepsCustomUserDataStoragePath(): void
    {
        $custom = 'user-data://custom/calendar.db';
        $migrator = new RuntimeDataMigrator($this->root . '/plugin', $this->root . '/user-data');
        $result = $migrator->migrate(['storage' => ['path' => $custom]]);

        self::assertFalse($result['storage_rewritten']);
        self::assertSame($custom, $result['config']['storage']['path']);
        self::assertFalse($migrator->isPathInsidePlugin($custom));
    }

    public function testBacksUpWholeSqliteFamilyWhenUserDatabaseExists(): void
    {
        $data = $this->root . '/plugin/data';
        $target = $this->root . '/user-data/opencalendar';
        mkdir($target, 0777, true);
        file_put_contents($target . '/opencalendar.db', 'active');
        file_put_contents($data . '/opencalendar.db', 'legacy');
        file_put_contents($data . '/opencalendar.db-wal', 'legacy-wal');

        (new RuntimeDataMigrator($this->root . '/plugin', $this->root . '/user-data'))
            ->migrate(['storage' => ['path' => 'data/opencalendar.db']]);

        self::assertStringEqualsFile($target . '/opencalendar.db', 'active');
        self::assertFileDoesNotExist($target . '/opencalendar.db-wal');
        $backups = glob($target . '/opencalendar.db.legacy-plugin-????????????') ?: [];
        self::assertCount(1, $backups);
        self::assertStringEqualsFile($backups[0], 'legacy');
        self::assertStringEqualsFile($backups[0] . '-wal', 'legacy-wal');
        self::assertFileDoesNotExist($data . '/opencalendar.db-wal');
    }

    public function testStrayDatabaseKeepsItsWal(): void
    {
        $data = $this->root . '/plugin/data';
        $target = $this->root . '/user-data/opencalendar';
        mkdir($target, 0777, true);
        file_put_contents($target . '/opencalendar.db', 'active');
        file_put_contents($data . '/old.db', 'old');
        file_put_contents($data . '/old.db-wal', 'old-wal');

        (new RuntimeDataMigrator($this->root . '/plugin', $this->root . '/user-data'))->migrate([]);

        self::assertStringEqualsFile($target . '/files/old.db', 'old');
        self::assertStringEqualsFile($target . '/files/old.db-wal', 'old-wal');
    }

    public function testCollidingLocalFileIsKeptAndSourceFollowsIt(): void
    {
        $data = $this->root . '/plugin/data';
        $target = $this->root . '/user-data/opencalendar';
        mkdir($target, 0777, true);
        file_put_contents($target . '/foo.ics', 'existing');
        file_put_contents($data . '/foo.ics', 'legacy');
        file_put_contents($target . '/same.ics', 'same');
        file_put_contents($data . '/same.ics', 'same');

        $result = (new RuntimeDataMigrator($this->root . '/plugin', $this->root . '/user-data'))->migrate([
            'sources' => [
                ['name' => 'Legacy', 'type' => 'local', 'url' => 'data/foo.ics'],
                ['name' => 'Current', 'type' => 'local', 'url' => 'foo.ics'],
                ['name' => 'Same', 'type' => 'local', 'url' => 'data/same.ics'],
            ],
        ]);

        $urls = array_column($result['config']['sources'], 'url');
        self::assertMatchesRegularExpression('/^foo\.legacy-plugin-[0-9a-f]{12}\.ics$/', $urls[0]);
        self::assertStringEqualsFile($target . '/' . $urls[0], 'legacy');
        self::assertSame(['foo.ics', 'same.ics'], [$urls[1], $urls[2]]);
        self::assertStringEqualsFile($target . '/foo.ics', 'existing');
        self::assertFileDoesNotExist($data . '/foo.ics');
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($path);
    }
}
