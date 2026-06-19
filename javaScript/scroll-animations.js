/**
 * Scroll Animations JavaScript Library
 * File: javaScript/scroll-animations.js
 * Tác giả: AI Assistant
 * Mục đích: Thư viện tái sử dụng cho scroll animations
 * 
 * Cách sử dụng:
 * 1. Include file CSS: css/scroll-animations.css
 * 2. Include file JS này
 * 3. Thêm class animation cho elements: slide-in-left, slide-in-right, etc.
 * 4. Gọi ScrollAnimations.init() khi DOM ready
 */

class ScrollAnimations {
    constructor() {
        this.observer = null;
        this.elements = [];
        this.initialized = false;
        
        // Default options
        this.options = {
            threshold: 0.2,                    // 20% element visible
            rootMargin: '0px 0px -50px 0px',  // Trigger sớm hơn 50px
            animationClasses: [
                'slide-in-left',
                'slide-in-right', 
                'slide-in-center',
                'slide-in-up',
                'slide-in-down',
                'fade-in',
                'zoom-in'
            ],
            once: true,                        // Animation chỉ chạy 1 lần
            fallbackOffset: 150               // Offset cho fallback scroll method
        };
    }

    /**
     * Khởi tạo scroll animations
     * @param {Object} customOptions - Options tùy chỉnh
     */
    init(customOptions = {}) {
        if (this.initialized) {
            console.warn('ScrollAnimations đã được khởi tạo rồi');
            return;
        }

        // Merge options
        this.options = { ...this.options, ...customOptions };

        // Kiểm tra hỗ trợ Intersection Observer
        if ('IntersectionObserver' in window) {
            this.initIntersectionObserver();
        } else {
            console.warn('Intersection Observer không được hỗ trợ, sử dụng fallback');
            this.initFallbackMethod();
        }

        this.initialized = true;
        console.log('ScrollAnimations đã được khởi tạo thành công');
    }

    /**
     * Sử dụng Intersection Observer API (modern browsers)
     */
    initIntersectionObserver() {
        this.observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    this.animateElement(entry.target);
                    
                    // Unobserve nếu animation chỉ chạy 1 lần
                    if (this.options.once) {
                        this.observer.unobserve(entry.target);
                    }
                }
            });
        }, {
            threshold: this.options.threshold,
            rootMargin: this.options.rootMargin
        });

        this.observeElements();
    }

    /**
     * Fallback method cho trình duyệt cũ
     */
    initFallbackMethod() {
        const checkScroll = () => {
            this.elements.forEach(element => {
                if (!element.classList.contains('animate')) {
                    const elementTop = element.getBoundingClientRect().top;
                    
                    if (elementTop < window.innerHeight - this.options.fallbackOffset) {
                        this.animateElement(element);
                    }
                }
            });
        };
        
        // Lấy tất cả elements cần animate
        this.findElements();
        
        // Event listeners
        window.addEventListener('scroll', this.throttle(checkScroll, 16));
        window.addEventListener('resize', this.throttle(checkScroll, 16));
        
        // Check ngay khi load
        checkScroll();
    }

    /**
     * Tìm và observe tất cả elements có animation classes
     */
    observeElements() {
        this.findElements();
        
        this.elements.forEach(element => {
            this.observer.observe(element);
        });
    }

    /**
     * Tìm tất cả elements có animation classes
     */
    findElements() {
        const selector = this.options.animationClasses.map(cls => `.${cls}`).join(', ');
        this.elements = Array.from(document.querySelectorAll(selector));
        
        console.log(`Tìm thấy ${this.elements.length} elements để animate`);
    }

    /**
     * Animate một element
     * @param {Element} element - Element cần animate
     */
    animateElement(element) {
        element.classList.add('animate');
        
        // Dispatch custom event
        const event = new CustomEvent('elementAnimated', {
            detail: { element: element }
        });
        document.dispatchEvent(event);
    }

    /**
     * Thêm elements mới vào observer (cho dynamic content)
     * @param {Element|NodeList|Array} elements - Elements để thêm
     */
    addElements(elements) {
        if (!this.initialized) {
            console.warn('ScrollAnimations chưa được khởi tạo');
            return;
        }

        const elementsArray = Array.isArray(elements) ? elements : [elements];
        
        elementsArray.forEach(element => {
            if (element instanceof Element) {
                this.elements.push(element);
                
                if (this.observer) {
                    this.observer.observe(element);
                }
            }
        });
    }

    /**
     * Refresh - tìm lại tất cả elements và observe
     * Hữu ích khi có dynamic content
     */
    refresh() {
        if (this.observer) {
            this.observer.disconnect();
            this.observeElements();
        } else {
            this.findElements();
        }
    }

    /**
     * Tạm dừng animations
     */
    pause() {
        if (this.observer) {
            this.observer.disconnect();
        }
    }

    /**
     * Tiếp tục animations
     */
    resume() {
        if (this.observer) {
            this.observeElements();
        }
    }

    /**
     * Hủy tất cả animations
     */
    destroy() {
        if (this.observer) {
            this.observer.disconnect();
            this.observer = null;
        }
        
        this.elements = [];
        this.initialized = false;
        
        console.log('ScrollAnimations đã được hủy');
    }

    /**
     * Throttle function để tối ưu performance
     * @param {Function} func - Function cần throttle
     * @param {Number} delay - Delay in milliseconds
     */
    throttle(func, delay) {
        let timeoutId;
        let lastExecTime = 0;
        
        return function (...args) {
            const currentTime = Date.now();
            
            if (currentTime - lastExecTime > delay) {
                func.apply(this, args);
                lastExecTime = currentTime;
            } else {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(() => {
                    func.apply(this, args);
                    lastExecTime = Date.now();
                }, delay - (currentTime - lastExecTime));
            }
        };
    }

    /**
     * Utility: Thêm smooth scroll cho links
     * @param {String} selector - Selector cho links
     */
    addSmoothScrollToLinks(selector = 'a[href^="#"]') {
        const links = document.querySelectorAll(selector);
        
        links.forEach(link => {
            link.addEventListener('click', (e) => {
                const href = link.getAttribute('href');
                
                if (href.startsWith('#')) {
                    const targetId = href.substring(1);
                    const target = document.getElementById(targetId);
                    
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });
    }

    /**
     * Utility: Animate manually một element
     * @param {Element} element - Element cần animate
     * @param {String} animationClass - Animation class
     */
    static animateElement(element, animationClass) {
        element.classList.add(animationClass);
        
        // Trigger animation sau 1 frame
        requestAnimationFrame(() => {
            element.classList.add('animate');
        });
    }

    /**
     * Utility: Reset animation của element
     * @param {Element} element - Element cần reset
     */
    static resetElement(element) {
        element.classList.remove('animate');
    }
}

// Global instance
const scrollAnimations = new ScrollAnimations();

// Auto-init khi DOM ready
document.addEventListener('DOMContentLoaded', function() {
    // Kiểm tra setting của user về reduced motion
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    
    if (prefersReducedMotion) {
        console.log('User prefers reduced motion, skipping animations');
        return;
    }

    // Khởi tạo với settings mặc định
    scrollAnimations.init();
    
    // Thêm smooth scroll cho các links
    scrollAnimations.addSmoothScrollToLinks();
});

// Export cho module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ScrollAnimations;
}

// Export cho ES6 modules
if (typeof window !== 'undefined') {
    window.ScrollAnimations = ScrollAnimations;
    window.scrollAnimations = scrollAnimations;
}

// jQuery plugin (nếu jQuery có sẵn)
if (typeof jQuery !== 'undefined') {
    jQuery.fn.scrollAnimate = function(animationClass) {
        return this.each(function() {
            ScrollAnimations.animateElement(this, animationClass);
        });
    };
}
