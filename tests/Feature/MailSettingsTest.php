<?php

namespace Saola\Admin\Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\TestCase;
use Saola\Admin\AdminServiceProvider;
use Saola\Core\Support\SPA;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class MailSettingsTest extends TestCase
{
    protected function getPackageProviders($app): array { return [AdminServiceProvider::class]; }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('s', 32)),
            'database.default' => 'testing',
            'database.connections.testing' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'saola-admin.panel.enabled' => true,
            'saola-admin.panel.prefix' => 'control',
            'saola-admin.settings.mail_enabled' => true,
            'mail.default' => 'log',
            'mail.mailers.smtp.url' => 'smtp://env.example.org:587',
        ]);
    }

    protected function setUp(): void
    {
        SPA::resetRoutes();
        parent::setUp();
        foreach (glob(__DIR__.'/../../database/migrations/*.php') as $file) (require $file)->up();
        Gate::define('access-admin', fn () => true);
        Gate::define('view-system-settings', fn () => true);
        Gate::define('update-system-settings', fn ($user) => $user->id === 1);
        $this->actingAs(new GenericUser(['id' => 1]));
    }

    protected function tearDown(): void
    {
        SPA::resetRoutes();
        parent::tearDown();
    }

    public function test_saved_smtp_config_drives_mail_without_exposing_the_password(): void
    {
        $this->getJson('/control/settings?group=mail')->assertOk()
            ->assertJsonPath('data.editor.category', 'system')
            ->assertJsonPath('data.editor.mailTestEndpoint', route('saola.admin.settings.mail.test'));
        $this->putJson('/control/settings/mail', ['revision' => 0, 'patch' => ['values' => ['driver' => 'smtp']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['values.host', 'values.from_address']);

        $values = [
            'driver' => 'smtp', 'host' => 'mail.example.org', 'port' => 465, 'encryption' => 'ssl',
            'username' => 'sender@example.org', 'password' => 'test-secret',
            'from_address' => 'sender@example.org', 'from_name' => 'Test Sender',
        ];
        $this->putJson('/control/settings/mail', ['revision' => 0, 'patch' => ['values' => $values]])
            ->assertOk()->assertJsonPath('data.values.password', '')->assertDontSee('test-secret');
        $this->getJson('/control/settings/mail')->assertOk()->assertDontSee('test-secret');
        $this->assertStringNotContainsString('test-secret', app('db')->table('saola_settings')->where('group_key', 'mail')->value('document'));

        $manager = app('mail.manager');
        $this->assertSame('smtp', $manager->getDefaultDriver());
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertNull(config('mail.mailers.smtp.url'));
        $this->assertSame('test-secret', config('mail.mailers.smtp.password'));
        $transport = new ArrayTransport;
        $manager->extend('smtp', fn () => $transport);
        $this->postJson('/control/settings/mail/test', ['recipient' => 'receiver@example.org'])
            ->assertOk()->assertJsonPath('notice', 'admin.mail.test_sent');
        $mail = $transport->messages()[0]->getOriginalMessage();
        $this->assertSame('sender@example.org', $mail->getFrom()[0]->getAddress());
        $this->assertSame('receiver@example.org', $mail->getTo()[0]->getAddress());

        $this->putJson('/control/settings/mail', ['revision' => 1, 'patch' => ['values' => ['driver' => 'env']]])->assertOk();
        $this->assertSame('log', $manager->getDefaultDriver());
        $this->assertSame('smtp://env.example.org:587', config('mail.mailers.smtp.url'));
        $this->postJson('/control/settings/mail/test', ['recipient' => 'receiver@example.org'])
            ->assertUnprocessable()->assertJsonPath('notice', 'admin.mail.test_unavailable');
    }

    public function test_a_failed_delivery_is_reported_but_not_shown_to_the_browser(): void
    {
        Exceptions::fake();
        $manager = app('mail.manager');
        $manager->extend('smtp', fn () => new class extends AbstractTransport {
            protected function doSend(SentMessage $message): void { throw new TransportException('535 bad credentials'); }
            public function __toString(): string { return 'failing'; }
        });
        $this->putJson('/control/settings/mail', ['revision' => 0, 'patch' => ['values' => [
            'driver' => 'smtp', 'host' => 'mail.example.org', 'from_address' => 'sender@example.org',
        ]]])->assertOk();

        $this->postJson('/control/settings/mail/test', ['recipient' => 'receiver@example.org'])
            ->assertStatus(502)->assertJsonPath('notice', 'admin.mail.test_failed')->assertDontSee('535');
        Exceptions::assertReported(fn (TransportException $e) => $e->getMessage() === '535 bad credentials');
    }

    public function test_read_only_users_cannot_change_settings_or_send_a_test(): void
    {
        $this->actingAs(new GenericUser(['id' => 2]));
        $this->getJson('/control/settings?group=mail')->assertOk()->assertJsonPath('data.editor.mailTestEndpoint', null);
        $this->putJson('/control/settings/mail', ['revision' => 0, 'patch' => ['values' => ['driver' => 'log']]])->assertForbidden();
        $this->postJson('/control/settings/mail/test', ['recipient' => 'receiver@example.org'])->assertForbidden();
    }
}
