<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion</title>
    <style>
        body {
            font-family: 'Times New Roman', serif;
            margin: 0;
            padding: 20px;
            background: #faf7f2;
        }
        
        .certificate-container {
            max-width: 100%;
            margin: 0 auto;
            background: white;
            border: 8px solid #2f4858;
            padding: 8px;
            background: linear-gradient(135deg, #ffffff, #f8f6f3);
        }
        
        .certificate-inner {
            border: 2px dashed #2f4858;
            background: rgba(255,255,255,0.9);
            padding: 40px;
            text-align: center;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #2f4858;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
        }
        
        .title-section {
            flex-grow: 1;
            text-align: center;
        }
        
        .certificate-subtitle {
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #6c757d;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .certificate-title {
            font-size: 32px;
            font-weight: 800;
            color: #2f4858;
            margin: 0;
        }
        
        .content-section {
            margin: 40px 0;
        }
        
        .presentation-text {
            font-size: 18px;
            color: #6c757d;
            margin-bottom: 15px;
        }
        
        .recipient-name {
            font-size: 36px;
            font-weight: 700;
            color: #1f2d3d;
            margin: 20px 0;
        }
        
        .completion-text {
            font-size: 18px;
            color: #6c757d;
            margin-top: 15px;
        }
        
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
            padding-top: 20px;
        }
        
        .signature-block {
            width: 45%;
            text-align: center;
        }
        
        .signature-line {
            border-top: 2px solid #2f4858;
            width: 80%;
            margin: 0 auto 10px;
            height: 1px;
        }
        
        .signature-label {
            color: #4b5d6b;
            font-weight: 600;
            font-size: 14px;
        }
        
        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            font-size: 12px;
            color: #6c757d;
        }
        
        .training-details {
            background: #f8f9fa;
            padding: 20px;
            margin: 30px 0;
            border-radius: 8px;
            border-left: 4px solid #2f4858;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #2f4858;
        }
        
        .detail-value {
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="certificate-container">
        <div class="certificate-inner">
            <div class="header">
                <div class="logo">{{ strtoupper(substr(config('app.name'), 0, 1)) }}</div>
                <div class="title-section">
                    <div class="certificate-subtitle">Certificate of Completion</div>
                    <h1 class="certificate-title">{{ $training->title }}</h1>
                </div>
                <div class="logo">{{ strtoupper(substr(config('app.name'), 0, 1)) }}</div>
            </div>

            <div class="content-section">
                <div class="presentation-text">This certificate is proudly presented to</div>
                <div class="recipient-name">{{ $user->name }}</div>
                <div class="completion-text">for successfully completing the above training program</div>
            </div>

            <div class="training-details">
                {{-- Hide duration as requested --}}
                <div class="detail-row">
                    <span class="detail-label">Department:</span>
                    <span class="detail-value">{{ $certificate->metadata['department'] ?? 'All Departments' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Completion Date:</span>
                    <span class="detail-value">{{ $certificate->issued_date->format('F d, Y') }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Certificate ID:</span>
                    <span class="detail-value">#{{ str_pad($certificate->id, 6, '0', STR_PAD_LEFT) }}</span>
                </div>
            </div>

            <div class="signatures">
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signature-label">HR Coordinator</div>
                </div>
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signature-label">HR Administrator</div>
                </div>
            </div>

            <div class="footer">
                <div>Issued on {{ $certificate->issued_date->format('F d, Y') }}</div>
                <div>Issued by {{ config('app.name') }}</div>
            </div>
        </div>
    </div>
</body>
</html>
