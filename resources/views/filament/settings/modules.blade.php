<x-filament-panels::page>
    @if (app()->routesAreCached())
        <x-filament::section heading="Routes are cached">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                A module registers its routes at boot, so a status change only takes effect after
                <code>php artisan optimize</code>.
            </p>
        </x-filament::section>
    @endif

    <x-filament::section>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                        <th class="py-2 pr-4">Module</th>
                        <th class="py-2 pr-4">Version</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4">Priority</th>
                        <th class="py-2 pr-4">Path</th>
                        <th class="py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->getModules() as $module)
                        <tr class="border-b border-gray-100 align-top dark:border-white/5">
                            <td class="py-3 pr-4">
                                <span class="font-medium text-gray-950 dark:text-white">{{ $module['name'] }}</span>
                                <p class="text-gray-500 dark:text-gray-400">{{ $module['description'] }}</p>
                            </td>
                            <td class="py-3 pr-4">{{ $module['version'] }}</td>
                            <td class="py-3 pr-4">
                                <x-filament::badge :color="$module['status'] === 'Enabled' ? 'success' : 'gray'">
                                    {{ $module['status'] }}
                                </x-filament::badge>
                            </td>
                            <td class="py-3 pr-4">{{ $module['priority'] }}</td>
                            <td class="py-3 pr-4"><code>{{ $module['path'] }}</code></td>
                            <td class="py-3">
                                <div class="flex flex-wrap gap-2">
                                    @if ($module['status'] === 'Enabled')
                                        <x-filament::button
                                            size="sm"
                                            color="danger"
                                            wire:click="disable('{{ $module['name'] }}')"
                                            wire:confirm="Disable the {{ $module['name'] }} module?"
                                        >
                                            Disable
                                        </x-filament::button>
                                    @else
                                        <x-filament::button
                                            size="sm"
                                            wire:click="enable('{{ $module['name'] }}')"
                                            wire:confirm="Enable the {{ $module['name'] }} module?"
                                        >
                                            Enable
                                        </x-filament::button>
                                    @endif

                                    @if ($module['hasReadme'])
                                        <x-filament::button size="sm" color="gray" wire:click="openReadme('{{ $module['name'] }}')">
                                            README
                                        </x-filament::button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-3 text-gray-500 dark:text-gray-400">
                                No modules were found in <code>Modules/</code>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
            A module registers its providers at boot, so the switch takes effect on the next request.
        </p>
    </x-filament::section>

    @if ($this->getBrokenModules() !== [])
        <x-filament::section heading="Broken modules">
            <ul class="space-y-2 text-sm">
                @foreach ($this->getBrokenModules() as $name => $reason)
                    <li>
                        <x-filament::badge color="danger">{{ $name }}</x-filament::badge>
                        <span class="text-gray-600 dark:text-gray-300">{{ $reason }}</span>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

    <x-filament::modal id="module-readme" width="2xl">
        <x-slot name="heading">{{ $readmeTitle }}</x-slot>

        <div class="prose prose-sm whitespace-pre-line dark:prose-invert">{{ $readmeBody }}</div>
    </x-filament::modal>
</x-filament-panels::page>
