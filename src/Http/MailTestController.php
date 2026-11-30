<?php

declare(strict_types=1);

namespace Saola\Admin\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Gate;
use Saola\Admin\Settings\SettingsRegistry;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class MailTestController
{
    public function __invoke(Request $request, SettingsRegistry $registry): JsonResponse
    {
        abort_unless(config('saola-admin.settings.mail_enabled', false), 404);
        $group = $registry->get('mail');
        Gate::authorize($group->readAbility);
        Gate::authorize($group->writeAbility);
        $data = $request->validate(['recipient' => ['required', 'email:rfc', 'max:254']]);
        $mail = app(MailManager::class);

        if (in_array($mail->getDefaultDriver(), ['log', 'array'], true)) {
            return response()->json(['notice' => 'admin.mail.test_unavailable'], 422);
        }

        try {
            $sent = $mail->mailer()->raw('This is a test email from Saola Admin.', fn ($message) => $message
                ->to($data['recipient'])->subject('Saola Admin SMTP test'));
        } catch (TransportExceptionInterface $exception) {
            report($exception); // trình duyệt chỉ nhận thông báo chung; lý do thật nằm trong log
            return response()->json(['notice' => 'admin.mail.test_failed'], 502);
        }

        if ($sent === null) {
            logger()->warning('Mail test was not sent: the mailer returned no message (a MessageSending listener may have cancelled it).');

            return response()->json(['notice' => 'admin.mail.test_failed'], 502);
        }

        return response()->json(['notice' => 'admin.mail.test_sent']);
    }
}
