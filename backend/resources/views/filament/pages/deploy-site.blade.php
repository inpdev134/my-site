<x-filament-panels::page>
    <div wire:poll.4s="refreshStatus" class="space-y-6">
        @if (! $queueAvailable)
            <x-filament::section>
                <x-slot name="heading">Очередь деплоя недоступна</x-slot>

                <p class="text-sm text-danger-600 dark:text-danger-400">
                    {{ $queueError }}
                </p>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Убедитесь, что каталог <code>deploy/.deploy-queue</code> существует и доступен
                    контейнеру <code>admin</code> (он примонтирован в <code>/app/deploy-queue</code>).
                </p>
            </x-filament::section>
        @endif

        <x-filament::section>
            <x-slot name="heading">Статус</x-slot>
            <x-slot name="description">
                Кнопка ставит задачу в очередь. Саму сборку и заливку выполняет
                systemd-сервис на хосте: там есть Docker, SSH-ключ и rsync.
            </x-slot>

            <div class="flex flex-wrap items-center gap-3">
                <x-filament::badge :color="$deployStateColor">
                    {{ $deployStateLabel }}
                </x-filament::badge>

                @if ($deployMode)
                    <span class="text-sm text-gray-600 dark:text-gray-300">
                        Режим:
                        <strong>{{ $deployMode === 'dry-run' ? 'проверка без заливки' : 'заливка на хостинг' }}</strong>
                    </span>
                @endif
            </div>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                @if ($deployRequestedBy)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Запросил</dt>
                        <dd class="font-medium text-gray-950 dark:text-white">{{ $deployRequestedBy }}</dd>
                    </div>
                @endif

                @if ($deployStartedAt)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Начало (МСК)</dt>
                        <dd class="font-medium text-gray-950 dark:text-white">{{ $deployStartedAt }}</dd>
                    </div>
                @endif

                @if ($deployFinishedAt)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Окончание (МСК)</dt>
                        <dd class="font-medium text-gray-950 dark:text-white">{{ $deployFinishedAt }}</dd>
                    </div>
                @endif

                @if ($deployExitCode !== null)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Код выхода</dt>
                        <dd class="font-medium text-gray-950 dark:text-white">{{ $deployExitCode }}</dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Запуск</x-slot>

            <div class="flex flex-wrap gap-3">
                <x-filament::button
                    wire:click="queueDeploy('deploy')"
                    wire:loading.attr="disabled"
                    :disabled="$deployRunning || ! $queueAvailable"
                    icon="heroicon-o-cloud-arrow-up"
                >
                    Залить на хостинг
                </x-filament::button>

                <x-filament::button
                    wire:click="queueDeploy('dry-run')"
                    wire:loading.attr="disabled"
                    :disabled="$deployRunning || ! $queueAvailable"
                    color="gray"
                    icon="heroicon-o-beaker"
                >
                    Проверка без заливки (dry-run)
                </x-filament::button>
            </div>

            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                «Залить на хостинг» собирает сайт, заливает <code>public/</code> и приёмщик заявок
                на reg.ru и проверяет страницы. Dry-run собирает сайт и показывает,
                что было бы залито, не меняя хостинг.
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Журнал</x-slot>

            <pre class="max-h-[32rem] overflow-auto whitespace-pre-wrap break-words rounded-lg bg-gray-950 p-4 text-xs leading-relaxed text-gray-100">{{ $deployLog ?: 'Запусков ещё не было.' }}</pre>
        </x-filament::section>
    </div>
</x-filament-panels::page>
