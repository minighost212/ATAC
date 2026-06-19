/**
 * Prostitution Drawer System
 * Hệ thống hiển thị thông tin mại dâm dưới dạng drawer
 */

// Hàm tạo HTML cho drawer mại dâm
function createProstitutionDrawer() {
    // Tạo container chính
    const drawerHTML = `
    <!-- Overlay cho Mại Dâm Drawer -->
    <div class="prostitution-overlay"></div>
    
    <!-- Mại Dâm Drawer -->
    <div class="prostitution-modal">
        <div class="prostitution-modal-content">
            <div class="prostitution-modal-header">
                <h3 class="prostitution-modal-title"><i class="fas fa-venus-mars"></i> Mại Dâm</h3>
                
                <button class="prostitution-modal-close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="prostitution-modal-body">
                <!-- Tabs -->
                <div class="section-tabs">
                    <div class="section-tab" data-section="prevention">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="section-tab" data-section="support">
                        <i class="fas fa-hands-helping"></i> Hỗ Trợ Nạn Nhân
                    </div>
                    <div class="section-tab" data-section="education">
                        <i class="fas fa-chalkboard-teacher"></i> Giáo Dục Cộng Đồng
                    </div>
                    <div class="section-tab" data-section="forms">
                        <i class="fas fa-th-list"></i> Các Hình Thức
                    </div>
                 
                </div>

                <!-- Prevention Section -->
                <div class="prevention-section">
                 
                    <div class="info-block">
                        <h4><i class="fas fa-shield-alt"></i> Biện Pháp Phòng Tránh</h4>
                        <p class="info-text">Bảo vệ bản thân và người thân khỏi mại dâm và buôn bán người thông qua các biện pháp phòng ngừa tích cực:</p>
                        
                        <div class="row mt-4">
                            <div class="col-6 col-md-12">
                                <div class="myth-fact">
                                    <div class="myth-header">
                                        <i class="fas fa-times-circle"></i> Không Nên
                                    </div>
                                    <div class="myth-content">
                                        <ul>
                                            <li>Chia sẻ thông tin cá nhân với người lạ trên mạng xã hội</li>
                                            <li>Chấp nhận lời mời làm việc từ những nguồn không rõ ràng</li>
                                            <li>Đi gặp người lạ một mình mà không thông báo cho ai</li>
                                            <li>Chuyển tiền hoặc giấy tờ cá nhân cho người không quen biết</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-12">
                                <div class="myth-fact">
                                    <div class="fact-header">
                                        <i class="fas fa-check-circle"></i> Nên Làm
                                    </div>
                                    <div class="fact-content">
                                        <ul>
                                            <li>Nghiên cứu kỹ về công việc và đơn vị tuyển dụng trước khi ứng tuyển</li>
                                            <li>Thông báo cho gia đình hoặc bạn bè khi đi gặp người lạ</li>
                                            <li>Đặt câu hỏi chi tiết khi có lời mời làm việc cao bất thường</li>
                                            <li>Hoài nghi với các cơ hội "quá tốt để là sự thật"</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <p class="info-text">Hãy luôn nhớ rằng, nếu một lời đề nghị nghe quá tốt để là sự thật, thì có thể nó không phải sự thật. Luôn cẩn trọng và bảo vệ bản thân là ưu tiên hàng đầu.</p>
                        </div>
                    </div>

                    <div class="info-block">
                        <h4><i class="fas fa-laptop"></i> An Toàn Trên Mạng</h4>
                        <p class="info-text">Mạng internet là nơi phổ biến nhất để tội phạm tìm kiếm nạn nhân tiềm năng. Bảo vệ bản thân khi online với các biện pháp sau:</p>
                        
                        <div class="image-comparison">
                            <img src="https://cdn.pixabay.com/photo/2017/07/31/11/46/laptop-2557586_1280.jpg" alt="Trò chuyện online không an toàn" class="before-image">
                            <img src="https://cdn.pixabay.com/photo/2018/03/22/10/55/training-course-3250007_1280.jpg" alt="Trò chuyện online an toàn" class="after-image">
                            <div class="comparison-slider"></div>
                        </div>
                        
                        <ul class="mt-3">
                            <li>Không chấp nhận kết bạn từ người lạ trên mạng xã hội</li>
                            <li>Thận trọng với những người tạo cảm giác thân thiết quá nhanh</li>
                            <li>Không chia sẻ thông tin cá nhân, hình ảnh riêng tư trên không gian mạng</li>
                            <li>Cài đặt quyền riêng tư cho các tài khoản mạng xã hội</li>
                            <li>Nói chuyện với cha mẹ hoặc người lớn đáng tin cậy về các mối quan hệ online</li>
                        </ul>
                    </div>

                    
                </div>

                <!-- Support Section -->
                <div class="support-section">
                    <div class="info-block">
                        <h4><i class="fas fa-heartbeat"></i> Hành Động Khi Bị Xâm Hại</h4>
                        <p class="info-text">Nếu bạn hoặc người thân đã trở thành nạn nhân của xâm hại tình dục hoặc cưỡng bức mại dâm, việc hành động nhanh chóng và đúng cách rất quan trọng:</p>
                        
                        <ul class="prostitution-support-steps">
                            <li class="prostitution-support-step">
                                <h5>Đảm Bảo An Toàn</h5>
                                <p>Rời khỏi tình huống nguy hiểm càng sớm càng tốt. Tìm đến nơi an toàn và liên hệ với người bạn tin tưởng.</p>
                            </li>
                            <li class="prostitution-support-step">
                                <h5>Báo Cáo Ngay</h5>
                                <p>Gọi đường dây nóng 111 hoặc đến đồn công an gần nhất để báo cáo sự việc. Không tắm rửa hoặc thay quần áo để bảo toàn bằng chứng.</p>
                            </li>
                            <li class="prostitution-support-step">
                                <h5>Tìm Kiếm Chăm Sóc Y Tế</h5>
                                <p>Đến cơ sở y tế để được kiểm tra sức khỏe, điều trị vết thương, phòng ngừa bệnh lây truyền và mang thai ngoài ý muốn.</p>
                            </li>
                            <li class="prostitution-support-step">
                                <h5>Nhận Hỗ Trợ Tâm Lý</h5>
                                <p>Liên hệ với các tổ chức hỗ trợ nạn nhân để được tư vấn tâm lý và hỗ trợ phục hồi. Đừng giữ mọi thứ trong lòng một mình.</p>
                            </li>
                        </ul>
                    </div>

                    <div class="info-block">
                        <h4><i class="fas fa-hands-helping"></i> Nguồn Lực Hỗ Trợ</h4>
                        <p class="info-text">Nhiều tổ chức và dịch vụ sẵn sàng hỗ trợ nạn nhân của mại dâm cưỡng bức và xâm hại tình dục:</p>
                        
                        <div class="prostitution-resource-cards">
                            <div class="prostitution-resource-card">
                                <div class="prostitution-resource-card-icon">
                                    <i class="fas fa-phone-alt"></i>
                                </div>
                                <h5>Tổng Đài Bảo Vệ Trẻ Em</h5>
                                <p>Tổng đài quốc gia hỗ trợ 24/7 cho nạn nhân bạo lực và xâm hại.</p>
                                <a href="tel:111">Gọi 111 <i class="fas fa-arrow-right"></i></a>
                            </div>
                            
                            <div class="prostitution-resource-card">
                                <div class="prostitution-resource-card-icon">
                                    <i class="fas fa-home"></i>
                                </div>
                                <h5>Nhà Tạm Lánh</h5>
                                <p>Nơi ở an toàn tạm thời cho nạn nhân của bạo lực và buôn người.</p>
                                <a href="#">Xem Danh Sách <i class="fas fa-arrow-right"></i></a>
                            </div>
                            
                            <div class="prostitution-resource-card">
                                <div class="prostitution-resource-card-icon">
                                    <i class="fas fa-user-md"></i>
                                </div>
                                <h5>Dịch Vụ Y Tế</h5>
                                <p>Kiểm tra sức khỏe, điều trị và hỗ trợ y tế cho nạn nhân.</p>
                                <a href="#">Tìm Trung Tâm Y Tế <i class="fas fa-arrow-right"></i></a>
                            </div>
                            
                            <div class="prostitution-resource-card">
                                <div class="prostitution-resource-card-icon">
                                    <i class="fas fa-balance-scale"></i>
                                </div>
                                <h5>Hỗ Trợ Pháp Lý</h5>
                                <p>Tư vấn pháp lý miễn phí và hỗ trợ thủ tục tố cáo.</p>
                                <a href="#">Tìm Hỗ Trợ <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>

                   
                </div>

                <!-- Education Section -->
                <div class="education-section">
                    <!-- Nội dung phần Giáo dục cộng đồng -->
                </div>

                <!-- Forms Section -->
                <div class="forms-section">
                    <!-- Nội dung phần Các hình thức sẽ được tạo động từ JavaScript -->
                </div>

                <!-- Effects Section -->
                <div class="effects-section">
                    <!-- Nội dung phần Tác hại sẽ được tạo động từ JavaScript -->
                </div>

                <!-- Legal Section -->
                <div class="legal-section">
                    <!-- Nội dung phần Pháp luật sẽ được tạo động từ JavaScript -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Drawer chi tiết -->
    <div class="prostitution-detail-dialog">
        <div class="prostitution-modal-header">
            <div class="prostitution-detail-back">
                <button class="prostitution-detail-back-btn">
                    <i class="fas fa-arrow-left"></i>
                </button>
            </div>
            <h3 class="prostitution-modal-title detail-title">Chi tiết</h3>
            <button class="prostitution-modal-close detail-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="prostitution-modal-body detail-content">
            <!-- Nội dung chi tiết sẽ được thêm vào đây -->
        </div>
    </div>
    `;

    // Thêm HTML vào body
    const drawerContainer = document.createElement('div');
    drawerContainer.innerHTML = drawerHTML;
    document.body.appendChild(drawerContainer);

    // Trả về tham chiếu đến modal
    return {
        modal: document.querySelector('.prostitution-modal'),
        overlay: document.querySelector('.prostitution-overlay'),
        detailDialog: document.querySelector('.prostitution-detail-dialog')
    };
}

// Hàm khởi tạo drawer
function initProstitutionDrawer() {
    // Kiểm tra xem drawer đã tồn tại chưa
    let prostitutionModal = document.querySelector('.prostitution-modal');
    let prostitutionOverlay = document.querySelector('.prostitution-overlay');
    let prostitutionDetailDialog = document.querySelector('.prostitution-detail-dialog');
    
    // Nếu chưa tồn tại, tạo mới
    if (!prostitutionModal) {
        const elements = createProstitutionDrawer();
        prostitutionModal = elements.modal;
        prostitutionOverlay = elements.overlay;
        prostitutionDetailDialog = elements.detailDialog;
    }

    return {
        modal: prostitutionModal,
        overlay: prostitutionOverlay,
        detailDialog: prostitutionDetailDialog
    };
}

// Export các hàm để sử dụng từ bên ngoài
window.prostitutionDrawer = {
    init: initProstitutionDrawer,
    create: createProstitutionDrawer
}; 