<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenue sur {{ $appName }}</title>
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

        .credentials-section {
            margin: 40px 0;
        }

        .credentials-card {
            background: linear-gradient(135deg, #f5f5f7 0%, #e8e8ed 100%);
            border-radius: 20px;
            padding: 32px;
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .credentials-label {
            font-size: 14px;
            color: #8e8e93;
            margin-bottom: 16px;
            font-weight: 500;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .credentials-info {
            font-size: 18px;
            font-weight: 600;
            color: #1d1d1f;
            margin-bottom: 16px;
        }

        .login-button {
            background-color: #0078d4;
            color: #ffffff !important;
            padding: 14px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            transition: background-color 0.3s ease;
        }

        .login-button:hover {
            background-color: #106ebe;
            color: #ffffff !important;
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

    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <div class="brand-container">
                <img src="https://dev-exotrack.s3.af-south-1.amazonaws.com/uploads/user-profiles/ministry.png" alt="Ministry Logo" class="ministry-logo">
                <!-- <div class="sharepoint-logo">{{ $appName }}</div> -->
                <!-- <div class="subtitle">Welcome Aboard</div> -->
            </div>
        </div>
        
        <div class="content">
            <div class="greeting">
                Bonjour, {{ $user->name }}
            </div>
            
            <div class="message">
                Nous sommes ravis de vous accueillir sur {{ $appName }} en tant que <strong>{{ $role }}</strong>. Votre compte a été créé avec succès et vous pouvez désormais accéder à la plateforme avec vos identifiants.
            </div>

            <div class="credentials-section">
                <div class="credentials-card">
                    <div class="credentials-label">Vos identifiants de connexion</div>
                    <div class="credentials-info">
                        <strong>E-mail :</strong> {{ $user->email }}<br>
                        <strong>Mot de passe :</strong> {{ $temporaryPassword }}
                    </div>
                    <a href="{{ $loginUrl }}" class="login-button">Se connecter à votre compte</a>
                </div>
            </div>

            <div class="message">
                Pour des raisons de sécurité, nous vous recommandons vivement de changer votre mot de passe temporaire lors de votre première connexion. Si vous avez des questions ou besoin d`aide, n`hésitez pas à contacter notre équipe d`assistance.
            </div>
        </div>
        
        <div class="footer">
            <div class="brand-fusion">
                <div class="exotrack-logo">
                    <span class="exotrack-text">{{ $appName }}</span>
                </div>
            </div>
            
            <div class="footer-links">
                <a href="#">Politique de confidentialité</a><br>
                Ceci est un message automatisé du système {{ $appName }}.
            </div>
        </div>
    </div>
</body>
</html>

