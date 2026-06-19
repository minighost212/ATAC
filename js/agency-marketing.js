/**
 * Agency Marketing JS - Scoped cho Website Section
 * Tất cả selector đều giới hạn trong .agency-marketing-section để không ảnh hưởng phần khác
 */
document.addEventListener('DOMContentLoaded', function() {
    // Khởi tạo các chức năng khi trang được tải
    createSocialIssuesChart();
    setupScrollAnimations();
});

/**
 * Thiết lập hiệu ứng chuyển động cho phần biểu đồ
 */
function setupScrollAnimations() {
    // Giới hạn chỉ tìm trong phần agency-marketing-section
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            // Nếu phần tử đang hiển thị trong viewport
            if (entry.isIntersecting) {
                const target = entry.target;
                // Nếu là hình ảnh, thêm class visible để kích hoạt animation
                if (target.classList.contains('animate-image')) {
                    target.classList.add('visible');
                }
                
                // Nếu là phần nội dung, thêm class visible cho tất cả các phần tử con
                if (target.classList.contains('animate-content')) {
                    const items = target.querySelectorAll('.animate-item');
                    items.forEach((item, index) => {
                        // Thêm độ trễ nhỏ giữa mỗi phần tử
                        setTimeout(() => {
                            item.classList.add('visible');
                        }, 150 * index);
                    });
                }
                
                // Ngừng theo dõi phần tử này sau khi đã hiển thị
                observer.unobserve(target);
            }
        });
    }, {
        threshold: 0.15,  // Kích hoạt khi ít nhất 15% phần tử hiển thị trong viewport
        rootMargin: '-50px' // Trigger sớm hơn một chút trước khi phần tử hoàn toàn hiển thị
    });

    // Chỉ theo dõi các phần tử trong phạm vi agency-marketing-section
    const marketingSection = document.querySelector('.agency-marketing-section');
    if (marketingSection) {
        marketingSection.querySelectorAll('.animate-image, .animate-content').forEach(el => {
            observer.observe(el);
        });
        
        // Thêm hiệu ứng cho các phần tử đã hiển thị ngay khi trang tải (nếu chúng đã trong viewport)
        setTimeout(() => {
            marketingSection.querySelectorAll('.animate-image, .animate-content').forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    if (el.classList.contains('animate-image')) {
                        el.classList.add('visible');
                    }
                    if (el.classList.contains('animate-content')) {
                        el.querySelectorAll('.animate-item').forEach((item, index) => {
                            setTimeout(() => {
                                item.classList.add('visible');
                            }, 200 * index);
                        });
                    }
                }
            });
        }, 200);
    }
}

/**
 * Tạo biểu đồ tệ nạn xã hội bằng Chart.js
 */
function createSocialIssuesChart() {
    // Chỉ tìm trong phạm vi agency-marketing-section
    const marketingSection = document.querySelector('.agency-marketing-section');
    if (!marketingSection) return;
    
    const chartCanvas = marketingSection.querySelector('#violationsChart');
    if (!chartCanvas) return;
    
    // Dữ liệu biểu đồ
    const data = {
        labels: ['2020', '2021', '2022', '2023', '2024'],
        datasets: [{
            label: 'Số vụ vi phạm',
            data: [12500, 15800, 17200, 21500, 19200],
            backgroundColor: [
                'rgba(67, 206, 162, 0.85)',  // 2020
                'rgba(255, 179, 71, 0.85)',   // 2021
                'rgba(255, 107, 107, 0.85)',  // 2022
                'rgba(142, 45, 226, 0.85)',   // 2023
                'rgba(0, 114, 255, 0.85)'     // 2024
            ],
            borderColor: [
                'rgba(24, 90, 157, 1)',
                'rgba(255, 204, 51, 1)',
                'rgba(238, 9, 121, 1)',
                'rgba(74, 0, 224, 1)',
                'rgba(0, 198, 255, 1)'
            ],
            borderWidth: 2,
            borderRadius: 6,
            borderSkipped: false,
            hoverBorderWidth: 3,
            hoverBackgroundColor: [
                'rgba(67, 206, 162, 1)',
                'rgba(255, 179, 71, 1)',
                'rgba(255, 107, 107, 1)',
                'rgba(142, 45, 226, 1)',
                'rgba(0, 114, 255, 1)'
            ]
        }]
    };
    
    // Cấu hình biểu đồ
    const config = {
        type: 'bar',
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 1800,
                easing: 'easeOutQuart',
                delay: function(context) {
                    return context.dataIndex * 200;
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.parsed.y.toLocaleString()} vụ vi phạm`;
                        },
                        title: function(context) {
                            return `Năm ${context[0].label}`;
                        }
                    },
                    backgroundColor: 'rgba(255, 255, 255, 0.95)',
                    titleColor: '#2a2a2a',
                    bodyColor: '#2a2a2a',
                    borderColor: '#4da6e7',
                    borderWidth: 1,
                    titleFont: {
                        family: 'Quicksand',
                        size: 15,
                        weight: 'bold'
                    },
                    bodyFont: {
                        family: 'Quicksand',
                        size: 14
                    },
                    padding: 12,
                    displayColors: false,
                    caretSize: 8,
                    cornerRadius: 8,
                    titleMarginBottom: 10,
                    boxShadow: '0 4px 12px rgba(0, 0, 0, 0.3)'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(42, 42, 42, 0.2)',
                        lineWidth: 0.5
                    },
                    border: {
                        dash: [4, 4],
                        color: 'rgba(42, 42, 42, 0.3)'
                    },
                    ticks: {
                        color: '#2a2a2a',
                        font: {
                            family: 'Quicksand',
                            weight: 'bold',
                            size: 13
                        },
                        padding: 10,
                        callback: function(value) {
                            if (value >= 1000) {
                                return value / 1000 + 'k';
                            }
                            return value;
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    border: {
                        color: 'rgba(42, 42, 42, 0.3)'
                    },
                    ticks: {
                        color: '#2a2a2a',
                        font: {
                            family: 'Quicksand',
                            weight: 'bold',
                            size: 14
                        },
                        padding: 8
                    }
                }
            },
            layout: {
                padding: {
                    top: 15,
                    right: 20,
                    bottom: 5,
                    left: 10
                }
            },
            barPercentage: 0.8,
            categoryPercentage: 0.7,
            clip: false
        }
    };
    
    // Vẽ biểu đồ khi phần tử xuất hiện trong viewport
    function createChartWhenVisible() {
        if (isElementInViewport(marketingSection)) {
            // Tạo biểu đồ
            new Chart(chartCanvas, config);
            
            // Gỡ bỏ event listener sau khi đã tạo biểu đồ
            window.removeEventListener('scroll', createChartWhenVisible);
        }
    }
    
    // Kiểm tra xem phần tử có nằm trong viewport không
    function isElementInViewport(el) {
        const rect = el.getBoundingClientRect();
        return (
            rect.top <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.bottom >= 0
        );
    }
    
    // Kích hoạt tạo biểu đồ nếu phần tử đã hiển thị khi trang tải
    createChartWhenVisible();
    
    // Theo dõi sự kiện scroll để tạo biểu đồ khi cần
    window.addEventListener('scroll', createChartWhenVisible);
} 