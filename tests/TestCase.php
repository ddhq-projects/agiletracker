<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * The module statuses every test boots with, written to the scratch file
     * MODULES_STATUSES_FILE points at (see phpunit.xml). The committed
     * modules_statuses.json is never touched by the suite.
     *
     * @var array<string, bool>
     */
    protected array $moduleStatuses = ['Example' => true];

    /**
     * Booting happens before the application exists, so the status file has to be
     * in place first: the package reads it while it discovers modules.
     */
    #[\Override]
    public function createApplication()
    {
        $this->writeModuleStatuses($this->moduleStatuses);

        return parent::createApplication();
    }

    /**
     * Boot the application again with a different set of module statuses.
     *
     * @param  array<string, bool>  $statuses
     */
    protected function useModuleStatuses(array $statuses): void
    {
        $this->moduleStatuses = $statuses;

        $this->refreshApplication();

        // A rebooted application opens a new in-memory database, so the schema
        // migrated during setUp() is gone; rebuild it for the new boot.
        $this->artisan('migrate', ['--force' => true]);
    }

    /**
     * @param  array<string, bool>  $statuses
     */
    private function writeModuleStatuses(array $statuses): void
    {
        $path = (string) ($_ENV['MODULES_STATUSES_FILE'] ?? $_SERVER['MODULES_STATUSES_FILE'] ?? '');

        if ($path === '') {
            return;
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode($statuses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
    }
}
