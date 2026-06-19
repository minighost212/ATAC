/**
 * Face AI Hosting Patch
 * Automatically detects hosting environment and uses external API proxy
 */

// Detect if running on hosting (not localhost)
function isHostingEnvironment() {
    return !window.location.hostname.includes('localhost') && 
           !window.location.hostname.includes('127.0.0.1') &&
           !window.location.hostname.includes('192.168.');
}

// Get the correct API base URL
function getApiBaseUrl() {
    if (isHostingEnvironment()) {
        // Use external API proxy on hosting
        const baseUrl = window.location.origin;
        return `${baseUrl}/html/api-proxy.php`;
    } else {
        // Use local server for development
        return 'http://localhost:3004';
    }
}

// Override fetch function to redirect API calls
const originalFetch = window.fetch;
window.fetch = function(url, options = {}) {
    // Check if this is a Face AI server API call
    if (typeof url === 'string' && url.includes('localhost:3004/api/')) {
        if (isHostingEnvironment()) {
            // Convert to external API proxy call
            const endpoint = url.split('/api/')[1];
            
            // Map endpoints to proxy service calls
            const proxyUrl = getApiBaseUrl();
            const newOptions = { ...options };
            
            if (endpoint === 'ping') {
                // Health check
                return originalFetch(`${proxyUrl}?service=face-ai&endpoint=ping`, newOptions);
            } else if (endpoint.startsWith('gemini/')) {
                // Gemini API calls
                const geminiEndpoint = endpoint.replace('gemini/', '');
                
                if (geminiEndpoint === 'enhance-image') {
                    // Image enhancement
                    newOptions.method = 'POST';
                    newOptions.headers = {
                        'Content-Type': 'application/json',
                        ...newOptions.headers
                    };
                    
                    // Transform request body to match proxy format
                    if (newOptions.body) {
                        try {
                            const originalBody = JSON.parse(newOptions.body);
                            const proxyBody = {
                                service: 'face-ai',
                                endpoint: 'transform',
                                ...originalBody
                            };
                            newOptions.body = JSON.stringify(proxyBody);
                        } catch (e) {
                            console.warn('Could not parse request body:', e);
                        }
                    }
                    
                    return originalFetch(proxyUrl, newOptions);
                }
            }
            
            // Default fallback - try to map to proxy
            newOptions.method = 'POST';
            newOptions.headers = {
                'Content-Type': 'application/json',
                ...newOptions.headers
            };
            
            const proxyBody = {
                service: 'face-ai',
                endpoint: endpoint,
                data: newOptions.body ? JSON.parse(newOptions.body) : {}
            };
            newOptions.body = JSON.stringify(proxyBody);
            
            return originalFetch(proxyUrl, newOptions);
        }
    }
    
    // For non-Face AI calls, use original fetch
    return originalFetch(url, options);
};

// Override error handling to suppress server startup dialogs
const originalConfirm = window.confirm;
window.confirm = function(message) {
    if (message.includes('Server API không khả dụng') || 
        message.includes('node server.js') ||
        message.includes('chế độ mô phỏng CSS')) {
        
        if (isHostingEnvironment()) {
            // On hosting, auto-fallback to external API - no confirmation needed
            console.log('Auto-fallback to external API on hosting environment');
            return true; // Always continue with external API
        }
    }
    
    // For other confirmations, use original
    return originalConfirm(message);
};

// Auto-configure for hosting environment
if (isHostingEnvironment()) {
    console.log('🌐 Face AI: Detected hosting environment, using external API proxy');
    
    // Set global flag to use external APIs
    window.FACE_AI_USE_EXTERNAL = true;
    
    // Override the transformer fallback setting
    document.addEventListener('DOMContentLoaded', function() {
        if (window.transformer) {
            // Force external API mode
            window.transformer.useExternalAPI = true;
            window.transformer.apiBaseUrl = getApiBaseUrl();
        }
    });
} else {
    console.log('🏠 Face AI: Detected local environment, using local server');
    window.FACE_AI_USE_EXTERNAL = false;
}

// Utility function to check API availability
async function checkApiAvailability() {
    try {
        const response = await fetch(getApiBaseUrl() + '?service=status');
        const result = await response.json();
        
        if (result.success) {
            console.log('✅ Face AI API proxy available');
            return true;
        } else {
            console.warn('⚠️ Face AI API proxy not configured properly');
            return false;
        }
    } catch (error) {
        console.error('❌ Face AI API proxy connection failed:', error);
        return false;
    }
}

// Show user-friendly message about API mode
function showApiModeMessage() {
    if (isHostingEnvironment()) {
        console.log('🌐 Face AI is running in External API mode');
        console.log('💡 This is normal for hosting environments');
        
        // Add a small indicator to the UI
        const indicator = document.createElement('div');
        indicator.style.cssText = `
            position: fixed;
            top: 10px;
            right: 10px;
            background: rgba(77, 208, 225, 0.9);
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            z-index: 10000;
            animation: fadeIn 0.5s ease-in;
        `;
        indicator.innerHTML = '🌐 External API Mode';
        document.body.appendChild(indicator);
        
        // Remove indicator after 3 seconds
        setTimeout(() => {
            indicator.style.animation = 'fadeOut 0.5s ease-out';
            setTimeout(() => indicator.remove(), 500);
        }, 3000);
    }
}

// CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeOut {
        from { opacity: 1; transform: translateY(0); }
        to { opacity: 0; transform: translateY(-10px); }
    }
`;
document.head.appendChild(style);

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    showApiModeMessage();
    
    // Check API availability
    checkApiAvailability().then(available => {
        if (!available && isHostingEnvironment()) {
            console.warn('⚠️ External API not available. Please check your .env configuration.');
            console.log('📋 Required API keys: REPLICATE_API_TOKEN, GEMINI_API_KEY');
        }
    });
});

// Export for debugging
window.FaceAIHostingPatch = {
    isHostingEnvironment,
    getApiBaseUrl,
    checkApiAvailability
}; 