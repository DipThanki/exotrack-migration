@extends('layouts.pdf')

@section('content')
<div class="certificate-container">
    <div class="watermark">OFFICIAL</div>
    <div class="certificate-number">{{ $request_id }}</div>
    
    <div class="official-header">
        <div class="government-seal">
            <div class="seal-inner">DRC</div>
        </div>
        <div class="government-name">Democratic Republic of Congo</div>
        <div class="department-name">Ministry of Finance</div>
        <div class="sub-department">Directorate General of Taxation</div>
    </div>

    <div class="certificate-title">
        Official Tax Exemption Certificate
    </div>

    <div class="official-statement">
        <strong>TO WHOM IT MAY CONCERN:</strong><br><br>
        This is to certify that the undersigned authority, in accordance with the applicable tax laws and
        regulations of the Democratic Republic of Congo, hereby grants tax exemption status to the
        entity and project detailed herein. This certificate serves as official documentation of
        approved tax relief measures and shall be recognized by all relevant government agencies and
        financial institutions.
    </div>

    <!-- Project Information -->
    <div class="section-header">I. Project Information</div>
    <div class="section-content">
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Project Name:</div>
                <div class="info-value">{{ $project_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Project Reference:</div>
                <div class="info-value">{{ $project_reference }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Project Amount:</div>
                <div class="info-value">{{ $project_amount }} CDF</div>
            </div>
            <div class="info-row">
                <div class="info-label">Commencement Date:</div>
                <div class="info-value">{{ $commencement_date }}</div>
            </div>
        </div>
        <div class="info-row full-width-row">
            <div class="info-label">Project ID:</div>
            <div class="info-value">{{ $project_id }}</div>
        </div>
    </div>

    <!-- Beneficiary Information -->
    <div class="section-header">II. Beneficiary Information</div>
    <div class="section-content">
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Applicant Name:</div>
                <div class="info-value">{{ $applicant_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Organization:</div>
                <div class="info-value">{{ $organization }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Country:</div>
                <div class="info-value">{{ $country }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Province:</div>
                <div class="info-value">{{ $province }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">City:</div>
                <div class="info-value">{{ $city }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Municipality:</div>
                <div class="info-value">{{ $municipality }}</div>
            </div>
        </div>
        <div class="info-row full-width-row">
            <div class="info-label">Contract ID:</div>
            <div class="info-value">{{ $contract_id }}</div>
        </div>
    </div>

    <!-- Tax Exemption Details -->
    <div class="section-header">III. Tax Exemption Particulars</div>
    <div class="section-content">
        <div class="exemption-highlight">
            <div class="exemption-amount">{{ $tax_amount }} CDF</div>
            <div class="exemption-label">Total Tax Amount Exempted</div>
        </div>
        
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Request ID:</div>
                <div class="info-value">{{ $request_id }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Request Letter:</div>
                <div class="info-value">{{ $request_letter }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Entity:</div>
                <div class="info-value">{{ $entity_count }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Authority Type:</div>
                <div class="info-value">{{ $authority_type }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Total Amount:</div>
                <div class="info-value">{{ $total_amount }} CDF</div>
            </div>
            <div class="info-row">
                <div class="info-label">VAT Included:</div>
                <div class="info-value">{{ $vat_included }} CDF</div>
            </div>
        </div>
    </div>

    <div class="authority-section">
        <div class="signature-block">
            <div class="signature-title">Authorized by</div>
            <div class="signature-line"></div>
            <div class="signature-name">Director General of Taxation</div>
            <div style="margin-top: 10px; font-size: 12px; color: #6b7280;">
                Name: _________________________<br>
                Date: _________________________
            </div>
        </div>
        
        <div class="signature-block">
            <div class="signature-title">Official Seal</div>
            <div class="signature-line"></div>
            <div class="signature-name">Ministry of Finance</div>
            <div style="margin-top: 10px; font-size: 12px; color: #6b7280;">
                Stamp: ________________________<br>
                Date: _________________________
            </div>
        </div>
    </div>

    <div class="official-footer">
        This certificate is issued under the authority of the Ministry of Finance, Democratic Republic of
        Congo<br>
        and is valid subject to compliance with all applicable terms and conditions.
    </div>

    <div class="security-features">
        Document Security Code: TXC-2025-{{ $request_id }} | This is an official government document |
        Verify authenticity at www.finance.gov.cd
    </div>
</div>
@endsection

