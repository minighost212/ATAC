/**
 * Auto-Start Server Manager
 * Tự động khởi động và quản lý các server backend
 */

class AutoStartManager {
    constructor() {
        this.apiUrl = './auto-start-servers.php';
        this.servers = ['main', 'face_ai', 'chatbot'];
        this.retryAttempts = 3;
        this.retryDelay = 5000; // 5 seconds
        this.healthCheckInterval = 30000; // 30 seconds
        this.isInitialized = false;
        
        // Bind methods
        this.checkAndStartServers = this.checkAndStartServers.bind(this);
        this.periodicHealthCheck = this.periodicHealthCheck.bind(this);
    }
    
    /**
     * Khởi tạo auto-start manager
     */
    async init() {
        if (this.isInitialized) return;
        
        console.log('🚀 Auto-Start Manager: Initializing...');
        this.showStatus('Đang kiểm tra trạng thái server...', 'info');
        
        try {
            await this.checkAndStartServers();
            this.startPeriodicHealthCheck();
            this.isInitialized = true;
            console.log('✅ Auto-Start Manager: Initialized successfully');
        } catch (error) {
            console.error('❌ Auto-Start Manager: Failed to initialize', error);
            this.showStatus('Không thể khởi tạo quản lý server', 'error');
        }
    }
    
    /**
     * Kiểm tra và khởi động server nếu cần
     */
    async checkAndStartServers() {
        try {
            // Kiểm tra trạng thái hiện tại
            const statusResponse = await this.makeRequest('status');
            if (!statusResponse.success) {
                throw new Error('Cannot get server status');
            }
            
            const status = statusResponse.status;
            const notRunning = [];
            
            // Tìm server chưa chạy
            for (const [key, server] of Object.entries(status)) {
                if (!server.running) {
                    notRunning.push(server.name);
                }
            }
            
            if (notRunning.length > 0) {
                console.log(`🔄 Starting servers: ${notRunning.join(', ')}`);
                this.showStatus(`Đang khởi động: ${notRunning.join(', ')}`, 'warning');
                
                // Khởi động server
                const startResponse = await this.makeRequest('auto-start');
                
                if (startResponse.success) {
                    console.log('✅ Servers started successfully');
                    this.showStatus('Tất cả server đã được khởi động', 'success');
                    this.displayServerStatus(startResponse.status);
                } else {
                    throw new Error(startResponse.message || 'Failed to start servers');
                }
            } else {
                console.log('✅ All servers are already running');
                this.showStatus('Tất cả server đang hoạt động bình thường', 'success');
                this.displayServerStatus(status);
            }
            
        } catch (error) {
            console.error('❌ Error checking/starting servers:', error);
            this.showStatus(`Lỗi: ${error.message}`, 'error');
            
            // Retry logic
            if (this.retryAttempts > 0) {
                this.retryAttempts--;
                console.log(`🔄 Retrying in ${this.retryDelay/1000}s... (${this.retryAttempts} attempts left)`);
                setTimeout(() => this.checkAndStartServers(), this.retryDelay);
            }
        }
    }
    
    /**
     * Thực hiện HTTP request
     */
    async makeRequest(action, data = {}) {
        const url = new URL(this.apiUrl, window.location.href);
        url.searchParams.append('action', action);
        
        const options = {
            method: Object.keys(data).length > 0 ? 'POST' : 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        };
        
        if (Object.keys(data).length > 0) {
            options.body = JSON.stringify(data);
        }
        
        const response = await fetch(url.toString(), options);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        return await response.json();
    }
    
    /**
     * Hiển thị trạng thái cho user
     */
    showStatus(message, type = 'info') {
        // Tạo hoặc cập nhật status element
        let statusElement = document.getElementById('server-status');
        
        if (!statusElement) {
            statusElement = document.createElement('div');
            statusElement.id = 'server-status';
            statusElement.style.cssText = `
                position: fixed;
                top: 10px;
                right: 10px;
                z-index: 10000;
                padding: 10px 15px;
                border-radius: 5px;
                font-size: 14px;
                font-weight: 500;
                max-width: 300px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transition: all 0.3s ease;
            `;
            document.body.appendChild(statusElement);
        }
        
        // Styling based on type
        const styles = {
            info: { bg: '#3498db', color: '#fff' },
            success: { bg: '#27ae60', color: '#fff' },
            warning: { bg: '#f39c12', color: '#fff' },
            error: { bg: '#e74c3c', color: '#fff' }
        };
        
        const style = styles[type] || styles.info;
        statusElement.style.backgroundColor = style.bg;
        statusElement.style.color = style.color;
        statusElement.textContent = message;
        
        // Auto hide after 5 seconds for success messages
        if (type === 'success') {
            setTimeout(() => {
                if (statusElement && statusElement.parentNode) {
                    statusElement.style.opacity = '0';
                    setTimeout(() => {
                        if (statusElement.parentNode) {
                            statusElement.parentNode.removeChild(statusElement);
                        }
                    }, 300);
                }
            }, 5000);
        }
    }
    
    /**
     * Hiển thị chi tiết trạng thái server
     */
    displayServerStatus(status) {
        console.log('📊 Server Status:');
        console.table(status);
        
        // Tạo hoặc cập nhật detailed status
        let detailElement = document.getElementById('server-detail-status');
        
        if (!detailElement) {
            detailElement = document.createElement('div');
            detailElement.id = 'server-detail-status';
            detailElement.style.cssText = `
                position: fixed;
                bottom: 10px;
                right: 10px;
                z-index: 9999;
                background: rgba(0,0,0,0.8);
                color: white;
                padding: 10px;
                border-radius: 5px;
                font-size: 12px;
                font-family: monospace;
                max-width: 250px;
                backdrop-filter: blur(10px);
            `;
            document.body.appendChild(detailElement);
        }
        
        let statusHtml = '<strong>🖥️ Server Status:</strong><br>';
        for (const [key, server] of Object.entries(status)) {
            const statusIcon = server.running ? '🟢' : '🔴';
            statusHtml += `${statusIcon} ${server.name}: Port ${server.port}<br>`;
        }
        
        detailElement.innerHTML = statusHtml;
        
        // Auto hide after 10 seconds
        setTimeout(() => {
            if (detailElement && detailElement.parentNode) {
                detailElement.style.opacity = '0';
                setTimeout(() => {
                    if (detailElement.parentNode) {
                        detailElement.parentNode.removeChild(detailElement);
                    }
                }, 300);
            }
        }, 10000);
    }
    
    /**
     * Kiểm tra sức khỏe định kỳ
     */
    startPeriodicHealthCheck() {
        setInterval(this.periodicHealthCheck, this.healthCheckInterval);
    }
    
    /**
     * Thực hiện health check
     */
    async periodicHealthCheck() {
        try {
            const response = await this.makeRequest('health');
            
            if (!response.all_running) {
                console.warn('⚠️ Some servers are down, attempting restart...');
                await this.checkAndStartServers();
            }
        } catch (error) {
            console.error('❌ Health check failed:', error);
        }
    }
    
    /**
     * Khởi động thủ công tất cả server
     */
    async manualStart() {
        this.showStatus('Đang khởi động thủ công tất cả server...', 'info');
        
        try {
            const response = await this.makeRequest('start');
            
            if (response.success) {
                this.showStatus('Đã khởi động thành công tất cả server', 'success');
                this.displayServerStatus(response.status);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            console.error('❌ Manual start failed:', error);
            this.showStatus(`Lỗi khởi động thủ công: ${error.message}`, 'error');
        }
    }
    
    /**
     * Lấy trạng thái hiện tại
     */
    async getStatus() {
        try {
            const response = await this.makeRequest('status');
            return response.status;
        } catch (error) {
            console.error('❌ Get status failed:', error);
            return null;
        }
    }
}

// Global instance
window.AutoStartManager = new AutoStartManager();

// Auto-initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.AutoStartManager.init();
    });
} else {
    // DOM is already ready
    setTimeout(() => window.AutoStartManager.init(), 1000);
}

// Expose useful functions to global scope
window.startServers = () => window.AutoStartManager.manualStart();
window.getServerStatus = () => window.AutoStartManager.getStatus();

console.log('🎯 Auto-Start Manager loaded successfully');
 
