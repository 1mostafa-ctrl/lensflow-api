{{-- File purpose: HTML email body containing the 6-digit OTP code. --}}
<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ $purpose === 'registration' ? 'Verify your LensFlow account' : 'Reset your LensFlow password' }}</title>
</head>
<body style="margin:0; padding:0; background:#f8fafc; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px; background:#ffffff; border:1px solid #e2e8f0; border-radius:8px;">
          <tr>
            <td style="padding:24px 24px 8px 24px;">
              <h2 style="margin:0 0 12px; font-size:18px; font-weight:600; color:#0f172a;">
                {{ $purpose === 'registration' ? 'Verify your LensFlow account' : 'Reset your LensFlow password' }}
              </h2>
              <p style="margin:0 0 16px; font-size:14px; line-height:20px; color:#334155;">
                Use the code below to {{ $purpose === 'registration' ? 'verify your email address' : 'reset your password' }}.
              </p>
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:0 24px 8px 24px;">
              <div style="display:inline-block; padding:14px 20px; background:#0f172a; color:#ffffff; border-radius:6px; font-size:28px; font-weight:700; letter-spacing:6px;">
                {{ $code }}
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:16px 24px 24px 24px;">
              <p style="margin:0 0 8px; font-size:13px; color:#64748b;">
                This code expires in 10 minutes.
              </p>
              <p style="margin:0; font-size:13px; color:#64748b;">
                If you didn’t request this, you can safely ignore this email.
              </p>
            </td>
          </tr>
        </table>
        <p style="margin:16px 0 0; font-size:11px; color:#94a3b8;">
          Sent by LensFlow Studio
        </p>
      </td>
    </tr>
  </table>
</body>
</html>