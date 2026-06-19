// Cấu hình cho môi trường production
module.exports = {
    // Cấu hình server chính
    main: {
        port: process.env.MAIN_PORT || 3000,
        host: process.env.HOST || '0.0.0.0'
    },
    
    // Cấu hình Face AI server
    faceAI: {
        port: process.env.FACE_AI_PORT || 3004,
        host: process.env.HOST || '0.0.0.0'
    },
    
    // Cấu hình Chatbot server
    chatbot: {
        port: process.env.CHATBOT_PORT || 5000,
        host: process.env.HOST || '0.0.0.0'
    },
    
    // CORS settings cho production
    cors: {
        origin: process.env.ALLOWED_ORIGINS ? 
            process.env.ALLOWED_ORIGINS.split(',') : 
            ['http://localhost:3000', 'https://yourdomain.com'],
        credentials: true,
        optionsSuccessStatus: 200
    },
    
    // Cấu hình database (nếu có)
    database: {
        host: process.env.DB_HOST || 'localhost',
        port: process.env.DB_PORT || 3306,
        user: process.env.DB_USER || 'root',
        password: process.env.DB_PASSWORD || '',
        database: process.env.DB_NAME || 'k91_db'
    },
    
    // Cấu hình logging
    logging: {
        level: process.env.LOG_LEVEL || 'info',
        file: process.env.LOG_FILE || './logs/app.log'
    },
    
    // Cấu hình SSL (nếu cần)
    ssl: {
        enabled: process.env.SSL_ENABLED === 'true',
        key: process.env.SSL_KEY_PATH,
        cert: process.env.SSL_CERT_PATH
    }
};
 