<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Bienvenue sur {{ $appName }}</title>
  <!-- Google Fonts: Inter -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body, table, td, p, a, li, div, span, strong {
      font-family: 'Inter', Arial, Helvetica, sans-serif !important;
    }

    /* Dark mode overrides */
    @media (prefers-color-scheme: dark) {
      body, .email-container {
        background-color: #121212 !important;
        color: #ffffff !important;
      }
      td, p, span, div, strong, li {
        color: #ffffff !important;
      }
      .header {
        background-color: #1a73e8 !important;
        color: #ffffff !important;
      }
      .credentials-box {
        background-color: #2b2b2b !important;
        color: #ffffff !important;
      }
      .help-box {
        background-color: #3a3a3a !important;
        color: #ffffff !important;
        border-color: #555555 !important;
      }
      a {
        color: #4ea3ff !important;
      }
    }
  </style>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f4; font-family:'Inter', Arial, Helvetica, sans-serif; color:#333333;">
  <center style="width:100%;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
      <tr>
        <td align="center">
          <table class="email-container" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden;" width="100%">
            
            <!-- Header -->
            <tr>
              <td class="header" bgcolor="#2162c4" align="center" style="padding:20px; color:#ffffff; font-size:24px; font-weight:bold; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                {{ $appName }}
                <div style="font-size:12px; font-weight:normal; color:#ffffff; font-family: 'Inter', Arial, Helvetica, sans-serif;">BIENVENUE À BORD</div>
              </td>
            </tr>
            
            <!-- Body -->
            <tr>
              <td style="padding:30px; font-size:16px; line-height:1.5; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                <p style="margin:0 0 15px 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  <strong>Bonjour {{ $user->first_name ? ($user->first_name . ' ' . $user->last_name) : $user->name }},</strong>
                </p>
                <p style="margin:0 0 15px 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  Nous sommes ravis de vous accueillir sur {{ $appName }} en tant que {{ $role }}. Votre compte a été créé avec succès et vous pouvez maintenant accéder à la plateforme en utilisant vos identifiants.
                </p>

                <!-- Credentials -->
                <table width="100%" cellspacing="0" cellpadding="0" style="margin:20px 0;">
                  <tr>
                    <td align="center">
                      <div class="credentials-box" style="background-color:#f2f2f2; border-radius:6px; padding:20px; font-size:16px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                        <p style="margin:0 0 10px 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Email :</strong> {{ $user->email }}</p>
                        <p style="margin:0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Mot de passe :</strong> {{ $temporaryPassword }}</p>
                      </div>
                    </td>
                  </tr>
                </table>

                <!-- Security Notice -->
                <p style="margin:0 0 15px 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  Pour des raisons de sécurité, nous vous recommandons vivement de changer votre mot de passe temporaire lors de votre première connexion.
                </p>

                <!-- Support -->
                <div class="help-box" style="border:1px solid #f0a0a0; border-radius:6px; padding:15px; background-color:#fff5f5; color:#333333; font-size:14px; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  <strong style="color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">Besoin d'aide ?</strong>
                  <p style="margin:5px 0 0 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">Si vous avez des questions ou besoin d'assistance, n'hésitez pas à contacter notre équipe de support.</p>
                </div>
              </td>
            </tr>

            <!-- Footer -->
            <tr>
              <td align="center" style="padding:20px; font-size:12px; color:#555555; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                {{ $appName }} <br>
                <a href="#" style="color:#2162c4; text-decoration:none; font-family: 'Inter', Arial, Helvetica, sans-serif;">Politique de confidentialité</a>
                <br><br>
                Cet e-mail est généré automatiquement via le système {{ $appName }}.
              </td>
            </tr>

          </table>
        </td>
      </tr>
    </table>
  </center>
</body>
</html>