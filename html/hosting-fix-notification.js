/**
 * Hosting Fix Notification
 * Shows user-friendly notifications about the hosting compatibility fixes
 */

// Check if we're on hosting environment
function isHostingEnvironment() {
    return !window.location.hostname.includes('localhost') && 
           !window.location.hostname.includes('127.0.0.1') &&
           !window.location.hostname.includes('192.168.');
}

// Show notification about hosting mode
function showHostingModeNotification() {
    if (!isHostingEnvironment()) return;

    // Check if notification was already shown today
    const today = new Date().toDateString();
    const lastShown = localStorage.getItem('hostingNotificationShown');
    
    if (lastShown === today) return;

    // Create notification
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        background: linear-gradient(135deg, #4DD0E1, #26C6DA);
        color: white;
        padding: 16px 24px;
        border-radius: 12px;
        box-shadow: 0 8px 32px rgba(77, 208, 225, 0.3);
        z-index: 10000;
        max-width: 500px;
        text-align: center;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-size: 14px;
        line-height: 1.5;
        animation: slideDown 0.5s ease-out;
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
    `;

    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="flex-shrink: 0;">
                <i class="fas fa-cloud" style="font-size: 24px;"></i>
            </div>
            <div style="flex: 1; text-align: left;">
                <div style="font-weight: 600; margin-bottom: 4px;">
                    🌐 Chế độ Hosting Đã Được Kích Hoạt
                </div>
                <div style="font-size: 13px; opacity: 0.9;">
                    K91 đang sử dụng External API để hoạt động trên hosting Tenten
                </div>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" 
                    style="background: rgba(255,255,255,0.2); border: none; color: white; 
                           width: 24px; height: 24px; border-radius: 50%; cursor: pointer;
                           display: flex; align-items: center; justify-content: center;
                           font-size: 12px; flex-shrink: 0;">
                ×
            </button>
        </div>
    `;

    // Add CSS for animation
    if (!document.getElementById('hosting-notification-styles')) {
        const style = document.createElement('style');
        style.id = 'hosting-notification-styles';
        style.textContent = `
            @keyframes slideDown {
                from {
                    opacity: 0;
                    transform: translateX(-50%) translateY(-20px);
                }
                to {
                    opacity: 1;
                    transform: translateX(-50%) translateY(0);
                }
            }
            @keyframes slideUp {
                from {
                    opacity: 1;
                    transform: translateX(-50%) translateY(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(-50%) translateY(-20px);
                }
            }
        `;
        document.head.appendChild(style);
    }

    document.body.appendChild(notification);

    // Auto remove after 8 seconds
    setTimeout(() => {
        notification.style.animation = 'slideUp 0.5s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 500);
    }, 8000);

    // Mark as shown today
    localStorage.setItem('hostingNotificationShown', today);
}

// Show status indicator
function showStatusIndicator() {
    if (!isHostingEnvironment()) return;

    const indicator = document.createElement('div');
    indicator.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: rgba(77, 208, 225, 0.95);
        color: white;
        padding: 8px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 12px rgba(77, 208, 225, 0.3);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        cursor: pointer;
        transition: all 0.3s ease;
    `;

    indicator.innerHTML = `
        <div class="status-dot" style="
            width: 6px; 
            height: 6px; 
            background: #00FF7F; 
            border-radius: 50%; 
            animation: pulse 2s infinite;
        "></div>
        <span>External API</span>
    `;

    // Add pulse animation
    if (!document.getElementById('status-indicator-styles')) {
        const style = document.createElement('style');
        style.id = 'status-indicator-styles';
        style.textContent = `
            @keyframes pulse {
                0% { opacity: 1; }
                50% { opacity: 0.5; }
                100% { opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }

    // Add hover effect
    indicator.addEventListener('mouseenter', () => {
        indicator.style.transform = 'scale(1.05)';
        indicator.style.background = 'rgba(77, 208, 225, 1)';
    });

    indicator.addEventListener('mouseleave', () => {
        indicator.style.transform = 'scale(1)';
        indicator.style.background = 'rgba(77, 208, 225, 0.95)';
    });

    // Click to show info
    indicator.addEventListener('click', () => {
        showApiInfoModal();
    });

    document.body.appendChild(indicator);
}

// Show API info modal
function showApiInfoModal() {
    const modal = document.createElement('div');
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 10001;
        display: flex;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
    `;

    modal.innerHTML = `
        <div style="
            background: white;
            border-radius: 16px;
            padding: 24px;
            max-width: 500px;
            margin: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            position: relative;
        ">
            <button onclick="this.closest('[style*=\"position: fixed\"]').remove()" 
                    style="
                        position: absolute;
                        top: 16px;
                        right: 16px;
                        background: none;
                        border: none;
                        font-size: 24px;
                        color: #666;
                        cursor: pointer;
                        width: 32px;
                        height: 32px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        border-radius: 50%;
                        transition: all 0.2s ease;
                    ">×</button>
            
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="
                    width: 60px;
                    height: 60px;
                    background: linear-gradient(135deg, #4DD0E1, #26C6DA);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto 16px;
                    color: white;
                    font-size: 24px;
                ">
                    <i class="fas fa-cloud"></i>
                </div>
                <h3 style="margin: 0 0 8px 0; color: #333; font-size: 20px;">Chế độ External API</h3>
                <p style="margin: 0; color: #666; font-size: 14px;">K91 đang hoạt động trên hosting Tenten</p>
            </div>

            <div style="background: #f8f9fa; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                <h4 style="margin: 0 0 12px 0; color: #333; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    Dịch vụ đang hoạt động
                </h4>
                <div style="display: grid; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                        <div style="width: 8px; height: 8px; background: #28a745; border-radius: 50%;"></div>
                        <span>Face AI (Replicate API)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                        <div style="width: 8px; height: 8px; background: #28a745; border-radius: 50%;"></div>
                        <span>Chatbot (Gemini API)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 14px;">
                        <div style="width: 8px; height: 8px; background: #28a745; border-radius: 50%;"></div>
                        <span>Auto-start System</span>
                    </div>
                </div>
            </div>

            <div style="background: #e7f5ff; border-radius: 12px; padding: 16px; border-left: 4px solid #4DD0E1;">
                <h4 style="margin: 0 0 8px 0; color: #0066cc; font-size: 14px;">
                    <i class="fas fa-info-circle"></i> Thông tin
                </h4>
                <p style="margin: 0; color: #0066cc; font-size: 13px; line-height: 1.5;">
                    Hệ thống tự động chuyển sang External API mode khi phát hiện hosting environment. 
                    Tất cả tính năng hoạt động bình thường mà không cần cài đặt Node.js/Python.
                </p>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Close on backdrop click
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    if (isHostingEnvironment()) {
        console.log('🌐 K91 Hosting Mode: External API activated');
        
        // Show notification after a short delay
        setTimeout(showHostingModeNotification, 1000);
        
        // Show status indicator
        setTimeout(showStatusIndicator, 2000);
    }
});

// Export for debugging
window.HostingNotification = {
    isHostingEnvironment,
    showHostingModeNotification,
    showStatusIndicator,
    showApiInfoModal
}; 