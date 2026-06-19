/**
 * ==============================================
 * Menu Trigger JavaScript - Từ DigiMedia Template
 * ==============================================
 * File này chứa tất cả JavaScript cho menu-trigger (hamburger menu)
 * ĐÃ ĐƯỢC SCOPED để chỉ hoạt động với header navbar
 * Không ảnh hưởng đến các phần khác của trang
 * 
 * Cách sử dụng:
 * 1. Import file CSS: menu-trigger.css (đã scoped)
 * 2. Import file JS này
 * 3. Gọi MenuTrigger.init() sau khi DOM loaded
 * 
 * Yêu cầu HTML structure:
 * - Element có class 'menu-trigger' TRONG HEADER
 * - Element có class 'navbar-links-container' TRONG HEADER
 * 
 * SCOPED BEHAVIOR:
 * - Chỉ tìm elements trong <header> tag
 * - Chỉ bind events cho header navbar
 * - Không conflict với navbar khác ngoài header
 */

const MenuTrigger = {
    // Các elements chính
    elements: {
        menuTrigger: null,
        navbarLinksContainer: null,
        body: document.body
    },
    
    // Cấu hình mặc định
    config: {
        mobileBreakpoint: 992,
        vibrationDuration: 50,
        animationDelay: 300,
        closeOnEscape: true,
        closeOnResize: true
    },
    
    // Trạng thái hiện tại
    state: {
        isOpen: false,
        isInitialized: false
    },
    
    /**
     * Khởi tạo menu trigger
     * @param {Object} options - Tùy chọn cấu hình
     */
    init: function(options = {}) {
        // Merge config với options
        this.config = { ...this.config, ...options };
        
        // Tìm các elements
        this.findElements();
        
        // Kiểm tra elements tồn tại
        if (!this.elements.menuTrigger || !this.elements.navbarLinksContainer) {
            console.warn('MenuTrigger: Không tìm thấy elements cần thiết (.menu-trigger hoặc .navbar-links-container)');
            return false;
        }
        
        // Bind events
        this.bindEvents();
        
        // Mark as initialized
        this.state.isInitialized = true;
        
        console.log('MenuTrigger: Đã khởi tạo thành công');
        return true;
    },
    
    /**
     * Tìm các elements cần thiết - CHỈ trong header để tránh conflict
     */
    findElements: function() {
        // Tìm trong header để đảm bảo không ảnh hưởng đến các phần khác
        const header = document.querySelector('header');
        if (header) {
            this.elements.menuTrigger = header.querySelector('.menu-trigger');
            this.elements.navbarLinksContainer = header.querySelector('.navbar-links-container');
        } else {
            // Fallback nếu không có header tag
            this.elements.menuTrigger = document.querySelector('header .menu-trigger, .menu-trigger');
            this.elements.navbarLinksContainer = document.querySelector('header .navbar-links-container, .navbar-links-container');
        }
    },
    
    /**
     * Bind tất cả events
     */
    bindEvents: function() {
        // Click event cho menu trigger
        this.elements.menuTrigger.addEventListener('click', (e) => {
            e.preventDefault();
            this.toggle();
        });
        
        // Keyboard events
        if (this.config.closeOnEscape) {
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.state.isOpen) {
                    this.close();
                }
            });
        }
        
        // Resize events
        if (this.config.closeOnResize) {
            window.addEventListener('resize', () => {
                if (window.innerWidth > this.config.mobileBreakpoint && this.state.isOpen) {
                    this.close();
                }
            });
        }
        
        // Xử lý dropdown khi click vào menu item
        if (this.elements.navbarLinksContainer) {
            // Xử lý dropdown trong menu-trigger
            const header = document.querySelector('header');
            if (header) {
                // 1. Xử lý click vào toàn bộ dropdown toggle
                const dropdownLinks = header.querySelectorAll('.navbar-link > a.dropdown-toggle');
                dropdownLinks.forEach(link => {
                    // ĐẶC BIỆT: Xử lý riêng cho "Thông Tin" trong menu-trigger
                    if (link.classList.contains('info-menu-toggle')) {
                        // Kiểm tra xem có đang trong navbar-links-container không (menu-trigger)
                        const navbarContainer = link.closest('.navbar-links-container');
                        if (navbarContainer) {
                            // Trong menu-trigger: "Thông Tin" hoạt động như link bình thường
                            link.addEventListener('click', (e) => {
                                // Không prevent default để cho phép chuyển trang
                                const href = link.getAttribute('href');
                                if (href && href !== '#' && !href.startsWith('javascript:')) {
                                    window.location.href = href;
                                }
                            });
                        } else {
                            // Ngoài menu-trigger (desktop header): hoạt động như dropdown bình thường
                            link.addEventListener('click', (e) => {
                                e.preventDefault();
                                const parentLi = link.parentElement;
                                this.toggleDropdown(parentLi);
                            });
                        }
                    } else {
                        // Các dropdown toggle khác: hoạt động bình thường
                        link.addEventListener('click', (e) => {
                            e.preventDefault();
                            
                            // Toggle dropdown
                            const parentLi = link.parentElement;
                            this.toggleDropdown(parentLi);
                        });
                    }
                });
                
                // 2. Đóng dropdown khi click bên ngoài
                document.addEventListener('click', (e) => {
                    if (!e.target.closest('.navbar-link')) {
                        header.querySelectorAll('.navbar-link.dropdown-active').forEach(item => {
                            item.classList.remove('dropdown-active');
                        });
                    }
                });
            }
        }
        
        // Click outside để đóng menu (chỉ áp dụng cho header navbar)
        document.addEventListener('click', (e) => {
            if (this.state.isOpen && 
                this.elements.menuTrigger && this.elements.navbarLinksContainer &&
                !this.elements.menuTrigger.contains(e.target) && 
                !this.elements.navbarLinksContainer.contains(e.target)) {
                // Kiểm tra thêm xem click có nằm trong header không
                const header = document.querySelector('header');
                if (!header || !header.contains(e.target)) {
                    this.close();
                }
            }
        });
    },
    
    /**
     * Toggle menu (mở/đóng)
     */
    toggle: function() {
        if (this.state.isOpen) {
            this.close();
        } else {
            this.open();
        }
    },
    
    /**
     * Mở menu
     */
    open: function() {
        if (this.state.isOpen) return;
        
        // Haptic feedback cho mobile
        this.hapticFeedback();
        
        // Animation feedback cho menu trigger
        this.animateMenuTrigger();
        
        // Thêm active classes
        this.elements.menuTrigger.classList.add('active');
        this.elements.navbarLinksContainer.classList.add('active');
        
        // Quản lý body overflow
        this.elements.body.style.overflow = 'hidden';
        
        // Cập nhật state
        this.state.isOpen = true;
        
        // Trigger custom event
        this.triggerEvent('menuOpened');
    },
    
    /**
     * Đóng menu
     */
    close: function() {
        if (!this.state.isOpen) return;
        
        // Animation feedback cho menu trigger
        this.animateMenuTrigger();
        
        // Xóa active classes
        this.elements.menuTrigger.classList.remove('active');
        this.elements.navbarLinksContainer.classList.remove('active');
        
        // Khôi phục body overflow
        this.elements.body.style.overflow = 'auto';
        
        // Cập nhật state
        this.state.isOpen = false;
        
        // Trigger custom event
        this.triggerEvent('menuClosed');
    },
    
    /**
     * Haptic feedback cho mobile
     */
    hapticFeedback: function() {
        if ('vibrate' in navigator && window.innerWidth <= this.config.mobileBreakpoint) {
            navigator.vibrate(this.config.vibrationDuration);
        }
    },
    
    /**
     * Animation cho menu trigger button
     */
    animateMenuTrigger: function() {
        const scale = this.state.isOpen ? '1.1' : '0.9';
        this.elements.menuTrigger.style.transform = `scale(${scale})`;
        
        setTimeout(() => {
            this.elements.menuTrigger.style.transform = '';
        }, 150);
    },
    
    /**
     * Trigger custom events
     */
    /**
     * Toggle dropdown menu
     * @param {HTMLElement} parentLi - Parent li element containing dropdown
     */
    toggleDropdown: function(parentLi) {
        if (!parentLi) return;
        
        // Đóng tất cả dropdown khác
        const header = document.querySelector('header');
        if (header) {
            header.querySelectorAll('.navbar-link.dropdown-active').forEach(item => {
                if (item !== parentLi) {
                    item.classList.remove('dropdown-active');
                }
            });
        }
        
        // Toggle dropdown hiện tại
        parentLi.classList.toggle('dropdown-active');
        
        // Animation feedback
        const icon = parentLi.querySelector('.dropdown-icon');
        if (icon) {
            icon.style.transform = parentLi.classList.contains('dropdown-active') ? 'rotate(180deg)' : '';
            
            // Animation nhẹ
            icon.style.transform = parentLi.classList.contains('dropdown-active') ? 'rotate(180deg) scale(1.2)' : 'scale(0.9)';
            setTimeout(() => {
                icon.style.transform = parentLi.classList.contains('dropdown-active') ? 'rotate(180deg)' : '';
            }, 200);
        }
    },
    
    triggerEvent: function(eventName) {
        const event = new CustomEvent(eventName, {
            detail: {
                isOpen: this.state.isOpen,
                menuTrigger: this.elements.menuTrigger,
                navbarLinksContainer: this.elements.navbarLinksContainer
            }
        });
        document.dispatchEvent(event);
    },
    
    /**
     * Kiểm tra xem menu có đang mở không
     */
    isOpen: function() {
        return this.state.isOpen;
    },
    
    /**
     * Kiểm tra xem đã khởi tạo chưa
     */
    isInitialized: function() {
        return this.state.isInitialized;
    },
    
    /**
     * Destroy menu trigger (cleanup)
     */
    destroy: function() {
        if (!this.state.isInitialized) return;
        
        // Đóng menu nếu đang mở
        if (this.state.isOpen) {
            this.close();
        }
        
        // Remove event listeners (cần clone để remove)
        // Note: Trong thực tế nên store references để có thể remove
        
        // Reset state
        this.state.isInitialized = false;
        this.state.isOpen = false;
        
        console.log('MenuTrigger: Đã cleanup');
    },
    
    /**
     * Update config
     */
    updateConfig: function(newConfig) {
        this.config = { ...this.config, ...newConfig };
    }
};

// Auto-init khi DOM loaded (có thể tắt bằng cách set data attribute)
document.addEventListener('DOMContentLoaded', function() {
    // Chỉ auto-init nếu không có data-menu-trigger-manual attribute
    if (!document.body.hasAttribute('data-menu-trigger-manual')) {
        MenuTrigger.init();
    }
});

// Export cho module system (nếu có)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MenuTrigger;
}

// Global object
window.MenuTrigger = MenuTrigger;
