<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Note de Calcul - STS-GIECO</title>
    <style>
        @page { margin: 20mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #333; margin: 0; padding: 0; }
        .document { width: 100%; border: 1px solid #ccc; }
        /* HEADER */
        .header { text-align: center; padding: 15px; border-bottom: 2px solid #17418a; }
        .header img { height: 60px; width: auto; margin-bottom: 8px; }
        .doc-number { font-size: 14px; font-weight: bold; color: #17418a; }
        /* CONTENT */
        .content { padding: 15px; }
        .section-title { font-weight: bold; font-size: 13px; color: #17418a; margin: 15px 0 8px; border-bottom: 1px solid #17418a; padding-bottom: 3px; }
        /* INFO SECTION */
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .info-table td { padding: 5px; vertical-align: top; }
        .info-label { width: 200px; font-weight: bold; color: #17418a; }
        .info-value { color: #333; }
        /* FISCAL SECTION */
        .fiscal-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #ccc; }
        .fiscal-table td { padding: 8px; border-bottom: 1px solid #eee; }
        .fiscal-table tr:last-child td { border-bottom: none; font-weight: bold; color: #17418a; border-top: 2px solid #17418a; }
        .amount { text-align: right; font-weight: bold; color: #17418a; }
        /* DETAIL TABLE */
        .detail-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .detail-table th { background: #17418a; color: white; padding: 8px; text-align: left; font-size: 11px; }
        .detail-table td { border: 1px solid #ccc; padding: 6px; font-size: 11px; }
        .detail-table td.amount-cell { text-align: right; font-weight: bold; color: #17418a; }
        /* SIGNATURE SECTION (table-based for Dompdf) */
        .sign-table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 20px; }
        .sign-table td { width: 50%; text-align: center; padding: 14px 8px; vertical-align: top; border-top: 1px solid #ccc; }
        .signature-title { font-weight: bold; color: #17418a; margin-bottom: 5px; }
        .signature-name { font-size: 11px; }
        .date-location { text-align: center; margin-top: 15px; font-style: italic; font-size: 11px; color: #555; }
        /* WATERMARK */
        .watermark { position: fixed; top: 40%; left: 10%; width: 80%; text-align: center; opacity: 0.08; font-size: 60px; color: #17418a; transform: rotate(-30deg); z-index: 0; }
    </style>
</head>
<body>
    <!-- WATERMARK -->
    <div class="watermark">MINISTÈRE DES FINANCES</div>

    <div class="document">
        <!-- HEADER with logo only -->
        <div class="header">
            <img src="{{ public_path('images/ministry-logo.png') }}" alt="Logo">
            <div class="doc-number">NOTE DE CALCUL {{ $request_unique_number }}</div>
        </div>

        <!-- CONTENT -->
        <div class="content">
            <!-- GENERAL INFO -->
            <div class="section-title">I. Informations générales</div>
            <table class="info-table">
                <tr><td class="info-label">Nom du demandeur :</td><td class="info-value">{{ $applicant_name }}</td></tr>
                <tr><td class="info-label">Numéro du contrat :</td><td class="info-value">{{ $contract_id }}</td></tr>
                <tr><td class="info-label">Nom du contrat :</td><td class="info-value">{{ $contract_name }}</td></tr>
                <tr><td class="info-label">Projet :</td><td class="info-value">{{ $project_name }}</td></tr>
                <tr><td class="info-label">Source de financement :</td><td class="info-value">{{ $finance_by }}</td></tr>
                <tr><td class="info-label">Références requête :</td><td class="info-value">{{ $request_id }}</td></tr>
                <tr><td class="info-label">Pièces jointes :</td><td class="info-value">{{ $invoice_files }}</td></tr>
            </table>

            <!-- FISCALITE -->
            <div class="section-title">II. Fiscalité indirecte à prendre en charge</div>
            <table class="fiscal-table">
                @if($authorities['DGDA'])
                <tr><td>a) Au niveau de la DGDA :</td><td class="amount">{{ $currency }} {{ number_format($dgda_amount, 2) }}</td></tr>
                @endif
                @if($authorities['DGRAD'])
                <tr><td>b) Au niveau de la DGRAD :</td><td class="amount">{{ $currency }} {{ number_format($dgrad_amount, 2) }}</td></tr>
                @endif
                @if($authorities['DGI'])
                <tr><td>c) Au niveau de la DGI :</td><td class="amount">{{ $currency }} {{ number_format($dgi_amount, 2) }}</td></tr>
                @endif
                <tr><td>d) Total fiscalité indirecte à prendre en charge :</td><td class="amount">{{ $currency }} {{ number_format($total_amount, 2) }}</td></tr>
            </table>

            <!-- TABLEAU DETAILLE -->
            <div class="section-title">III. Tableau détaillé des frais</div>
            <table class="detail-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Libellé</th>
                        <th>Qté</th>
                        <th>Prix unitaire</th>
                        <th>Total</th>
                        <th>Taux de taxe</th>
                        <th>Montant de la taxe</th>
                        <th>TVA incluse</th>
                        <th>Droits de Douane</th>
                    </tr>
                </thead>
                <tbody>
                    @php $index = 1; @endphp
                    @foreach($entities as $entity)
                    <tr>
                        <td>{{ $index++ }}</td>
                        <td>{{ $entity->label }}</td>
                        <td class="amount-cell">{{ $entity->quantity }}</td>
                        <td class="amount-cell">{{ number_format($entity->unit_price, 2) }}</td>
                        <td class="amount-cell">{{ number_format($entity->total, 2) }}</td>
                        <td class="amount-cell">{{ $entity->tax_rate }}%</td>
                        <td class="amount-cell">{{ number_format($entity->tax_amount, 2) }}</td>
                        <td class="amount-cell">{{ number_format($entity->vat_included, 2) }}</td>
                        <td>{{ $entity->custom_duties }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td colspan="4"><strong>Total Approuvé:</strong></td>
                        <td class="amount-cell"><strong>{{ number_format($entities->sum('total'), 2) }}</strong></td>
                        <td class="amount-cell">-</td>
                        <td class="amount-cell"><strong>{{ number_format($entities->sum('tax_amount'), 2) }}</strong></td>
                        <td class="amount-cell"><strong>{{ number_format($entities->sum('vat_included'), 2) }}</strong></td>
                        <td class="amount-cell">-</td>
                    </tr>
                </tbody>
            </table>

            <!-- DATE -->
            <div class="date-location">Fait à Kinshasa, le {{ $current_date }}</div>

            <!-- SIGNATURES (table-based 2-column layout) -->
            @php
                $signBlocks = [];
                if ($authorities['DGRAD']) {
                    $signBlocks[] = ['title' => 'Pour la DGRAD', 'lines' => ['Délégué','Assistant','Assistante']];
                }
                if ($authorities['DGDA']) {
                    $signBlocks[] = ['title' => 'DGDA', 'lines' => ['Délégué','Assistante','Assistant']];
                }
                if ($authorities['DGI']) {
                    $signBlocks[] = ['title' => 'DGI', 'lines' => ['Délégué','Assistant','Assistante']];
                }
            @endphp
            <table class="sign-table" role="presentation">
                @for ($i = 0; $i < count($signBlocks); $i += 2)
                    <tr>
                        <td>
                            <div class="signature-title">{{ $signBlocks[$i]['title'] }}</div>
                            @foreach($signBlocks[$i]['lines'] as $line)
                                <div class="signature-name">{{ $line }}</div>
                            @endforeach
                        </td>
                        <td>
                            @if(isset($signBlocks[$i + 1]))
                                <div class="signature-title">{{ $signBlocks[$i+1]['title'] }}</div>
                                @foreach($signBlocks[$i+1]['lines'] as $line)
                                    <div class="signature-name">{{ $line }}</div>
                                @endforeach
                            @else
                                &nbsp;
                            @endif
                        </td>
                    </tr>
                @endfor
            </table>
        </div>
    </div>
</body>
</html>
