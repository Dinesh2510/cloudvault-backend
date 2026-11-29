<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AppInviteMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SettingsController extends Controller
{
    private array $defaults = [
        'default_storage_limit_mb' => '5120',
        'max_upload_size_mb' => '512',
        'allowed_file_types' => 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,mp4,mp3',
        'app_logo' => '',
        'app_download_url' => 'https://storage.pixeldev.in',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_encryption' => 'tls',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_from_address' => '',
        'smtp_from_name' => 'CloudVault',
    ];

    private function loadSettings(): array
    {
        $settings = $this->defaults;

        if (Schema::hasTable('settings')) {
            $rows = DB::table('settings')->pluck('value', 'key')->all();
            foreach ($rows as $key => $value) {
                if (array_key_exists($key, $settings) && $value !== null) {
                    $settings[$key] = (string) $value;
                }
            }
        }

        return $settings;
    }

    private function applyRuntimeMailConfig(array $settings): void
    {
        if (empty($settings['smtp_host'])) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $settings['smtp_host'],
            'mail.mailers.smtp.port' => (int) ($settings['smtp_port'] ?: 587),
            'mail.mailers.smtp.encryption' => ($settings['smtp_encryption'] === 'none') ? null : $settings['smtp_encryption'],
            'mail.mailers.smtp.username' => $settings['smtp_username'] ?: null,
            'mail.mailers.smtp.password' => $settings['smtp_password'] ?: null,
            'mail.from.address' => $settings['smtp_from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $settings['smtp_from_name'] ?: 'CloudVault',
        ]);
    }

    public function index(): View
    {
        $settings = $this->loadSettings();
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('settings'), 422, 'Settings table does not exist.');

        $validated = $request->validate([
            'default_storage_limit_mb' => ['required', 'integer', 'min:1', 'max:1048576'],
            'max_upload_size_mb' => ['required', 'integer', 'min:1', 'max:102400'],
            'allowed_file_types' => ['required', 'string', 'max:1000'],
            'app_logo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif,svg', 'max:2048'],
            'app_download_url' => ['nullable', 'url', 'max:500'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_from_address' => ['nullable', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('app_logo_file')) {
            $uploadDir = public_path('uploads/branding');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $file = $request->file('app_logo_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'logo-' . time() . '-' . Str::random(6) . '.' . $ext;
            $file->move($uploadDir, $filename);

            $logoUrl = url('uploads/branding/' . $filename);

            DB::table('settings')->updateOrInsert(
                ['key' => 'app_logo'],
                [
                    'value' => $logoUrl,
                    'updated_at' => now(),
                ]
            );
        }

        foreach ($validated as $key => $val) {
            if ($key === 'app_logo_file') {
                continue;
            }
            if ($key === 'smtp_password' && ($val === null || $val === '')) {
                continue;
            }

            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $val === null ? '' : (string) $val,
                    'updated_at' => now(),
                ]
            );
        }

        return back()->with('status', 'Settings and branding saved.');
    }

    public function testSmtp(Request $request): RedirectResponse
    {
        $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        $settings = $this->loadSettings();

        if (empty($settings['smtp_host'])) {
            return back()->withErrors(['smtp_host' => 'Configure SMTP host before sending a test email.']);
        }

        $this->applyRuntimeMailConfig($settings);

        try {
            Mail::to($request->input('test_email'))->send(
                new AppInviteMail(
                    downloadUrl: $settings['app_download_url'] ?: 'https://storage.pixeldev.in',
                    headline: 'SMTP & Logo Configuration Test',
                    messageBody: 'This test email confirms your CloudVault SMTP settings and global brand logo are working properly.',
                    isTest: true
                )
            );
        } catch (Throwable $e) {
            return back()->withErrors(['smtp_test' => 'SMTP test failed: ' . $e->getMessage()]);
        }

        return back()->with('status', 'Test email sent to ' . $request->input('test_email') . '.');
    }

    public function sendAppLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_email' => ['required', 'email', 'max:255'],
            'app_download_url' => ['nullable', 'url', 'max:500'],
            'headline' => ['nullable', 'string', 'max:160'],
            'message_body' => ['nullable', 'string', 'max:1500'],
        ]);

        $settings = $this->loadSettings();

        if (empty($settings['smtp_host'])) {
            return back()->withErrors(['app_invite' => 'Configure SMTP settings before sending the app link email.']);
        }

        $downloadUrl = trim((string) ($validated['app_download_url'] ?? ''))
            ?: ($settings['app_download_url'] ?: 'https://storage.pixeldev.in');

        if (!empty($validated['app_download_url']) && Schema::hasTable('settings')) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'app_download_url'],
                ['value' => $downloadUrl, 'updated_at' => now()]
            );
        }

        $this->applyRuntimeMailConfig($settings);

        try {
            Mail::to(trim($validated['recipient_email']))->send(
                new AppInviteMail(
                    downloadUrl: $downloadUrl,
                    headline: trim((string) ($validated['headline'] ?? '')) ?: 'Get the CloudVault App',
                    messageBody: trim((string) ($validated['message_body'] ?? ''))
                        ?: 'Your personal encrypted cloud storage workspace is ready. Tap the button below to download the CloudVault app and sign in or create your account.',
                    isTest: false
                )
            );
        } catch (Throwable $e) {
            return back()->withErrors(['app_invite' => 'Failed to send app link email: ' . $e->getMessage()]);
        }

        return back()->with('status', 'App download link sent to ' . trim($validated['recipient_email']) . '.');
    }
}
