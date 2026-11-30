<?php

declare(strict_types=1);

namespace Saola\Admin\Settings;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\QueryException;
use Illuminate\Mail\MailManager;
use Illuminate\Validation\ValidationException;

final class MailSettings
{
    public function __construct(private readonly array $environment) {}

    public static function group(): SettingsGroup
    {
        $field = static fn (string $key, string $type = 'text', mixed $default = '') => [
            'labelKey' => 'admin.mail.fields.'.$key, 'type' => $type, 'default' => $default,
        ];

        return new SettingsGroup('mail', 'admin.mail.title',
            config('saola-admin.settings.system_read_ability', 'view-system-settings'),
            config('saola-admin.settings.system_write_ability', 'update-system-settings'), [
                'driver' => $field('driver', 'select', 'env') + ['options' => [
                    'env' => '.env', 'smtp' => 'SMTP', 'log' => 'Log',
                ]],
                'host' => $field('host') + ['maxLength' => 253],
                'port' => $field('port', 'integer', 465) + ['min' => 1, 'max' => 65535],
                'encryption' => $field('encryption', 'select', 'ssl') + ['options' => [
                    'ssl' => 'TLS', 'tls' => 'STARTTLS',
                ]],
                'username' => $field('username') + ['maxLength' => 255],
                'password' => $field('password', 'secret') + ['maxLength' => 512],
                'from_address' => $field('from_address') + ['maxLength' => 254],
                'from_name' => $field('from_name') + ['maxLength' => 100],
            ], category: 'system', categoryTitleKey: 'admin.settings.categories.system');
    }

    public static function validate(array $values): void
    {
        if (($values['driver'] ?? 'env') !== 'smtp') return;

        $errors = [];
        $host = is_string($values['host'] ?? null) ? trim($values['host']) : '';
        if (!self::validHost($host)) $errors['values.host'] = 'A valid SMTP hostname or IP address is required.';
        $from = is_string($values['from_address'] ?? null) ? trim($values['from_address']) : '';
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) $errors['values.from_address'] = 'A valid sender address is required.';
        if ($errors) throw ValidationException::withMessages($errors);
    }

    private static function validHost(string $host): bool
    {
        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false || filter_var($host, FILTER_VALIDATE_IP) !== false;
    }

    public function apply(Application $app, ?MailManager $resolving = null): void
    {
        try {
            $group = $app->make(SettingsRegistry::class)->get('mail');
            $values = $app->make(SettingsStore::class)->values($group);
        } catch (QueryException) {
            // The settings table may be unavailable before installation or migration.
            $values = ['driver' => 'env'];
        }

        $config = $this->environment;
        if ($values['driver'] === 'log') {
            $config['default'] = 'log';
        } elseif ($values['driver'] === 'smtp') {
            $host = trim($values['host']);
            $from = trim($values['from_address']);
            $valid = self::validHost($host) && filter_var($from, FILTER_VALIDATE_EMAIL);
            $config['default'] = $valid ? 'smtp' : 'log';
            if ($valid) {
                $config['mailers']['smtp'] = array_replace($config['mailers']['smtp'] ?? [], [
                    'transport' => 'smtp', 'url' => null, 'host' => $host, 'port' => $values['port'],
                    'scheme' => $values['encryption'] === 'ssl' ? 'smtps' : 'smtp',
                    'require_tls' => $values['encryption'] === 'tls',
                    'username' => $values['username'] ?: null, 'password' => $values['password'] ?: null,
                    'timeout' => 10,
                ]);
                $config['from'] = ['address' => $from, 'name' => $values['from_name']];
            }
        }

        if ($app['config']->get('mail') === $config) return;
        $app['config']->set('mail', $config);
        $manager = $resolving ?? ($app->resolved('mail.manager') ? $app->make('mail.manager') : null);
        $manager?->forgetMailers();
        $app->forgetInstance('mailer');
    }
}
