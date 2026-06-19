@echo off
echo =================================
echo K91 Environment Setup for Tenten
echo =================================

if exist .env (
    echo Canh bao: File .env da ton tai!
    set /p overwrite="Ban co muon ghi de? (y/N): "
    if /i not "%overwrite%"=="y" (
        echo Huy bo setup.
        pause
        exit /b
    )
)

echo.
echo Dang tao file .env cho production...

:: Tạo file .env với cấu hình production
(
echo # =================================
echo # K91 Production Configuration 
echo # Hosting: Tenten ^(Shared Hosting^)
echo # Generated: %date% %time%
echo # =================================
echo.
echo # Server Configuration
echo NODE_ENV=production
echo FLASK_ENV=production
echo.
echo # Host ^& Ports ^(Tenten hosting^)
echo HOST=0.0.0.0
echo MAIN_PORT=3000
echo FACE_AI_PORT=3004
echo CHATBOT_PORT=5000
echo.
echo # Domain Configuration ^(THAY DOI DOMAIN CUA BAN^)
echo ALLOWED_ORIGINS=https://vkuphinp.id.vn,https://www.vkuphinp.id.vn,http://vkuphinp.id.vn
echo.
echo # Database Configuration
echo DB_HOST=localhost
echo DB_PORT=3306
echo DB_USER=root
echo DB_PASSWORD=
echo DB_NAME=k91_db
echo.
echo # =================================
echo # API Keys ^(BAT BUOC PHAI DIEN^)
echo # =================================
echo.
echo # Replicate API ^(Face AI^) - Lay tu: https://replicate.com/account/api-tokens
echo REPLICATE_API_TOKEN=r8_YOUR_REPLICATE_TOKEN_HERE
echo.
echo # Google Gemini API ^(Chatbot^) - Lay tu: https://ai.google.dev/gemini-api/docs/api-key
echo GEMINI_API_KEY=AIzaSy_YOUR_GEMINI_API_KEY_HERE
echo.
echo # OpenAI API ^(tuy chon^) - Lay tu: https://platform.openai.com/api-keys
echo OPENAI_API_KEY=sk-YOUR_OPENAI_API_KEY_HERE
echo.
echo # =================================
echo # Logging Configuration
echo # =================================
echo LOG_LEVEL=info
echo LOG_FILE=./logs/app.log
echo DEBUG_MODE=false
echo.
echo # =================================
echo # SSL Configuration
echo # =================================
echo SSL_ENABLED=true
echo SSL_KEY_PATH=
echo SSL_CERT_PATH=
echo.
echo # =================================
echo # External API Settings ^(Shared Hosting Fallback^)
echo # =================================
echo USE_EXTERNAL_APIS=true
echo EXTERNAL_API_TIMEOUT=30
echo AUTO_START_ENABLED=true
echo.
echo # Face AI External Settings
echo FACE_AI_MODEL_VERSION=latest
echo FACE_AI_MAX_REQUESTS_PER_MINUTE=10
echo.
echo # Chatbot External Settings  
echo GEMINI_MODEL=gemini-2.0-flash
echo CHATBOT_MAX_TOKENS=1000
echo CHATBOT_TEMPERATURE=0.7
echo.
echo # =================================
echo # Performance Settings ^(Tenten Optimized^)
echo # =================================
echo MAX_CONCURRENT_REQUESTS=5
echo REQUEST_TIMEOUT=30000
echo MEMORY_LIMIT=256M
echo PROCESS_RESTART_DELAY=5000
echo.
echo # =================================
echo # Monitoring ^& Health Check
echo # =================================
echo HEALTH_CHECK_INTERVAL=30000
echo MAX_RESTART_ATTEMPTS=3
echo RESTART_DELAY=10000
echo.
echo # =================================
echo # CORS Settings
echo # =================================
echo CORS_MAX_AGE=86400
echo CORS_ALLOW_CREDENTIALS=true
echo.
echo # =================================
echo # Cache Settings
echo # =================================
echo ENABLE_CACHE=true
echo CACHE_TTL=3600
echo REDIS_URL=
echo.
echo # =================================
echo # Rate Limiting
echo # =================================
echo RATE_LIMIT_WINDOW=900000
echo RATE_LIMIT_MAX_REQUESTS=100
echo.
echo # =================================
echo # File Upload Settings
echo # =================================
echo MAX_FILE_SIZE=10485760
echo ALLOWED_FILE_TYPES=jpg,jpeg,png,gif,webp
echo UPLOAD_PATH=./uploads
echo.
echo # =================================
echo # Security Settings
echo # =================================
echo SECRET_KEY=k91_tenten_production_secret_2024
echo JWT_SECRET=jwt_secret_key_change_this
echo BCRYPT_ROUNDS=12
echo.
echo # =================================
echo # Email Configuration
echo # =================================
echo SMTP_HOST=mail.vkuphinp.id.vn
echo SMTP_PORT=587
echo SMTP_USER=noreply@vkuphinp.id.vn
echo SMTP_PASS=
echo SMTP_SECURE=tls
echo.
echo # =================================
echo # Feature Flags
echo # =================================
echo ENABLE_FACE_AI=true
echo ENABLE_CHATBOT=true
echo ENABLE_COMMUNITY=true
echo ENABLE_DETECTIVE_GAME=true
echo ENABLE_GAMBLING=true
echo ENABLE_PROSTITUTION_INFO=true
echo ENABLE_ALCOHOL_INFO=true
) > .env

:: Tạo thư mục cần thiết
if not exist logs mkdir logs
if not exist pids mkdir pids  
if not exist uploads mkdir uploads
if not exist uploads\avatars mkdir uploads\avatars
if not exist uploads\community mkdir uploads\community

echo.
echo ===================================
echo          SETUP HOAN THANH!
echo ===================================
echo.
echo File .env da duoc tao tai: %cd%\.env
echo.
echo QUAN TRONG: Ban can cap nhat cac API keys:
echo - REPLICATE_API_TOKEN: https://replicate.com/account/api-tokens
echo - GEMINI_API_KEY: https://ai.google.dev/gemini-api/docs/api-key
echo - OPENAI_API_KEY: https://platform.openai.com/api-keys ^(tuy chon^)
echo.
echo CAC BUOC TIEP THEO:
echo 1. Mo file .env va cap nhat API keys
echo 2. Upload tat ca files len hosting Tenten
echo 3. Truy cap: https://yourdomain.com/html/
echo 4. Kiem tra monitor: https://yourdomain.com/html/server-monitor.html
echo.
echo Chuc ban deploy thanh cong!
echo.
pause 