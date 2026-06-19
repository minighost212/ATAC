/**
 * Airplane Flying Effect with Heart Dropping
 * Realistic airplane animation from right to left with heart dropping effects
 */

class AirplaneEffect {
    constructor() {
        this.container = null;
        this.heartRainContainer = null;
        this.airplane = null;
        this.propeller = null;
        this.trail = null;
        this.hearts = [];
        this.sparkles = [];
        this.isAnimating = false;
        this.hasFlown = false; // Flag để theo dõi máy bay đã bay chưa
        this.heartDropInterval = null;
        this.sparkleInterval = null;
        this.soundEnabled = true;
        this.airplanePosition = { x: 0, y: 0 };
        
        // Animation settings
        this.settings = {
            heartDropRate: 300, // milliseconds between heart drops
            maxHearts: 30,
            sparkleRate: 200,
            maxSparkles: 15,
            airplaneSpeed: 18000, // milliseconds for full flight
            heartTypes: ['❤️', '❤️', '❤️', '❤️', '❤️', '❤️', '❤️', '❤️']
        };
        
        this.init();
    }
    
    init() {
        this.createContainer();
        this.createAirplane();
        this.createHeartRainContainer();
        this.bindEvents();
        this.startAnimation();
        
        console.log('🛩️ Airplane Effect initialized with heart dropping');
    }
    
    createContainer() {
        // Remove existing container if any
        const existingContainer = document.querySelector('.airplane-container');
        if (existingContainer) {
            existingContainer.remove();
        }
        
        this.container = document.createElement('div');
        this.container.className = 'airplane-container';
        
        // Insert into hero section
        const heroSection = document.querySelector('.hero-section') || document.querySelector('.hero') || document.body;
        heroSection.appendChild(this.container);
        
        console.log('📍 Container added to:', heroSection.className || 'body');
    }
    
    createAirplane() {
        // Create airplane element
        this.airplane = document.createElement('div');
        this.airplane.className = 'airplane-main';
        
        // Create airplane image
        const airplaneImg = document.createElement('img');
        airplaneImg.src = 'file (1).svg';
        airplaneImg.alt = 'Máy bay';
        airplaneImg.className = 'airplane-svg';
        
        // Create propeller
        this.propeller = document.createElement('div');
        this.propeller.className = 'airplane-propeller';
        
        // Create trail
        this.trail = document.createElement('div');
        this.trail.className = 'airplane-trail';
        
        // Append elements
        this.airplane.appendChild(airplaneImg);
        this.airplane.appendChild(this.propeller);
        this.airplane.appendChild(this.trail);
        
        this.container.appendChild(this.airplane);
        
        console.log('✈️ Airplane element created:', this.airplane);
        console.log('🎯 Propeller element:', this.propeller);
        
        // Track airplane position for heart dropping
        this.trackAirplanePosition();
    }
    
    createHeartRainContainer() {
        this.heartRainContainer = document.createElement('div');
        this.heartRainContainer.className = 'heart-rain-container';
        this.container.appendChild(this.heartRainContainer);
    }
    
    trackAirplanePosition() {
        // Calculate airplane position during animation
        const trackPosition = () => {
            if (!this.isAnimating) return;
            
            const rect = this.airplane.getBoundingClientRect();
            const containerRect = this.container.getBoundingClientRect();
            
            this.airplanePosition = {
                x: rect.left + rect.width / 2 - containerRect.left,
                y: rect.top + rect.height / 2 - containerRect.top
            };
            
            requestAnimationFrame(trackPosition);
        };
        
        trackPosition();
    }
    
    startAnimation() {
        if (this.isAnimating || this.hasFlown) return; // Kiểm tra đã bay chưa
        
        this.isAnimating = true;
        this.hasFlown = true; // Đánh dấu đã bay
        this.airplane.style.animationPlayState = 'running';
        this.trail.style.animationPlayState = 'running';
        
        // Start heart dropping after airplane becomes visible
        setTimeout(() => {
            this.startHeartDropping();
        }, 2500); // Delay to sync with airplane visibility
        
        // Start sparkle effects
        setTimeout(() => {
            this.startSparkleEffects();
        }, 3000);
        
        // Dừng animation sau khi bay xong (chỉ bay một lần duy nhất)
        setTimeout(() => {
            this.stopAnimation();
        }, this.settings.airplaneSpeed);
        
        console.log('✈️ Airplane animation started - flying right to left (chỉ bay một lần)');
    }
    
    startHeartDropping() {
        if (this.heartDropInterval) return;
        
        this.heartDropInterval = setInterval(() => {
            if (this.hearts.length < this.settings.maxHearts && this.isAnimating) {
                this.dropHeart();
            }
        }, this.settings.heartDropRate);
    }
    
    dropHeart() {
        const heart = document.createElement('div');
        heart.className = 'heart';
        
        // Random heart type
        const heartType = this.settings.heartTypes[Math.floor(Math.random() * this.settings.heartTypes.length)];
        heart.textContent = heartType;
        
        // Position heart at airplane location
        const airplaneRect = this.airplane.getBoundingClientRect();
        const containerRect = this.container.getBoundingClientRect();
        
        // Calculate relative position
        const relativeX = airplaneRect.left - containerRect.left + (airplaneRect.width / 2);
        const relativeY = airplaneRect.top - containerRect.top + (airplaneRect.height / 2);
        
        heart.style.left = `${relativeX}px`;
        heart.style.top = `${relativeY}px`;
        
        // Add some randomness to drop position
        const randomOffset = (Math.random() - 0.5) * 40;
        heart.style.transform = `translateX(${randomOffset}px)`;
        
        // Random animation variation
        if (Math.random() < 0.3) {
            heart.classList.add('floating');
        }
        
        // Add to container and track
        this.heartRainContainer.appendChild(heart);
        this.hearts.push(heart);
        
        // Remove heart after animation
        setTimeout(() => {
            this.removeHeart(heart);
        }, 4500);
        
        // Add sparkle effect occasionally
        if (Math.random() < 0.4) {
            this.createSparkle(relativeX, relativeY);
        }
        
        console.log('💕 Heart dropped from airplane');
    }
    
    removeHeart(heart) {
        const index = this.hearts.indexOf(heart);
        if (index > -1) {
            this.hearts.splice(index, 1);
        }
        
        if (heart.parentNode) {
            heart.parentNode.removeChild(heart);
        }
    }
    
    startSparkleEffects() {
        if (this.sparkleInterval) return;
        
        this.sparkleInterval = setInterval(() => {
            if (this.sparkles.length < this.settings.maxSparkles && this.isAnimating) {
                this.createRandomSparkle();
            }
        }, this.settings.sparkleRate);
    }
    
    createSparkle(x, y) {
        const sparkle = document.createElement('div');
        sparkle.className = 'sparkle';
        
        sparkle.style.left = `${x + (Math.random() - 0.5) * 60}px`;
        sparkle.style.top = `${y + (Math.random() - 0.5) * 60}px`;
        
        this.container.appendChild(sparkle);
        this.sparkles.push(sparkle);
        
        setTimeout(() => {
            this.removeSparkle(sparkle);
        }, 2000);
    }
    
    createRandomSparkle() {
        const containerRect = this.container.getBoundingClientRect();
        const x = Math.random() * containerRect.width;
        const y = Math.random() * containerRect.height * 0.7; // Upper 70% of container
        
        this.createSparkle(x, y);
    }
    
    removeSparkle(sparkle) {
        const index = this.sparkles.indexOf(sparkle);
        if (index > -1) {
            this.sparkles.splice(index, 1);
        }
        
        if (sparkle.parentNode) {
            sparkle.parentNode.removeChild(sparkle);
        }
    }
    
    stopAnimation() {
        this.isAnimating = false;
        
        if (this.heartDropInterval) {
            clearInterval(this.heartDropInterval);
            this.heartDropInterval = null;
        }
        
        if (this.sparkleInterval) {
            clearInterval(this.sparkleInterval);
            this.sparkleInterval = null;
        }
        
        // Clean up existing hearts and sparkles
        this.hearts.forEach(heart => this.removeHeart(heart));
        this.sparkles.forEach(sparkle => this.removeSparkle(sparkle));
        
        console.log('🛑 Airplane animation stopped');
    }
    
    bindEvents() {
        // Pause animation on hover
        this.container.addEventListener('mouseenter', () => {
            this.airplane.style.animationPlayState = 'paused';
            this.trail.style.animationPlayState = 'paused';
            this.propeller.style.animationPlayState = 'paused';
        });
        
        this.container.addEventListener('mouseleave', () => {
            if (this.isAnimating) {
                this.airplane.style.animationPlayState = 'running';
                this.trail.style.animationPlayState = 'running';
                this.propeller.style.animationPlayState = 'running';
            }
        });
        
        // Click to create extra hearts
        this.airplane.addEventListener('click', (e) => {
            e.stopPropagation();
            
            // Create burst of hearts
            for (let i = 0; i < 5; i++) {
                setTimeout(() => {
                    this.dropHeart();
                }, i * 100);
            }
            
            // Create sparkle burst
            const rect = this.airplane.getBoundingClientRect();
            const containerRect = this.container.getBoundingClientRect();
            const x = rect.left - containerRect.left + rect.width / 2;
            const y = rect.top - containerRect.top + rect.height / 2;
            
            for (let i = 0; i < 8; i++) {
                setTimeout(() => {
                    this.createSparkle(x, y);
                }, i * 50);
            }
            
            console.log('💥 Heart burst triggered!');
        });
        
        // Parallax effect on scroll
        let ticking = false;
        
        window.addEventListener('scroll', () => {
            if (!ticking) {
                requestAnimationFrame(() => {
                    const scrolled = window.pageYOffset;
                    const rate = scrolled * -0.2;
                    
                    if (this.container) {
                        this.container.style.transform = `translateY(${rate}px)`;
                    }
                    
                    ticking = false;
                });
                ticking = true;
            }
        });
        
        // Visibility API for performance - chỉ pause khi ẩn, không restart
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.pause();
            } else if (this.isAnimating) {
                this.resume();
            }
        });
    }
    
    // Public methods
    pause() {
        this.airplane.style.animationPlayState = 'paused';
        this.trail.style.animationPlayState = 'paused';
        this.propeller.style.animationPlayState = 'paused';
    }
    
    resume() {
        if (this.isAnimating) {
            this.airplane.style.animationPlayState = 'running';
            this.trail.style.animationPlayState = 'running';
            this.propeller.style.animationPlayState = 'running';
        }
    }
    
    destroy() {
        this.stopAnimation();
        
        if (this.container && this.container.parentNode) {
            this.container.parentNode.removeChild(this.container);
        }
        
        console.log('🗑️ Airplane effect destroyed');
    }
}

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Wait a bit for other elements to load
    setTimeout(() => {
        window.airplaneEffect = new AirplaneEffect();
    }, 500);
});

// Handle page visibility for better performance - chỉ pause, không resume
document.addEventListener('visibilitychange', function() {
    if (window.airplaneEffect && document.hidden) {
        window.airplaneEffect.pause();
    }
});

// Export for manual control
window.AirplaneEffect = AirplaneEffect;

console.log('🛩️ Airplane Effect Script Loaded - Ready for right-to-left flight with heart dropping!'); 