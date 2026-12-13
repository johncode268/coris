<!doctype html>
<html lang="{{ $locale === 'en' ? 'en' : 'fr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $locale === 'en' ? 'Your verification code' : 'Votre code de vérification' }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#101624;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
    <tr>
      <td>
        <p style="margin:0 0 8px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#0f766e;">
          CORIS BOURSE
        </p>
        <h1 style="margin:0 0 16px;font-size:22px;">
          {{ $locale === 'en' ? 'Confirm your contact details' : 'Confirmez vos coordonnées' }}
        </h1>
        <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#334155;">
          {{ $locale === 'en'
              ? 'Enter this one-time code in the portal. It expires shortly.'
              : 'Saisissez ce code à usage unique dans le portail. Il expire rapidement.' }}
        </p>
        <p style="margin:0 0 24px;font-size:34px;letter-spacing:.28em;font-weight:700;color:#101624;">
          {{ $code }}
        </p>
        <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
          {{ $locale === 'en'
              ? 'If you did not request this code, ignore this message and contact support.'
              : 'Si vous n’êtes pas à l’origine de cette demande, ignorez ce message et contactez le support.' }}
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
