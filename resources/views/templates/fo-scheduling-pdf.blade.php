<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche d'ordonnancement - {{ $fo_number }}</title>
    <style>
        @page { margin: 20mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #333; margin: 0; padding: 0; }
        /* HEADER */
.header { text-align: center; padding: 14px; border-bottom: 2px solid #17418a; margin: 0 15px; }
        .header img { height: 70px; width: auto; display: inline-block; }
.sub-header { background: #17418a; color: #fff; text-align: center; padding: 10px; font-size: 12px; margin: 0 15px; }
        /* SUMMARY BOX */
        .summary { margin: 15px; border: 1px solid #17418a; }
        .summary-title { background: #17418a; color: #fff; padding: 6px; font-weight: bold; font-size: 13px; text-align: center; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table th, .summary-table td { border: 1px solid #ccc; padding: 6px; font-size: 12px; text-align: center; }
        .summary-table th { background: #f5f5f5; color: #17418a; font-weight: bold; }
        /* REQUEST BLOCKS */
        .section { border: 1px solid #ccc; margin: 15px; padding: 10px; }
        .section-title { background: #f5f5f5; padding: 6px; font-weight: bold; color: #17418a; border: 1px solid #ddd; margin-bottom: 10px; }
        .info-block { margin-bottom: 10px; }
        .info-line { margin: 2px 0; }
        .info-label { font-weight: bold; }
        .table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .table th { background: #17418a; color: #fff; padding: 6px; text-align: left; font-size: 12px; }
        .table td { border: 1px solid #ccc; padding: 6px; font-size: 12px; }
        .total-row td { font-weight: bold; background: #f5f5f5; }
        /* FOOTER / SIGNATURE */
        .signature-wrapper { display: flex; justify-content: space-between; margin: 20px 15px; gap: 12px; }
        .signature-box { flex: 1; text-align: center; padding-top: 14px; border-top: 1px solid #999; font-size: 11px; color: #555; }
    </style>
</head>
<body>
    <!-- HEADER with centered logo -->
    <div class="header">
        <img src="{{ public_path('images/ministry-logo.png') }}" alt="Logo Ministère des Finances">
    </div>
    <div class="sub-header">
        CELLULE FISCALE DES MARCHÉS PUBLICS À FINANCEMENT EXTÉRIEUR<br>
        FICHE D’ORDONNANCEMENT POUR LA PRISE EN CHARGE<br>
        DE LA FISCALITÉ INDIRECTE / {{ $submission_date }}
    </div>

    <!-- SUMMARY BOX -->
    <div class="summary">
        <div class="summary-title">RÉCAPITULATIF DES MONTANTS</div>
        <table class="summary-table">
            <thead>
                <tr>
                    <th>Devise</th>
                    <th>Total DGI</th>
                    <th>Total DGDA</th>
                    <th>Total DGRAD</th>
                    <th>Total Général</th>
                </tr>
            </thead>
            <tbody>
                @foreach($totals_by_currency as $currency => $totals)
                <tr>
                    <td><strong>{{ $currency }}</strong></td>
                    <td>{{ number_format(($totals['tva'] + $totals['tva_importation']), 2) }} {{ $currency }}</td>
                    <td>{{ number_format($totals['droits_douane'], 2) }} {{ $currency }}</td>
                    <td>{{ number_format($totals['taxes_dgrad'], 2) }} {{ $currency }}</td>
                    <td>{{ number_format($totals['total'], 2) }} {{ $currency }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- REQUEST BLOCKS -->
    @foreach($requests as $request)
    <div class="section">
        <div class="section-title">NOM DU DEMANDEUR : {{ $request['applicant_name'] }}</div>
        <div class="info-block">
            <div class="info-line"><span class="info-label">ID DE DEMANDE :</span> {{ $request['request_id'] }}</div>
            <div class="info-line"><span class="info-label">NOM DU CONTRAT :</span> {{ $request['contract_name'] }}</div>
            <div class="info-line"><span class="info-label">NOM DU PROJET :</span> {{ $request['project_name'] }}</div>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Autorité</th>
                    <th>Droit de Douane</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                @foreach($request['entities'] as $entity)
                <tr>
                    <td>{{ $entity['authority'] }}</td>
                    <td>{{ $entity['duty'] }}</td>
                    <td>{{ number_format($entity['amount'], 2) }} {{ $request['currency'] }}</td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">TOTAL GÉNÉRAL</td>
                    <td>{{ number_format($request['total'], 2) }} {{ $request['currency'] }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    @endforeach

    <!-- Signature Section -->
    <div class="signature-wrapper">
        <div class="signature-box">Signature du Responsable</div>
        <div class="signature-box">Cachet et Signature</div>
    </div>
</body>
</html>
