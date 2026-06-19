// JavaScript for Prostitution Modal
document.addEventListener('DOMContentLoaded', function () {
    // Kiểm tra xem main.js đã xử lý modal này chưa
    const mainJsHandled = typeof window.prostitutionModalInitialized !== 'undefined' && window.prostitutionModalInitialized;

    // Nếu main.js đã xử lý, không thực hiện các bước khởi tạo nữa
    if (mainJsHandled) {
        console.log('Prostitution modal already initialized in main.js');
        return;
    }

    // Đánh dấu là đã khởi tạo
    window.prostitutionModalInitialized = true;

    // Khởi tạo drawer nếu chưa tồn tại
    const drawerElements = window.prostitutionDrawer ? window.prostitutionDrawer.init() : null;

    // Kiểm tra nếu không tìm thấy drawer
    if (!drawerElements || !drawerElements.modal) {
        console.error('Prostitution drawer not found in the document');
        return;
    }

    const prostitutionModal = drawerElements.modal;
    const prostitutionOverlay = drawerElements.overlay;
    const prostitutionDetailDialog = drawerElements.detailDialog;

    // Lấy tất cả các phần tử cần thiết
    const prostitutionModalClose = document.querySelector('.prostitution-modal-close');
    const detailClose = document.querySelector('.detail-close');
    const detailBackBtn = document.querySelector('.prostitution-detail-back-btn');
    const openButtons = document.querySelectorAll('.open-prostitution-info');
    const sectionTabs = document.querySelectorAll('.section-tab');

    // Cập nhật đối tượng sections với các phần mới
    let sections = {
        prevention: document.querySelector('.prevention-section'),
        support: document.querySelector('.support-section'),
        education: document.querySelector('.education-section'),
        forms: document.querySelector('.forms-section'),
        effects: document.querySelector('.effects-section'),
        legal: document.querySelector('.legal-section')
    };

    // Function để cập nhật sections từ global nếu cần
    function updateSections() {
        if (window.sections) {
            sections = window.sections;
        } else {
            // Fallback: tìm kiếm lại các elements
            sections = {
                prevention: document.querySelector('.prevention-section'),
                support: document.querySelector('.support-section'),
                education: document.querySelector('.education-section'),
                forms: document.querySelector('.forms-section'),
                effects: document.querySelector('.effects-section'),
                legal: document.querySelector('.legal-section')
            };
        }
    }

    // Mở drawer khi click vào các nút "Mại dâm"
    openButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            // Mở drawer
            openDrawer();

            // Chuyển đến section được chỉ định (nếu có)
            const section = this.getAttribute('data-section');
            if (section && sections[section]) {
                changeSection(section);
            }
        });
    });

    // Đóng drawer khi click vào nút đóng
    if (prostitutionModalClose) {
        prostitutionModalClose.addEventListener('click', closeDrawer);
    }

    // Đóng drawer chi tiết khi click vào nút đóng
    if (detailClose) {
        detailClose.addEventListener('click', closeDetailDrawer);
    }

    // Quay lại drawer chính khi click vào nút quay lại
    if (detailBackBtn) {
        detailBackBtn.addEventListener('click', closeDetailDrawer);
    }

    // Đóng drawer khi click vào overlay
    if (prostitutionOverlay) {
        prostitutionOverlay.addEventListener('click', closeDrawer);
    }

    // Đóng drawer khi nhấn ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (prostitutionDetailDialog.classList.contains('active')) {
                closeDetailDrawer();
            } else if (prostitutionModal.classList.contains('active')) {
                closeDrawer();
            }
        }
    });

    // Chuyển đổi giữa các section khi click vào tabs
    document.querySelectorAll('.section-tab').forEach(tab => {
        tab.addEventListener('click', function () {
            const section = this.getAttribute('data-section');
            changeSection(section);
        });
    });

    // Hàm mở drawer
    function openDrawer() {
        document.body.style.overflow = 'hidden'; // Ngăn scroll trang
        prostitutionModal.classList.add('active');
        prostitutionOverlay.classList.add('active');

        // Force style để đảm bảo drawer xuất hiện từ bên phải
        prostitutionModal.style.position = 'fixed';
        prostitutionModal.style.top = '0';
        prostitutionModal.style.right = '0';
        prostitutionModal.style.left = 'auto';
        prostitutionModal.style.width = '50%';
        prostitutionModal.style.minWidth = '420px';
        prostitutionModal.style.maxWidth = '90vw';
        prostitutionModal.style.height = '100vh';
        prostitutionModal.style.zIndex = '10000';

        // Hiển thị tất cả sections và render nội dung
        renderAllSections();

        // Thêm hiệu ứng đặc biệt khi mở drawer
        addSpecialEffects();

        // Render các phần nội dung mới đã được thực hiện trong renderAllSections()
    }

    // Hàm đóng drawer
    function closeDrawer() {
        document.body.style.overflow = ''; // Khôi phục scroll trang
        prostitutionModal.classList.remove('active');
        prostitutionOverlay.classList.remove('active');

        // Đóng drawer chi tiết nếu đang mở
        if (prostitutionDetailDialog.classList.contains('active')) {
            closeDetailDrawer();
        }
    }

    // Hàm mở drawer chi tiết
    function openDetailDrawer(title, content) {
        // Cập nhật tiêu đề và nội dung
        const detailTitle = prostitutionDetailDialog.querySelector('.detail-title');
        const detailContent = prostitutionDetailDialog.querySelector('.detail-content');

        if (detailTitle) detailTitle.innerHTML = title;
        if (detailContent) detailContent.innerHTML = content;

        // Hiển thị drawer chi tiết
        prostitutionDetailDialog.classList.add('active');
    }

    // Hàm đóng drawer chi tiết
    function closeDetailDrawer() {
        prostitutionDetailDialog.classList.remove('active');
    }

    // Hàm chuyển section - Tắt chức năng vì hiển thị tất cả sections
    function changeSection(sectionName) {
        // Không làm gì vì hiển thị tất cả sections cùng lúc
        console.log('changeSection called but disabled - showing all sections');
        return;
    }

    // Thêm hiệu ứng đặc biệt cho drawer
    function addSpecialEffects() {
        // Hiệu ứng trượt bảng so sánh hình ảnh
        setupImageComparison();

        // Thiết lập quiz
        setupQuiz();

        // Thiết lập sự kiện cho testimonial
        setupTestimonial();

        // Thiết lập các hiệu ứng mới
        setTimeout(() => setupFlipCards(), 100);
        setupEffectTabs();
        setupAccordion();
        setupStatisticCounters();
    }

    // Thiết lập chức năng trượt so sánh hình ảnh
    function setupImageComparison() {
        const comparisonContainers = document.querySelectorAll('.image-comparison');

        comparisonContainers.forEach(container => {
            const slider = container.querySelector('.comparison-slider');
            const beforeImage = container.querySelector('.before-image');
            const afterImage = container.querySelector('.after-image');

            if (!slider || !beforeImage || !afterImage) return;

            let isActive = false;

            // Xử lý sự kiện chuột
            slider.addEventListener('mousedown', function () {
                isActive = true;
            });

            window.addEventListener('mouseup', function () {
                isActive = false;
            });

            container.addEventListener('mousemove', function (e) {
                if (!isActive) return;

                const rect = container.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const percentage = (x / rect.width) * 100;

                // Giới hạn phạm vi 0-100%
                const limitedPercentage = Math.max(0, Math.min(100, percentage));

                // Cập nhật vị trí slider và clip-path
                slider.style.left = `${limitedPercentage}%`;
                afterImage.style.clipPath = `polygon(0 0, ${limitedPercentage}% 0, ${limitedPercentage}% 100%, 0 100%)`;
            });

            // Xử lý sự kiện cảm ứng cho thiết bị di động
            slider.addEventListener('touchstart', function () {
                isActive = true;
            });

            window.addEventListener('touchend', function () {
                isActive = false;
            });

            container.addEventListener('touchmove', function (e) {
                if (!isActive) return;

                const rect = container.getBoundingClientRect();
                const touch = e.touches[0];
                const x = touch.clientX - rect.left;
                const percentage = (x / rect.width) * 100;

                // Giới hạn phạm vi 0-100%
                const limitedPercentage = Math.max(0, Math.min(100, percentage));

                // Cập nhật vị trí slider và clip-path
                slider.style.left = `${limitedPercentage}%`;
                afterImage.style.clipPath = `polygon(0 0, ${limitedPercentage}% 0, ${limitedPercentage}% 100%, 0 100%)`;

                // Ngăn cuộn trang khi đang di chuyển slider
                e.preventDefault();
            });
        });
    }

    // Thiết lập chức năng quiz
    function setupQuiz() {
        const quizContainers = document.querySelectorAll('.quiz-container');

        quizContainers.forEach(quiz => {
            const options = quiz.querySelectorAll('.quiz-option');
            const feedback = quiz.querySelector('.quiz-feedback');
            const checkAnswerBtn = quiz.querySelector('.check-answer');
            const nextQuestionBtn = quiz.querySelector('.next-question');

            if (!options.length || !feedback || !checkAnswerBtn) return;

            // Sự kiện khi click vào option
            options.forEach(option => {
                option.addEventListener('click', function () {
                    // Bỏ chọn tất cả các options
                    options.forEach(opt => opt.classList.remove('selected'));

                    // Chọn option hiện tại
                    this.classList.add('selected');
                });
            });

            // Sự kiện khi click vào nút kiểm tra đáp án
            checkAnswerBtn.addEventListener('click', function () {
                const selectedOption = quiz.querySelector('.quiz-option.selected');

                if (!selectedOption) {
                    // Nếu chưa chọn đáp án
                    feedback.textContent = 'Vui lòng chọn một đáp án trước khi kiểm tra.';
                    feedback.style.display = 'block';
                    return;
                }

                // Xác định đáp án đúng/sai
                const isCorrect = selectedOption.getAttribute('data-correct') === 'true';

                // Hiển thị kết quả
                options.forEach(option => {
                    option.classList.remove('correct', 'incorrect');

                    if (option.getAttribute('data-correct') === 'true') {
                        option.classList.add('correct');
                    } else if (option === selectedOption && !isCorrect) {
                        option.classList.add('incorrect');
                    }
                });

                // Hiển thị phản hồi
                feedback.style.display = 'block';

                // Hiện nút câu hỏi tiếp theo (nếu có)
                if (nextQuestionBtn) {
                    nextQuestionBtn.style.display = 'block';
                }
            });

            // Sự kiện khi click vào nút câu hỏi tiếp theo
            if (nextQuestionBtn) {
                nextQuestionBtn.addEventListener('click', function () {
                    // Tạo câu hỏi mới (hoặc xử lý logic tuỳ ứng dụng)
                    // Ở đây chỉ reset quiz hiện tại để demo
                    options.forEach(option => {
                        option.classList.remove('selected', 'correct', 'incorrect');
                    });

                    feedback.style.display = 'none';
                    nextQuestionBtn.style.display = 'none';
                });
            }
        });
    }

    // Thiết lập chức năng testimonial
    function setupTestimonial() {
        const testimonialReadMoreButtons = document.querySelectorAll('.testimonial-read-more');
        const testimonialPopup = document.querySelector('.testimonial-popup');
        const testimonialClose = document.querySelector('.testimonial-close');

        if (!testimonialPopup || !testimonialClose) return;

        // Mở popup khi click vào nút "Đọc thêm"
        testimonialReadMoreButtons.forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                testimonialPopup.classList.add('active');
            });
        });

        // Đóng popup khi click vào nút đóng
        testimonialClose.addEventListener('click', function () {
            testimonialPopup.classList.remove('active');
        });

        // Đóng popup khi click vào nền ngoài popup
        testimonialPopup.addEventListener('click', function (e) {
            if (e.target === this) {
                testimonialPopup.classList.remove('active');
            }
        });
    }

    // Hình ảnh cho các hình thức mại dâm
    const formImages = {
        "Mại dâm truyền thống": "https://img.freepik.com/free-vector/red-light-district-amsterdam-at-night_107791-11508.jpg",
        "Mại dâm online": "https://img.freepik.com/free-photo/dating-site-app-laptop-mobile-phone-3d-rendering_123827-22799.jpg",
        "Mại dâm trá hình": "https://img.freepik.com/free-photo/massage-room-spa-salon_1150-12316.jpg",
        "Buôn bán người": "https://img.freepik.com/free-photo/woman-hands-holding-chain-human-trafficking-concept_23-2148068936.jpg",
        "Du lịch tình dục": "https://img.freepik.com/free-photo/young-woman-with-suitcase-airport_1303-16456.jpg",
        "Mại dâm trẻ vị thành niên": "https://img.freepik.com/free-photo/silhouette-sad-lonely-boy_53876-31021.jpg"
    };

    // Render phần Các hình thức mại dâm
    function renderFormSection() {
        updateSections();
        if (!sections.forms) return;

        sections.forms.innerHTML = `
            <div class="info-block">
                <h4><i class="fas fa-th-list"></i> Các Hình Thức Mại Dâm</h4>
                <p class="info-text">Mại dâm tồn tại dưới nhiều hình thức khác nhau, mỗi hình thức đều có những rủi ro và hậu quả riêng:</p>
                
                <div class="form-cards">
                    ${prostitutionData.forms.map(form => `
                        <div class="form-card">
                            <div class="form-card-inner">
                                <div class="form-card-front">
                                    <div class="form-card-background" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border-radius: 12px; background: url('${formImages[form.title] || "https://via.placeholder.com/300"}') center/cover; opacity: 0.2; z-index: 0;"></div>
                                    <div class="form-card-icon">
                                        <i class="fas ${form.icon}"></i>
                                    </div>
                                    <h5>${form.title}</h5>
                                    <p class="form-stats">${form.statistics || ""}</p>
                                    <button class="flip-btn" type="button"><i class="fas fa-info-circle"></i> Xem chi tiết</button>
                                </div>
                                <div class="form-card-back">
                                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 40%; border-radius: 12px 12px 0 0; overflow: hidden;">
                                        <img src="${formImages[form.title] || "https://via.placeholder.com/300"}" style="width: 100%; height: 100%; object-fit: cover;" alt="${form.title}">
                                        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(46, 49, 65, 1))"></div>
                                    </div>
                                    <div style="margin-top: 40%; padding: 10px; overflow-y: auto; max-height: 220px;">
                                        <h5>${form.title}</h5>
                                        <p>${form.description}</p>
                                        
                                        ${form.examples ? `
                                        <div class="detail-section">
                                            <h6><i class="fas fa-list"></i> Ví dụ</h6>
                                            <p>${form.examples}</p>
                                        </div>` : ''}
                                        
                                        ${form.locations ? `
                                        <div class="detail-section">
                                            <h6><i class="fas fa-map-marker-alt"></i> Khu vực</h6>
                                            <p>${form.locations}</p>
                                        </div>` : ''}
                                        
                                        <div class="risk-box">
                                            <h6><i class="fas fa-exclamation-triangle"></i> Rủi ro</h6>
                                            <p>${form.risks}</p>
                                        </div>
                                        
                                        ${form.identifiers && form.identifiers.length > 0 ? `
                                        <div class="identifiers-section">
                                            <h6><i class="fas fa-search"></i> Dấu hiệu nhận biết</h6>
                                            <ul class="identifiers-list">
                                                ${form.identifiers.map(id => `<li>${id}</li>`).join('')}
                                            </ul>
                                        </div>` : ''}
                                        
                                        <button class="flip-btn" type="button"><i class="fas fa-arrow-left"></i> Quay lại</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
            
            <div class="info-block">
                <h4><i class="fas fa-chart-pie"></i> Thống Kê Về Mại Dâm</h4>
                <p class="info-text">Dữ liệu thống kê cho thấy những thực tế đáng báo động về mại dâm:</p>
                
                <div class="statistics-container">
                    ${prostitutionData.statistics.map(stat => `
                        <div class="statistic-item">
                            <div class="statistic-icon">
                                <i class="fas ${stat.icon}"></i>
                            </div>
                            <div class="statistic-value">${stat.value}</div>
                            <div class="statistic-label">${stat.label}</div>
                        </div>
                    `).join('')}
                </div>
            </div>
            
         
        `;

        // Gắn sự kiện ngay sau khi nội dung được render
        setTimeout(() => setupFlipCards(), 100);
    }

    // Render phần Tác hại
    function renderEffectsSection() {
        updateSections();
        if (!sections.effects) return;

        sections.effects.innerHTML = `
           
           
        `;
    }

    // Render phần Pháp luật
    function renderLegalSection() {
        updateSections();
        if (!sections.legal) return;

        sections.legal.innerHTML = `
          
            
            <div class="info-block">
                <h4><i class="fas fa-exclamation-triangle"></i> Hình Phạt Theo Quy Định</h4>
                <div class="penalties-container">
                    <div class="penalty-card">
                        <div class="penalty-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h5>Người Mua Dâm</h5>
                        <p>${prostitutionData.legalPerspective.penalties.buyers}</p>
                    </div>
                    
                    <div class="penalty-card">
                        <div class="penalty-icon">
                            <i class="fas fa-sitemap"></i>
                        </div>
                        <h5>Người Tổ Chức</h5>
                        <p>${prostitutionData.legalPerspective.penalties.organizers}</p>
                    </div>
                    
                    <div class="penalty-card">
                        <div class="penalty-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h5>Người Môi Giới</h5>
                        <p>${prostitutionData.legalPerspective.penalties.brokers}</p>
                    </div>
                    
                    <div class="penalty-card">
                        <div class="penalty-icon">
                            <i class="fas fa-fist-raised"></i>
                        </div>
                        <h5>Người Cưỡng Bức</h5>
                        <p>${prostitutionData.legalPerspective.penalties.coercers}</p>
                    </div>
                </div>
            </div>
            
            
        `;
    }

    // Thiết lập flip cards
    function setupFlipCards() {
        console.log('Setting up flip cards...');
        const flipButtons = document.querySelectorAll('.flip-btn');
        const formCards = document.querySelectorAll('.form-card');
        console.log(`Found ${flipButtons.length} flip buttons and ${formCards.length} form cards`);

        // Xóa event listeners cũ để tránh trùng lặp
        flipButtons.forEach(button => {
            button.removeEventListener('click', handleFlipButtonClick);
            button.addEventListener('click', handleFlipButtonClick);
        });

        // Thêm sự kiện click trực tiếp vào card để flip nhanh (bỏ hover)
        formCards.forEach(formCard => {
            // Xóa event listeners cũ 
            formCard.removeEventListener('mousemove', handleCardMouseMove);
            formCard.removeEventListener('mouseleave', handleCardMouseLeave);
            formCard.removeEventListener('click', handleCardClick);
            formCard.removeEventListener('wheel', handleCardWheelScroll);

            // Thêm click event để flip nhanh
            formCard.addEventListener('click', handleCardClick);

            // Thêm wheel event cho phép cuộn khi hover
            formCard.addEventListener('wheel', handleCardWheelScroll);

            // Đảm bảo card back có thể cuộn và tương tác
            const cardBack = formCard.querySelector('.form-card-back');
            if (cardBack) {
                cardBack.addEventListener('click', function (e) {
                    e.stopPropagation(); // Ngăn flip khi click vào nội dung
                });

                cardBack.addEventListener('wheel', function (e) {
                    e.stopPropagation(); // Ngăn flip khi cuộn
                });
            }
        });

        // Thêm style mới cho hiệu ứng lật thẻ bài nhanh
        addCardFlipStyles();
    }

    // Xử lý sự kiện click vào nút lật thẻ
    function handleFlipButtonClick(e) {
        e.preventDefault();
        e.stopPropagation();

        // Tìm thẻ cha là form-card-inner
        const card = this.closest('.form-card-inner');
        console.log(`Button clicked, card:`, card);

        if (card) {
            // Kiểm tra nếu card đang đóng thì mở, nếu đang mở thì đóng
            if (card.classList.contains('flipped')) {
                // Đóng card hiện tại
                card.classList.remove('flipped');
            } else {
                // Đóng tất cả cards khác trước khi mở card mới
                closeAllOtherCards(card);

                // Mở card hiện tại
                card.classList.add('flipped');

                // Thêm hiệu ứng ánh sáng
                addGlowEffect(card);

                // Phát âm thanh (nếu có)
                playFlipSound();
            }

            console.log(`Card flipped, has class 'flipped': ${card.classList.contains('flipped')}`);
        } else {
            console.error('Card parent not found for button:', this);
        }
    }

    // Xử lý sự kiện click trực tiếp vào card
    function handleCardClick(e) {
        // Không ngăn chặn nếu click vào button hoặc vào phần nội dung có thể cuộn
        if (e.target.classList.contains('flip-btn') ||
            e.target.closest('.flip-btn') ||
            e.target.closest('.form-card-back')) {
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        // Tìm form-card-inner
        const card = this.querySelector('.form-card-inner') || this.closest('.form-card-inner');
        console.log(`Card clicked directly, card:`, card);

        if (card) {
            // Kiểm tra nếu card đang đóng thì mở, nếu đang mở thì đóng
            if (card.classList.contains('flipped')) {
                // Đóng card hiện tại
                card.classList.remove('flipped');
            } else {
                // Đóng tất cả cards khác trước khi mở card mới
                closeAllOtherCards(card);

                // Mở card hiện tại
                card.classList.add('flipped');

                // Thêm hiệu ứng ánh sáng
                addGlowEffect(card);

                // Phát âm thanh (nếu có)
                playFlipSound();
            }
        }
    }

    // Function đóng tất cả cards khác
    function closeAllOtherCards(currentCard) {
        const allCards = document.querySelectorAll('.form-card-inner');
        allCards.forEach(card => {
            if (card !== currentCard && card.classList.contains('flipped')) {
                card.classList.remove('flipped');
                console.log('Closed other card:', card);
            }
        });
    }

    // Xử lý sự kiện cuộn chuột trên card với throttling
    function handleCardWheelScroll(e) {
        const cardInner = this.querySelector('.form-card-inner');
        const cardBack = this.querySelector('.form-card-back');

        if (cardInner && cardBack) {
            // Nếu card chưa flip, tự động flip khi cuộn
            if (!cardInner.classList.contains('flipped')) {
                e.preventDefault();

                // Throttle để tránh flip liên tục
                if (this.flipCooldown) return;
                this.flipCooldown = true;
                setTimeout(() => this.flipCooldown = false, 300);

                // Đóng các cards khác
                closeAllOtherCards(cardInner);

                // Mở card này
                cardInner.classList.add('flipped');

                // Thêm hiệu ứng
                addGlowEffect(cardInner);
                playFlipSound();

                console.log('Card auto-flipped on scroll');
                return;
            }

            // Nếu card đã flip, cuộn nội dung
            if (cardInner.classList.contains('flipped')) {
                const delta = e.deltaY;
                const currentScrollTop = cardBack.scrollTop;
                const maxScroll = cardBack.scrollHeight - cardBack.clientHeight;

                // Ngăn cuộn trang nếu đang cuộn trong card
                if ((delta > 0 && currentScrollTop < maxScroll) ||
                    (delta < 0 && currentScrollTop > 0)) {
                    e.preventDefault();

                    // Cuộn trong card back mượt mà hơn
                    const scrollAmount = delta * 0.4;
                    cardBack.scrollTo({
                        top: cardBack.scrollTop + scrollAmount,
                        behavior: 'smooth'
                    });
                }
            }
        }
    }

    // Xử lý sự kiện di chuột qua thẻ
    function handleCardMouseMove(e) {
        const card = this.querySelector('.form-card-inner');
        if (card && !card.classList.contains('flipped')) {
            // Tính toán vị trí chuột tương đối so với thẻ
            const rect = this.getBoundingClientRect();
            const x = e.clientX - rect.left; // vị trí X của chuột trong thẻ
            const y = e.clientY - rect.top; // vị trí Y của chuột trong thẻ

            // Tính góc nghiêng dựa trên vị trí chuột
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const rotateY = ((x - centerX) / centerX) * 10; // tối đa 10 độ nghiêng
            const rotateX = ((centerY - y) / centerY) * 10; // tối đa 10 độ nghiêng

            // Áp dụng hiệu ứng 3D
            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.05)`;
        }
    }

    // Xử lý sự kiện di chuột ra ngoài thẻ
    function handleCardMouseLeave() {
        const card = this.querySelector('.form-card-inner');
        if (card && !card.classList.contains('flipped')) {
            // Đưa về trạng thái ban đầu khi di chuột ra ngoài
            card.style.transform = '';
            card.style.transition = 'transform 0.5s ease';

            // Xóa transition sau khi hoàn thành để không ảnh hưởng đến hiệu ứng lật
            setTimeout(() => {
                if (!card.classList.contains('flipped')) {
                    card.style.transition = '';
                }
            }, 500);
        }
    }

    // Thêm style cho hiệu ứng lật thẻ bài
    function addCardFlipStyles() {
        if (!document.querySelector('#card-flip-styles')) {
            const styleElement = document.createElement('style');
            styleElement.id = 'card-flip-styles';
            styleElement.textContent = `
                /* Hiệu ứng ánh sáng và animation */
                @keyframes glow-pulse {
                    0% { opacity: 0; box-shadow: 0 0 5px 0px rgba(155, 89, 182, 0.5); }
                    50% { opacity: 1; box-shadow: 0 0 20px 5px rgba(155, 89, 182, 0.7); }
                    100% { opacity: 0; box-shadow: 0 0 5px 0px rgba(155, 89, 182, 0.5); }
                }
                
                @keyframes card-shake {
                    0% { transform: translateX(0) rotateY(0); }
                    20% { transform: translateX(-5px) rotateY(-15deg); }
                    40% { transform: translateX(5px) rotateY(15deg); }
                    60% { transform: translateX(-3px) rotateY(-5deg); }
                    80% { transform: translateX(3px) rotateY(5deg); }
                    100% { transform: translateX(0) rotateY(0); }
                }
                
                @keyframes shine {
                    0% {
                        left: -100%;
                        opacity: 0;
                    }
                    20% {
                        opacity: 0.8;
                    }
                    100% {
                        left: 100%;
                        opacity: 0;
                    }
                }
                
                /* Các styles quan trọng cho hiệu ứng lật thẻ */
                .form-card {
                    perspective: 1500px !important;
                }
                
                .form-card-inner {
                    transform-style: preserve-3d !important;
                    transition: transform 0.3s ease !important;
                    position: relative;
                    width: 100%;
                    height: 100%;
                    cursor: pointer;
                }
                
                .form-card-front, .form-card-back {
                    position: absolute !important;
                    width: 100%;
                    height: 100%;
                    -webkit-backface-visibility: hidden !important;
                    backface-visibility: hidden !important;
                }
                
                .form-card-back {
                    transform: rotateY(180deg) !important;
                }
                
                .form-card-inner.flipped {
                    transform: rotateY(180deg) !important;
                }
                
                .card-shake {
                    animation: card-shake 0.4s ease;
                }
                
                /* Hiệu ứng ánh sáng khi lật */
                .form-card-inner::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 50%;
                    height: 100%;
                    background: linear-gradient(
                        to right,
                        rgba(255, 255, 255, 0) 0%,
                        rgba(255, 255, 255, 0.3) 50%,
                        rgba(255, 255, 255, 0) 100%
                    );
                    transform: skewX(-25deg);
                    z-index: 10;
                    opacity: 0;
                    transition: opacity 0.2s;
                    pointer-events: none;
                }
                
                .form-card-inner.card-shake::before {
                    animation: shine 0.7s;
                }
                
                /* Bỏ hover effects để flip nhanh hơn */
                .form-card-inner:hover {
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                    transform: translateY(-2px);
                    transition: all 0.2s ease;
                }
                
                /* Active state khi click */
                .form-card-inner:active {
                    transform: scale(0.98);
                    transition: transform 0.1s ease;
                }
                
                /* Đảm bảo các nút lật hoạt động tốt */
                .flip-btn {
                    cursor: pointer !important;
                    z-index: 10 !important;
                    position: relative !important;
                }
            `;
            document.head.appendChild(styleElement);
            console.log('Card flip styles added');
        }
    }

    // Phát âm thanh khi lật thẻ
    function playFlipSound() {
        try {
            // Tạo audio context (hoặc sử dụng context hiện có)
            if (!window.audioContext) {
                window.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }

            // Oscillator để phát âm thanh
            const oscillator = window.audioContext.createOscillator();
            const gainNode = window.audioContext.createGain();

            // Cấu hình âm thanh - giống tiếng lật bài lá
            oscillator.type = 'triangle';
            oscillator.frequency.setValueAtTime(400, window.audioContext.currentTime);
            oscillator.frequency.exponentialRampToValueAtTime(200, window.audioContext.currentTime + 0.15);
            gainNode.gain.setValueAtTime(0.15, window.audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, window.audioContext.currentTime + 0.2);

            // Kết nối và phát âm thanh
            oscillator.connect(gainNode);
            gainNode.connect(window.audioContext.destination);
            oscillator.start();
            oscillator.stop(window.audioContext.currentTime + 0.2);
        } catch (e) {
            console.log('Web Audio API không được hỗ trợ hoặc đã bị chặn');
        }
    }

    // Thêm hiệu ứng tỏa sáng cho thẻ đã lật
    function addGlowEffect(card) {
        // Tạo phần tử hiệu ứng
        const glowEffect = document.createElement('div');
        glowEffect.className = 'card-glow-effect';

        // Định vị trí hiệu ứng
        glowEffect.style.cssText = `
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 12px;
            box-shadow: 0 0 15px 5px rgba(155, 89, 182, 0.5);
            opacity: 0;
            pointer-events: none;
            z-index: 2;
            animation: glow-pulse 1s ease-in-out;
        `;

        // Thêm hiệu ứng vào thẻ
        card.appendChild(glowEffect);

        // Xóa hiệu ứng sau khi animation hoàn thành
        setTimeout(() => {
            if (glowEffect && glowEffect.parentNode) {
                glowEffect.parentNode.removeChild(glowEffect);
            }
        }, 1000);
    }

    // Thiết lập effects tabs
    function setupEffectTabs() {
        const tabButtons = document.querySelectorAll('.effects-tab-btn');

        tabButtons.forEach(button => {
            button.addEventListener('click', function () {
                // Bỏ active từ tất cả các buttons
                tabButtons.forEach(btn => btn.classList.remove('active'));

                // Add active cho button hiện tại
                this.classList.add('active');

                // Bỏ active từ tất cả các tab panes
                document.querySelectorAll('.effects-tab-pane').forEach(pane => {
                    pane.classList.remove('active');
                });

                // Hiển thị tab pane tương ứng
                const tabId = this.getAttribute('data-tab') + '-tab';
                const tabPane = document.getElementById(tabId);
                if (tabPane) {
                    tabPane.classList.add('active');
                }
            });
        });
    }

    // Thiết lập accordion
    function setupAccordion() {
        const faqItems = document.querySelectorAll('.faq-question');

        faqItems.forEach(item => {
            item.addEventListener('click', function () {
                // Toggle active class cho item hiện tại
                this.classList.toggle('active');

                // Toggle icon plus/minus
                const icon = this.querySelector('.faq-icon');
                if (icon) {
                    if (this.classList.contains('active')) {
                        icon.classList.replace('fa-plus', 'fa-minus');
                    } else {
                        icon.classList.replace('fa-minus', 'fa-plus');
                    }
                }

                // Toggle hiển thị nội dung
                const answer = this.nextElementSibling;
                if (answer) {
                    if (this.classList.contains('active')) {
                        answer.style.maxHeight = answer.scrollHeight + 'px';
                    } else {
                        answer.style.maxHeight = '0';
                    }
                }
            });
        });
    }

    // Thiết lập statistic counters
    function setupStatisticCounters() {
        const counters = document.querySelectorAll('.statistic-value');

        counters.forEach(counter => {
            const value = counter.textContent;
            let startValue = 0;
            let endValue = parseInt(value);

            // Nếu giá trị là phần trăm
            if (value.includes('%')) {
                endValue = parseInt(value);
                counter.textContent = '0%';
            }

            const duration = 2000; // 2 seconds
            const frameRate = 50; // fps
            const totalFrames = duration / (1000 / frameRate);
            const increment = endValue / totalFrames;

            let currentFrame = 0;

            const animate = () => {
                currentFrame++;
                startValue += increment;

                if (currentFrame <= totalFrames) {
                    counter.textContent = value.includes('%') ?
                        Math.floor(startValue) + '%' :
                        Math.floor(startValue);
                    requestAnimationFrame(animate);
                } else {
                    counter.textContent = value;
                }
            };

            // Bắt đầu animation khi section hiển thị
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animate();
                        observer.unobserve(counter);
                    }
                });
            }, { threshold: 0.5 });

            observer.observe(counter);
        });
    }

    // Hàm render tất cả sections cùng lúc
    function renderAllSections() {
        console.log('🔄 renderAllSections called');
        // Cập nhật sections để đảm bảo có thể tìm thấy elements
        updateSections();
        console.log('📍 Updated sections:', sections);

        // Render prevention section (dữ liệu từ prostitution_data.js)
        renderPreventionSection();

        // Render support section (dữ liệu từ prostitution_data.js)
        renderSupportSection();

        // Render education section (dữ liệu từ prostitution_data.js)
        renderEducationSection();

        // Render forms section (dữ liệu từ prostitution_data.js)
        renderFormSection();

        // Render effects section (dữ liệu từ prostitution_data.js)
        renderEffectsSection();

        // Render legal section (dữ liệu từ prostitution_data.js)
        renderLegalSection();

        // Hiển thị tất cả sections
        Object.values(sections).forEach(section => {
            if (section) {
                section.classList.add('active');
                section.style.display = 'block'; // Force hiển thị
                console.log('✅ Section activated:', section.className);
            }
        });
    }

    // Render prevention section từ dữ liệu - Redesigned for better UX
    function renderPreventionSection() {
        updateSections();
        const section = sections.prevention;
        if (!section || !prostitutionData) return;

        const data = prostitutionData.prevention;
        section.innerHTML = `
            <h4 class="section-title"><i class="fas fa-exclamation-triangle"></i> Dấu Hiệu Cảnh Báo</h4>
            <div class="prevention-cards-container">
                <div class="prevention-card danger-card">
                    
                    <div class="warning-items">
                        ${data.warningSignsList.slice(0, 3).map(item => `
                            <div class="warning-item">
                                <i class="fas fa-chevron-right"></i>
                                <span>${item}</span>
                            </div>
                        `).join('')}
                        <div class="more-items">+${data.warningSignsList.length - 3} dấu hiệu khác</div>
                    </div>
                </div>

                <div class="prevention-actions">
                    <div class="action-card dont-card">
                        <div class="action-header">
                            <i class="fas fa-times-circle"></i>
                            <span>Không Nên</span>
                        </div>
                        <div class="action-items">
                            ${data.preventionDontList.slice(0, 2).map(item => `
                                <div class="action-item">• ${item}</div>
                            `).join('')}
                        </div>
                    </div>
                    
                    <div class="action-card do-card">
                        <div class="action-header">
                            <i class="fas fa-check-circle"></i>
                            <span>Nên Làm</span>
                        </div>
                        <div class="action-items">
                            ${data.preventionDoList.slice(0, 2).map(item => `
                                <div class="action-item">• ${item}</div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    // Render support section từ dữ liệu - Redesigned for better UX
    function renderSupportSection() {
        updateSections();
        const section = sections.support;
        console.log('renderSupportSection called - section:', section);
        console.log('prostitutionData:', prostitutionData);
        if (!section || !prostitutionData) {
            console.error('Missing section or data in renderSupportSection');
            return;
        }

        const data = prostitutionData.support;
        console.log('💡 Support data:', data);
        section.innerHTML = `
            <h4 class="section-title"><i class="fas fa-hands-helping"></i> Hỗ Trợ Nạn Nhân</h4>
            <div class="support-hero">
               
            </div>
            
            <div class="support-steps-grid">
                ${data.emergencySteps.map((step, index) => `
                    <div class="support-step-card">
                        <div class="step-number">${index + 1}</div>
                        <div class="step-content">
                            <h5>${step.title}</h5>
                            <p>${step.description.substring(0, 80)}...</p>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    // Render education section từ dữ liệu - Redesigned for better UX
    function renderEducationSection() {
        console.log('📚 renderEducationSection called');
        updateSections();
        const section = sections.education;
        if (!section || !prostitutionData) return;

        const data = prostitutionData.education;
        section.innerHTML = `
            <h4 class="section-title"><i class="fas fa-lightbulb"></i> Hiểu Đúng Về Mại Dâm</h4>
       
            <div class="myth-fact-cards">
                ${data.mythsFacts.map((item, index) => `
                    <div class="comparison-card">
                        <div class="myth-side">
                            <div class="side-header myth-header">
                                <i class="fas fa-times"></i>
                                <span>Quan Niệm Sai</span>
                            </div>
                            <p>${item.myth.substring(0, 100)}...</p>
                        </div>
                        <div class="vs-divider">VS</div>
                        <div class="fact-side">
                            <div class="side-header fact-header">
                                <i class="fas fa-check"></i>
                                <span>Sự Thật</span>
                            </div>
                            <p>${item.fact.substring(0, 100)}...</p>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    // Export các function cần thiết để có thể gọi từ bên ngoài
    window.renderAllSections = renderAllSections;
    window.renderPreventionSection = renderPreventionSection;
    window.renderSupportSection = renderSupportSection;
    window.renderEducationSection = renderEducationSection;
    window.renderFormSection = renderFormSection;
    window.renderEffectsSection = renderEffectsSection;
    window.renderLegalSection = renderLegalSection;
    window.setupFlipCards = setupFlipCards;
    window.setupEffectTabs = setupEffectTabs;
    window.setupAccordion = setupAccordion;
    window.setupStatisticCounters = setupStatisticCounters;

    // Debug log để xác nhận các function đã được export
    console.log('✅ All prostitution render functions exported globally');
}); 