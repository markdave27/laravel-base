<?php

namespace App\Support\Modules;

use Filament\Panel;
use Nwidart\Modules\Facades\Module;

/**
 * Lets a module add screens to a panel without editing the panel provider.
 *
 * Every enabled module may hold resources, pages and widgets under
 * `app/Filament/<Folder>/{Resources,Pages,Widgets}`, where <Folder> is the
 * panel's folder name ("Admin" or "System").
 */
class ModulePanels
{
    private const COMPONENTS = [
        'Resources' => 'discoverResources',
        'Pages' => 'discoverPages',
        'Widgets' => 'discoverWidgets',
    ];

    public static function discover(Panel $panel, string $folder): Panel
    {
        foreach (Module::allEnabled() as $module) {
            $path = $module->getAppPath().'/Filament/'.$folder;
            $namespace = config('modules.namespace').'\\'.$module->getStudlyName().'\\Filament\\'.$folder;

            foreach (self::COMPONENTS as $type => $method) {
                if (is_dir($path.'/'.$type)) {
                    $panel->{$method}(in: $path.'/'.$type, for: $namespace.'\\'.$type);
                }
            }
        }

        return $panel;
    }
}
