<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('form-builder::form-builder.mail.subject', ['form' => $formName]) }}</title>
</head>
<body style="margin:0;padding:24px;background:#f7f5f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2a24;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid #e7e2d8;">
                <p style="margin:0 0 4px;font-size:12px;letter-spacing:0.12em;text-transform:uppercase;color:#4f7a5b;font-weight:700;">
                    {{ __('form-builder::form-builder.mail.heading') }}
                </p>
                <h1 style="margin:0;font-size:22px;line-height:1.3;">{{ $formName }}</h1>
                @if ($submittedAt)
                    <p style="margin:6px 0 0;font-size:13px;color:#6b7280;">{{ $submittedAt }}</p>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:8px 28px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    @foreach ($rows as $row)
                        <tr>
                            <th align="left" style="padding:12px 16px 12px 0;width:34%;font-size:12px;text-transform:uppercase;letter-spacing:0.08em;color:#6b7280;vertical-align:top;font-weight:600;">
                                {{ $row['label'] }}
                            </th>
                            <td style="padding:12px 0;font-size:14px;line-height:1.5;white-space:pre-line;">
                                {{ $row['value'] !== '' ? $row['value'] : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
