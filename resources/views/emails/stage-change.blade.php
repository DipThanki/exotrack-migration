<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mise à jour du statut de demande</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    /* Inherits OTP style */
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
      background: #ffffff;
      color: #1d1d1f;
      line-height: 1.6;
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
    }

    .message {
      font-size: 16px;
      line-height: 1.7;
      margin-bottom: 40px;
      color: #6e6e73;
      font-weight: 400;
    }

    .stage-card {
      background: linear-gradient(135deg, #f5f5f7 0%, #e8e8ed 100%);
      border-radius: 20px;
      padding: 24px 32px;
      margin-bottom: 24px;
      border: 1px solid rgba(0, 0, 0, 0.05);
      position: relative;
    }

    .stage-card::before {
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

    .stage-title {
      font-size: 18px;
      font-weight: 600;
      color: #1d1d1f;
      margin-bottom: 6px;
    }

    .stage-status {
      font-size: 14px;
      color: #8e8e93;
      font-weight: 500;
      margin-bottom: 8px;
    }

    .comment-box {
      font-size: 14px;
      color: #333;
      background: rgba(0, 120, 212, 0.05);
      padding: 12px 16px;
      border-radius: 12px;
      margin-top: 8px;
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
      background: linear-gradient(135deg, #0078d4, #106ebe);
      border-radius: 8px;
      position: relative;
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
    }

    @media (max-width: 640px) {
      .email-container { margin: 10px; }
      .header, .content, .footer { padding: 30px 24px; }
      .greeting { font-size: 20px; }
      .stage-title { font-size: 16px; }
    }
  </style>
</head>
<body>
  <div class="email-container">
    <div class="header">
      <div class="brand-container">
        <div class="sharepoint-logo">CELLULE FISCALE</div>
        <div class="subtitle">Mise à jour de l'avancement de la demande</div>
      </div>
    </div>

    <div class="content">
      <div class="greeting">Bonjour {{ $user->first_name ?? $user->name ?? $user }},</div>
      <div class="message">
        Votre demande n°{{ $request->request_unique_number }} a été mise à jour. Voici le statut actuel de votre demande et des étapes d'évaluation :
      </div>

      @php
        $stages = array_keys($requestFlow);
        $currentIndex = array_search($newStatus, $stages);
        if ($newStatus == 'Completed') {
            $currentIndex = count($stages);
        }
      @endphp

      @foreach($stages as $index => $stage)
        @php
          $stageCompleted = $index < $currentIndex || ($newStatus == 'Completed' && $index < count($stages));
          $stageCurrent = $index === $currentIndex && $newStatus !== 'Completed';
          $stagePending = $index > $currentIndex;
          
          // Find matching track for this stage
          $stageTrack = $allTracks->where('status', $stage)->first();
        @endphp
        
        <div class="stage-card">
          <div class="stage-title">Étape {{ $index + 1 }}: {{ $stage }}</div>
          @if($stageCompleted)
            <div class="stage-status">✅ Terminée</div>
            @if($stageTrack && $stageTrack->comment)
              <div class="comment-box">{{ $stageTrack->comment }}</div>
            @endif
          @elseif($stageCurrent)
            <div class="stage-status">🔄 En cours</div>
            @if($comment && $stage === $newStatus)
              <div class="comment-box">{{ $comment }}</div>
            @endif
          @else
            <div class="stage-status">⏳ En attente</div>
          @endif
        </div>
      @endforeach

      @if($newStatus === 'Completed')
        <div class="message">
          🎉 Félicitations ! Votre demande a été complétée avec succès. Vous recevrez bientôt vos documents finaux.
        </div>
      @elseif($newStatus === 'Rejected')
        <div class="message">
          ❌ Malheureusement, votre demande a été rejetée. Veuillez nous contacter pour plus d'informations ou pour soumettre une nouvelle demande.
        </div>
      @else
        <div class="message">
          Nous vous informerons dès que votre demande passera à l'étape suivante. Merci pour votre patience.
        </div>
      @endif
    </div>

    <div class="footer">
      <div class="brand-fusion">
        <div class="exotrack-logo">
          <div class="exotrack-icon"></div>
          <span class="exotrack-text">Cellule Fiscale</span>
        </div>
      </div>
      <div class="footer-links">
        <a href="#">Politique de confidentialité</a><br />
        Cet email est généré par le système de suivi des demandes de la Cellule Fiscale.
      </div>
    </div>
  </div>
</body>
</html>
