<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:32px 16px;background-color:#F5F7FA;font-family:'Segoe UI',Arial,sans-serif;color:#0C1F42;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:480px;background-color:#FFFFFF;border:1px solid #E3E8F2;border-radius:14px;overflow:hidden;">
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
                        <td align="center" style="padding:10px 32px 30px;">
                            <div style="margin-bottom:12px;">
                                @if($approved)
                                    <span style="display:inline-block;padding:5px 14px;border-radius:999px;background-color:#E9F9EF;color:#15803D;font-size:12px;font-weight:700;">
                                        Approved
                                    </span>
                                @else
                                    <span style="display:inline-block;padding:5px 14px;border-radius:999px;background-color:#FEECEC;color:#B91C1C;font-size:12px;font-weight:700;">
                                        Action Needed
                                    </span>
                                @endif
                            </div>

                            <h2 style="margin:0 0 10px;font-size:20px;font-weight:700;color:#0C1F42;">{{ $headline }}</h2>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#5B677D;">
                                Hi {{ $recipientName }}, {{ $summary }}
                            </p>

                            @if(filled($reason))
                                <div style="padding:14px 16px;border-radius:10px;background-color:#FFF5F5;border:1px solid #FAD2D2;color:#991B1B;font-size:13.5px;line-height:1.5;text-align:left;margin-bottom:20px;">
                                    <strong>Details:</strong> {{ $reason }}
                                </div>
                            @endif

                            @if($actionUrl)
                                <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 26px;border-radius:999px;background-color:#286DC8;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">
                                    {{ $actionLabel }}
                                </a>
                            @endif

                            <p style="margin:22px 0 0;font-size:12.5px;color:#8A94A6;">
                                Medical Lab Connect Tanzania
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
