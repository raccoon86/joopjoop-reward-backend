<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>새로운 파트너 문의</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Apple SD Gothic Neo', 'Malgun Gothic', sans-serif;
            line-height: 1.6;
            color: #333;
            padding: 20px;
            background-color: #f5f5f7;
            margin: 0;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        h1 {
            color: #1d1d1f;
            margin-bottom: 30px;
            font-weight: 600;
            font-size: 24px;
            text-align: center;
        }
        .info-section {
            background-color: #f5f5f7;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .info-item {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
        }
        .label {
            font-weight: 500;
            color: #86868b;
            width: 120px;
            flex-shrink: 0;
        }
        .content {
            color: #1d1d1f;
            flex-grow: 1;
        }
        .footer {
            margin-top: 40px;
            font-size: 12px;
            color: #86868b;
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e5e5e7;
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo-text {
            font-size: 28px;
            font-weight: 700;
            color: #0066cc;
            letter-spacing: -0.5px;
        }
        .highlight {
            color: #0066cc;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <div class="logo-text">JOOP</div>
        </div>
        
        <h1>새로운 파트너 문의가 접수되었습니다</h1>
        
        <div class="info-section">
            <div class="info-item">
                <span class="label">이름</span>
                <span class="content">{{ $partnerContact->name }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">이메일</span>
                <span class="content">{{ $partnerContact->email }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">연락처</span>
                <span class="content">{{ $partnerContact->phone }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">예산</span>
                <span class="content">{{ $partnerContact->budget }}</span>
            </div>
        </div>
        
        <div class="info-section">
            <div class="info-item">
                <span class="label">문의 내용</span>
                <span class="content">{{ $partnerContact->inquiry_content }}</span>
            </div>
        </div>
        
        <div class="info-section">
            <div class="info-item">
                <span class="label">개인정보 동의</span>
                <span class="content">{{ $partnerContact->is_privacy_agreed ? '동의함' : '동의하지 않음' }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">마케팅 동의</span>
                <span class="content">{{ $partnerContact->is_marketing_agreed ? '동의함' : '동의하지 않음' }}</span>
            </div>
            
            <div class="info-item">
                <span class="label">접수 시간</span>
                <span class="content">{{ $partnerContact->created_at->format('Y-m-d H:i:s') }}</span>
            </div>
        </div>
        
        <div class="footer">
            <p>이 이메일은 <span class="highlight">JOOP</span> 파트너 문의 시스템에서 자동으로 발송되었습니다.</p>
        </div>
    </div>
</body>
</html> 