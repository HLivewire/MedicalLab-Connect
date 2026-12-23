<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Code</title>
</head>
<body style="margin:0;padding:32px 16px;background-color:#F5F7FA;font-family:'Segoe UI',Arial,sans-serif;color:#0C1F42;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:460px;background-color:#FFFFFF;border:1px solid #E3E8F2;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td align="center" style="padding:28px 28px 14px;">
                            @php
                                $logoPath = public_path('front/uploads/logo-dark.png');
                                $logoSrc = (isset($message) && is_file($logoPath))
                                    ? $message->embed($logoPath)
                                    : asset('front/uploads/logo-dark.png');
                            @endphp
                            <img src="{{ $logoSrc }}" alt="Medical Lab Connect" style="height:44px;width:auto;display:block;">
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:8px 32px 30px;">
                            <h2 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#0C1F42;">Reset Your Password</h2>
                            <p style="margin:0 0 22px;font-size:14px;line-height:1.5;color:#5B677D;">
                                Hi {{ $recipientName }}, enter this 6-digit code to reset your password:
                            </p>
                            <div style="display:inline-block;padding:14px 28px;border-radius:12px;background-color:#F0F6FF;border:1.5px solid #286DC8;font-size:30px;font-weight:800;letter-spacing:8px;color:#0C1F42;">
                                {{ $code }}
                            </div>
                            <p style="margin:20px 0 0;font-size:12.5px;color:#8A94A6;">
                                Expires in {{ $expiresInMinutes }} minutes. Ignore if you didn't request a password reset.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
