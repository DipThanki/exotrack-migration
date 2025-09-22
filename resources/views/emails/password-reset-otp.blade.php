<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cellule Fiscale - Vérification du Compte</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            line-height: 1.6;
            color: #1d1d1f;
            background: #ffffff;
            min-height: 100vh;
            padding: 20px;
        }
        
        .email-container {
            max-width: 640px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #0078d4 0%, #106ebe 100%);
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .brand-container {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0;
            width: 100%;
            height: 100%;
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
        
        .sharepoint-logo {
            color: white;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
            font-weight: 400;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        
        .content {
            padding: 50px 40px;
        }
        
        .greeting {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 24px;
            color: #1d1d1f;
        }
        
        .message {
            font-size: 16px;
            line-height: 1.7;
            margin-bottom: 40px;
            color: #6e6e73;
            font-weight: 400;
        }
        
        .verification-section {
            margin: 40px 0;
        }
        
        .verification-card {
            background: linear-gradient(135deg, #f5f5f7 0%, #e8e8ed 100%);
            border-radius: 20px;
            padding: 32px;
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .verification-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #ffeaa7);
            background-size: 400% 400%;
            animation: gradientShift 3s ease infinite;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .verification-label {
            font-size: 14px;
            color: #8e8e93;
            margin-bottom: 16px;
            font-weight: 500;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        
        .verification-code {
            font-size: 36px;
            font-weight: 700;
            color: #1d1d1f;
            font-family: 'SF Mono', 'Monaco', 'Inconsolata', 'Roboto Mono', monospace;
            letter-spacing: 4px;
            margin-bottom: 16px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .timer-info {
            font-size: 13px;
            color: #ff6b6b;
            font-weight: 500;
            background: rgba(255, 107, 107, 0.1);
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .troubleshooting {
            margin-top: 40px;
            background: #f9f9f9;
            border-radius: 16px;
            padding: 24px;
            border-left: 4px solid #ff6b6b;
        }
        
        .troubleshooting-title {
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 12px;
            font-size: 16px;
        }
        
        .troubleshooting-text {
            font-size: 14px;
            color: #6e6e73;
            line-height: 1.6;
        }
        
        .footer {
            background: #f5f5f7;
            padding: 40px;
            text-align: center;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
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
        
        .exotrack-icon {
            width: 32px;
            height: 32px;
            position: relative;
            background: linear-gradient(135deg, #0078d4, #106ebe);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .exotrack-icon::before {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            background: linear-gradient(45deg, #4ecdc4, #45b7d1);
            border-radius: 50%;
            top: 6px;
            left: 6px;
        }
        
        .exotrack-icon::after {
            content: '';
            position: absolute;
            width: 14px;
            height: 14px;
            background: linear-gradient(45deg, #ff6b6b, #ffa500);
            border-radius: 50%;
            top: 9px;
            left: 9px;
            z-index: 1;
        }
        
        .exotrack-text {
            font-size: 20px;
            font-weight: 600;
            color: #1d1d1f;
            letter-spacing: -0.5px;
        }
        
        .footer-links {
            font-size: 12px;
            color: #8e8e93;
            margin-top: 16px;
            line-height: 1.5;
        }
        
        .footer-links a {
            color: #0078d4;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-links a:hover {
            color: #106ebe;
        }
        
        @media (max-width: 640px) {
            .email-container {
                margin: 10px;
                border-radius: 20px;
            }
            
            .header, .content, .footer {
                padding: 30px 24px;
            }
            
            .verification-code {
                font-size: 28px;
                letter-spacing: 2px;
            }
            
            .brand-fusion {
                flex-direction: row;
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <div class="brand-container">
                <div class="sharepoint-logo">Cellule Fiscale</div>
<div class="subtitle">Vérification du Compte</div>
            </div>
        </div>
        
        <div class="content">
            <div class="greeting">
                Bonjour,
            </div>
            
            <div class="message">
                Bienvenue dans Cellule Fiscale ! Pour assurer la sécurité de votre compte et accéder à toutes les fonctionnalités, veuillez vérifier votre adresse e-mail en utilisant le code de vérification ci-dessous. Ce code est valide pour {{ $expirationMinutes }} minutes seulement. Si vous demandez un nouveau code, le code actuel deviendra invalide.
            </div>
            
            <div class="verification-section">
                <div class="verification-card">
<div class="verification-label">Code de Vérification du Compte</div>
                    <div class="verification-code">{{ $otp }}</div>
<div class="timer-info">⏱ Valide pour {{ $expirationMinutes }} minutes</div>
                </div>
            </div>
            
            <div class="troubleshooting">
<div class="troubleshooting-title">Vous rencontrez des difficultés avec le code de vérification ?</div>
                <div class="troubleshooting-text">
                    Si vous rencontrez des difficultés avec le code de vérification, assurez-vous que :
                    <ul style="margin:8px 0 0 18px; padding:0;">
                        <li>Vous saisissez le code dans les {{ $expirationMinutes }} minutes imparties</li>
                        <li>Vous vérifiez votre dossier spam/courrier indésirable pour le dernier email de vérification</li>
                        <li>Vous demandez un nouveau code de vérification si celui-ci a expiré</li>
                    </ul>
                    Si les problèmes persistent, veuillez contacter notre équipe de support avec les détails de votre compte.
                </div>
            </div>
        </div>
        
        <div class="footer">
            <div class="brand-fusion">
                <div class="exotrack-logo">
                    <!-- <div class="exotrack-icon"></div> -->
                    <span class="exotrack-text">Cellule Fiscale</span>
                </div>
            </div>
            
            <div class="footer-links">
                <a href="#">Politique de confidentialité</a><br>
                Cet e-mail est généré via le système de vérification de Cellule Fiscale.
            </div>
        </div>
    </div>
</body>
</html>
