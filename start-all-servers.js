const { spawn } = require('child_process');
const path = require('path');

// Cấu hình cho từng server
const servers = [
    {
        name: 'Main Server',
        command: 'node',
        args: ['server.js'],
        cwd: __dirname,
        env: { ...process.env, PORT: 3000 }
    },
    {
        name: 'Face AI Server', 
        command: 'node',
        args: ['server.js'],
        cwd: path.join(__dirname, 'face_AI', 'server'),
        env: { ...process.env, PORT: 3004 }
    },
    {
        name: 'Chatbot Server',
        command: 'python',
        args: ['app.py'],
        cwd: path.join(__dirname, 'my_chatbot_project', 'chatbot_backend'),
        env: { ...process.env, FLASK_ENV: 'production', FLASK_APP: 'app.py' }
    }
];

// Màu sắc cho log
const colors = {
    reset: '\x1b[0m',
    red: '\x1b[31m',
    green: '\x1b[32m', 
    yellow: '\x1b[33m',
    blue: '\x1b[34m',
    magenta: '\x1b[35m',
    cyan: '\x1b[36m'
};

const serverColors = [colors.green, colors.blue, colors.magenta];

// Hàm khởi động server
function startServer(serverConfig, index) {
    const color = serverColors[index % serverColors.length];
    
    console.log(`${color}🚀 Đang khởi động ${serverConfig.name}...${colors.reset}`);
    
    const serverProcess = spawn(serverConfig.command, serverConfig.args, {
        cwd: serverConfig.cwd,
        env: serverConfig.env,
        stdio: 'pipe'
    });

    // Xử lý output của server
    serverProcess.stdout.on('data', (data) => {
        const output = data.toString().trim();
        if (output) {
            console.log(`${color}[${serverConfig.name}]${colors.reset} ${output}`);
        }
    });

    serverProcess.stderr.on('data', (data) => {
        const output = data.toString().trim();
        if (output) {
            console.log(`${colors.red}[${serverConfig.name} ERROR]${colors.reset} ${output}`);
        }
    });

    serverProcess.on('close', (code) => {
        if (code !== 0) {
            console.log(`${colors.red}❌ ${serverConfig.name} đã dừng với mã lỗi: ${code}${colors.reset}`);
        } else {
            console.log(`${colors.yellow}✅ ${serverConfig.name} đã dừng thành công${colors.reset}`);
        }
    });

    serverProcess.on('error', (error) => {
        console.error(`${colors.red}❌ Lỗi khi khởi động ${serverConfig.name}: ${error.message}${colors.reset}`);
    });

    return serverProcess;
}

// Khởi động tất cả server
const runningServers = [];

console.log(`${colors.cyan}========================================${colors.reset}`);
console.log(`${colors.cyan}🎯 Đang khởi động tất cả server...${colors.reset}`);
console.log(`${colors.cyan}========================================${colors.reset}`);

servers.forEach((serverConfig, index) => {
    setTimeout(() => {
        const serverProcess = startServer(serverConfig, index);
        runningServers.push(serverProcess);
    }, index * 2000); // Delay 2 giây giữa các server
});

// Xử lý tín hiệu dừng (Ctrl+C)
process.on('SIGINT', () => {
    console.log(`\n${colors.yellow}🛑 Đang dừng tất cả server...${colors.reset}`);
    
    runningServers.forEach((serverProcess, index) => {
        if (serverProcess && !serverProcess.killed) {
            console.log(`${colors.yellow}⏹️  Dừng ${servers[index].name}...${colors.reset}`);
            serverProcess.kill('SIGTERM');
        }
    });
    
    setTimeout(() => {
        console.log(`${colors.cyan}✅ Tất cả server đã được dừng${colors.reset}`);
        process.exit(0);
    }, 2000);
});

// Xử lý lỗi không xử lý được
process.on('uncaughtException', (error) => {
    console.error(`${colors.red}❌ Lỗi không xử lý được: ${error.message}${colors.reset}`);
    process.exit(1);
});

process.on('unhandledRejection', (reason, promise) => {
    console.error(`${colors.red}❌ Promise bị từ chối: ${reason}${colors.reset}`);
});

console.log(`${colors.cyan}📝 Nhấn Ctrl+C để dừng tất cả server${colors.reset}`); 