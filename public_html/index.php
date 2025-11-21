<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DIO-SYSTEM 원격지원 서비스</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', 'Malgun Gothic', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo img {
            width: 120px;
            height: auto;
        }
        
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 40px;
            font-size: 14px;
        }
        
        .auth-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .label {
            display: block;
            color: #555;
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .auth-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .auth-input {
            flex: 1;
            padding: 15px;
            font-size: 24px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            text-align: center;
            letter-spacing: 10px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .auth-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .auth-input.error {
            border-color: #f44336;
            animation: shake 0.3s;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .connect-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .connect-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .connect-btn:active {
            transform: translateY(0);
        }
        
        .connect-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .connect-btn .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.6s ease-out;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        .info-box {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .info-box h3 {
            color: #e65100;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .info-box p {
            color: #666;
            font-size: 13px;
            line-height: 1.5;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 30px;
        }
        
        .feature {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .feature:hover {
            background: #e8eaf6;
            transform: translateY(-3px);
        }
        
        .feature-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }
        
        .feature-text {
            color: #555;
            font-size: 13px;
        }
        
        .error-message {
            color: #f44336;
            font-size: 13px;
            margin-top: 10px;
            text-align: center;
            display: none;
        }
        
        .success-message {
            color: #4caf50;
            font-size: 13px;
            margin-top: 10px;
            text-align: center;
            display: none;
        }
        
        .loading {
            display: none;
            text-align: center;
            margin-top: 20px;
        }
        
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .footer {
            text-align: center;
            color: #999;
            font-size: 12px;
            margin-top: 30px;
        }
        
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
        
        @media (max-width: 500px) {
            .container {
                padding: 30px 20px;
            }
            
            h1 {
                font-size: 24px;
            }
            
            .features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="/logo.png" alt="DIO-SYSTEM" onerror="this.style.display='none'">
        </div>
        
        <h1>원격지원 서비스</h1>
        <p class="subtitle">안전하고 빠른 원격지원 솔루션</p>
        
        <div class="info-box">
            <h3>📌 이용 안내</h3>
            <p>상담원이 안내한 6자리 인증번호를 입력하시면 원격지원 프로그램이 자동으로 다운로드됩니다.</p>
        </div>
        
        <div class="auth-section">
            <label class="label" for="authCode">인증번호 입력</label>
            <div class="auth-input-group">
                <input type="text" 
                       id="authCode" 
                       class="auth-input" 
                       maxlength="6" 
                       placeholder="000000"
                       pattern="[0-9]{6}"
                       inputmode="numeric"
                       autocomplete="off">
            </div>
            
            <button id="connectBtn" class="connect-btn">연결하기</button>
            
            <div id="errorMessage" class="error-message"></div>
            <div id="successMessage" class="success-message"></div>
            
            <div id="loading" class="loading">
                <div class="spinner"></div>
                <p style="margin-top: 10px; color: #666;">연결 중...</p>
            </div>
        </div>
        
        <div class="features">
            <div class="feature">
                <div class="feature-icon">🔒</div>
                <div class="feature-text">AES-256 암호화</div>
            </div>
            <div class="feature">
                <div class="feature-icon">⚡</div>
                <div class="feature-text">실시간 화면공유</div>
            </div>
            <div class="feature">
                <div class="feature-icon">💬</div>
                <div class="feature-text">양방향 채팅</div>
            </div>
            <div class="feature">
                <div class="feature-icon">📁</div>
                <div class="feature-text">파일 전송</div>
            </div>
        </div>
        
        <div class="footer">
            <p>© 2025 DIO-SYSTEM. All rights reserved.</p>
            <p><a href="https://dio-system.com">dio-system.com</a> | <a href="mailto:support@dio-system.com">고객지원</a></p>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const authInput = document.getElementById('authCode');
            const connectBtn = document.getElementById('connectBtn');
            const errorMessage = document.getElementById('errorMessage');
            const successMessage = document.getElementById('successMessage');
            const loading = document.getElementById('loading');
            
            // 숫자만 입력 허용
            authInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // 에러 클래스 제거
                this.classList.remove('error');
                errorMessage.style.display = 'none';
                
                // 6자리 입력 시 자동 연결
                if (this.value.length === 6) {
                    connectBtn.click();
                }
            });
            
            // 엔터키 처리
            authInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    connectBtn.click();
                }
            });
            
            // 연결 버튼 클릭
            connectBtn.addEventListener('click', async function(e) {
                // 리플 효과
                const ripple = document.createElement('span');
                ripple.classList.add('ripple');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
                ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
                
                const authCode = authInput.value.trim();
                
                // 유효성 검사
                if (authCode.length !== 6) {
                    showError('6자리 인증번호를 입력해주세요.');
                    authInput.classList.add('error');
                    return;
                }
                
                // 연결 시작
                connectBtn.disabled = true;
                loading.style.display = 'block';
                errorMessage.style.display = 'none';
                successMessage.style.display = 'none';
                
                try {
                    // API 호출
                    const response = await fetch('/remote_api.php?action=validate_auth', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'code=' + authCode
                    });
                    
                    const data = await response.json();
                    
                    if (data.valid) {
                        // 성공
                        successMessage.textContent = '✓ 인증 성공! 프로그램을 다운로드합니다...';
                        successMessage.style.display = 'block';
                        
                        // 클라이언트 다운로드
                        setTimeout(() => {
                            window.location.href = '/remote_api.php?action=generate_client&code=' + authCode;
                        }, 1000);
                        
                    } else {
                        // 실패
                        showError(data.message || '유효하지 않은 인증번호입니다.');
                        authInput.classList.add('error');
                    }
                } catch (error) {
                    showError('연결 중 오류가 발생했습니다. 다시 시도해주세요.');
                    console.error('Error:', error);
                } finally {
                    loading.style.display = 'none';
                    connectBtn.disabled = false;
                }
            });
            
            function showError(message) {
                errorMessage.textContent = '⚠ ' + message;
                errorMessage.style.display = 'block';
                successMessage.style.display = 'none';
            }
            
            // 자동 포커스
            authInput.focus();
        });
    </script>
</body>
</html>