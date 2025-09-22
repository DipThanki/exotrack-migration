<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $subject }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
            padding: 20px;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }

        .header {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            padding: 40px;
            text-align: center;
        }

        .ministry-logo {
            width: 100%;
            height: 120px;
            object-fit: contain;
            border: none;
            box-shadow: none;
            padding: 0;
            border-radius: 0;
        }

        .subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            font-weight: 400;
        }

        .content {
            padding: 40px 30px;
        }

        .greeting {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 24px;
            color: #1e293b;
        }

        .main-message {
            font-size: 16px;
            line-height: 1.7;
            margin-bottom: 30px;
            background-color: #f1f5f9;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #2563eb;
        }

        .request-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 25px;
        }

        .request-info h3 {
            font-size: 18px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 10px 0;
            font-size: 14px;
            vertical-align: top;
        }

        .info-label {
            font-weight: 500;
            color: #64748b;
            width: 150px;
        }

        .info-value {
            font-weight: 600;
            color: #1e293b;
        }

        .comment-section {
            background-color: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .comment-title {
            font-size: 16px;
            font-weight: 600;
            color: #92400e;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .comment-text {
            font-size: 14px;
            color: #78350f;
            line-height: 1.6;
        }

        .status-badge {
            display: inline-block;
            background-color: #dbeafe;
            color: #1e40af;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 9999px;
            text-transform: uppercase;
        }

        .next-steps {
            background-color: #f0fdf4;
            border: 1px solid #22c55e;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
        }

        .next-steps h4 {
            font-size: 16px;
            font-weight: 600;
            color: #15803d;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .next-steps p {
            font-size: 14px;
            color: #166534;
            line-height: 1.6;
        }

        .footer {
            background: #f8fafc;
            padding: 30px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .footer-icon {
            width: 28px;
            height: 28px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
        }

        .footer-text {
            font-size: 22px;
            font-weight: 600;
            color: #1e293b;
        }

        .footer-links {
            font-size: 12px;
            color: #64748b;
            line-height: 1.5;
        }

        .footer-links a {
            color: #2563eb;
            text-decoration: none;
        }

        .brand-fusion {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .exotrack-logo {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .exotrack-text {
            font-size: 20px;
            font-weight: 600;
            color: #1d1d1f;
            letter-spacing: -0.5px;
        }

        /* Notification type specific styles */
        .rejected .main-message,
        .ministerial_rejected .main-message {
            background-color: #fef2f2;
            border-left-color: #ef4444;
        }

        .approved .main-message {
            background-color: #f0fdf4;
            border-left-color: #22c55e;
        }

        .info-needed .main-message {
            background-color: #fffbeb;
            border-left-color: #f59e0b;
        }
    </style>
</head>
<body>
  <div class="email-container {{ $notificationType }}">
    <div class="header">
        <div class="brand-container">
            <img src="https://dev-exotrack.s3.af-south-1.amazonaws.com/uploads/user-profiles/ministry.png" alt="Ministry Logo" class="ministry-logo">
        </div>
    </div>

    <div class="content">
        <div class="greeting">Bonjour {{ $recipientName }},</div>
        
        <div class="main-message">
            {{ $emailMessage }}
        </div>

        <div class="request-info">
            <h3>
                📋 Informations de votre demande
            </h3>
            <table class="info-table">
                <tr>
                    <td class="info-label">Numéro de demande</td>
                    <td class="info-value">{{ $requestDetails['request_number'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">Nom du projet</td>
                    <td class="info-value">{{ $requestDetails['project_name'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">Référence du projet</td>
                    <td class="info-value">{{ $requestDetails['project_reference'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">Montant total</td>
                    <td class="info-value">{{ $requestDetails['total_amount'] }}</td>
                </tr>
                <tr>
                    <td class="info-label">Statut actuel</td>
                    <td class="info-value">
                        <span class="status-badge">{{ $requestDetails['current_status'] }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="info-label">Date de création</td>
                    <td class="info-value">{{ $requestDetails['created_date'] }}</td>
                </tr>
            </table>
        </div>

        @if($comment)
        <div class="comment-section">
            <div class="comment-title">
                💬 Commentaire
            </div>
            <div class="comment-text">{{ $comment }}</div>
        </div>
        @endif

        @if($schedulingSheet)
        <div class="request-info">
            <h3>
                📄 Document FO
            </h3>
            <table class="info-table">
                <tr>
                    <td class="info-label">Numéro FO</td>
                    <td class="info-value">{{ $requestDetails['fo_number'] ?? 'N/D' }}</td>
                </tr>
                <tr>
                    <td class="info-label">Date de création FO</td>
                    <td class="info-value">{{ $requestDetails['fo_created_date'] ?? 'N/D' }}</td>
                </tr>
            </table>
        </div>
        @endif

        @php
            $nextStepsMessage = '';
            switch($notificationType) {
                case 'application_received':
                    $nextStepsMessage = 'Votre demande sera examinée par le Secrétariat. Vous serez informé de tout changement de statut.';
                    break;
                case 'secretariat_approved':
                    $nextStepsMessage = 'Votre demande progresse maintenant vers le Coordinateur pour validation finale.';
                    break;
                case 'coordinator_approved':
                    $nextStepsMessage = 'Votre demande est maintenant sous révision par les autorités fiscales compétentes.';
                    break;
                case 'file_next_step':
                    $nextStepsMessage = 'Votre demande progresse vers la préparation du document de programmation (FO).';
                    break;
                case 'file_in_fo_document':
                    $nextStepsMessage = 'Votre demande est incluse dans le document FO et attend l'approbation ministérielle.';
                    break;
                case 'file_with_minister':
                    $nextStepsMessage = 'Votre demande est sous révision au niveau ministériel pour décision finale.';
                    break;
                case 'documents_ready_collection':
                    $nextStepsMessage = 'Vous pouvez maintenant récupérer vos documents d'exemption fiscale au Secrétariat.';
                    break;
                case 'secretariat_rejected':
                case 'coordinator_rejected':
                case 'ministerial_rejected':
                    $nextStepsMessage = 'Si vous souhaitez faire appel de cette décision ou soumettre une nouvelle demande, veuillez contacter le Secrétariat.';
                    break;
                case 'more_info_needed':
                    $nextStepsMessage = 'Veuillez fournir les informations demandées dans les plus brefs délais pour permettre la poursuite du traitement de votre demande.';
                    break;
                default:
                    $nextStepsMessage = 'Nous vous tiendrons informé de l'avancement de votre demande.';
            }
        @endphp

        @if($nextStepsMessage)
        <div class="next-steps">
            <h4>
                🚀 Prochaines étapes
            </h4>
            <p>{{ $nextStepsMessage }}</p>
        </div>
        @endif
    </div>

    <div class="footer">
        <div class="brand-fusion">
            <div class="exotrack-logo">
            <span class="exotrack-text">Cellule Fiscale</span>
            </div>
        </div>
        
        <div class="footer-links">
            <a href="#">Politique de confidentialité</a><br>
            Ceci est un message automatisé du système Cellule Fiscale.
        </div>
    </div>
  </div>
</body>
</html>
