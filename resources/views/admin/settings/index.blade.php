@extends('admin.layouts.app')

@section('title', 'Settings')
@section('heading', 'System Settings & Branding')
@section('subheading', 'Manage default quotas, brand logo/icon, SMTP delivery, and app invite emails')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- Brand Logo & App Download Link -->
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 dark:text-white mb-1">Brand Logo &amp; App Link</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
                This logo is used across the Admin Panel, browser tab icon, OTP emails, and App Invite emails.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                        App Logo / Icon
                    </label>
                    <div class="flex items-center gap-4 mb-3">
                        @if (!empty($settings['app_logo']))
                            <img src="{{ $settings['app_logo'] }}" alt="Current Logo"
                                 class="w-16 h-16 rounded-2xl object-contain bg-white p-1.5 border border-slate-200 dark:border-slate-700 shadow-sm">
                        @else
                            <div class="w-16 h-16 rounded-2xl bg-blue-600 flex items-center justify-center text-white font-bold text-lg shadow-sm">
                                CV
                            </div>
                        @endif
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            <div>PNG, JPG, WEBP, GIF, or SVG (max 2 MB).</div>
                            @if (!empty($settings['app_logo']))
                                <div class="truncate max-w-[220px] text-[11px] text-slate-400 mt-0.5">{{ $settings['app_logo'] }}</div>
                            @endif
                        </div>
                    </div>
                    <input type="file" name="app_logo_file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg"
                           class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-950 dark:file:text-blue-300">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                        Default App Download URL
                    </label>
                    <input type="url" name="app_download_url"
                           value="{{ old('app_download_url', $settings['app_download_url'] ?? 'https://storage.pixeldev.in') }}"
                           placeholder="https://play.google.com/store/apps/details?id=com.pixeldev.cloudvault"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                        Used as the download button link in App Invite emails.
                    </p>
                </div>
            </div>
        </div>

        <!-- Storage & File Limits -->
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 dark:text-white mb-1">Storage &amp; Upload Limits</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
                Default quota for new registrations (10 GB = 10240 MB) and file upload rules.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Default User Storage (MB)
                    </label>
                    <input type="number" name="default_storage_limit_mb" min="1" max="1048576" required
                           value="{{ old('default_storage_limit_mb', $settings['default_storage_limit_mb']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Max Single Upload Size (MB)
                    </label>
                    <input type="number" name="max_upload_size_mb" min="1" max="102400" required
                           value="{{ old('max_upload_size_mb', $settings['max_upload_size_mb']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Allowed File Extensions
                    </label>
                    <input type="text" name="allowed_file_types" required
                           value="{{ old('allowed_file_types', $settings['allowed_file_types']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
        </div>

        <!-- SMTP Configuration -->
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 dark:text-white mb-1">SMTP Mail Settings</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
                Outgoing SMTP credentials used for OTP verification, password reset, and app invite emails.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">SMTP Host</label>
                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $settings['smtp_host']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">SMTP Port</label>
                    <input type="number" name="smtp_port" value="{{ old('smtp_port', $settings['smtp_port']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Encryption</label>
                    <select name="smtp_encryption"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                        @foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('smtp_encryption', $settings['smtp_encryption']) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">SMTP Username</label>
                    <input type="text" name="smtp_username" value="{{ old('smtp_username', $settings['smtp_username']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">SMTP Password</label>
                    <input type="password" name="smtp_password" placeholder="Leave blank to keep existing"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">From Address</label>
                    <input type="email" name="smtp_from_address" value="{{ old('smtp_from_address', $settings['smtp_from_address']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">From Name</label>
                    <input type="text" name="smtp_from_name" value="{{ old('smtp_from_name', $settings['smtp_from_name']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit"
                        class="rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                    Save All Settings
                </button>
            </div>
        </div>
    </form>

    <!-- Send App Download Link Email + SMTP Test -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <form method="POST" action="{{ route('admin.settings.send_app_link') }}"
              class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            @csrf
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Send App Download Link Email</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Send a branded app invite email with your logo and download button to any email address.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Recipient Email ID *</label>
                <input type="email" name="recipient_email" value="{{ old('recipient_email') }}" required
                       placeholder="user@example.com"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Header / Title</label>
                <input type="text" name="headline" value="{{ old('headline', 'Get the CloudVault App') }}"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Download Link (Optional)</label>
                <input type="url" name="app_download_url" value="{{ old('app_download_url', $settings['app_download_url'] ?? '') }}"
                       placeholder="https://storage.pixeldev.in/app.apk"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email Body Message</label>
                <textarea name="message_body" rows="3"
                          placeholder="Your personal encrypted cloud storage workspace is ready. Tap below to download the CloudVault app."
                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">{{ old('message_body') }}</textarea>
            </div>

            <button type="submit"
                    class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                Send App Link Email
            </button>
        </form>

        <form method="POST" action="{{ route('admin.settings.smtp.test') }}"
              class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4 self-start">
            @csrf
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Test SMTP &amp; Logo Email</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Send a quick test email to verify your SMTP connection and logo rendering.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Test Recipient Email *</label>
                <input type="email" name="test_email" value="{{ old('test_email') }}" required
                       placeholder="dineshchavan2510@gmail.com"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-900 dark:text-white">
            </div>

            <button type="submit"
                    class="rounded-xl bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 dark:hover:bg-slate-600 px-4 py-2.5 text-sm font-semibold text-white transition">
                Send Test Email
            </button>
        </form>
    </div>
</div>
@endsection
