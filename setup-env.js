#!/usr/bin/env node

/**
 * K91 Environment Setup Script
 * Tự động tạo file .env cho production trên hosting Tenten
 */

const fs = require('fs');
const path = require('path');
const readline = require('readline');

// Colors for console output
const colors = {
    red: '\x1b[31m',
    green: '\x1b[32m',
    yellow: '\x1b[33m',
    blue: '\x1b[34m',
    magenta: '\x1b[35m',
    cyan: '\x1b[36m',
    white: '\x1b[37m',
    reset: '\x1b[0m'
};

function colorize(text, color) {
    return colors[color] + text + colors.reset;
}

function createInterface() {
    return readline.createInterface({
        input: process.stdin,
        output: process.stdout
    });
}

function askQuestion(rl, question) {
    return new Promise((resolve) => {
        rl.question(question, (answer) => {
            resolve(answer.trim());
        });
    });
}

async function setupEnvironment() {
    console.log(colorize('\n🚀 K91 Environment Setup for Tenten Hosting', 'cyan'));
    console.log(colorize('================================================\n', 'cyan'));

    const rl = createInterface();

    try {
        // Check if .env already exists
        if (fs.existsSync('.env')) {
            const overwrite = await askQuestion(rl, 
                colorize('⚠️  File .env đã tồn tại. Bạn có muốn ghi đè? (y/N): ', 'yellow')
            );
            
            if (overwrite.toLowerCase() !== 'y' && overwrite.toLowerCase() !== 'yes') {
                console.log(colorize('❌ Hủy bỏ setup.', 'red'));
                rl.close();
                return;
            }
        }

        console.log(colorize('\n📝 Nhập thông tin cấu hình:', 'blue'));
        console.log(colorize('(Nhấn Enter để sử dụng giá trị mặc định)\n', 'yellow'));

        // Get domain
        const domain = await askQuestion(rl, 
            '🌐 Domain của bạn (vd: https://vkuphinp.id.vn): '
        ) || 'https://vkuphinp.id.vn';

        // Get API keys
        console.log(colorize('\n🔑 API Keys (BẮT BUỘC):', 'magenta'));
        console.log('📌 Lấy Replicate API từ: https://replicate.com/account/api-tokens');
        const replicateToken = await askQuestion(rl, 
            '🎭 Replicate API Token (r8_...): '
        );

        console.log('📌 Lấy Gemini API từ: https://ai.google.dev/gemini-api/docs/api-key');
        const geminiKey = await askQuestion(rl, 
            '🤖 Gemini API Key (AIzaSy...): '
        );

        const openaiKey = await askQuestion(rl, 
            '💡 OpenAI API Key (tùy chọn, sk-...): '
        );

        // Database settings
        console.log(colorize('\n💾 Database (tùy chọn):', 'blue'));
        const dbName = await askQuestion(rl, '📂 Database name (k91_db): ') || 'k91_db';
        const dbUser = await askQuestion(rl, '👤 Database user (root): ') || 'root';
        const dbPass = await askQuestion(rl, '🔒 Database password: ');

        // Email settings
        console.log(colorize('\n📧 Email settings (tùy chọn):', 'blue'));
        const emailHost = await askQuestion(rl, `📮 SMTP Host (mail.${domain.replace('https://', '')}): `) || `mail.${domain.replace('https://', '')}`;
        const emailUser = await askQuestion(rl, `👤 Email user (noreply@${domain.replace('https://', '')}): `) || `noreply@${domain.replace('https://', '')}`;
        const emailPass = await askQuestion(rl, '🔐 Email password: ');

        rl.close();

        // Generate .env content
        const envContent = generateEnvContent({
            domain,
            replicateToken,
            geminiKey,
            openaiKey,
            dbName,
            dbUser,
            dbPass,
            emailHost,
            emailUser,
            emailPass
        });

        // Write .env file
        fs.writeFileSync('.env', envContent);

        console.log(colorize('\n✅ File .env đã được tạo thành công!', 'green'));
        console.log(colorize('📁 Location: ' + path.resolve('.env'), 'cyan'));

        // Create logs and pids directories
        createDirectories();

        // Show next steps
        showNextSteps(domain);

    } catch (error) {
        console.error(colorize('\n❌ Lỗi khi setup: ' + error.message, 'red'));
        rl.close();
    }
}

function generateEnvContent(config) {
    return `# =================================
# K91 Production Configuration 
# Hosting: Tenten (Shared Hosting)
# Generated: ${new Date().toISOString()}
# =================================

# Server Configuration
NODE_ENV=production
FLASK_ENV=production

# Host & Ports (Tenten hosting)
HOST=0.0.0.0
MAIN_PORT=3000
FACE_AI_PORT=3004
CHATBOT_PORT=5000

# Domain Configuration
ALLOWED_ORIGINS=${config.domain},${config.domain.replace('https://', 'https://www.')},${config.domain.replace('https://', 'http://')}

# Database Configuration
DB_HOST=localhost
DB_PORT=3306
DB_USER=${config.dbUser}
DB_PASSWORD=${config.dbPass}
DB_NAME=${config.dbName}

# =================================
# API Keys
# =================================

# Replicate API (Face AI)
REPLICATE_API_TOKEN=${config.replicateToken || 'r8_YOUR_REPLICATE_TOKEN_HERE'}

# Google Gemini API (Chatbot)
GEMINI_API_KEY=${config.geminiKey || 'AIzaSy_YOUR_GEMINI_API_KEY_HERE'}

# OpenAI API (tùy chọn)
OPENAI_API_KEY=${config.openaiKey || 'sk-YOUR_OPENAI_API_KEY_HERE'}

# =================================
# Logging Configuration
# =================================
LOG_LEVEL=info
LOG_FILE=./logs/app.log
DEBUG_MODE=false

# =================================
# SSL Configuration
# =================================
SSL_ENABLED=true
SSL_KEY_PATH=
SSL_CERT_PATH=

# =================================
# External API Settings (Shared Hosting Fallback)
# =================================
USE_EXTERNAL_APIS=true
EXTERNAL_API_TIMEOUT=30
AUTO_START_ENABLED=true

# Face AI External Settings
FACE_AI_MODEL_VERSION=latest
FACE_AI_MAX_REQUESTS_PER_MINUTE=10

# Chatbot External Settings  
GEMINI_MODEL=gemini-2.0-flash
CHATBOT_MAX_TOKENS=1000
CHATBOT_TEMPERATURE=0.7

# =================================
# Performance Settings (Tenten Optimized)
# =================================
MAX_CONCURRENT_REQUESTS=5
REQUEST_TIMEOUT=30000
MEMORY_LIMIT=256M
PROCESS_RESTART_DELAY=5000

# =================================
# Monitoring & Health Check
# =================================
HEALTH_CHECK_INTERVAL=30000
MAX_RESTART_ATTEMPTS=3
RESTART_DELAY=10000

# =================================
# CORS Settings
# =================================
CORS_MAX_AGE=86400
CORS_ALLOW_CREDENTIALS=true

# =================================
# Cache Settings
# =================================
ENABLE_CACHE=true
CACHE_TTL=3600
REDIS_URL=

# =================================
# Error Handling
# =================================
SEND_ERROR_EMAILS=false
ERROR_EMAIL=admin@${config.domain.replace('https://', '')}
SENTRY_DSN=

# =================================
# Rate Limiting
# =================================
RATE_LIMIT_WINDOW=900000
RATE_LIMIT_MAX_REQUESTS=100

# =================================
# File Upload Settings
# =================================
MAX_FILE_SIZE=10485760
ALLOWED_FILE_TYPES=jpg,jpeg,png,gif,webp
UPLOAD_PATH=./uploads

# =================================
# Security Settings
# =================================
SECRET_KEY=k91_tenten_production_secret_${Date.now()}
JWT_SECRET=jwt_secret_key_${Math.random().toString(36).substring(7)}
BCRYPT_ROUNDS=12

# =================================
# Email Configuration
# =================================
SMTP_HOST=${config.emailHost}
SMTP_PORT=587
SMTP_USER=${config.emailUser}
SMTP_PASS=${config.emailPass}
SMTP_SECURE=tls

# =================================
# Backup Settings
# =================================
BACKUP_ENABLED=true
BACKUP_SCHEDULE=0 2 * * *
BACKUP_RETENTION_DAYS=30

# =================================
# Feature Flags
# =================================
ENABLE_FACE_AI=true
ENABLE_CHATBOT=true
ENABLE_COMMUNITY=true
ENABLE_DETECTIVE_GAME=true
ENABLE_GAMBLING=true
ENABLE_PROSTITUTION_INFO=true
ENABLE_ALCOHOL_INFO=true

# =================================
# Development/Debug
# =================================
VERBOSE_LOGGING=false
ENABLE_PROFILING=false
SHOW_STACK_TRACES=false`;
}

function createDirectories() {
    const dirs = ['logs', 'pids', 'uploads', 'uploads/avatars', 'uploads/community'];
    
    dirs.forEach(dir => {
        if (!fs.existsSync(dir)) {
            fs.mkdirSync(dir, { recursive: true });
            console.log(colorize(`📁 Created directory: ${dir}`, 'green'));
        }
    });
}

function showNextSteps(domain) {
    console.log(colorize('\n📋 NEXT STEPS:', 'yellow'));
    console.log(colorize('=============', 'yellow'));
    
    console.log(colorize('\n1. 📤 Upload files lên Tenten hosting', 'white'));
    console.log('   - Upload toàn bộ project vào thư mục domain');
    
    console.log(colorize('\n2. 🔗 Truy cập website:', 'white'));
    console.log(colorize(`   - Main: ${domain}/html/`, 'cyan'));
    console.log(colorize(`   - Monitor: ${domain}/html/server-monitor.html`, 'cyan'));
    
    console.log(colorize('\n3. 🔍 Debug nếu cần:', 'white'));
    console.log(colorize(`   - Debug: ${domain}/html/debug-server.php`, 'cyan'));
    console.log(colorize(`   - API Test: ${domain}/html/api-proxy.php?service=status`, 'cyan'));
    
    console.log(colorize('\n4. 📊 Monitoring:', 'white'));
    console.log('   - Kiểm tra server status trong monitor dashboard');
    console.log('   - Xem logs trong dashboard');
    
    console.log(colorize('\n✨ Chúc bạn deploy thành công!', 'green'));
}

// Run setup
if (require.main === module) {
    setupEnvironment().catch(console.error);
}

module.exports = { setupEnvironment, generateEnvContent }; 