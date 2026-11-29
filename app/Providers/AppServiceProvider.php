<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $logoUrl = null;

        try {
            if (Schema::hasTable('settings')) {
                $settings = DB::table('settings')
                    ->whereIn('key', [
                        'smtp_host',
                        'smtp_port',
                        'smtp_encryption',
                        'smtp_username',
                        'smtp_password',
                        'smtp_from_address',
                        'smtp_from_name',
                        'app_logo',
                    ])
                    ->pluck('value', 'key');

                $rawLogo = trim((string) ($settings->get('app_logo') ?? ''));
                if ($rawLogo !== '') {
                    $logoUrl = $rawLogo;
                }

                $host = trim((string) ($settings->get('smtp_host') ?? ''));

                if ($host !== '') {
                    $encryption = (string) ($settings->get('smtp_encryption') ?? 'tls');

                    config([
                        'mail.default' => 'smtp',
                        'mail.mailers.smtp.host' => $host,
                        'mail.mailers.smtp.port' => (int) ($settings->get('smtp_port') ?: 587),
                        'mail.mailers.smtp.encryption' => $encryption === 'none' ? null : $encryption,
                        'mail.mailers.smtp.username' => ($settings->get('smtp_username') ?: null),
                        'mail.mailers.smtp.password' => ($settings->get('smtp_password') ?: null),
                        'mail.from.address' => ($settings->get('smtp_from_address') ?: config('mail.from.address')),
                        'mail.from.name' => ($settings->get('smtp_from_name') ?: config('mail.from.name')),
                    ]);

                    Mail::forgetMailers();
                }
            }
        } catch (Throwable) {
            // Fall back to .env MAIL_* values and null logo if database is not ready
        }

        View::share('appLogoUrl', $logoUrl);
    }
}
