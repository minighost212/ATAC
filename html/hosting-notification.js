// Hosting Mode Notification
function isHostingEnvironment() {
    return !window.location.hostname.includes('localhost') && 
           !window.location.hostname.includes('127.0.0.1') &&
           window.location.protocol !== 'file:';
}

function showHostingNotification() {
    if (!isHostingEnvironment()) return;

    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
        background: linear-gradient(135deg, #4DD0E1, #26C6DA); color: white;
        padding: 12px 20px; border-radius: 8px; z-index: 10000;
        font-size: 14px; box-shadow: 0 4px 12px rgba(77, 208, 225, 0.3);
    `;
    
    notification.innerHTML = `
        <span>🌐 External API Mode: K91 đang hoạt động trên hosting</span>
        <button onclick="this.parentElement.remove()" 
                style="background: none; border: none; color: white; margin-left: 12px; cursor: pointer;">×</button>
    `;
    
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 5000);
}

if (isHostingEnvironment()) {
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(showHostingNotification, 1000);
    });
} 