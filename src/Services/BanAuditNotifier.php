<?php

namespace Custom\IpBans\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class BanAuditNotifier
{
    public function banned(User $customer, ?User $staff, ?string $reason, int $count): void
    {
        $this->emailCustomer($customer, $reason);
        $this->discord([
            'title' => 'Customer IP ban applied',
            'description' => 'A customer has been blocked from accessing the panel.',
            'color' => 15158332,
            'fields' => [
                ['name' => 'Customer', 'value' => $this->safe($customer->username ?? 'Unknown'), 'inline' => true],
                ['name' => 'Action by', 'value' => $this->safe($staff?->username ?? 'System'), 'inline' => true],
                ['name' => 'Addresses affected', 'value' => (string) $count, 'inline' => true],
                ['name' => 'Reason', 'value' => $this->safe($reason ?: 'No reason provided')],
            ],
        ]);
    }

    public function unbanned(?User $customer, ?User $staff, int $count = 1): void
    {
        $this->discord([
            'title' => 'Customer IP ban lifted',
            'description' => 'An IP ban has been lifted. No IP address is included in this log.',
            'color' => 3066993,
            'fields' => [
                ['name' => 'Customer', 'value' => $this->safe($customer?->username ?? 'Unlinked customer'), 'inline' => true],
                ['name' => 'Action by', 'value' => $this->safe($staff?->username ?? 'System'), 'inline' => true],
                ['name' => 'Bans lifted', 'value' => (string) $count, 'inline' => true],
            ],
        ]);
    }

    private function emailCustomer(User $customer, ?string $reason): void
    {
        if (!config('ip-bans.email_enabled', true) || !filter_var($customer->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $body = "Hello " . $this->safe($customer->username ?? 'customer') . ",\n\n"
            . "Access to the hosting panel has been restricted because an IP address associated with your account was banned.\n\n"
            . "Reason: " . $this->safe($reason ?: 'No reason was provided.') . "\n\n"
            . "If you believe this action was made in error, please contact the hosting support team.\n\n"
            . "This notice does not contain your IP address.\n\n"
            . "Regards,\nSupport Team";

        try {
            Mail::raw($body, function ($message) use ($customer) {
                $message->to($customer->email)
                    ->subject('Your panel access has been restricted');
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function discord(array $embed): void
    {
        $url = (string) config('ip-bans.discord_webhook', '');
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return;
        }

        try {
            Http::timeout(5)->post($url, [
                'embeds' => [[
                    ...$embed,
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => 'Pelican IP Bans • Privacy-safe audit log'],
                ]],
            ])->throw();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function safe(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 'Not provided';
        }

        // Reasons and display names are user/staff supplied, so redact address literals too.
        $value = preg_replace_callback(
            '/(?<![A-Fa-f0-9])(?:[0-9]{1,3}\\.){3}[0-9]{1,3}(?:\\/\\d{1,3})?|(?<![A-Fa-f0-9])[A-Fa-f0-9:]{2,}(?:\\/\\d{1,3})?(?![A-Fa-f0-9])/',
            function (array $match): string {
                $address = explode('/', $match[0], 2)[0];
                return filter_var($address, FILTER_VALIDATE_IP) !== false ? '[address hidden]' : $match[0];
            },
            $value,
        ) ?? $value;

        return mb_substr($value, 0, 900);
    }
}
