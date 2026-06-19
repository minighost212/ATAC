// JavaScript cho phần về chúng tôi
document.addEventListener('DOMContentLoaded', function() {
    // Thêm phần kết nối giữa hero và about section
    const aboutSection = document.getElementById('about-us');
    if (aboutSection) {
        const connector = document.createElement('div');
        connector.className = 'hero-about-connector';
        aboutSection.appendChild(connector);
        
        // Thêm phần trang trí hình tròn
        const bgCircle = document.createElement('div');
        bgCircle.className = 'about-us-bg-circle';
        aboutSection.appendChild(bgCircle);
    }
    
    // Thêm hiệu ứng nổi cho các thành viên
    const teamMembers = document.querySelectorAll('.team-member');
    teamMembers.forEach((member, index) => {
        if (index === 0) {
            member.classList.add('float-animation');
        } else if (index === 1) {
            member.classList.add('float-animation', 'float-animation-delay-1');
        } else if (index === 2) {
            member.classList.add('float-animation', 'float-animation-delay-2');
        }
    });
    
    // Activate fade animations when elements come into view
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                
                // Thêm hiệu ứng pulse cho hình ảnh thành viên khi hiển thị
                if (entry.target.classList.contains('team-member')) {
                    const memberImage = entry.target.querySelector('.member-image');
                    if (memberImage) {
                        setTimeout(() => {
                            memberImage.style.animation = 'pulse 2s infinite';
                        }, 1000);
                    }
                }
            }
        });
    }, {
        threshold: 0.2,
        rootMargin: '0px 0px -100px 0px'
    });

    // Observe all elements with fade-up class
    document.querySelectorAll('.fade-up').forEach(element => {
        observer.observe(element);
    });
    
    // Thêm hiệu ứng scroll mượt khi nhấp vào liên kết
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            if (targetId === '#' || !targetId) return;
            
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 80,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Thêm hiệu ứng parallax cho phần about-us khi cuộn
    window.addEventListener('scroll', function() {
        const scrollPosition = window.scrollY;
        const aboutSection = document.getElementById('about-us');
        
        if (aboutSection) {
            const aboutTop = aboutSection.offsetTop;
            const aboutHeight = aboutSection.offsetHeight;
            
            // Kiểm tra nếu phần about nằm trong viewport
            if (scrollPosition > aboutTop - window.innerHeight && 
                scrollPosition < aboutTop + aboutHeight) {
                
                // Tính toán giá trị parallax
                const parallaxValue = (scrollPosition - (aboutTop - window.innerHeight)) * 0.1;
                
                // Áp dụng hiệu ứng parallax cho các phần tử
                const bgCircle = aboutSection.querySelector('.about-us-bg-circle');
                if (bgCircle) {
                    bgCircle.style.transform = `translateY(${parallaxValue * 0.5}px)`;
                }
                
                // Hiệu ứng parallax cho tiêu đề
                const title = aboutSection.querySelector('.about-us-title');
                if (title) {
                    title.style.transform = `translateY(${parallaxValue * 0.2}px)`;
                }
            }
        }
    });
    
    // Add animation when page loads
    setTimeout(() => {
        document.querySelector('.about-us-title').classList.add('active');
        document.querySelector('.about-us-description').classList.add('active');
        
        // Add active class to team members with delay
        teamMembers.forEach((member, index) => {
            setTimeout(() => {
                member.classList.add('active');
            }, 300 * (index + 1));
        });
    }, 500);
    
    // Hiệu ứng hover cho social icons
    document.querySelectorAll('.social-icons a').forEach(icon => {
        icon.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) rotate(10deg)';
        });
        
        icon.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) rotate(0)';
        });
    });
}); 