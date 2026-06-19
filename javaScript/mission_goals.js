document.addEventListener('DOMContentLoaded', function () {
    // Enhanced animation for mission section when it comes into view
    const missionSection = document.querySelector('.mission-section');

    if (missionSection) {
        // Check if IntersectionObserver is supported
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    // Reset animations when section is out of view
                    if (!entry.isIntersecting) {
                        entry.target.classList.remove('visible');

                        // Reset animation classes for value items
                        const valueItems = entry.target.querySelectorAll('.mission-value-item');
                        valueItems.forEach(item => {
                            item.classList.remove('animate');
                        });
                    } else {
                        // Add class to trigger animations when in view
                        entry.target.classList.add('visible');

                        // Animate mission value items sequentially with longer delays
                        const valueItems = entry.target.querySelectorAll('.mission-value-item');
                        valueItems.forEach((item, index) => {
                            setTimeout(() => {
                                item.classList.add('animate');
                            }, 500 * (index + 1)); // Longer delay between items (500ms instead of 300ms)
                        });

                        // Kích hoạt lại hiệu ứng các hạt khi phần tử hiển thị
                        animateExistingParticles();
                    }
                });
            }, {
                threshold: 0.3, // Increase threshold to 30% visibility to make animation more deliberate
                rootMargin: '-50px' // Add negative margin to make it trigger slightly later
            });

            observer.observe(missionSection);
        }
    }

    // Create and manage floating particles for mission section
    createParticles();
});

// Hàm để kích hoạt lại hiệu ứng cho các hạt đã tồn tại
function animateExistingParticles() {
    const particles = document.querySelectorAll('.mission-particle');
    particles.forEach(particle => {
        // Đặt lại animation để tạo hiệu ứng mới
        particle.style.animation = 'none';
        particle.offsetHeight; // Trigger reflow

        // Tạo thời gian và hiệu ứng ngẫu nhiên mới
        const duration = Math.random() * 20 + 15; // 15-35s
        const delay = Math.random() * 3; // 0-3s (giảm thời gian delay)

        // Cập nhật các thuộc tính
        particle.style.animation = `floatParticle ${duration}s cubic-bezier(0.25, 0.1, 0.25, 1) ${delay}s infinite`;

        // Thêm hiệu ứng chuyển động ngẫu nhiên
        const randomX = Math.random() * 10 - 5; // -5 đến 5
        const randomY = Math.random() * 10 - 5; // -5 đến 5
        particle.style.transform = `translate(${randomX}px, ${randomY}px)`;
    });
}

// Function to create enhanced floating particles
function createParticles() {
    const missionSection = document.querySelector('.mission-section');
    if (!missionSection) return;

    // Clear existing particles if any
    const existingContainer = missionSection.querySelector('.mission-particles');
    if (existingContainer) {
        existingContainer.remove();
    }

    // Create new particle container
    const particleContainer = document.createElement('div');
    particleContainer.className = 'mission-particles';
    missionSection.appendChild(particleContainer);

    // Create more particles for enhanced effect
    const particleCount = 35; // Increased from 20 to 35
    for (let i = 0; i < particleCount; i++) {
        createParticle(particleContainer);
    }

    // Thay đổi vị trí và hiệu ứng của các hạt định kỳ
    setInterval(() => {
        if (isInViewport(missionSection)) {
            // Thay vì tạo hạt mới, chỉ cập nhật hiệu ứng của các hạt hiện có
            updateParticles(particleContainer);
        }
    }, 5000); // Cập nhật hiệu ứng mỗi 5 giây
}

// Hàm cập nhật hiệu ứng của các hạt hiện có
function updateParticles(container) {
    const particles = container.querySelectorAll('.mission-particle');

    // Chọn ngẫu nhiên một số hạt để cập nhật
    const particlesToUpdate = Array.from(particles).sort(() => 0.5 - Math.random()).slice(0, 10);

    particlesToUpdate.forEach(particle => {
        // Tạo hiệu ứng mới cho hạt
        const newPosX = Math.random() * 100; // 0-100%
        const newPosY = Math.random() * 100; // 0-100%
        const newDuration = Math.random() * 20 + 15; // 15-35s

        // Áp dụng hiệu ứng mới với transition để tạo chuyển động mượt mà
        particle.style.transition = 'left 3s ease, top 3s ease';
        particle.style.left = `${newPosX}%`;
        particle.style.top = `${newPosY}%`;
        particle.style.animationDuration = `${newDuration}s`;
    });
}

function createParticle(container) {
    const particle = document.createElement('div');
    particle.className = 'mission-particle';

    // Random position, size, and animation duration with enhanced ranges
    const size = Math.random() * 8 + 2; // 2-10px (larger range)
    const posX = Math.random() * 100; // 0-100%
    const posY = Math.random() * 100; // 0-100%
    const duration = Math.random() * 20 + 15; // 15-35s (longer duration)
    const delay = Math.random() * 8; // 0-8s (longer delay)

    // Set particle properties
    particle.style.width = `${size}px`;
    particle.style.height = `${size}px`;
    particle.style.left = `${posX}%`;
    particle.style.top = `${posY}%`;
    particle.style.animationDuration = `${duration}s`;
    particle.style.animationDelay = `${delay}s`;

    // Add subtle opacity variation for depth perception
    particle.style.opacity = (Math.random() * 0.5 + 0.3).toString();

    // Add to container
    container.appendChild(particle);

    // Remove particle after animation completes
    setTimeout(() => {
        if (particle.parentNode === container) {
            particle.remove();
        }
    }, (duration + delay) * 1000);
}

// Helper function to check if an element is in the viewport
function isInViewport(element) {
    const rect = element.getBoundingClientRect();
    return (
        rect.top <= (window.innerHeight || document.documentElement.clientHeight) &&
        rect.bottom >= 0 &&
        rect.left <= (window.innerWidth || document.documentElement.clientWidth) &&
        rect.right >= 0
    );
} 