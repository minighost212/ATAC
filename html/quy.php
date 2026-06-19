<!DOCTYPE html>
<!-- 
🔧 HƯỚNG DẪN CẤU HÌNH MÃ QR THẬT:
- Tìm dòng "===== CẤU HÌNH NGÂN HÀNG =====" trong JavaScript (khoảng dòng 843)
- Thay đổi: bankId, accountNumber, accountName
- Mã QR sẽ tự động được tạo cho mỗi giao dịch!
-->
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nền Tảng Gây Quỹ Cộng Đồng</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="/css/style-quy.css">
    <style>
        /* CSS cho dự án đã hết hạn */
        .project-card__countdown.expired {
            color: #dc3545;
            font-weight: 600;
            background: rgba(220, 53, 69, 0.1);
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            border: 1px solid rgba(220, 53, 69, 0.2);
        }
        
        /* Làm mờ một chút các dự án đã hết hạn */
        .project-card[data-expired="true"] {
            opacity: 0.85;
        }
        
        .project-card[data-expired="true"]:hover {
            opacity: 0.95;
        }
    </style>
</head>
<body>
     <div class="custom-page-label text-center bg-primary text-white py-2 rounded-top mb-0">
    <b><i class="fas fa-hand-holding-heart me-2"></i>DANH SÁCH DỰ ÁN GÂY QUỸ</b>
  </div>
   <div class="page-content-wrapper mb-5">
    <div class="container">
        <!-- Phần Controls: Lọc, Tìm kiếm, Sắp xếp -->
        <div class="project-controls">
            <div class="control-group">
                <label for="categoryFilter">Danh mục:</label>
                <select id="categoryFilter">
                    <option value="all">Tất cả</option>
                    <option value="TreEm">Trẻ em</option>
                    <option value="YTe">Y tế</option>
                    <option value="KhanCap">Khẩn cấp</option>
                    <option value="GiaoDuc">Giáo dục</option>
                    <option value="MoiTruong">Môi trường</option>
                    <option value="CongDong">Cộng đồng</option>
                </select>
            </div>
            <div class="control-group">
                <label for="statusFilter">Trạng thái:</label>
                <select id="statusFilter">
                    <option value="all">Tất cả trạng thái</option>
                    <option value="ongoing">Đang gây quỹ</option>
                    <option value="completed">Đã hoàn thành</option>
                    <option value="paused">Tạm dừng</option>
                    <option value="cancelled">Đã hủy</option>
                </select>
            </div>
            <div class="control-group">
                <label for="searchInput">Tìm kiếm:</label>
                <input type="text" id="searchInput" placeholder="Tên dự án, tổ chức...">
            </div>
            <div class="control-group">
                <label for="sortSelect">Sắp xếp theo:</label>
                <select id="sortSelect">
                    <option value="default">Mặc định</option>
                    <option value="amount">Số tiền huy động (Cao > Thấp)</option>
                    <option value="percent">Phần trăm hoàn thành (Cao > Thấp)</option>
                    <option value="date">Thời gian bắt đầu (Mới nhất)</option>
                </select>
            </div>
            <!-- Thêm chỉ báo khu vực đang xem -->
            <div class="control-group region-indicator" id="regionIndicator" style="display:none;">
                <span class="badge bg-info text-dark">
                    <i class="fas fa-map-marker-alt"></i> Khu vực: <strong id="currentRegionName">Tất cả</strong>
                </span>
                <button class="btn btn-sm btn-outline-secondary reset-region-btn" id="resetRegionFilterBtn">
                    <i class="fas fa-times"></i> Xóa bộ lọc
                </button>
            </div>
        </div>

        <!-- Phần Danh sách dự án (thống nhất) -->
        <section class="projects-section">
            <h2 class="section-title">Các Dự Án</h2>
            <p class="section-subtitle">Chung tay đóng góp, lan tỏa yêu thương đến cộng đồng. Khám phá các dự án và lựa chọn hỗ trợ.</p>

            <!-- Loading State -->
            <div class="loading-container text-center py-5" id="loading-container">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Đang tải...</span>
                </div>
                <p class="mt-3">Đang tải dự án...</p>
            </div>

            <!-- Error State -->
            <div class="error-container text-center py-5" id="error-container" style="display: none;">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Lỗi:</strong> <span id="error-message">Không thể tải dữ liệu dự án</span>
                </div>
                <button class="btn btn-primary" onclick="loadProjects()">
                    <i class="fas fa-redo"></i> Thử lại
                </button>
            </div>

            <!-- Empty State -->
            <div class="empty-container text-center py-5" id="empty-container" style="display: none;">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Không tìm thấy dự án nào</h5>
                <p class="text-muted">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
            </div>

            <!-- Projects Grid - Will be populated dynamically -->
            <div class="projects-grid" id="projects-grid-container">
                <!-- Projects will be loaded here dynamically -->
            </div>

            <!-- Pagination -->
            <div class="pagination-container text-center mt-4" id="pagination-container" style="display: none;">
                <nav aria-label="Project pagination">
                    <ul class="pagination justify-content-center" id="pagination">
                        <!-- Pagination will be generated here -->
                    </ul>
                </nav>
            </div>
        </section>

        <!-- Donation Modal -->
        <div id="donationModal" class="modal">
            <div class="modal-content">
                <span class="close-button" title="Đóng">×</span>
                <h2>Ủng hộ dự án: <span id="modalProjectTitle">Tên Dự Án</span></h2>
                <form id="donationForm" action="../thank-you.html?region=${id}" method="get">
                    <div class="form-group">
                        <label for="donorName">Tên của bạn:</label>
                        <input type="text" id="donorName" name="donorName" placeholder="Nguyễn Văn A" required>
                    </div>
                    <div class="form-group">
                        <label for="donorEmail">Email:</label>
                        <input type="email" id="donorEmail" name="donorEmail" placeholder="email@example.com" required>
                    </div>
                    <div class="form-group">
                        <label for="donationAmount">Số tiền ủng hộ (VNĐ):</label>
                        <input type="number" id="donationAmount" name="donationAmount" placeholder="Tối thiểu 10.000" min="10000" step="1000" required>
                    </div>
                    <div class="form-group">
                        <label for="donationMessage">Lời nhắn (tùy chọn):</label>
                        <textarea id="donationMessage" name="donationMessage" rows="3" placeholder="Lời chúc của bạn đến dự án..."></textarea>
                    </div>
                    <fieldset class="form-group">
                        <legend>Chọn phương thức thanh toán (mô phỏng):</legend>
                        <div class="payment-options">
                            <label><input type="radio" name="paymentMethod" value="momo" checked> <img src="https://upload.wikimedia.org/wikipedia/vi/f/fe/MoMo_Logo.png" alt="Momo" class="payment-logo" onerror="this.style.display='none'; this.nextSibling.textContent='Momo';"> Momo</label>
                            <label><input type="radio" name="paymentMethod" value="zalopay"> <img src="https://cdn.haitrieu.com/wp-content/uploads/2022/10/Logo-ZaloPay-Square.png" alt="ZaloPay" class="payment-logo" onerror="this.style.display='none'; this.nextSibling.textContent='ZaloPay';"> ZaloPay</label>
                            <label><input type="radio" name="paymentMethod" value="vnpay"> <img src="https://inkythuatso.com/uploads/images/2021/12/vnpay-logo-inkythuatso-01-13-16-26-42.jpg" alt="VNPay" class="payment-logo" onerror="this.style.display='none'; this.nextSibling.textContent='VNPay';"> VNPay</label>
                            <label><input type="radio" name="paymentMethod" value="paypal"> <img src="https://cdn.pixabay.com/photo/2015/05/26/09/37/paypal-784404_1280.png" alt="PayPal" class="payment-logo" onerror="this.style.display='none'; this.nextSibling.textContent='PayPal';"> PayPal</label>
                            <label><input type="radio" name="paymentMethod" value="stripe"> <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/ba/Stripe_Logo%2C_revised_2016.svg/2560px-Stripe_Logo%2C_revised_2016.svg.png" alt="Stripe" class="payment-logo" onerror="this.style.display='none'; this.nextSibling.textContent='Stripe';"> Stripe</label>
                        </div>
                    </fieldset>
                    <div class="modal-actions">
                        <p class="processing-message" style="display:none; color: #007bff; margin-bottom:10px;">Đang xử lý, vui lòng chờ...</p>
                        <button type="submit" id="openDonationBtn" class="btn btn-primary btn-block">Xác nhận ủng hộ</button>
                    </div>
                    <p class="note mt-2" style="font-size: 0.85em; text-align: center; color: #6c757d;">Lưu ý: Đây là giao diện mô phỏng. Chưa có chức năng xử lý dữ liệu hay thanh toán thực tế nào được tích hợp.</p>
                </form>
            </div>
        </div>
        <!-- End Donation Modal -->

        <!-- Simulated VNPAY Payment Page -->
        <div id="simulatedVnpayPage" class="vnpay-payment-page" style="display: none;">
            <div class="vnpay-header">
                <img src="https://vinadesign.vn/uploads/images/2023/05/vnpay-logo-vinadesign-25-12-57-55.jpg" alt="VNPAY Logo" class="vnpay-logo-main" onerror="this.style.display='none'; this.parentElement.innerHTML = 'VNPAY';">
                <div class="vnpay-countdown">
                    Giao dịch hết hạn sau: <span id="vnpayTimerMinutes">14</span>:<span id="vnpayTimerSeconds">59</span>
                </div>
                <div class="vnpay-lang">
                    <img src="https://www.shutterstock.com/image-vector/british-flag-icon-standard-color-260nw-2470609075.jpg" alt="EN" onerror="this.style.display='none'; this.parentElement.innerHTML = 'EN';" style="width: 20px; vertical-align: middle;"> En
                </div>
            </div>

            <div class="vnpay-alert">
                <i class="fas fa-exclamation-triangle"></i> Quý khách vui lòng không tắt trình duyệt cho đến khi nhận được kết quả giao dịch trên website. Trường hợp đã thanh toán nhưng chưa nhận kết quả giao dịch, vui lòng bấm "Tải lại" để nhận kết quả. Xin cảm ơn!
            </div>

            <div class="vnpay-content-wrapper">
                <div class="vnpay-order-info">
                    <h3>Thông tin đơn hàng</h3>
                    <div class="info-item">
                        <span class="label">Số tiền thanh toán</span>
                        <span class="value" id="vnpayOrderAmount">0<sup>VND</sup></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Giá trị đơn hàng</span>
                        <span class="value" id="vnpayBaseAmount">0<sup>VND</sup></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Phí giao dịch</span>
                        <span class="value" id="vnpayFee">0<sup>VND</sup></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Mã đơn hàng</span>
                        <span class="value" id="vnpayOrderId">N/A</span>
                    </div>
                    <div class="info-item">
                        <span class="label">Nhà cung cấp</span>
                        <span class="value">CÔNG TY CỔ PHẦN GIVEMORE (Mô phỏng)</span>
                    </div>
                </div>

                <div class="vnpay-qr-section">
                    <h4>Quét mã qua ứng dụng Ngân hàng/ Ví điện tử</h4>
                    <a href="#" class="vnpay-instructions-link" onclick="event.preventDefault(); alert('Hiển thị hướng dẫn thanh toán (demo)');"><i class="fas fa-info-circle"></i> Hướng dẫn thanh toán</a>
                    <div class="vnpay-qr-code">
                        <img src="https://kalite.vn/wp-content/uploads/2021/09/maqrkalite.jpg" alt="VNPAY QR Code" id="vnpayQrImage" onerror="this.alt='QR Code Image Missing'; this.style.border='1px solid red';">
                        <span>Scan to Pay</span>
                    </div>
                    <button class="btn btn-secondary btn-vnpay-cancel" id="vnpayCancelPayment">Hủy thanh toán</button>
                </div>
            </div>

            <div class="vnpay-supported-banks">
                <p>Danh sách Ngân hàng/ Ví điện tử có áp dụng khuyến mãi (Hình ảnh mang tính minh họa)</p>
                <div class="bank-logos">
                    <img src="images/https://static.wixstatic.com/media/9d8ed5_810e9e3b7fad40eca3ec5087da674662~mv2.png/v1/fill/w_560,h_560,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/9d8ed5_810e9e3b7fad40eca3ec5087da674662~mv2.png" alt="Vietcombank" onerror="this.style.display='none'; this.parentElement.insertAdjacentHTML('beforeend', '<span class=\'img-fallback\'>Vietcombank</span>')">
                    <img src="images/https://inkythuatso.com/uploads/thumbnails/800/2021/10/logo-bidv-inkythuatso-22-08-48-55.jpg" alt="BIDV" onerror="this.style.display='none'; this.parentElement.insertAdjacentHTML('beforeend', '<span class=\'img-fallback\'>BIDV</span>')">
                    <img src="images/https://static.wixstatic.com/media/9d8ed5_e6ced15f72434992af9b5926526c78f6~mv2.jpg/v1/fill/w_980,h_980,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/9d8ed5_e6ced15f72434992af9b5926526c78f6~mv2.jpg" alt="ACB" onerror="this.style.display='none'; this.parentElement.insertAdjacentHTML('beforeend', '<span class=\'img-fallback\'>ACB</span>')">
                    <img src="images/https://cdn.haitrieu.com/wp-content/uploads/2022/10/Logo-MoMo-Square-300x300.png" alt="Momo" onerror="this.style.display='none'; this.parentElement.insertAdjacentHTML('beforeend', '<span class=\'img-fallback\'>Momo</span>')">
                    <img src="images/https://cdn.haitrieu.com/wp-content/uploads/2022/10/Logo-ZaloPay-Square.png" alt="ZaloPay" class="payment-logo" onerror="this.style.display='none'; this.parentElement.insertAdjacentHTML('beforeend', '<span class=\'img-fallback\'>ZaloPay</span>')">
                </div>
            </div>
            
            <div class="vnpay-footer-actions">
                <button class="btn btn-primary btn-lg" id="simulateVnpaySuccess">MÔ PHỎNG THANH TOÁN THÀNH CÔNG</button>
                 <p style="font-size:0.8em; margin-top:10px; color: #555;">(Nhấn nút này để tiếp tục đến trang cảm ơn - Chỉ dành cho mục đích Demo)</p>
            </div>

            <div class="vnpay-footer-contact">
                <span><i class="fas fa-phone-alt"></i> 1900.5555.77 (Mô phỏng)</span>
                <span><i class="fas fa-envelope"></i> hotrovnpay@vnpay.vn (Mô phỏng)</span>
                <img src="images/https://png.pngtree.com/png-clipart/20250309/original/pngtree-secure-checkout-lock-icon-png-image_20610753.png" alt="Secure Checkout" class="vnpay-secure-logo" onerror="this.style.display='none'; this.parentElement.insertAdjacentHTML('beforeend', '<span class=\'img-fallback\'>Secure</span>')">
            </div>
        </div>
        <!-- End Simulated VNPAY Payment Page -->
<!-- Nút Đóng chính giữa, bo góc, màu xanh bootstrap -->
  <div class="text-center my-4">
    <button id="closeRegionDetailBtn" class="btn btn-primary rounded-pill">
      Đóng
    </button>
                <div class="region-info mt-3 mb-2" id="regionNameDisplay">
      <h4 class="text-primary">Dự án tại <span class="region-name fw-bold">tỉnh đang chọn</span></h4>
    </div>
  </div>
  </div>
    </div> <!-- End .container -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/javaScript/main.js"></script>
    
    <!-- Projects API Integration Script -->
    <script>
        // Global variables
        let allProjects = [];
        let currentPage = 1;
        const itemsPerPage = 12;
        let isLoading = false;
        let lastFetchTime = 0;

        // Category mappings
        const categoryNames = {
            'TreEm': 'Trẻ em',
            'YTe': 'Y tế', 
            'KhanCap': 'Khẩn cấp',
            'GiaoDuc': 'Giáo dục',
            'MoiTruong': 'Môi trường',
            'CongDong': 'Cộng đồng'
        };

        // Load projects from API
        async function loadProjects() {
            if (isLoading) return;
            isLoading = true;
            
            try {
                showLoading(true);
                
                const response = await fetch('/html/api/projects.php?limit=100');
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const result = await response.json();
                
                if (result.success && result.data) {
                    allProjects = result.data;
                    lastFetchTime = Date.now();
                    renderProjects();
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu dự án');
                }
                
            } catch (error) {
                console.error('Error loading projects:', error);
                showError(error.message);
            } finally {
                isLoading = false;
                showLoading(false);
            }
        }

        // Show/hide loading state
        function showLoading(show) {
            const loadingEl = document.getElementById('loading-container');
            const errorEl = document.getElementById('error-container');
            const emptyEl = document.getElementById('empty-container');
            const gridEl = document.getElementById('projects-grid-container');
            const paginationEl = document.getElementById('pagination-container');
            
            if (show) {
                loadingEl.style.display = 'block';
                errorEl.style.display = 'none';
                emptyEl.style.display = 'none';
                gridEl.style.display = 'none';
                paginationEl.style.display = 'none';
            } else {
                loadingEl.style.display = 'none';
            }
        }

        // Show error state
        function showError(message) {
            const errorEl = document.getElementById('error-container');
            const messageEl = document.getElementById('error-message');
            const loadingEl = document.getElementById('loading-container');
            const gridEl = document.getElementById('projects-grid-container');
            const paginationEl = document.getElementById('pagination-container');
            
            messageEl.textContent = message;
            errorEl.style.display = 'block';
            loadingEl.style.display = 'none';
            gridEl.style.display = 'none';
            paginationEl.style.display = 'none';
        }

        // Format currency
        function formatCurrency(amount) {
            return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
        }

        // Calculate days remaining
        function getDaysRemaining(endDate) {
            const end = new Date(endDate);
            const now = new Date();
            const diff = end - now;
            
            if (diff <= 0) return 'Đã kết thúc';
            
            const days = Math.ceil(diff / (1000 * 60 * 60 * 24));
            return `Còn ${days} ngày`;
        }

        // Check if project is expired
        function isProjectExpired(endDate) {
            const end = new Date(endDate);
            const now = new Date();
            return end <= now;
        }

        // Render single project card
        function renderProjectCard(project) {
            const completionPercentage = project.completion_percentage || 0;
            const isCompleted = project.status === 'completed';
            const isExpired = isProjectExpired(project.end_date);
            const isUrgent = project.is_urgent;
            const categoryName = categoryNames[project.category] || project.category;
            
            // Determine tag class and text
            let tagClass = 'project-card__tag';
            let tagText = categoryName;
            
            if (isCompleted) {
                tagClass += ' project-card__tag--completed';
                tagText = 'Đã hoàn thành';
            } else if (isUrgent) {
                tagClass += ' project-card__tag--urgent';
                tagText = 'Khẩn cấp';
            }
            
            // Determine card class
            let cardClass = 'project-card card';
            if (isCompleted) {
                cardClass += ' project-card--completed';
            }
            
            // Process image URL like in manage-support-admin.php
            let imageUrl = 'https://via.placeholder.com/400x250?text=Dự+Án';
            if (project.image_url) {
                if (project.image_url.startsWith('http')) {
                    // Full URL - use as is
                    imageUrl = project.image_url;
                } else if (project.image_url.startsWith('api/uploads/')) {
                    // API uploads path - add relative path prefix
                    imageUrl = '../' + project.image_url;
                } else if (project.image_url.startsWith('/')) {
                    // Absolute path - use as is
                    imageUrl = project.image_url;
                } else {
                    // Relative path - add leading slash
                    imageUrl = '/' + project.image_url;
                }
            }
            
            return `
                <div class="${cardClass}" 
                     data-category="${project.category}" 
                     data-status="${project.status}" 
                     data-amount="${project.current_amount}" 
                     data-percent="${completionPercentage}" 
                     data-startdate="${project.start_date}"
                     data-expired="${isExpired}">
                    <div class="project-card__image-container">
                        <img src="${imageUrl}" alt="${project.title}" onerror="this.src='https://via.placeholder.com/400x250?text=Dự+Án'">
                        <span class="${tagClass}">${tagText}</span>
                    </div>
                    <div class="project-card__content">
                        <p class="project-card__organization">
                            <i class="fas fa-${isCompleted ? 'check-circle' : (isUrgent ? 'exclamation-triangle' : 'shield-alt')}"></i> 
                            ${project.organization || 'Chưa xác định'}
                        </p>
                        <h3 class="project-card__title">
                            <a href="project-detail.html?id=${project.id}">${project.title}</a>
                        </h3>
                        <div class="project-card__stats">
                            <div class="stat-item">
                                <span class="funded-amount">${formatCurrency(project.current_amount)}</span>
                                <span class="stat-label">Đã huy động</span>
                            </div>
                            <div class="stat-item">
                                <span class="progress-percentage ${isCompleted ? 'progress-percentage--completed' : ''}">${completionPercentage}%</span>
                                <span class="stat-label">${completionPercentage >= 100 ? (completionPercentage > 100 ? 'Vượt mục tiêu' : 'Hoàn thành') : 'Hoàn thành'}</span>
                            </div>
                        </div>
                        <div class="progress-bar-container mb-2">
                            <div class="progress-bar ${isCompleted ? 'progress-bar--completed' : ''}" 
                                 style="width: ${Math.min(completionPercentage, 100)}%;"></div>
                        </div>
                        <p class="goal-info">Mục tiêu: <span class="goal-amount">${formatCurrency(project.goal_amount)}</span></p>
                        ${(!isCompleted && !isExpired) ? 
                            `<div class="project-card__countdown" data-end="${project.end_date}T23:59:59">${getDaysRemaining(project.end_date)}</div>` : 
                            ''
                        }
                        <a href="#" class="btn ${isCompleted ? 'btn-primary' : (isExpired ? 'btn-outline-secondary' : 'btn-primary')} project-card__cta ${(isCompleted || isExpired) ? '' : 'donate-btn'}" 
                           data-project-title="${project.title}">
                            ${isCompleted ? 'Xem Báo Cáo' : (isExpired ? 'Đã Kết Thúc' : 'Ủng Hộ Ngay')}
                        </a>
                    </div>
                </div>
            `;
        }

        // Filter and render projects
        function renderProjects() {
            const categoryFilter = document.getElementById('categoryFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const searchQuery = document.getElementById('searchInput').value.toLowerCase().trim();
            const sortBy = document.getElementById('sortSelect').value;
            
            // Filter projects
            let filteredProjects = allProjects.filter(project => {
                const matchesCategory = categoryFilter === 'all' || project.category === categoryFilter;
                const matchesStatus = statusFilter === 'all' || project.status === statusFilter;
                const matchesSearch = !searchQuery || 
                    project.title.toLowerCase().includes(searchQuery) ||
                    (project.organization && project.organization.toLowerCase().includes(searchQuery)) ||
                    (project.description && project.description.toLowerCase().includes(searchQuery));
                
                // Thêm điều kiện lọc theo region nếu có
                const matchesRegion = !window.currentRegionFilter || 
                    (project.regions && project.regions.includes(window.currentRegionFilter)) ||
                    // Nếu dự án không có thuộc tính regions, coi như nó áp dụng cho mọi vùng
                    !project.regions;
                
                return matchesCategory && matchesStatus && matchesSearch && matchesRegion;
            });
            
            // Sort projects
            if (sortBy !== 'default') {
                filteredProjects.sort((a, b) => {
                    switch (sortBy) {
                        case 'amount':
                            return (b.current_amount || 0) - (a.current_amount || 0);
                        case 'percent':
                            return (b.completion_percentage || 0) - (a.completion_percentage || 0);
                        case 'date':
                            return new Date(b.start_date || 0) - new Date(a.start_date || 0);
                        default:
                            return 0;
                    }
                });
            }
            
            const gridEl = document.getElementById('projects-grid-container');
            const emptyEl = document.getElementById('empty-container');
            const paginationEl = document.getElementById('pagination-container');
            
            if (filteredProjects.length === 0) {
                gridEl.style.display = 'none';
                paginationEl.style.display = 'none';
                emptyEl.style.display = 'block';
                return;
            }
            
            // Show grid and hide empty state
            emptyEl.style.display = 'none';
            gridEl.style.display = 'grid';
            
            // Pagination
            const totalPages = Math.ceil(filteredProjects.length / itemsPerPage);
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const projectsToShow = filteredProjects.slice(startIndex, endIndex);
            
            // Render projects
            gridEl.innerHTML = projectsToShow.map(project => renderProjectCard(project)).join('');
            
            // Render pagination
            if (totalPages > 1) {
                renderPagination(totalPages, currentPage);
                paginationEl.style.display = 'block';
            } else {
                paginationEl.style.display = 'none';
            }
            
            // Re-attach event listeners for donate buttons
            attachDonateButtonEvents();
        }

        // Render pagination
        function renderPagination(totalPages, current) {
            const paginationEl = document.getElementById('pagination');
            let html = '';
            
            // Previous button
            html += `<li class="page-item ${current === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="changePage(${current - 1})">&laquo;</a>
            </li>`;
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= current - 2 && i <= current + 2)) {
                    html += `<li class="page-item ${i === current ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="changePage(${i})">${i}</a>
                    </li>`;
                } else if (i === current - 3 || i === current + 3) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }
            
            // Next button
            html += `<li class="page-item ${current === totalPages ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="changePage(${current + 1})">&raquo;</a>
            </li>`;
            
            paginationEl.innerHTML = html;
        }

        // Change page
        function changePage(page) {
            if (page < 1 || page > Math.ceil(allProjects.length / itemsPerPage)) return;
            currentPage = page;
            renderProjects();
            
            // Scroll to top of projects section
            document.querySelector('.projects-section').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }

        // Attach event listeners for donate buttons
        function attachDonateButtonEvents() {
            const donateButtons = document.querySelectorAll('.donate-btn');
            donateButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const projectTitle = this.getAttribute('data-project-title');
                    openDonationModal(projectTitle);
                });
            });
        }

        // Auto-refresh projects every 5 minutes
        function startAutoRefresh() {
            setInterval(() => {
                // Only refresh if it's been more than 5 minutes since last fetch
                if (Date.now() - lastFetchTime > 5 * 60 * 1000) {
                    console.log('Auto-refreshing projects...');
                    loadProjects();
                }
            }, 5 * 60 * 1000); // 5 minutes
        }

        // Add event listeners for filters
        function setupEventListeners() {
            document.getElementById('categoryFilter').addEventListener('change', () => {
                currentPage = 1;
                renderProjects();
            });
            
            document.getElementById('statusFilter').addEventListener('change', () => {
                currentPage = 1;
                renderProjects();
            });
            
            document.getElementById('searchInput').addEventListener('input', () => {
                currentPage = 1;
                renderProjects();
            });
            
            document.getElementById('sortSelect').addEventListener('change', () => {
                currentPage = 1;
                renderProjects();
            });
            
            // Thêm bộ lắng nghe sự kiện cho nút xóa bộ lọc khu vực
            const resetRegionBtn = document.getElementById('resetRegionFilterBtn');
            if (resetRegionBtn) {
                resetRegionBtn.addEventListener('click', () => {
                    // Xóa bộ lọc khu vực
                    window.currentRegionFilter = null;
                    
                    // Ẩn chỉ báo khu vực
                    const regionIndicator = document.getElementById('regionIndicator');
                    if (regionIndicator) {
                        regionIndicator.style.display = 'none';
                    }
                    
                    // Cập nhật hiển thị dự án
                    currentPage = 1;
                    renderProjects();
                });
            }
        }

        // Open donation modal function (integrates with existing modal)
        function openDonationModal(projectTitle) {
            const modal = document.getElementById('donationModal');
            const modalProjectTitle = document.getElementById('modalProjectTitle');
            
            if (modal && modalProjectTitle) {
                modalProjectTitle.textContent = projectTitle;
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        }

        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            loadProjects();
            startAutoRefresh();
        });
    </script>
    
    <script>
document.addEventListener('DOMContentLoaded', () => {
  // 1. Đọc tham số region và hiển thị tên tỉnh
  const params = new URLSearchParams(window.location.search);
  const region = params.get('region') || '';
  console.log('Loaded region page for:', region);
  
  // Hiển thị tên tỉnh từ data được truyền từ trang cha
  function updateRegionName() {
    try {
      // Lấy tên tỉnh từ trang cha (support.php)
      const regionNameSpan = document.querySelector('.region-name');
      if (regionNameSpan && window.parent && window.parent.document) {
        const parentRegionData = window.parent.regionData || {};
        const regionName = parentRegionData[region]?.name || 'đang chọn';
        regionNameSpan.textContent = regionName;
      }
    } catch (e) {
      console.error('Không thể lấy tên tỉnh từ trang cha:', e);
    }
  }

  // Cập nhật tên tỉnh sau khi trang đã load
  setTimeout(updateRegionName, 500);
  
  // Nếu có region, áp dụng bộ lọc cho dự án theo khu vực
  if (region) {
    console.log('Áp dụng bộ lọc cho khu vực:', region);
    
    // Hiển thị chỉ báo khu vực đang xem
    const regionIndicator = document.getElementById('regionIndicator');
    const currentRegionNameEl = document.getElementById('currentRegionName');
    
    if (regionIndicator && currentRegionNameEl) {
      try {
        // Lấy tên tỉnh từ parent window
        const parentRegionData = window.parent.regionData || {};
        const regionName = parentRegionData[region]?.name || region;
        
        // Hiển thị tên tỉnh trong chỉ báo
        currentRegionNameEl.textContent = regionName;
        regionIndicator.style.display = 'flex';
        
        // Đánh dấu vùng để sử dụng trong bộ lọc dự án
        window.currentRegionFilter = region;
        
        // Custom filter theo region sẽ được xử lý trong hàm renderProjects
        // Thêm logic để áp dụng bộ lọc theo region
        setTimeout(() => {
          // Thực hiện việc lọc dự án (filter tượng trưng)
          renderProjects();
        }, 300);
      } catch (e) {
        console.error('Lỗi khi áp dụng bộ lọc khu vực:', e);
      }
    }
  }

  // 2. Bắt form submit để show VNPAY
  const form = document.getElementById('donationForm');
  if (!form) { console.error('donationForm not found'); return; }
  form.addEventListener('submit', e => {
    e.preventDefault();
    console.log('Form submitted, showing VNPAY');
    
    // Lấy thông tin giao dịch
    const donorName = form.donorName.value;
    const donorEmail = form.donorEmail.value;
    const amount = form.donationAmount.value;
    const projectTitle = document.getElementById('modalProjectTitle').textContent;
    const orderId = 'GVM' + Date.now();
    
    // Cập nhật thông tin đơn hàng trên trang VNPAY
    updateVnpayOrderInfo(amount, orderId, projectTitle);
    
    // Tạo mã QR thật với thông tin giao dịch
    generateRealQRCode(amount, orderId, donorName, projectTitle);
    
    // Hiển thị trang VNPAY và khởi động timer
    document.getElementById('donationModal').style.display     = 'none';
    document.getElementById('simulatedVnpayPage').style.display = 'block';
    
    // Khởi động timer đếm ngược
    setTimeout(() => startVnpayTimer(), 100);
  });

  // 3. Bắt nút simulate success
  const successBtn = document.getElementById('simulateVnpaySuccess');
  if (!successBtn) {
    console.error('simulateVnpaySuccess button not found');
    return;
  }
  successBtn.addEventListener('click', () => {
    console.log('Simulate VNPAY clicked');
    const donorEmail = form.donorEmail.value;
    const amount     = form.donationAmount.value;
    const methodEls  = form.paymentMethod;
    const method     = methodEls.value;
    const orderId    = 'ORD' + Date.now();
    const projectRaw = document.getElementById('modalProjectTitle').textContent;
    console.log({ donorEmail, amount, method, projectRaw, orderId });

    // Build query string
    const qs = new URLSearchParams({
      region,
      project: encodeURIComponent(projectRaw),
      email: donorEmail,
      amount,
      method,
      orderId
    }).toString();

    // 4. Điều hướng trong iframe → dùng đường dẫn tuyệt đối
    // Giả sử thank-you.html được serve tại /html/thank-you.html
    const target = `/html/thank-you.html?${qs}`;
    console.log('Redirecting iframe to:', target);
    window.location.href = target;
  });

  // 5. Nút Đóng
  const closeBtn = document.getElementById('closeRegionDetailBtn');
  if (closeBtn) {
    closeBtn.addEventListener('click', () => {
      console.log('Close region detail');
      const collapseEl = window.parent.document.getElementById('regionDetail');
      window.parent.bootstrap.Collapse
        .getOrCreateInstance(collapseEl)
        .hide();
    });
  }
  
  // 6. Nút Hủy thanh toán VNPAY
  const cancelBtn = document.getElementById('vnpayCancelPayment');
  if (cancelBtn) {
    cancelBtn.addEventListener('click', () => {
      console.log('Hủy thanh toán VNPAY');
      
      // Dừng timer nếu đang chạy
      if (window.vnpayTimerInterval) {
        clearInterval(window.vnpayTimerInterval);
        window.vnpayTimerInterval = null;
      }
      
      // Ẩn trang VNPAY và hiển thị lại modal
      document.getElementById('simulatedVnpayPage').style.display = 'none';
      document.getElementById('donationModal').style.display = 'block';
      document.body.style.overflow = 'hidden';
    });
  }
});

 //Xử lý Nút đóng trong quy.html
    document.getElementById('closeRegionDetailBtn').addEventListener('click', function() {
      // Lấy collapse container trên parent page
      const collapseEl = window.parent.document.getElementById('regionDetail');
      // Dùng bootstrap.Collapse trong parent để ẩn
      const bsCollapse = window.parent.bootstrap.Collapse.getOrCreateInstance(collapseEl);
      bsCollapse.hide();
    });

  // Function để cập nhật thông tin đơn hàng VNPAY
  function updateVnpayOrderInfo(amount, orderId, projectTitle) {
    try {
      const fee = Math.round(amount * 0.011); // Phí 1.1%
      const totalAmount = parseInt(amount) + fee;
      
      // Cập nhật số tiền
      document.getElementById('vnpayOrderAmount').innerHTML = `${formatVnpayAmount(totalAmount)}<sup>VND</sup>`;
      document.getElementById('vnpayBaseAmount').innerHTML = `${formatVnpayAmount(amount)}<sup>VND</sup>`;
      document.getElementById('vnpayFee').innerHTML = `${formatVnpayAmount(fee)}<sup>VND</sup>`;
      
      // Cập nhật mã đơn hàng
      document.getElementById('vnpayOrderId').textContent = orderId;
      
      console.log('Đã cập nhật thông tin đơn hàng VNPAY:', { amount, fee, totalAmount, orderId });
    } catch (error) {
      console.error('Lỗi khi cập nhật thông tin VNPAY:', error);
    }
  }
  
  // Function để format số tiền VNPAY
  function formatVnpayAmount(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount);
  }
  
  // Function để tạo mã QR thật cho giao dịch
  function generateRealQRCode(amount, orderId, donorName, projectTitle) {
    try {
      // ===== CẤU HÌNH NGÂN HÀNG - THAY ĐỔI THÔNG TIN THẬT TẠI ĐÂY =====
      const bankId = '970436'; // Mã ngân hàng Vietcombank (970436), BIDV (970418), VCB (970436)...
      const accountNumber = '1234567890'; // ⚠️ THAY ĐỔI BẰNG SỐ TÀI KHOẢN THẬT
      const accountName = 'QUY VI CONG DONG KHOE MANH'; // ⚠️ THAY ĐỔI BẰNG TÊN TÀI KHOẢN THẬT
      const template = 'compact2'; // Kiểu template: compact, compact2, qr_only
      // =============================================================
      
      // Nội dung QR Code theo chuẩn VietQR
      
      // Tạo nội dung thanh toán
      const paymentContent = `${orderId} ${projectTitle.substring(0, 30)}`;
      
      // URL VietQR API để tạo mã QR thật
      const vietQRUrl = `https://img.vietqr.io/image/${bankId}-${accountNumber}-${template}.png?amount=${amount}&addInfo=${encodeURIComponent(paymentContent)}&accountName=${encodeURIComponent(accountName)}`;
      
      // Cập nhật mã QR
      const qrImage = document.getElementById('vnpayQrImage');
      if (qrImage) {
        qrImage.src = vietQRUrl;
        qrImage.alt = `QR Code thanh toán ${formatVnpayAmount(amount)} VNĐ - ${orderId}`;
        console.log('Đã tạo mã QR thật:', vietQRUrl);
      }
      
      // Backup: Sử dụng QR Server API nếu VietQR không hoạt động
      qrImage.onerror = function() {
        const backupQRContent = `VNPAY:${orderId}:${amount}:${donorName}:${projectTitle}`;
        const backupQRUrl = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(backupQRContent)}&bgcolor=FFFFFF&color=000000&margin=10`;
        this.src = backupQRUrl;
        this.onerror = null; // Tránh loop vô hạn
        console.log('Sử dụng QR backup:', backupQRUrl);
      };
      
    } catch (error) {
      console.error('Lỗi khi tạo mã QR:', error);
      
      // Fallback: Tạo QR đơn giản với thông tin cơ bản
      const fallbackContent = `Amount: ${amount} VND\nOrder: ${orderId}\nProject: ${projectTitle}`;
      const fallbackQRUrl = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(fallbackContent)}`;
      
      const qrImage = document.getElementById('vnpayQrImage');
      if (qrImage) {
        qrImage.src = fallbackQRUrl;
      }
    }
  }
  
  // Function để khởi tạo countdown timer
  function startVnpayTimer() {
    let minutes = 14;
    let seconds = 59;
    
    const timerInterval = setInterval(() => {
      document.getElementById('vnpayTimerMinutes').textContent = minutes.toString().padStart(2, '0');
      document.getElementById('vnpayTimerSeconds').textContent = seconds.toString().padStart(2, '0');
      
      if (seconds === 0) {
        if (minutes === 0) {
          clearInterval(timerInterval);
          alert('Giao dịch đã hết hạn!');
          document.getElementById('simulatedVnpayPage').style.display = 'none';
          return;
        }
        minutes--;
        seconds = 59;
      } else {
        seconds--;
      }
    }, 1000);
    
    // Lưu interval để có thể clear khi cần
    window.vnpayTimerInterval = timerInterval;
  }
  
  // Thêm timer vào form submit handler đã có sẵn
  // (timer sẽ được gọi trong form submit handler ở trên)
</script>
</body>
</html>