@extends('layouts.pdf')

@section('content')
<style>
    /* Styles adapted from your Dompdf-friendly HTML */
    .document { width: 100%; border: 1px solid #ccc; position: relative; z-index: 1; background: #fff; }
    .header { border-bottom: 2px solid #2c5aa0; padding: 12px; text-align: center; }
    .title-bar { background: #2c5aa0; color: #fff; text-align: center; padding: 12px; font-weight: 700; font-size: 16px; }
    .subtitle { text-align: center; padding: 6px; font-size: 12px; font-weight: 700; background: #f2f6fb; color: #333; border-bottom: 1px solid #ccc; }
    .content { padding: 15px; }
    .section-title { font-weight: 700; font-size: 12px; color: #2c5aa0; margin-bottom: 6px; text-transform: uppercase; border-bottom: 1px solid #e0e0e0; padding-bottom: 3px; }
    .field { margin-bottom: 10px; }
    .field-label { font-size: 11px; color: #475569; font-weight: 600; margin-bottom: 2px; }
    .field-value { font-size: 13px; color: #111827; }
    .table-layout { width: 100%; border-collapse: separate; border-spacing: 10px; }
    .left-section, .right-section { vertical-align: top; padding: 12px; border: 1px solid #ddd; background: #fafafa; }
    .amount-section { margin-top: 12px; padding: 10px; border: 1px solid #bbb; background: #fff; }
    .amount-row td { padding: 4px 0; }
    .amount-label { font-size: 12px; color: #475569; }
    .amount-value { font-size: 12px; font-weight: 700; color: #2c5aa0; text-align: right; }
    .signature-section { text-align: center; margin-top: 15px; font-size: 11px; color: #475569; }
    .signature-title { font-weight: 700; margin-top: 10px; font-size: 13px; color: #2c5aa0; }
    .watermark { position: fixed; top: 40%; left: 10%; width: 80%; text-align: center; opacity: 0.08; font-size: 60px; color: #2c5aa0; transform: rotate(-30deg); z-index: 0; }
</style>

<div class="watermark">MINISTÈRE DES FINANCES</div>

<div class="document">
    <!-- HEADER with logo only -->
    <div class="header">
        <img src="{{ public_path('images/ministry-logo.png') }}" alt="Ministère des Finances" style="height:60px;width:auto;display:inline-block;" />
    </div>

    <!-- TITLE -->
    <div class="title-bar">
        TITRE DE CONFIRMATION DU PAIEMENT DE LA FISCALITÉ
    </div>

    <div class="subtitle">
        INDIRECTE N° {{ $certificate_number }}
    </div>

    <!-- CONTENT -->
    <div class="content">
        <table class="table-layout" width="100%" role="presentation">
            <tr>
                <!-- LEFT -->
                <td class="left-section" width="60%">
                    <div class="section-title">Code de procédure</div>
                    <div class="field">
                        <div class="field-label">Référence du projet</div>
                        <div class="field-value">{{ $project_reference }}</div>
                    </div>
                    <div class="field">
                        <div class="field-label">Référence du contrat</div>
                        <div class="field-value">{{ $contract_reference }}</div>
                    </div>
                    <div class="field">
                        <div class="field-label">Nature de la dépense</div>
                        <div class="field-value">{{ $tax_category }}</div>
                    </div>

                    <div class="section-title">Libellé</div>
                    <div class="field-value">
                        @foreach($labels as $label)
                            {{ $label }}<br>
                        @endforeach
                    </div>

                    <div class="field" style="margin-top:12px;">
                        <div class="field-label">Montant total exonéré</div>
                        <div class="field-value" style="font-size:15px; font-weight:bold; color:#c0392b;">{{ $total_tax_amount }}</div>
                    </div>
                </td>

                <!-- RIGHT -->
                <td class="right-section" width="40%">
                    <div class="section-title">Bénéficiaire</div>
                    <div class="field">
                        <div class="field-label">Nom et prénom au contrat :</div>
                        <div class="field-value">{{ $applicant_name }}</div>
                    </div>
                    <div class="field">
                        <div class="field-label">Par Ministère des Infrastructures</div>
                    </div>
                    <div class="field">
                        <div class="field-label">Pour compte des biens financiers</div>
                    </div>

                    <div class="amount-section">
                        <table width="100%" role="presentation">
                            <tr class="amount-row">
                                <td class="amount-label">DGI</td>
                                <td class="amount-value">{{ $amounts['DGI'] ?? '—' }}</td>
                            </tr>
                            <tr class="amount-row">
                                <td class="amount-label">DGDA</td>
                                <td class="amount-value">{{ $amounts['DGDA'] ?? '—' }}</td>
                            </tr>
                            <tr class="amount-row">
                                <td class="amount-label">DGRAD</td>
                                <td class="amount-value">{{ $amounts['DGRAD'] ?? '—' }}</td>
                            </tr>
                            <tr class="amount-row">
                                <td class="amount-label">Date</td>
                                <td class="amount-value">{{ $current_date }}</td>
                            </tr>
                        </table>

                        <div class="signature-section">
                            LE DIRECTEUR GÉNÉRAL DE BUDGET<br>
                            DU TRÉSOR ET DE L'ORDONNANCEMENT
                            <div class="signature-title">Directeur DTMF</div>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
@endsection

