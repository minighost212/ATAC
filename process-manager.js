const { spawn } = require('child_process');
const path = require('path');
const fs = require('fs');
const config = require('./config/production');

class ProcessManager {
    constructor() {
        this.processes = new Map();
        this.isShuttingDown = false;
        this.restartAttempts = new Map();
        this.maxRestartAttempts = 3;
        
        // Tạo thư mục logs nếu chưa tồn tại
        this.ensureLogsDirectory();
        
        // Xử lý tín hiệu shutdown
        this.setupSignalHandlers();
    }
    
    ensureLogsDirectory() {
        const logsDir = path.dirname(config.logging.file);
        if (!fs.existsSync(logsDir)) {
            fs.mkdirSync(logsDir, { recursive: true });
        }
    }
    
    log(message, level = 'info') {
        const timestamp = new Date().toISOString();
        const logMessage = `[${timestamp}] [${level.toUpperCase()}] ${message}\n`;
        
        console.log(logMessage.trim());
        
        // Ghi log vào file
        fs.appendFileSync(config.logging.file, logMessage);
    }
    
    setupSignalHandlers() {
        process.on('SIGINT', () => this.shutdown('SIGINT'));
        process.on('SIGTERM', () => this.shutdown('SIGTERM'));
        process.on('uncaughtException', (error) => {
            this.log(`Uncaught Exception: ${error.message}`, 'error');
            this.shutdown('uncaughtException');
        });
        process.on('unhandledRejection', (reason, promise) => {
            this.log(`Unhandled Rejection: ${reason}`, 'error');
        });
    }
    
    async startServer(name, command, args, options = {}) {
        if (this.processes.has(name)) {
            this.log(`Server ${name} đã được khởi động`, 'warn');
            return;
        }
        
        this.log(`Đang khởi động server ${name}...`);
        
        const serverProcess = spawn(command, args, {
            cwd: options.cwd || process.cwd(),
            env: { ...process.env, ...options.env },
            stdio: 'pipe',
            detached: false
        });
        
        // Lưu thông tin process
        this.processes.set(name, {
            process: serverProcess,
            name: name,
            startTime: new Date(),
            restarts: 0
        });
        
        // Reset restart attempts khi server khởi động thành công
        this.restartAttempts.set(name, 0);
        
        // Xử lý output
        serverProcess.stdout.on('data', (data) => {
            const output = data.toString().trim();
            if (output) {
                this.log(`[${name}] ${output}`);
            }
        });
        
        serverProcess.stderr.on('data', (data) => {
            const output = data.toString().trim();
            if (output) {
                this.log(`[${name} ERROR] ${output}`, 'error');
            }
        });
        
        // Xử lý khi server dừng
        serverProcess.on('close', (code, signal) => {
            this.log(`Server ${name} đã dừng (code: ${code}, signal: ${signal})`);
            this.processes.delete(name);
            
            // Tự động restart nếu không phải shutdown có chủ ý
            if (!this.isShuttingDown && code !== 0) {
                this.handleServerCrash(name, command, args, options);
            }
        });
        
        serverProcess.on('error', (error) => {
            this.log(`Lỗi khi khởi động server ${name}: ${error.message}`, 'error');
            this.processes.delete(name);
        });
        
        this.log(`Server ${name} đã được khởi động với PID: ${serverProcess.pid}`);
        return serverProcess;
    }
    
    async handleServerCrash(name, command, args, options) {
        const attempts = this.restartAttempts.get(name) || 0;
        
        if (attempts >= this.maxRestartAttempts) {
            this.log(`Server ${name} đã crash ${attempts} lần. Không thể restart.`, 'error');
            return;
        }
        
        this.restartAttempts.set(name, attempts + 1);
        this.log(`Đang restart server ${name} (lần thứ ${attempts + 1})...`, 'warn');
        
        // Delay trước khi restart
        await new Promise(resolve => setTimeout(resolve, 5000));
        
        this.startServer(name, command, args, options);
    }
    
    async shutdown(signal) {
        if (this.isShuttingDown) return;
        
        this.isShuttingDown = true;
        this.log(`Đang shutdown tất cả server (${signal})...`);
        
        const shutdownPromises = [];
        
        for (const [name, serverInfo] of this.processes) {
            shutdownPromises.push(new Promise((resolve) => {
                const { process: serverProcess } = serverInfo;
                
                if (serverProcess && !serverProcess.killed) {
                    this.log(`Đang dừng server ${name}...`);
                    
                    // Gửi SIGTERM trước
                    serverProcess.kill('SIGTERM');
                    
                    // Timeout để force kill nếu cần
                    const forceKillTimer = setTimeout(() => {
                        if (!serverProcess.killed) {
                            this.log(`Force killing server ${name}...`, 'warn');
                            serverProcess.kill('SIGKILL');
                        }
                        resolve();
                    }, 10000);
                    
                    serverProcess.on('close', () => {
                        clearTimeout(forceKillTimer);
                        this.log(`Server ${name} đã dừng thành công`);
                        resolve();
                    });
                } else {
                    resolve();
                }
            }));
        }
        
        await Promise.all(shutdownPromises);
        this.log('Tất cả server đã được dừng');
        process.exit(0);
    }
    
    getStatus() {
        const status = {
            totalServers: this.processes.size,
            servers: []
        };
        
        for (const [name, serverInfo] of this.processes) {
            status.servers.push({
                name: name,
                pid: serverInfo.process.pid,
                startTime: serverInfo.startTime,
                uptime: Date.now() - serverInfo.startTime.getTime(),
                restarts: serverInfo.restarts
            });
        }
        
        return status;
    }
}

// Sử dụng ProcessManager
const manager = new ProcessManager();

async function startAllServers() {
    try {
        manager.log('🚀 K91 Web Application - Khởi động tất cả server...');
        manager.log('========================================');
        
        // Khởi động server chính
        await manager.startServer(
            'main-server',
            'node',
            ['server.js'],
            {
                env: {
                    PORT: config.main.port,
                    HOST: config.main.host,
                    NODE_ENV: 'production'
                }
            }
        );
        
        // Delay nhỏ giữa các server
        await new Promise(resolve => setTimeout(resolve, 2000));
        
        // Khởi động Face AI server
        await manager.startServer(
            'face-ai-server',
            'node',
            ['server.js'],
            {
                cwd: path.join(__dirname, 'face_AI', 'server'),
                env: {
                    PORT: config.faceAI.port,
                    HOST: config.faceAI.host,
                    NODE_ENV: 'production'
                }
            }
        );
        
        // Delay nhỏ giữa các server
        await new Promise(resolve => setTimeout(resolve, 2000));
        
        // Khởi động Chatbot server
        await manager.startServer(
            'chatbot-server',
            'python',
            ['app.py'],
            {
                cwd: path.join(__dirname, 'my_chatbot_project', 'chatbot_backend'),
                env: {
                    FLASK_ENV: 'production',
                    FLASK_APP: 'app.py',
                    PORT: config.chatbot.port,
                    HOST: config.chatbot.host
                }
            }
        );
        
        manager.log('========================================');
        manager.log('✅ Tất cả server đã được khởi động thành công!');
        manager.log(`📊 Trạng thái: ${JSON.stringify(manager.getStatus(), null, 2)}`);
        
        // Hiển thị thông tin kết nối
        manager.log('🌐 Thông tin kết nối:');
        manager.log(`   - Main Server: http://${config.main.host}:${config.main.port}`);
        manager.log(`   - Face AI Server: http://${config.faceAI.host}:${config.faceAI.port}`);
        manager.log(`   - Chatbot Server: http://${config.chatbot.host}:${config.chatbot.port}`);
        
    } catch (error) {
        manager.log(`❌ Lỗi khi khởi động server: ${error.message}`, 'error');
        process.exit(1);
    }
}

// Khởi động tất cả server
startAllServers();

module.exports = ProcessManager; 