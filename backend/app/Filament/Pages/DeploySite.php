<?php

namespace App\Filament\Pages;

use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DeploySite extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?string $navigationLabel = 'Деплой на хостинг';

    protected static ?string $title = 'Деплой на хостинг';

    protected static ?string $slug = 'deploy';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.deploy-site';

    public string $deployState = 'idle';

    public string $deployStateLabel = 'Готово к запуску';

    public string $deployStateColor = 'gray';

    public ?string $deployMode = null;

    public ?string $deployRequestedBy = null;

    public ?string $deployStartedAt = null;

    public ?string $deployFinishedAt = null;

    public ?int $deployExitCode = null;

    public string $deployLog = '';

    public bool $deployRunning = false;

    public bool $queueAvailable = true;

    public string $queueError = '';

    public function mount(): void
    {
        $this->refreshStatus();
    }

    public function refreshStatus(): void
    {
        $dir = $this->queueDir();
        $this->queueAvailable = is_dir($dir) && is_writable($dir);
        $this->queueError = $this->queueAvailable
            ? ''
            : "Каталог очереди недоступен для записи: {$dir}";

        $status = [];

        if (is_file($dir . '/status.json')) {
            $decoded = json_decode((string) file_get_contents($dir . '/status.json'), true);

            if (is_array($decoded)) {
                $status = $decoded;
            }
        }

        // Заявка уже создана, но worker ещё не успел взять её в работу.
        if (is_file($dir . '/request.json')) {
            $status['state'] = 'queued';
        }

        $this->deployState = is_string($status['state'] ?? null) ? $status['state'] : 'idle';
        $this->deployMode = is_string($status['mode'] ?? null) ? $status['mode'] : null;
        $this->deployRequestedBy = is_string($status['requested_by'] ?? null) ? $status['requested_by'] : null;
        $this->deployStartedAt = $this->formatTimestamp($status['started_at'] ?? null);
        $this->deployFinishedAt = $this->formatTimestamp($status['finished_at'] ?? null);
        $this->deployExitCode = is_int($status['exit_code'] ?? null) ? $status['exit_code'] : null;

        [$this->deployStateLabel, $this->deployStateColor] = match ($this->deployState) {
            'queued' => ['В очереди', 'warning'],
            'running' => ['Выполняется', 'info'],
            'success' => ['Успешно', 'success'],
            'failed' => ['Ошибка', 'danger'],
            default => ['Готово к запуску', 'gray'],
        };

        $this->deployRunning = in_array($this->deployState, ['queued', 'running'], true);
        $this->deployLog = $this->tailLog($dir . '/last.log');
    }

    public function queueDeploy(string $mode): void
    {
        if (! in_array($mode, ['deploy', 'dry-run'], true)) {
            return;
        }

        $dir = $this->queueDir();
        $this->refreshStatus();

        if (! $this->queueAvailable) {
            Notification::make()
                ->title('Очередь деплоя недоступна')
                ->body($this->queueError)
                ->danger()
                ->send();

            return;
        }

        if ($this->deployRunning) {
            Notification::make()
                ->title('Деплой уже выполняется')
                ->body('Дождитесь завершения текущей задачи — вторая заявка не нужна.')
                ->warning()
                ->send();

            return;
        }

        $payload = [
            'mode' => $mode,
            'requested_by' => (string) (auth()->user()?->email ?? 'admin'),
            'requested_at' => gmdate('c'),
        ];

        $tmp = $dir . '/request.json.' . bin2hex(random_bytes(4));
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false || file_put_contents($tmp, $json . "\n") === false) {
            Notification::make()
                ->title('Не удалось создать заявку')
                ->body("Проверьте права на каталог {$dir}.")
                ->danger()
                ->send();

            return;
        }

        @chmod($tmp, 0666);

        if (! @rename($tmp, $dir . '/request.json')) {
            @unlink($tmp);

            Notification::make()
                ->title('Не удалось поставить деплой в очередь')
                ->body("Проверьте права на каталог {$dir}.")
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title($mode === 'dry-run' ? 'Проверка поставлена в очередь' : 'Деплой поставлен в очередь')
            ->body('Задачу выполнит systemd-сервис на хосте; журнал появится ниже через несколько секунд.')
            ->success()
            ->send();

        $this->refreshStatus();
    }

    private function queueDir(): string
    {
        return rtrim((string) config('deploy.queue_dir', '/app/deploy-queue'), '/');
    }

    private function formatTimestamp(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->timezone('Europe/Moscow')->format('d.m.Y H:i:s');
        } catch (\Throwable) {
            return $value;
        }
    }

    private function tailLog(string $path): string
    {
        if (! is_file($path)) {
            return '';
        }

        $contents = (string) file_get_contents($path);
        $lines = preg_split('/\R/', $contents) ?: [];

        return implode("\n", array_slice($lines, -250));
    }
}
