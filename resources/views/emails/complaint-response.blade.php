<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Desk Update</title>
</head>
<body style="margin:0;padding:32px 16px;background-color:#F5F7FA;font-family:'Segoe UI',Arial,sans-serif;color:#0C1F42;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:500px;background-color:#FFFFFF;border:1px solid #E3E8F2;border-radius:14px;overflow:hidden;">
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
                        <td style="padding:10px 32px 30px;">
                            <h2 style="margin:0 0 8px;font-size:20px;font-weight:700;color:#0C1F42;text-align:center;">Support Desk Update</h2>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#5B677D;text-align:center;">
                                Hi {{ $recipientName }}, there is an update on your submitted inquiry:
                            </p>

                            <div style="padding:16px 18px;border-radius:12px;background-color:#F8FAFF;border:1px solid #DCE7F9;margin-bottom:18px;">
                                <div style="font-size:12px;font-weight:700;color:#5B677D;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;">Subject</div>
                                <div style="font-size:15px;font-weight:700;color:#0C1F42;margin-bottom:12px;">{{ $complaintTitle }}</div>

                                <div style="font-size:12px;font-weight:700;color:#5B677D;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;">Status</div>
                                <span style="display:inline-block;padding:4px 12px;border-radius:999px;background-color:#E8F1FF;color:#286DC8;font-size:12.5px;font-weight:700;">
                                    {{ $statusLabel }}
                                </span>

                                @if(filled($resolutionNotes))
                                    <div style="margin-top:14px;padding-top:12px;border-top:1px solid #E3EAF7;">
                                        <div style="font-size:12px;font-weight:700;color:#5B677D;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;">Response Notes</div>
                                        <div style="font-size:14px;line-height:1.6;color:#0C1F42;">{{ $resolutionNotes }}</div>
                                    </div>
                                @endif
                            </div>

                            <p style="margin:0;font-size:12.5px;color:#8A94A6;text-align:center;">
                                Thank you for contacting Medical Lab Connect Tanzania.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
