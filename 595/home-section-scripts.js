/*
Home Section Standalone JavaScript
Extracted from TemplateMo 595 3d coverflow
Only includes scripts needed for Home Section
*/

// Coverflow functionality variables
const items = document.querySelectorAll('.coverflow-item');
const dotsContainer = document.getElementById('dots');
const currentTitle = document.getElementById('current-title');
const currentDescription = document.getElementById('current-description');
const container = document.querySelector('.coverflow-container');
let currentIndex = 3;
let isAnimating = false;

// Image data with titles and descriptions
const imageData = [
    {
        title: "Mountain Landscape",
        description: "Majestic peaks covered in snow during golden hour"
    },
    {
        title: "Forest Path",
        description: "A winding trail through ancient woodland"
    },
    {
        title: "Lake Reflection",
        description: "Serene waters mirroring the surrounding landscape"
    },
    {
        title: "Ocean Sunset",
        description: "Golden hour over endless ocean waves"
    },
    {
        title: "Desert Dunes",
        description: "Rolling sand dunes under vast blue skies"
    },
    {
        title: "Starry Night",
        description: "Countless stars illuminating the dark sky"
    },
    {
        title: "Waterfall",
        description: "Cascading water through lush green forest"
    }
];

// Create dots
items.forEach((_, index) => {
    const dot = document.createElement('div');
    dot.className = 'dot';
    dot.onclick = () => goToIndex(index);
    dotsContainer.appendChild(dot);
});

const dots = document.querySelectorAll('.dot');
let autoplayInterval = null;
let isPlaying = true;
const playIcon = document.querySelector('.play-icon');
const pauseIcon = document.querySelector('.pause-icon');

function updateCoverflow() {
    if (isAnimating) return;
    isAnimating = true;

    items.forEach((item, index) => {
        let offset = index - currentIndex;
        
        if (offset > items.length / 2) {
            offset = offset - items.length;
        }
        else if (offset < -items.length / 2) {
            offset = offset + items.length;
        }
        
        const absOffset = Math.abs(offset);
        const sign = Math.sign(offset);
        
        let translateX = offset * 220;
        let translateZ = -absOffset * 200;
        let rotateY = -sign * Math.min(absOffset * 60, 60);
        let opacity = 1 - (absOffset * 0.2);
        let scale = 1 - (absOffset * 0.1);

        if (absOffset > 3) {
            opacity = 0;
            translateX = sign * 800;
        }

        item.style.transform = `
            translateX(${translateX}px) 
            translateZ(${translateZ}px) 
            rotateY(${rotateY}deg)
            scale(${scale})
        `;
        item.style.opacity = opacity;
        item.style.zIndex = 100 - absOffset;

        item.classList.toggle('active', index === currentIndex);
    });

    dots.forEach((dot, index) => {
        dot.classList.toggle('active', index === currentIndex);
    });

    const currentData = imageData[currentIndex];
    currentTitle.textContent = currentData.title;
    currentDescription.textContent = currentData.description;
    
    currentTitle.style.animation = 'none';
    currentDescription.style.animation = 'none';
    setTimeout(() => {
        currentTitle.style.animation = 'fadeIn 0.6s forwards';
        currentDescription.style.animation = 'fadeIn 0.6s forwards';
    }, 10);

    setTimeout(() => {
        isAnimating = false;
    }, 600);
}

function navigate(direction) {
    if (isAnimating) return;
    
    currentIndex = currentIndex + direction;
    
    if (currentIndex < 0) {
        currentIndex = items.length - 1;
    } else if (currentIndex >= items.length) {
        currentIndex = 0;
    }
    
    updateCoverflow();
}

function goToIndex(index) {
    if (isAnimating || index === currentIndex) return;
    currentIndex = index;
    updateCoverflow();
}

// Keyboard navigation
container.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') navigate(-1);
    if (e.key === 'ArrowRight') navigate(1);
});

// Click on items to select
items.forEach((item, index) => {
    item.addEventListener('click', () => goToIndex(index));
});

// Enhanced Touch/swipe support with responsive adjustments
let touchStartX = 0;
let touchEndX = 0;
let touchStartY = 0;
let touchEndY = 0;
let isSwiping = false;
let touchStartTime = 0;
let isResponsiveTouch = false;

// Detect device type and screen size
function getDeviceType() {
    const width = window.innerWidth;
    if (width < 480) return 'mobile-small';
    if (width < 768) return 'mobile';
    if (width < 1024) return 'tablet';
    return 'desktop';
}

// Get swipe threshold based on device
function getSwipeThreshold() {
    const deviceType = getDeviceType();
    switch(deviceType) {
        case 'mobile-small': return 20;
        case 'mobile': return 30;
        case 'tablet': return 40;
        default: return 50;
    }
}

container.addEventListener('touchstart', (e) => {
    touchStartX = e.changedTouches[0].screenX;
    touchStartY = e.changedTouches[0].screenY;
    touchStartTime = Date.now();
    isSwiping = true;
    isResponsiveTouch = true;
    
    // Add visual feedback for touch
    container.style.userSelect = 'none';
}, { passive: true });

container.addEventListener('touchmove', (e) => {
    if (!isSwiping) return;
    
    const currentX = e.changedTouches[0].screenX;
    const currentY = e.changedTouches[0].screenY;
    const diffX = Math.abs(currentX - touchStartX);
    const diffY = Math.abs(currentY - touchStartY);
    
    // Prevent scrolling if horizontal swipe is detected
    if (diffX > diffY && diffX > 10) {
        e.preventDefault();
    }
}, { passive: false });

container.addEventListener('touchend', (e) => {
    if (!isSwiping) return;
    
    touchEndX = e.changedTouches[0].screenX;
    touchEndY = e.changedTouches[0].screenY;
    const touchDuration = Date.now() - touchStartTime;
    
    handleSwipe(touchDuration);
    isSwiping = false;
    isResponsiveTouch = false;
    
    // Remove visual feedback
    container.style.userSelect = '';
}, { passive: true });

function handleSwipe(touchDuration = 0) {
    const swipeThreshold = getSwipeThreshold();
    const diffX = touchStartX - touchEndX;
    const diffY = touchStartY - touchEndY;
    const swipeDistance = Math.abs(diffX);
    const swipeSpeed = swipeDistance / touchDuration; // pixels per ms
    
    // More sensitive on smaller devices or fast swipes
    const isValidSwipe = (swipeDistance > swipeThreshold) || 
                        (swipeSpeed > 0.5 && swipeDistance > swipeThreshold * 0.6);
    
    if (Math.abs(diffX) > Math.abs(diffY) && isValidSwipe) {
        handleUserInteraction();
        
        if (diffX > 0) {
            navigate(1);
        } else {
            navigate(-1);
        }
        
        // Add haptic feedback on supported devices
        if ('vibrate' in navigator && getDeviceType().includes('mobile')) {
            navigator.vibrate(50);
        }
    }
}

// Initialize images and reflections
items.forEach((item, index) => {
    const img = item.querySelector('img');
    const reflection = item.querySelector('.reflection');
    
    img.onload = function() {
        this.parentElement.classList.remove('image-loading');
        reflection.style.setProperty('--bg-image', `url(${this.src})`);
        reflection.style.backgroundImage = `url(${this.src})`;
        reflection.style.backgroundSize = 'cover';
        reflection.style.backgroundPosition = 'center';
    };
    
    img.onerror = function() {
        this.parentElement.classList.add('image-loading');
    };
});

// Autoplay functionality
function startAutoplay() {
    autoplayInterval = setInterval(() => {
        currentIndex = (currentIndex + 1) % items.length;
        updateCoverflow();
    }, 4000);
    isPlaying = true;
    playIcon.style.display = 'none';
    pauseIcon.style.display = 'block';
}

function stopAutoplay() {
    if (autoplayInterval) {
        clearInterval(autoplayInterval);
        autoplayInterval = null;
    }
    isPlaying = false;
    playIcon.style.display = 'block';
    pauseIcon.style.display = 'none';
}

function toggleAutoplay() {
    if (isPlaying) {
        stopAutoplay();
    } else {
        startAutoplay();
    }
}

function handleUserInteraction() {
    stopAutoplay();
}

// Add event listeners to stop autoplay on manual navigation
items.forEach((item) => {
    item.addEventListener('click', handleUserInteraction);
});

// Navigation buttons
const prevButton = document.querySelector('.nav-button.prev');
const nextButton = document.querySelector('.nav-button.next');

if (prevButton) {
    prevButton.addEventListener('click', handleUserInteraction);
}

if (nextButton) {
    nextButton.addEventListener('click', handleUserInteraction);
}

dots.forEach((dot) => {
    dot.addEventListener('click', handleUserInteraction);
});

container.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
        handleUserInteraction();
    }
});

// Responsive helper functions
function updateResponsiveSettings() {
    const deviceType = getDeviceType();
    
    // Adjust autoplay timing based on device
    const autoplayTiming = {
        'mobile-small': 5000,
        'mobile': 4500,
        'tablet': 4000,
        'desktop': 3500
    };
    
    // Update autoplay interval if running
    if (autoplayInterval) {
        clearInterval(autoplayInterval);
        autoplayInterval = setInterval(() => {
            currentIndex = (currentIndex + 1) % items.length;
            updateCoverflow();
        }, autoplayTiming[deviceType] || 4000);
    }
}

// Handle orientation change
function handleOrientationChange() {
    setTimeout(() => {
        updateResponsiveSettings();
        updateCoverflow();
    }, 300); // Wait for orientation transition
}

// Handle window resize
function handleResize() {
    clearTimeout(window.resizeTimer);
    window.resizeTimer = setTimeout(() => {
        updateResponsiveSettings();
        updateCoverflow();
    }, 250);
}

// Performance optimization for mobile
function optimizeForMobile() {
    const deviceType = getDeviceType();
    
    if (deviceType.includes('mobile')) {
        // Reduce reflection opacity on mobile for better performance
        items.forEach(item => {
            const reflection = item.querySelector('.reflection');
            if (reflection) {
                reflection.style.opacity = '0.15';
            }
        });
        
        // Disable some heavy effects on low-end devices
        if (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4) {
            document.body.classList.add('low-performance-device');
        }
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize coverflow
    updateCoverflow();
    
    // Focus container for keyboard navigation (only on desktop)
    if (!getDeviceType().includes('mobile')) {
        container.focus();
    }
    
    // Apply responsive settings
    updateResponsiveSettings();
    optimizeForMobile();
    
    // Start autoplay
    startAutoplay();
    
    console.log('Home Section Standalone initialized successfully');
    console.log('Device type:', getDeviceType());
});

// Event listeners for responsive updates
window.addEventListener('orientationchange', handleOrientationChange);
window.addEventListener('resize', handleResize);

 

// Intersection Observer for performance when not visible
if ('IntersectionObserver' in window) {
    const sectionObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                if (isPlaying) startAutoplay();
            } else {
                stopAutoplay();
            }
        });
    }, { threshold: 0.1 });
    
    const homeSection = document.getElementById('home');
    if (homeSection) {
        sectionObserver.observe(homeSection);
    }
}
