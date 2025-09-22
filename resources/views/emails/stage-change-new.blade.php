<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Notification - Cellule Fiscale</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- Load Inter font -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      background-color: #f7f7f7;
      font-family: 'Inter', Arial, sans-serif;
    }
    table {
      border-spacing: 0;
      width: 100%;
    }
    .email-container {
      max-width: 600px;
      margin: 0 auto;
      background-color: #ffffff;
      border-radius: 8px;
      overflow: hidden;
    }
    .header {
      background-color: #004aad;
      color: #ffffff;
      padding: 20px;
      text-align: center;
      font-size: 20px;
      font-weight: 600;
    }
    .content {
      padding: 30px;
      font-size: 15px;
      line-height: 1.5;
      color: #333333;
    }
    .section-title {
      font-weight: 600;
      margin: 20px 0 10px;
      font-size: 16px;
      color: #333333;
    }
    .details-table {
      width: 100%;
      border-collapse: collapse;
      margin: 10px 0 20px;
    }
    .details-table td {
      padding: 8px 5px;
      font-size: 14px;
      color: #333333;
    }
    .footer {
      background-color: #f0f0f0;
      text-align: center;
      padding: 20px;
      font-size: 13px;
      color: #555555;
    }
    @media (prefers-color-scheme: dark) {
      body {
        background-color: #121212 !important;
      }
      .email-container {
        background-color: #1e1e1e !important;
      }
      .header {
        background-color: #004aad !important;
        color: #ffffff !important;
      }
      .content, .content td, .section-title, .footer {
        color: #ffffff !important;
      }
      .footer {
        background-color: #2c2c2c !important;
      }
    }
  </style>
</head>
<body>
  <center>
    <table role="presentation" class="email-container">
      <tr>
        <td class="header">
          Cellule Fiscale
        </td>
      </tr>
      <tr>
        <td class="content">
          <p><strong>Bonjour {{ $user->first_name ? ($user->first_name . ' ' . $user->last_name) : ($user->name ?? 'Utilisateur') }},</strong></p>
          <p>Votre dossier est maintenant à l'étape <strong>{{ $newStatus }}</strong>.</p>

          <p class="section-title">📋 Détails de la demande</p>
          <table class="details-table">
            <tr>
              <td><strong>Numéro de demande :</strong></td>
              <td>{{ $request->request_unique_number ?? 'N/A' }}</td>
            </tr>
            <tr>
              <td><strong>Nom du projet :</strong></td>
              <td>{{ $request->project->name ?? 'N/A' }}</td>
            </tr>
            <tr>
              <td><strong>Référence du projet :</strong></td>
              <td>{{ $request->project->reference ?? 'N/A' }}</td>
            </tr>
            @if($request->contract)
            <tr>
              <td><strong>Nom du contrat :</strong></td>
              <td>{{ $request->contract->name ?? 'N/A' }}</td>
            </tr>
            <tr>
              <td><strong>Référence du contrat :</strong></td>
              <td>{{ $request->contract->reference ?? 'N/A' }}</td>
            </tr>
            @endif
            <tr>
              <td><strong>Montant total de la taxe :</strong></td>
              <td>{{ number_format($request->entities->sum('tax_amount'), 2) }} {{ $request->contract->currency ?? 'USD' }}</td>
            </tr>
            <tr>
              <td><strong>Statut actuel :</strong></td>
              <td>{{ $newStatus }}</td>
            </tr>
            <tr>
              <td><strong>Date de création :</strong></td>
              <td>{{ $request->created_at ? $request->created_at->format('d/m/Y') : 'N/A' }}</td>
            </tr>
          </table>


          @if($newStatus === 'Rejected')
          <div style="background-color: #fef2f2; padding: 15px; border-radius: 6px; border-left: 4px solid #dc2626; margin-bottom: 20px;">
            <p style="color: #dc2626; font-weight: 600; margin: 0 0 10px 0;">❌ Demande Rejetée</p>
            <p style="margin: 0; color: #374151;">Malheureusement, votre demande a été rejetée. Veuillez nous contacter pour plus d'informations ou pour soumettre une nouvelle demande.</p>
          </div>
          @elseif($newStatus === 'Completed' || $newStatus === 'Title Generation')
          <div style="background-color: #f0fdf4; padding: 15px; border-radius: 6px; border-left: 4px solid #16a34a; margin-bottom: 20px;">
            <p style="color: #16a34a; font-weight: 600; margin: 0 0 10px 0;">🎉 Félicitations !</p>
            <p style="margin: 0; color: #374151;">Votre demande a été complétée avec succès. Vous recevrez bientôt vos documents finaux.</p>
          </div>
          @endif

          <p>Cordialement,<br><strong>Cellule Fiscale</strong></p>
        </td>
      </tr>
      <tr>
        <td class="footer">
          <p><a href="#" style="color:inherit; text-decoration:none;">Politique de confidentialité</a></p>
          <p>Il s'agit d'un message automatique envoyé par le système Cellule Fiscale.</p>
        </td>
      </tr>
    </table>
  </center>
</body>
</html>