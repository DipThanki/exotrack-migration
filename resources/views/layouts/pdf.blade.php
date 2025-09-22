<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Tax Exemption Certificate</title>
    <style>
        @page { margin: 18mm 14mm 18mm 14mm; }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'DejaVu Sans', Arial, sans-serif;
            background: #ffffff;
            padding: 0;
            color: #1a1a1a;
            line-height: 1.5;
        }

        .certificate-container {
            width: 100%;
            background: white;
            margin: 0 auto;
            padding: 30px 25px 35px 25px;
            position: relative;
            border: 3px solid #1e3a8a;
        }

        .official-header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 25px;
            margin-bottom: 30px;
            position: relative;
        }

        .government-seal {
            width: 80px;
            height: 80px;
            border: 4px solid #1e3a8a;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #1e3a8a;
            position: relative;
        }

        .seal-inner {
            width: 60px;
            height: 60px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .government-name {
            font-size: 24px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .department-name {
            font-size: 16px;
            color: #374151;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .sub-department {
            font-size: 14px;
            color: #6b7280;
            font-style: italic;
        }

        .certificate-title {
            font-size: 28px;
            font-weight: 700;
            color: #1e3a8a;
            text-align: center;
            margin: 30px 0 20px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
            border: 2px solid #1e3a8a;
            padding: 15px;
            background: #f8fafc;
        }

        .certificate-number {
            position: absolute;
            top: 30px;
            right: 30px;
            background: #1e3a8a;
            color: white;
            padding: 10px 15px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .official-statement {
            text-align: justify;
            margin: 25px 0;
            font-size: 16px;
            line-height: 1.8;
            color: #374151;
            font-weight: 400;
            padding: 20px;
            background: #f9fafb;
            border-left: 4px solid #1e3a8a;
        }

        .section-header {
            background: #1e3a8a;
            color: white;
            padding: 12px 20px;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 25px 0 0 0;
        }

        .section-content {
            border: 1px solid #d1d5db;
            border-top: none;
            padding: 20px;
            background: white;
        }

        .info-grid {
            width: 100%;
            margin-bottom: 20px;
        }

        .info-row {
            display: block;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
            overflow: hidden;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            display: inline-block;
            font-weight: 700;
            color: #374151;
            width: 140px;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            vertical-align: top;
            padding: 4px 0;
            float: left;
        }

        .info-value {
            display: inline-block;
            color: #1f2937;
            font-weight: 400;
            padding-left: 15px;
            vertical-align: top;
            padding: 4px 0;
            margin-left: 155px;
        }

        .full-width-row {
            display: block;
            width: 100%;
        }
        
        .full-width-row .info-value {
            margin-left: 155px;
        }

        .exemption-highlight {
            background: #fef3c7;
            border: 2px solid #d97706;
            padding: 25px;
            text-align: center;
            margin: 30px 0;
            position: relative;
        }

        .exemption-amount {
            font-size: 32px;
            font-weight: 700;
            color: #92400e;
            margin-bottom: 10px;
        }

        .exemption-label {
            font-size: 14px;
            color: #92400e;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .authority-section {
            margin-top: 40px;
            width: 100%;
        }

        .signature-block {
            display: inline-block;
            width: 48%;
            text-align: center;
            padding: 20px;
            border: 2px solid #d1d5db;
            background: #fafafa;
            vertical-align: top;
            margin-right: 2%;
        }
        
        .signature-block:last-child {
            margin-right: 0;
        }

        .signature-line {
            border-bottom: 2px solid #1e3a8a;
            height: 60px;
            margin: 20px auto;
            width: 70%;
        }

        .signature-title {
            font-weight: 700;
            color: #374151;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
            margin: 10px 0 5px 0;
        }

        .signature-name {
            font-style: italic;
            color: #6b7280;
            font-size: 14px;
        }

        .official-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #1e3a8a;
            text-align: center;
            color: #6b7280;
            font-size: 12px;
        }

        .security-features {
            margin-top: 20px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(30, 58, 138, 0.03);
            font-weight: 900;
            z-index: 1;
            pointer-events: none;
        }
</style>
@include('templates.partials.pdf-styles')
</head>
<body>
    @yield('content')
</body>
</html>
