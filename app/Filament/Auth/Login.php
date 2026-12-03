<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use Illuminate\Support\Facades\DB;

class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    public array $databaseSettingsData = [];

    public bool $showDatabaseSettings = false;

    #[\Filament\Support\Components\Attributes\Unexposed]
    public function mount(): void
    {
        parent::mount();

        $this->databaseSettingsForm->fill([
            'db_connection' => config('database.default'),
            'db_host' => config('database.connections.sqlsrv.host'),
            'db_port' => config('database.connections.sqlsrv.port'),
            'db_database' => config('database.connections.sqlsrv.database'),
            'db_username' => config('database.connections.sqlsrv.username'),
        ]);
    }

    #[\Filament\Support\Components\Attributes\Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getRememberFormComponent(),
        ])->statePath('data');
    }

    #[\Filament\Support\Components\Attributes\Unexposed]
    public function databaseSettingsForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('db_connection')
                ->label('DB_CONNECTION')
                ->options(['sqlsrv' => 'SQL Server'])
                ->required(),
            TextInput::make('db_host')->label('DB_HOST')->required(),
            TextInput::make('db_port')->label('DB_PORT')->numeric()->required(),
            TextInput::make('db_database')->label('DB_DATABASE')->required(),
            TextInput::make('db_username')->label('DB_USERNAME')->required(),
            TextInput::make('db_password')
                ->label('DB_PASSWORD')
                ->password()
                ->revealable()
                ->placeholder('Leave blank to keep the current password.')
                ->default(''),
        ])->statePath('databaseSettingsData');
    }

    public function saveDatabaseSettings(): void
    {
        $data = $this->databaseSettingsForm->getState();
        $settings = [
            'DB_CONNECTION' => $data['db_connection'],
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => filled($data['db_password'] ?? null)
                ? $data['db_password']
                : config('database.connections.sqlsrv.password'),
        ];

        $this->persistDatabaseSettings($settings);

        config([
            'database.default' => $settings['DB_CONNECTION'],
            'database.connections.sqlsrv.host' => $settings['DB_HOST'],
            'database.connections.sqlsrv.port' => $settings['DB_PORT'],
            'database.connections.sqlsrv.database' => $settings['DB_DATABASE'],
            'database.connections.sqlsrv.username' => $settings['DB_USERNAME'],
            'database.connections.sqlsrv.password' => $settings['DB_PASSWORD'],
        ]);
        DB::purge('sqlsrv');

        $this->showDatabaseSettings = false;

        Notification::make()
            ->title('Database settings saved.')
            ->success()
            ->send();
    }

    public function authenticate(): ?LoginResponse
    {
        return parent::authenticate();
    }


    /**
     * @param  array<string, string>  $settings
     */
    private function persistDatabaseSettings(array $settings): void
    {
        $path = base_path('.env');
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException('Unable to read the .env file.');
        }

        foreach ($settings as $key => $value) {
            $line = $key . '=' . $this->quoteEnvironmentValue($value);
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

            if (preg_match($pattern, $contents)) {
                $contents = preg_replace($pattern, $line, $contents, 1);
            } else {
                $contents .= (str_ends_with($contents, "\n") || $contents === '' ? '' : PHP_EOL) . $line . PHP_EOL;
            }
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Unable to save database settings to .env.');
        }
    }

    private function quoteEnvironmentValue(string $value): string
    {
        return '"' . str_replace(
            ['\\', '"', '$', "\n", "\r"],
            ['\\\\', '\\"', '\\$', '\\n', '\\r'],
            $value,
        ) . '"';
    }


    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Username')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
            'is_active' => true,
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'data.username' => 'These credentials do not match our records.',
        ]);
    }
}
