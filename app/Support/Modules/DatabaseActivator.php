<?php

namespace App\Support\Modules;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Module;
use Throwable;

/**
 * Stores module on/off state in the `module_statuses` table so modules can be
 * toggled from the System panel instead of editing a file on the server.
 *
 * A module with no row uses `base.modules.enabled_by_default`. The same
 * default applies when the table does not exist yet (fresh install, tests
 * booting before migrations), so module migrations can still be discovered.
 */
class DatabaseActivator implements ActivatorInterface
{
    private const TABLE = 'module_statuses';

    /** @var array<string, bool>|null */
    private ?array $statuses = null;

    public function __construct(private readonly Container $app) {}

    public function enable(Module $module): void
    {
        $this->setActiveByName($module->getName(), true);
    }

    public function disable(Module $module): void
    {
        $this->setActiveByName($module->getName(), false);
    }

    public function hasStatus(Module|string $module, bool $status): bool
    {
        $name = $module instanceof Module ? $module->getName() : $module;

        return ($this->statuses()[$name] ?? $this->defaultStatus()) === $status;
    }

    public function setActive(Module $module, bool $active): void
    {
        $this->setActiveByName($module->getName(), $active);
    }

    public function setActiveByName(string $name, bool $active): void
    {
        DB::table(self::TABLE)->updateOrInsert(
            ['name' => $name],
            ['enabled' => $active, 'updated_at' => now(), 'created_at' => now()],
        );

        $this->statuses = null;
    }

    public function delete(Module $module): void
    {
        DB::table(self::TABLE)->where('name', $module->getName())->delete();

        $this->statuses = null;
    }

    public function reset(): void
    {
        DB::table(self::TABLE)->delete();

        $this->statuses = null;
    }

    /**
     * @return array<string, bool>
     */
    private function statuses(): array
    {
        if ($this->statuses !== null) {
            return $this->statuses;
        }

        try {
            /** @var array<string, bool> $statuses */
            $statuses = DB::table(self::TABLE)
                ->pluck('enabled', 'name')
                ->map(fn ($enabled): bool => (bool) $enabled)
                ->all();

            return $this->statuses = $statuses;
        } catch (Throwable) {
            // Table not migrated yet. Do not memoise, so the real statuses are
            // picked up as soon as the table exists.
            return [];
        }
    }

    private function defaultStatus(): bool
    {
        return (bool) $this->app['config']->get('base.modules.enabled_by_default', true);
    }
}
