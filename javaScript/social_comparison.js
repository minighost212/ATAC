/**
 * JavaScript cho phần So Sánh Tác Hại Của Các Tệ Nạn Xã Hội
 */
document.addEventListener('DOMContentLoaded', function() {
    // Thêm hiệu ứng khi hover vào các dòng
    const rows = document.querySelectorAll('#comparative tbody tr');
    
    rows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transition = 'background-color 0.3s ease';
            this.style.backgroundColor = '#e8f5e9';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.removeProperty('background-color');
        });
    });

    // Thêm hiệu ứng nhấp nháy cho biểu tượng cảnh báo
    const warningIcons = document.querySelectorAll('#comparative .fas.fa-exclamation-triangle');
    
    warningIcons.forEach(icon => {
        setInterval(() => {
            icon.style.opacity = '0.6';
            setTimeout(() => {
                icon.style.opacity = '1';
            }, 500);
        }, 3000);
    });

    // Thêm tooltip giải thích mức độ nghiêm trọng
    const tooltipTexts = {
        'fas fa-exclamation-triangle text-danger': 'Rất nghiêm trọng: Tác hại nghiêm trọng, khó phục hồi',
        'fas fa-exclamation-circle text-warning': 'Trung bình: Có tác hại nhưng có thể kiểm soát'
    };

    document.querySelectorAll('#comparative i[class*="fas"]').forEach(icon => {
        icon.style.cursor = 'pointer';
        
        // Tạo tooltip
        const tooltip = document.createElement('div');
        tooltip.className = 'social-tooltip';
        tooltip.style.display = 'none';
        tooltip.style.position = 'absolute';
        tooltip.style.backgroundColor = 'rgba(0,0,0,0.8)';
        tooltip.style.color = '#fff';
        tooltip.style.padding = '5px 10px';
        tooltip.style.borderRadius = '5px';
        tooltip.style.fontSize = '0.8rem';
        tooltip.style.zIndex = '1000';
        
        // Xác định loại icon để chọn nội dung tooltip
        for (const className in tooltipTexts) {
            if (icon.className.includes(className)) {
                tooltip.textContent = tooltipTexts[className];
                break;
            }
        }
        
        // Thêm tooltip vào body
        document.body.appendChild(tooltip);
        
        // Hiển thị tooltip khi hover
        icon.addEventListener('mouseenter', function(e) {
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + 'px';
            tooltip.style.top = (rect.bottom + 5) + 'px';
            tooltip.style.display = 'block';
        });
        
        icon.addEventListener('mouseleave', function() {
            tooltip.style.display = 'none';
        });
    });

    // Thêm khả năng so sánh các cột
   
   
    compareButton.className = 'btn btn-success mt-3';
    compareButton.style.marginLeft = 'auto';
    compareButton.style.marginRight = 'auto';
    compareButton.style.display = 'block';
    
    document.querySelector('#comparative .alert-info').insertAdjacentElement('afterend', compareButton);
    
    compareButton.addEventListener('click', function() {
        // Tạo một modal hiển thị biểu đồ so sánh
        alert('Chức năng so sánh chi tiết đang được phát triển');
        // Ở đây có thể thêm code để tạo biểu đồ so sánh
    });

    /**
     * JavaScript cho phần Yếu Tố Rủi Ro & Nhóm Dễ Bị Ảnh Hưởng
     */

    // Thêm hiệu ứng khi hover vào các phần tử
    const riskFactorItems = document.querySelectorAll('#risk-factors .list-group-item');
    const riskGroupItems = document.querySelectorAll('#risk-factors .risk-item');
    
    // Hiệu ứng cho các mục yếu tố rủi ro
    riskFactorItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s ease';
            this.style.backgroundColor = '#e3f2fd';
            this.style.transform = 'translateX(5px)';
            
            // Hiệu ứng cho biểu tượng
            const icon = this.querySelector('.fas');
            if (icon) {
                icon.style.transition = 'transform 0.3s ease';
                icon.style.transform = 'scale(1.2) rotate(5deg)';
                icon.style.color = '#1976d2';
            }
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
            this.style.transform = 'translateX(0)';
            
            const icon = this.querySelector('.fas');
            if (icon) {
                icon.style.transform = 'scale(1) rotate(0)';
                icon.style.color = '';
            }
        });
    });
    
    // Hiệu ứng animation xuất hiện cho các nhóm rủi ro
    const riskItems = document.querySelectorAll('.risk-item');
    
    // Thiết lập trạng thái ban đầu - ẩn
    riskItems.forEach(item => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        item.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    });
    
    // Hiệu ứng xuất hiện tuần tự theo từng cột và dòng
    function showRiskItemsSequentially() {
        const groupColumns = document.querySelectorAll('.group-column');
        
        groupColumns.forEach((column, colIndex) => {
            const items = column.querySelectorAll('.risk-item');
            
            items.forEach((item, rowIndex) => {
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, (colIndex * 150) + (rowIndex * 250));
            });
        });
    }
    
    // Thêm hiệu ứng pulse cho các icon
    function addPulseEffectToIcons() {
        const riskIcons = document.querySelectorAll('.risk-icon');
        
        riskIcons.forEach((icon, index) => {
            setTimeout(() => {
                icon.classList.add('pulse-effect');
                
                setTimeout(() => {
                    icon.classList.remove('pulse-effect');
                }, 800);
            }, 1500 + (index * 300));
        });
    }
    
    // Thêm CSS cho hiệu ứng pulse
    const pulseStyle = document.createElement('style');
    pulseStyle.textContent = `
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        
        .pulse-effect {
            animation: pulse 0.8s ease;
        }
        
        .risk-icon i {
            transition: transform 0.3s ease;
        }
        
        .risk-item:hover .risk-icon i {
            transform: scale(1.2);
        }
    `;
    document.head.appendChild(pulseStyle);
    
    // Thêm tooltip cho các biểu tượng
    const riskIcons = document.querySelectorAll('.risk-icon i');
    const riskIconTooltips = {
        'fa-child': 'Nhóm có nguy cơ cao nhất',
        'fa-hand-holding-heart': 'Cần hỗ trợ tâm lý chuyên nghiệp',
        'fa-user-graduate': 'Cần giáo dục và hướng dẫn',
        'fa-female': 'Nhóm dễ bị lợi dụng',
        'fa-briefcase': 'Áp lực công việc dẫn đến lạm dụng',
        'fa-user-plus': 'Cần hỗ trợ liên tục'
    };
    
    riskIcons.forEach(icon => {
        icon.style.cursor = 'pointer';
        
        // Tìm nội dung tooltip phù hợp
        let tooltipContent = '';
        for (const className in riskIconTooltips) {
            if (icon.classList.contains(className)) {
                tooltipContent = riskIconTooltips[className];
                break;
            }
        }
        
        if (tooltipContent) {
            // Tạo tooltip
            const tooltip = document.createElement('div');
            tooltip.className = 'risk-tooltip';
            tooltip.style.display = 'none';
            tooltip.style.position = 'absolute';
            tooltip.style.backgroundColor = '#2e7d32';
            tooltip.style.color = '#fff';
            tooltip.style.padding = '5px 10px';
            tooltip.style.borderRadius = '5px';
            tooltip.style.fontSize = '0.8rem';
            tooltip.style.zIndex = '1000';
            tooltip.style.boxShadow = '0 2px 5px rgba(0,0,0,0.2)';
            tooltip.textContent = tooltipContent;
            
            // Thêm tooltip vào body
            document.body.appendChild(tooltip);
            
            // Hiển thị tooltip khi hover
            icon.addEventListener('mouseenter', function(e) {
                const rect = this.getBoundingClientRect();
                tooltip.style.left = rect.left + 'px';
                tooltip.style.top = (rect.bottom + 5) + 'px';
                tooltip.style.display = 'block';
                tooltip.style.opacity = '0';
                tooltip.style.transform = 'translateY(-5px)';
                tooltip.style.transition = 'opacity 0.3s, transform 0.3s';
                
                setTimeout(() => {
                    tooltip.style.opacity = '1';
                    tooltip.style.transform = 'translateY(0)';
                }, 10);
            });
            
            icon.addEventListener('mouseleave', function() {
                tooltip.style.opacity = '0';
                tooltip.style.transform = 'translateY(-5px)';
                
                setTimeout(() => {
                    tooltip.style.display = 'none';
                }, 300);
            });
        }
    });

  
    
    // Thêm vào cuối container
    const riskContainer = document.querySelector('#risk-factors .container');
    if (riskContainer) {
        riskContainer.appendChild(learnMoreBtn);
        
        // Thêm hiệu ứng nhấp nháy cho nút
        setInterval(() => {
            learnMoreBtn.classList.add('btn-pulse');
            setTimeout(() => {
                learnMoreBtn.classList.remove('btn-pulse');
            }, 800);
        }, 3000);
    }

    // Thêm CSS cho hiệu ứng nhấp nháy
    const style = document.createElement('style');
    style.textContent = `
        .btn-pulse {
            animation: btnPulse 0.8s ease;
        }
        @keyframes btnPulse {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }
    `;
    document.head.appendChild(style);
    
    // Kiểm tra khi trang tải xong và khi scroll
    window.addEventListener('load', function() {
        showRiskItemsSequentially();
        setTimeout(addPulseEffectToIcons, 2000);
    });
    
    window.addEventListener('scroll', function() {
        const riskFactorsSection = document.getElementById('risk-factors');
        if (riskFactorsSection) {
            const rect = riskFactorsSection.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                showRiskItemsSequentially();
                setTimeout(addPulseEffectToIcons, 2000);
            }
        }
    });
}); 