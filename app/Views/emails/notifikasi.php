<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?></title>
</head>
<body style="margin:0;padding:0;background:#f2f5f0;color:#253328;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f2f5f0;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:#176b3a;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;">Ma'had Al-Jami'ah UINSA</div>
                            <div style="font-size:23px;font-weight:bold;margin-top:8px;"><?= esc($title) ?></div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px 12px;font-size:15px;line-height:1.65;">
                            <?php if ($isTest): ?>
                                <div style="margin-bottom:18px;padding:12px 14px;border-left:4px solid #e3b527;background:#fff8dc;color:#5a4913;font-weight:bold;">
                                    Email uji coba. Informasi berikut menggunakan data yang tersimpan dan bukan transaksi baru.
                                </div>
                            <?php endif; ?>
                            <p style="margin:0 0 18px;"><?= esc($intro) ?></p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:14px;">
                                <?php foreach ($details as $label => $value): ?>
                                    <tr>
                                        <td style="width:42%;padding:11px 8px;border-bottom:1px solid #e7ece7;color:#526357;vertical-align:top;"><?= esc($label) ?></td>
                                        <td style="padding:11px 8px;border-bottom:1px solid #e7ece7;font-weight:bold;vertical-align:top;"><?= esc((string) $value) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                            <div style="margin-top:20px;padding:14px 16px;border-left:4px solid #e3b527;background:#fff9e6;line-height:1.6;">
                                <?= esc($notice) ?>
                            </div>
                            <p style="margin:22px 0 0;">Wassalamu’alaikum warahmatullahi wabarakatuh.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background:#f7f9f6;color:#66736a;font-size:12px;line-height:1.5;">
                            Email ini dikirim otomatis oleh Sistem Informasi Manajemen Pendaftaran dan Pembayaran Ma'had UINSA.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
