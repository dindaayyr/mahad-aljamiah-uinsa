<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($subject) ?></title>
</head>
<body style="margin:0;padding:24px 12px;background:#f2f5f0;color:#253328;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:22px 26px;background:#176b3a;color:#ffffff;font-size:21px;font-weight:bold;"><?= esc($subject) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:26px;font-size:15px;line-height:1.7;"><?= nl2br(esc($message)) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:15px 26px;background:#f7f9f6;color:#66736a;font-size:12px;">Ma'had Al-Jami'ah UINSA</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
