<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>{{ $subject }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body, table, td, p, a, li, div, span, strong {
      font-family: 'Inter', Arial, Helvetica, sans-serif !important;
    }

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
      .details-box {
        background-color: #2b2b2b !important;
        color: #ffffff !important;
      }
      a {
        color: #4ea3ff !important;
      }
    }
  </style>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f4; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
  <center style="width:100%;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
      <tr>
        <td align="center">
          <table class="email-container" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden;" width="100%">

            <!-- Header -->
            <tr>
              <td class="header" bgcolor="#2162c4" align="center" style="padding:20px; color:#ffffff; font-size:24px; font-weight:bold; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                Cellule Fiscale
                <div style="font-size:12px; font-weight:normal; color:#ffffff; font-family: 'Inter', Arial, Helvetica, sans-serif;">{{ strtoupper($notificationType === 'new_file_for_coordinator' ? 'NOUVELLE DEMANDE SOUMISE' : ($notificationType === 'ready_fo_creation' ? 'DEMANDE PRÊTE' : 'NOTIFICATION')) }}</div>
              </td>
            </tr>

            <!-- Body -->
            <tr>
              <td style="padding:30px; font-size:16px; line-height:1.5; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                <p style="margin:0 0 15px 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Bonjour {{ $recipientName }},</strong></p>
                <p style="margin:0 0 15px 0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  {{ $emailMessage }}
                </p>

                <!-- Request Details -->
                <table class="details-box" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f2f2f2; border-radius:6px; padding:20px; margin:20px 0; font-size:16px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  <tr>
                    <td style="color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Numéro de demande :</strong> {{ $requestDetails['request_number'] }}</td>
                  </tr>
                  <tr>
                    <td style="padding-top:8px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Nom du projet :</strong> {{ $requestDetails['project_name'] }}</td>
                  </tr>
                  <tr>
                    <td style="padding-top:8px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Référence du projet :</strong> {{ $requestDetails['project_reference'] }}</td>
                  </tr>
                  <tr>
                    <td style="padding-top:8px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Montant total :</strong> {{ $requestDetails['total_amount'] }}</td>
                  </tr>
                  <tr>
                    <td style="padding-top:8px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Statut actuel :</strong> {{ $requestDetails['current_status'] }}</td>
                  </tr>
                  <tr>
                    <td style="padding-top:8px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Date de création :</strong> {{ $requestDetails['created_date'] }}</td>
                  </tr>
                </table>

                @if($schedulingSheet)
                <table class="details-box" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f9f9f9; border-radius:6px; padding:20px; margin:20px 0; font-size:16px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                  <tr>
                    <td style="color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Numéro FO :</strong> {{ $requestDetails['fo_number'] ?? 'N/D' }}</td>
                  </tr>
                  <tr>
                    <td style="padding-top:8px; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;"><strong>Date de création FO :</strong> {{ $requestDetails['fo_created_date'] ?? 'N/D' }}</td>
                  </tr>
                </table>
                @endif

                <p style="margin:0; color:#333333; font-family: 'Inter', Arial, Helvetica, sans-serif;">Veuillez examiner la demande dès que possible via le système Cellule Fiscale.</p>
              </td>
            </tr>

            <!-- Footer -->
            <tr>
              <td align="center" style="padding:20px; font-size:12px; color:#555555; font-family: 'Inter', Arial, Helvetica, sans-serif;">
                Cellule Fiscale <br>
                <a href="#" style="color:#2162c4; text-decoration:none; font-family: 'Inter', Arial, Helvetica, sans-serif;">Politique de confidentialité</a>
                <br><br>
                Ceci est un message automatisé du système Cellule Fiscale.
              </td>
            </tr>

          </table>
        </td>
      </tr>
    </table>
  </center>
</body>
</html>