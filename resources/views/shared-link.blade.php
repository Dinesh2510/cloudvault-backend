<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $fileName ?? 'CloudVault Shared File' }} — CloudVault</title>
  <style>
    :root {
      --bg: #090d16;
      --surface: #111827;
      --surface-2: #0b1120;
      --border: rgba(148, 163, 184, 0.16);
      --text: #f8fafc;
      --muted: #94a3b8;
      --accent: #3b82f6;
      --accent-hover: #2563eb;
      --danger: #f87171;
      --danger-bg: rgba(239, 68, 68, 0.14);
      --danger-border: rgba(239, 68, 68, 0.32);
    }

    * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }

    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      color: var(--text);
      background:
        radial-gradient(circle at 18% 12%, rgba(59, 130, 246, 0.16), transparent 42%),
        radial-gradient(circle at 85% 88%, rgba(16, 185, 129, 0.10), transparent 45%),
        var(--bg);
    }

    .card {
      width: 100%;
      max-width: 440px;
      background: rgba(17, 24, 39, 0.94);
      backdrop-filter: blur(14px);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 26px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
    }

    .top-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 20px;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      font-size: 14px;
      font-weight: 700;
      letter-spacing: 0.02em;
      color: #e2e8f0;
    }

    .brand-logo {
      width: 28px;
      height: 28px;
      border-radius: 8px;
      object-fit: contain;
      background: rgba(59, 130, 246, 0.12);
      padding: 2px;
    }

    .pill {
      font-size: 11px;
      font-weight: 700;
      padding: 5px 10px;
      border-radius: 999px;
      background: rgba(59, 130, 246, 0.14);
      color: #93c5fd;
      border: 1px solid rgba(59, 130, 246, 0.25);
    }

    .pill.locked {
      background: rgba(16, 185, 129, 0.14);
      color: #6ee7b7;
      border-color: rgba(16, 185, 129, 0.28);
    }

    .file-hero {
      display: flex;
      align-items: flex-start;
      gap: 14px;
      padding: 16px;
      border-radius: 18px;
      background: var(--surface-2);
      border: 1px solid var(--border);
      margin-bottom: 18px;
    }

    .ext-badge {
      min-width: 50px;
      height: 50px;
      padding: 0 10px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: 800;
      text-transform: uppercase;
      color: #dbeafe;
      background: linear-gradient(135deg, rgba(59, 130, 246, 0.28), rgba(37, 99, 235, 0.14));
      border: 1px solid rgba(96, 165, 250, 0.3);
      flex-shrink: 0;
    }

    .file-info { min-width: 0; flex: 1; }

    h1 {
      margin: 0 0 6px;
      font-size: 17px;
      line-height: 1.35;
      font-weight: 700;
      word-break: break-word;
    }

    .meta {
      font-size: 12.5px;
      color: var(--muted);
      line-height: 1.45;
    }

    .field-label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #e2e8f0;
      margin-bottom: 8px;
    }

    .input-wrap {
      position: relative;
      display: flex;
      align-items: center;
      margin-bottom: 16px;
    }

    input[type="password"],
    input[type="text"] {
      width: 100%;
      padding: 13px 44px 13px 14px;
      border-radius: 14px;
      border: 1px solid rgba(148, 163, 184, 0.24);
      background: var(--surface-2);
      color: var(--text);
      font-size: 15px;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    input:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
    }

    .toggle-btn {
      position: absolute;
      right: 8px;
      background: transparent;
      border: 0;
      color: var(--muted);
      font-size: 12px;
      font-weight: 600;
      padding: 6px 8px;
      border-radius: 8px;
      cursor: pointer;
    }

    .toggle-btn:hover { color: var(--text); background: rgba(148, 163, 184, 0.12); }

    .submit-btn {
      width: 100%;
      padding: 13px 18px;
      border: 0;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--accent), var(--accent-hover));
      color: #fff;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 10px 24px rgba(37, 99, 235, 0.32);
      transition: transform 0.12s ease, opacity 0.15s ease;
    }

    .submit-btn:hover { transform: translateY(-1px); }
    .submit-btn:active { transform: translateY(0); }

    .alert {
      padding: 12px 14px;
      border-radius: 12px;
      font-size: 13px;
      line-height: 1.45;
      margin-bottom: 16px;
    }

    .alert-error {
      background: var(--danger-bg);
      color: var(--danger);
      border: 1px solid var(--danger-border);
    }

    .notice-box {
      padding: 16px;
      border-radius: 16px;
      background: var(--surface-2);
      border: 1px solid var(--border);
      color: #cbd5e1;
      font-size: 14px;
      line-height: 1.5;
    }

    .footer-note {
      margin-top: 16px;
      text-align: center;
      font-size: 11.5px;
      color: var(--muted);
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="top-bar">
      <div class="brand">
        @if(!empty($logoUrl))
          <img src="{{ $logoUrl }}" alt="CloudVault Logo" class="brand-logo" />
        @endif
        <span>CloudVault</span>
      </div>
      @if(empty($errorMessage))
        <span class="pill {{ !empty($requiresPassword) ? 'locked' : '' }}">
          {{ !empty($requiresPassword) ? 'Password Protected' : 'Direct Link' }}
        </span>
      @else
        <span class="pill">Unavailable</span>
      @endif
    </div>

    @if(!empty($errorMessage))
      <div class="notice-box">{{ $errorMessage }}</div>
    @else
      <div class="file-hero">
        <div class="ext-badge">{{ $extension ?: 'FILE' }}</div>
        <div class="file-info">
          <h1>{{ $fileName }}</h1>
          <div class="meta">
            @if(!empty($sizeText)){{ $sizeText }}@endif
            @if(!empty($sizeText) && !empty($expiresText)) • @endif
            @if(!empty($expiresText)){{ $expiresText }}@endif
          </div>
        </div>
      </div>

      @if(!empty($downloadError))
        <div class="alert alert-error" id="downloadErrorBox">{{ $downloadError }}</div>
      @endif

      @if(empty($allowDownload))
        <div class="notice-box">File downloads are turned off for this link by the owner.</div>
      @else
        <form method="POST" action="{{ url('/s/' . $token . '/download') }}">
          @csrf
          @if(!empty($requiresPassword))
            <label class="field-label" for="passwordInput">Enter Password</label>
            <div class="input-wrap">
              <input
                type="password"
                id="passwordInput"
                name="password"
                placeholder="Enter link password"
                required
                autofocus
              />
              <button type="button" class="toggle-btn" id="togglePwd">Show</button>
            </div>
          @endif

          <button type="submit" class="submit-btn">
            {{ !empty($requiresPassword) ? 'Unlock & Download' : 'Download File' }}
          </button>
        </form>
      @endif
    @endif

    <div class="footer-note">Shared via CloudVault</div>
  </div>

  <script>
    const toggleBtn = document.getElementById('togglePwd');
    const pwdInput = document.getElementById('passwordInput');
    const errorBox = document.getElementById('downloadErrorBox');

    if (toggleBtn && pwdInput) {
      toggleBtn.addEventListener('click', () => {
        const isHidden = pwdInput.type === 'password';
        pwdInput.type = isHidden ? 'text' : 'password';
        toggleBtn.textContent = isHidden ? 'Hide' : 'Show';
      });
    }

    // Keep error visible until user edits/types in the password field
    if (pwdInput && errorBox) {
      pwdInput.addEventListener('input', () => {
        errorBox.remove();
      });
    }
  </script>
</body>
</html>
