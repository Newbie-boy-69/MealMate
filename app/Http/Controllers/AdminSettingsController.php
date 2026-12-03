<?php

namespace App\Http\Controllers;

use App\Support\SystemSettings;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminSettingsController extends Controller
{
    private const BACKUP_FORMAT = 'mealmate-database-backup';

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        return response()->json([
            'settings' => SystemSettings::all(),
            'database' => $this->databaseStatus(),
            'backups' => $this->backupHistory(),
            'about' => [
                'application_name' => config('app.name', 'MealMate'),
                'version' => config('app.version', 'Development build'),
                'development_team' => 'MealMate Development Team',
                'technology_stack' => 'Laravel '.app()->version().' · PHP '.PHP_VERSION.' · '.strtoupper(DB::connection()->getDriverName()),
                'copyright' => '© '.date('Y').' MealMate',
                'environment' => app()->environment(),
            ],
        ]);
    }

    public function reservationOptions(Request $request)
    {
        abort_unless($request->user()?->is_active, 401);

        return response()->json(['options' => SystemSettings::reservationOptions()]);
    }

    public function update(Request $request)
    {
        $this->authorizeAdmin($request);

        $category = $request->input('category');
        $timezoneList = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);
        $times = $this->reservationTimeOptions();
        $rules = match ($category) {
            'general' => [
                'system_name' => ['required', 'string', 'max:120'],
                'system_description' => ['required', 'string', 'max:1000'],
                'application_timezone' => ['required', 'string', 'in:'.implode(',', $timezoneList)],
                'support_email' => ['nullable', 'email', 'max:255'],
                'system_logo_url' => ['nullable', 'url:http,https', 'max:2048'],
            ],
            'reservations' => [
                'max_advance_booking_days' => ['required', 'integer', 'min:1', 'max:365'],
                'cancellation_rule' => ['required', 'in:pending_only,pending_confirmed'],
                'cancellation_cutoff_hours' => ['required', 'integer', 'min:0', 'max:720'],
                'reservation_start_time' => ['required', 'string', 'in:'.implode(',', $times)],
                'reservation_end_time' => ['required', 'string', 'in:'.implode(',', $times)],
                'min_reservation_quantity' => ['required', 'integer', 'min:1', 'max:500'],
                'max_reservation_quantity' => ['required', 'integer', 'min:1', 'max:500'],
                'reservation_workflow' => ['required', 'in:standard,confirmation_only'],
            ],
            'notifications' => [
                'notify_provider_applications' => ['required', 'boolean'],
                'notify_new_reservations' => ['required', 'boolean'],
                'notify_reservation_cancellations' => ['required', 'boolean'],
                'notify_account_deactivation' => ['required', 'boolean'],
            ],
            'security' => [
                'session_timeout_minutes' => ['required', 'integer', 'min:5', 'max:'.max(5, (int) config('session.lifetime', 120))],
                'password_min_length' => ['required', 'integer', 'min:8', 'max:64'],
                'password_require_mixed_case' => ['required', 'boolean'],
                'password_require_numbers' => ['required', 'boolean'],
                'password_require_symbols' => ['required', 'boolean'],
            ],
            default => throw ValidationException::withMessages([
                'category' => ['Select a valid settings category.'],
            ]),
        };

        $validated = $request->validate(['category' => ['required', 'in:general,reservations,notifications,security'], ...$rules]);
        unset($validated['category']);

        if ($category === 'general') {
            $validated['support_email'] = $validated['support_email'] ?? '';
            $validated['system_logo_url'] = $validated['system_logo_url'] ?? '';
        }

        if ($category === 'reservations') {
            if ($validated['min_reservation_quantity'] > $validated['max_reservation_quantity']) {
                throw ValidationException::withMessages([
                    'max_reservation_quantity' => ['Maximum reservation quantity must be at least the minimum quantity.'],
                ]);
            }

            if ($validated['reservation_start_time'] >= $validated['reservation_end_time']) {
                throw ValidationException::withMessages([
                    'reservation_end_time' => ['Reservation end time must be later than the start time.'],
                ]);
            }
        }

        $settings = DB::transaction(fn () => SystemSettings::save($validated));

        return response()->json([
            'message' => 'Settings saved successfully.',
            'settings' => $settings,
        ]);
    }

    public function changePassword(Request $request)
    {
        $this->authorizeAdmin($request);

        $settings = SystemSettings::all();
        $passwordRule = Password::min((int) $settings['password_min_length']);

        if ($settings['password_require_mixed_case']) {
            $passwordRule->mixedCase();
        }

        if ($settings['password_require_numbers']) {
            $passwordRule->numbers();
        }

        if ($settings['password_require_symbols']) {
            $passwordRule->symbols();
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', $passwordRule],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $validated['password']])->save();
        Auth::logoutOtherDevices($validated['password']);
        $request->session()->regenerate();

        return response()->json(['message' => 'Admin password changed successfully.']);
    }

    public function createBackup(Request $request)
    {
        $this->authorizeAdmin($request);

        try {
            $backup = $this->writeBackup();
        } catch (Throwable $exception) {
            $connection = DB::connection();
            Log::error('Database backup creation failed.', [
                'connection' => $connection->getName(),
                'driver' => $connection->getDriverName(),
                'database' => $connection->getDatabaseName(),
                'table' => null,
                'exception' => $exception::class,
                'sql_state' => $exception instanceof \PDOException ? ($exception->errorInfo[0] ?? null) : null,
            ]);
            report($exception);

            return response()->json(['message' => 'The database backup could not be created.'], 500);
        }

        return response()->json([
            'message' => 'Database backup created successfully.',
            'backup' => $backup,
            'backups' => $this->backupHistory(),
        ], 201);
    }

    public function downloadBackup(Request $request, string $backup)
    {
        $this->authorizeAdmin($request);
        $path = $this->backupPath($backup);

        abort_unless($path && is_file($path), 404);

        return response()->streamDownload(function () use ($path) {
            $stream = fopen($path, 'rb');

            if ($stream === false) {
                abort(404);
            }

            fpassthru($stream);
            fclose($stream);
        }, $backup, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function restoreBackup(Request $request)
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'max:102400', 'mimes:json'],
            'confirmation' => ['required', 'in:RESTORE'],
        ]);

        try {
            $backup = json_decode(file_get_contents($validated['backup_file']->getRealPath()), true, 512, JSON_THROW_ON_ERROR);
            $this->validateBackup($backup, $request->user()->getKey());

            // Keep a snapshot of the current data so the restore can be rolled back manually if needed.
            $this->writeBackup();
            $this->restoreData($backup);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'The backup is invalid or the restore failed. The current database transaction was rolled back.',
            ], 422);
        }

        return response()->json([
            'message' => 'Database backup restored successfully. A pre-restore backup was saved to the private backup history.',
            'backups' => $this->backupHistory(),
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin' && $request->user()?->is_active, 403);
    }

    private function databaseStatus(): array
    {
        try {
            $connection = DB::connection();
            $connection->getPdo();

            return ['status' => 'connected', 'driver' => $connection->getDriverName()];
        } catch (Throwable) {
            return ['status' => 'unavailable', 'driver' => DB::connection()->getDriverName()];
        }
    }

    private function reservationTimeOptions(): array
    {
        $times = [];

        for ($minutes = 7 * 60; $minutes <= (20 * 60) + 30; $minutes += 30) {
            $times[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $times;
    }

    private function backupDirectory(): string
    {
        return storage_path('app/private/mealmate-backups');
    }

    private function backupPath(string $name): ?string
    {
        if (! preg_match('/^backup_\d{8}_\d{6}_[A-Za-z0-9]+\.json$/', $name)) {
            return null;
        }

        return $this->backupDirectory().DIRECTORY_SEPARATOR.$name;
    }

    private function backupTables(): array
    {
        $excluded = [
            'migrations', 'sessions', 'password_reset_tokens', 'cache', 'cache_locks',
            'jobs', 'job_batches', 'failed_jobs', 'telescope_entries', 'pulse_values', 'pulse_entries',
        ];
        $connection = DB::connection();
        // MySQL with a null schema returns tables from every non-system database.
        $schema = in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            ? $connection->getDatabaseName()
            : null;
        $tables = $connection->getSchemaBuilder()->getTableListing($schema, false);

        $tables = array_values(array_filter($tables, fn (string $table) => ! in_array($table, $excluded, true)));
        sort($tables);

        return $tables;
    }

    private function backupSnapshot(): array
    {
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();
        $tables = [];

        foreach ($this->backupTables() as $table) {
            try {
                $columns = $schema->getColumnListing($table);
                $rows = array_map(fn ($row) => (array) $row, $connection->table($table)->get()->all());
                $tables[$table] = ['columns' => $columns, 'rows' => $rows];
            } catch (Throwable $exception) {
                Log::error('Database backup failed while reading a discovered table.', [
                    'connection' => $connection->getName(),
                    'driver' => $connection->getDriverName(),
                    'database' => $connection->getDatabaseName(),
                    'table' => $table,
                    'exception' => $exception::class,
                    'sql_state' => $exception instanceof \Illuminate\Database\QueryException
                        ? ($exception->errorInfo[0] ?? null)
                        : null,
                ]);

                throw new RuntimeException(
                    'Unable to read table ['.$table.'] from database ['.$connection->getDatabaseName().'].',
                    previous: $exception,
                );
            }
        }

        return [
            'format' => self::BACKUP_FORMAT,
            'version' => 1,
            'driver' => $connection->getDriverName(),
            'created_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];
    }

    private function writeBackup(): array
    {
        $directory = $this->backupDirectory();

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to create the private backup directory.');
        }

        $snapshot = DB::transaction(fn () => $this->backupSnapshot(), 3);
        $name = 'backup_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(5)).'.json';
        $path = $directory.DIRECTORY_SEPARATOR.$name;
        $contents = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the private backup file.');
        }

        @chmod($path, 0600);

        return [
            'name' => $name,
            'created_at' => $snapshot['created_at'],
            'tables' => count($snapshot['tables']),
        ];
    }

    private function backupHistory(): array
    {
        $files = glob($this->backupDirectory().DIRECTORY_SEPARATOR.'backup_*.json') ?: [];
        rsort($files, SORT_STRING);

        return array_values(array_map(function (string $path) {
            $data = json_decode((string) @file_get_contents($path), true);

            return [
                'name' => basename($path),
                'created_at' => $data['created_at'] ?? null,
                'tables' => isset($data['tables']) && is_array($data['tables']) ? count($data['tables']) : null,
                'size_bytes' => filesize($path) ?: 0,
            ];
        }, $files));
    }

    private function validateBackup(array $backup, int|string $adminId): void
    {
        $connection = DB::connection();
        $tables = $this->backupTables();

        if (($backup['format'] ?? null) !== self::BACKUP_FORMAT ||
            ($backup['version'] ?? null) !== 1 ||
            ($backup['driver'] ?? null) !== $connection->getDriverName() ||
            ! is_array($backup['tables'] ?? null) ||
            array_keys($backup['tables']) !== $tables) {
            throw ValidationException::withMessages(['backup_file' => ['This backup does not match the current MealMate database.']]);
        }

        $schema = $connection->getSchemaBuilder();

        foreach ($tables as $table) {
            $expectedColumns = $schema->getColumnListing($table);
            $storedColumns = $backup['tables'][$table]['columns'] ?? null;
            $rows = $backup['tables'][$table]['rows'] ?? null;

            if (! is_array($storedColumns) || ! is_array($rows)) {
                throw ValidationException::withMessages(['backup_file' => ['The backup is missing database tables or rows.']]);
            }

            $left = $expectedColumns;
            $right = $storedColumns;
            sort($left);
            sort($right);

            if ($left !== $right) {
                throw ValidationException::withMessages(['backup_file' => ['The backup schema does not match the current database.']]);
            }

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    throw ValidationException::withMessages(['backup_file' => ['The backup contains an invalid row.']]);
                }

                $keys = array_keys($row);
                sort($keys);
                $columns = $expectedColumns;
                sort($columns);

                if ($keys !== $columns) {
                    throw ValidationException::withMessages(['backup_file' => ['The backup contains a row with mismatched columns.']]);
                }
            }
        }

        $this->validateSettingsRows($backup['tables']['system_settings']['rows'] ?? []);

        $adminRowExists = collect($backup['tables']['users']['rows'] ?? [])->contains(
            fn (array $user) => (string) ($user['id'] ?? '') === (string) $adminId
                && ($user['role'] ?? null) === 'admin'
                && (bool) ($user['is_active'] ?? false),
        );

        if (! $adminRowExists) {
            throw ValidationException::withMessages(['backup_file' => ['The backup must retain the current active Admin account.']]);
        }
    }

    private function validateSettingsRows(array $rows): void
    {
        $defaults = SystemSettings::defaults();
        $values = [];

        foreach ($rows as $row) {
            $key = $row['key'] ?? null;
            $decoded = json_decode((string) ($row['value'] ?? ''), true);

            if (! is_string($key) || ! array_key_exists($key, $defaults) || json_last_error() !== JSON_ERROR_NONE || gettype($decoded) !== gettype($defaults[$key])) {
                throw ValidationException::withMessages(['backup_file' => ['The backup contains invalid application settings.']]);
            }

            $values[$key] = $decoded;
        }

        $settings = array_replace($defaults, $values);
        $logoScheme = is_string($settings['system_logo_url'])
            ? strtolower((string) parse_url($settings['system_logo_url'], PHP_URL_SCHEME))
            : '';

        if (! is_string($settings['system_name']) || ! is_string($settings['system_description'])
            || ! is_string($settings['support_email']) || ! is_string($settings['system_logo_url'])
            || ($settings['support_email'] !== '' && filter_var($settings['support_email'], FILTER_VALIDATE_EMAIL) === false)
            || ($settings['system_logo_url'] !== '' && (! filter_var($settings['system_logo_url'], FILTER_VALIDATE_URL) || ! in_array($logoScheme, ['http', 'https'], true)))) {
            throw ValidationException::withMessages(['backup_file' => ['The backup contains invalid general settings.']]);
        }

        if (! in_array($settings['cancellation_rule'], ['pending_only', 'pending_confirmed'], true)
            || ! in_array($settings['reservation_workflow'], ['standard', 'confirmation_only'], true)
            || (int) $settings['max_advance_booking_days'] < 1 || (int) $settings['max_advance_booking_days'] > 365
            || (int) $settings['cancellation_cutoff_hours'] < 0 || (int) $settings['cancellation_cutoff_hours'] > 720
            || (int) $settings['min_reservation_quantity'] < 1
            || (int) $settings['min_reservation_quantity'] > (int) $settings['max_reservation_quantity']
            || (int) $settings['max_reservation_quantity'] > 500
            || (int) $settings['session_timeout_minutes'] < 5
            || (int) $settings['session_timeout_minutes'] > max(5, (int) config('session.lifetime', 120))
            || (int) $settings['password_min_length'] < 8 || (int) $settings['password_min_length'] > 64
            || ! in_array($settings['application_timezone'], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            throw ValidationException::withMessages(['backup_file' => ['The backup contains settings outside allowed values.']]);
        }

        $times = $this->reservationTimeOptions();

        if (! in_array($settings['reservation_start_time'], $times, true)
            || ! in_array($settings['reservation_end_time'], $times, true)
            || $settings['reservation_start_time'] >= $settings['reservation_end_time']) {
            throw ValidationException::withMessages(['backup_file' => ['The backup contains invalid reservation times.']]);
        }
    }

    private function restoreData(array $backup): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tables = array_keys($backup['tables']);
        $insertionOrder = $this->tableDependencyOrder($tables);

        if ($driver === 'mysql') {
            $connection->statement('SET FOREIGN_KEY_CHECKS=0');
        } elseif ($driver !== 'sqlite') {
            throw new RuntimeException('Database restore is supported only for MySQL and SQLite connections.');
        }

        try {
            $connection->transaction(function () use ($connection, $backup, $insertionOrder) {
                foreach (array_reverse($insertionOrder) as $table) {
                    $connection->table($table)->delete();
                }

                foreach ($insertionOrder as $table) {
                    $definition = $backup['tables'][$table];

                    foreach (array_chunk($definition['rows'], 500) as $rows) {
                        $connection->table($table)->insert($rows);
                    }
                }
            }, 3);
        } finally {
            if ($driver === 'mysql') {
                $connection->statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }
    }

    private function tableDependencyOrder(array $tables): array
    {
        $schema = DB::connection()->getSchemaBuilder();
        $dependencies = [];

        foreach ($tables as $table) {
            $dependencies[$table] = array_values(array_unique(array_filter(
                array_column($schema->getForeignKeys($table), 'foreign_table'),
                fn (string $parent) => in_array($parent, $tables, true) && $parent !== $table,
            )));
        }

        $ordered = [];
        $remaining = $tables;

        while ($remaining !== []) {
            $ready = array_values(array_filter(
                $remaining,
                fn (string $table) => array_diff($dependencies[$table], $ordered) === [],
            ));

            if ($ready === []) {
                throw new RuntimeException('The database contains a circular table dependency that cannot be safely restored.');
            }

            foreach ($ready as $table) {
                $ordered[] = $table;
                $remaining = array_values(array_diff($remaining, [$table]));
            }
        }

        return $ordered;
    }
}
