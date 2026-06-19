<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Dự Án - WellNet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }
        .project-card {
            transition: all 0.3s ease;
        }
        .project-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .progress {
            height: 8px;
            border-radius: 10px;
        }
        .badge {
            font-size: 0.8rem;
            padding: 8px 12px;
            border-radius: 20px;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .modal-content {
            border-radius: 20px;
            border: none;
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px 20px 0 0;
        }
        .btn-close {
            filter: brightness(0) invert(1);
        }
        .form-floating label {
            color: #6c757d;
        }
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../index.html">
                <i class="fas fa-heart me-2"></i>WellNet
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.html">Trang Chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="support.php">Hỗ Trợ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage-projects.php">Quản Lý Dự Án</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-3">
                <i class="fas fa-project-diagram me-3"></i>Quản Lý Dự Án
            </h1>
            <p class="lead">Tạo và quản lý các dự án gây quỹ cho cộng đồng</p>
        </div>
    </div>

    <div class="container mb-5">
        <!-- Alert for messages -->
        <div id="alertContainer"></div>

        <!-- Action buttons -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2 class="mb-0">Danh Sách Dự Án</h2>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                    <i class="fas fa-plus me-2"></i>Thêm Dự Án Mới
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <select class="form-select" id="categoryFilter">
                            <option value="">Tất cả danh mục</option>
                            <option value="TreEm">Trẻ em</option>
                            <option value="YTe">Y tế</option>
                            <option value="KhanCap">Khẩn cấp</option>
                            <option value="GiaoDuc">Giáo dục</option>
                            <option value="MoiTruong">Môi trường</option>
                            <option value="CongDong">Cộng đồng</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="statusFilter">
                            <option value="">Tất cả trạng thái</option>
                            <option value="ongoing">Đang diễn ra</option>
                            <option value="completed">Hoàn thành</option>
                            <option value="paused">Tạm dừng</option>
                            <option value="cancelled">Đã hủy</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchInput" placeholder="Tìm kiếm dự án...">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-primary w-100" onclick="loadProjects()">
                            <i class="fas fa-search"></i> Lọc
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Projects List -->
        <div id="projectsList" class="row">
            <div class="col-12 text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Đang tải...</span>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center" id="pagination"></ul>
        </nav>
    </div>

    <!-- Add Project Modal -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>Thêm Dự Án Mới
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addProjectForm">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="projectTitle" name="title" required>
                                    <label for="projectTitle">Tên dự án *</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select class="form-select" id="projectCategory" name="category" required>
                                        <option value="">Chọn danh mục</option>
                                        <option value="TreEm">Trẻ em</option>
                                        <option value="YTe">Y tế</option>
                                        <option value="KhanCap">Khẩn cấp</option>
                                        <option value="GiaoDuc">Giáo dục</option>
                                        <option value="MoiTruong">Môi trường</option>
                                        <option value="CongDong">Cộng đồng</option>
                                    </select>
                                    <label for="projectCategory">Danh mục *</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea class="form-control" id="projectShortDesc" name="short_description" style="height: 80px"></textarea>
                                    <label for="projectShortDesc">Mô tả ngắn</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea class="form-control" id="projectDescription" name="description" style="height: 120px" required></textarea>
                                    <label for="projectDescription">Mô tả chi tiết *</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="projectGoal" name="goal_amount" min="10000" step="10000" required>
                                    <label for="projectGoal">Số tiền mục tiêu (VNĐ) *</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="projectOrganization" name="organization">
                                    <label for="projectOrganization">Tổ chức thực hiện</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="date" class="form-control" id="projectStartDate" name="start_date">
                                    <label for="projectStartDate">Ngày bắt đầu</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="date" class="form-control" id="projectEndDate" name="end_date">
                                    <label for="projectEndDate">Ngày kết thúc</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="url" class="form-control" id="projectImage" name="image_url">
                                    <label for="projectImage">URL hình ảnh</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="projectLocation" name="location">
                                    <label for="projectLocation">Địa điểm chi tiết</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <select class="form-select" id="projectProvince" name="province_code">
                                        <option value="">Chọn tỉnh thành</option>
                                    </select>
                                    <label for="projectProvince">Tỉnh thành thực hiện</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch p-3">
                                    <input class="form-check-input" type="checkbox" id="projectUrgent" name="is_urgent">
                                    <label class="form-check-label" for="projectUrgent">
                                        Dự án khẩn cấp
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch p-3">
                                    <input class="form-check-input" type="checkbox" id="projectFeatured" name="is_featured">
                                    <label class="form-check-label" for="projectFeatured">
                                        Dự án nổi bật
                                    </label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-primary" onclick="createProject()">
                        <i class="fas fa-save me-2"></i>Tạo Dự Án
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let currentPage = 1;
        const itemsPerPage = 6;

        // Load projects when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadProjects();
            loadProvinces();
            
            // Set default dates
            const today = new Date().toISOString().split('T')[0];
            const nextYear = new Date();
            nextYear.setFullYear(nextYear.getFullYear() + 1);
            
            document.getElementById('projectStartDate').value = today;
            document.getElementById('projectEndDate').value = nextYear.toISOString().split('T')[0];
        });

        // Show alert message
        function showAlert(message, type = 'success') {
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            alertContainer.appendChild(alertDiv);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        // Load provinces from API
        async function loadProvinces() {
            try {
                const response = await fetch('api/provinces.php');
                const data = await response.json();
                
                if (data.success) {
                    const provinceSelect = document.getElementById('projectProvince');
                    provinceSelect.innerHTML = '<option value="">Chọn tỉnh thành</option>';
                    
                    // Group by region
                    const regions = {};
                    data.data.forEach(province => {
                        if (!regions[province.region]) {
                            regions[province.region] = [];
                        }
                        regions[province.region].push(province);
                    });
                    
                    // Add options grouped by region
                    Object.keys(regions).forEach(region => {
                        const optgroup = document.createElement('optgroup');
                        optgroup.label = region;
                        
                        regions[region].forEach(province => {
                            const option = document.createElement('option');
                            option.value = province.code;
                            option.textContent = `${province.name} (${province.total_projects} dự án)`;
                            optgroup.appendChild(option);
                        });
                        
                        provinceSelect.appendChild(optgroup);
                    });
                } else {
                    console.error('Error loading provinces:', data.error);
                }
            } catch (error) {
                console.error('Error loading provinces:', error);
            }
        }

        // Load projects from API
        async function loadProjects(page = 1) {
            try {
                const category = document.getElementById('categoryFilter').value;
                const status = document.getElementById('statusFilter').value;
                const search = document.getElementById('searchInput').value;
                
                const params = new URLSearchParams({
                    page: page,
                    limit: itemsPerPage
                });
                
                if (category) params.append('category', category);
                if (status) params.append('status', status);
                if (search) params.append('search', search);
                
                const response = await fetch(`api/projects.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    displayProjects(data.data);
                    displayPagination(data.pagination);
                    currentPage = page;
                } else {
                    showAlert('Lỗi tải dự án: ' + data.error, 'danger');
                }
            } catch (error) {
                console.error('Error loading projects:', error);
                showAlert('Lỗi kết nối khi tải dự án', 'danger');
            }
        }

        // Display projects
        function displayProjects(projects) {
            const container = document.getElementById('projectsList');
            
            if (projects.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">Không có dự án nào</h4>
                        <p class="text-muted">Hãy tạo dự án đầu tiên của bạn!</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = projects.map(project => `
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 project-card">
                        ${project.image_url ? `
                            <img src="${project.image_url}" class="card-img-top" style="height: 200px; object-fit: cover;" 
                                 onerror="this.src='https://via.placeholder.com/400x200?text=No+Image'">
                        ` : `
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="fas fa-image fa-3x text-muted"></i>
                            </div>
                        `}
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-${getCategoryColor(project.category)}">${getCategoryName(project.category)}</span>
                                <span class="badge bg-${getStatusColor(project.status)}">${getStatusName(project.status)}</span>
                            </div>
                            
                            <h5 class="card-title">${project.title}</h5>
                            <p class="card-text text-muted small flex-grow-1">
                                ${project.short_description || project.description.substring(0, 100) + '...'}
                            </p>
                            ${project.province_name ? `<p class="text-muted small"><i class="fas fa-map-marker-alt"></i> ${project.province_name}</p>` : ''}
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Tiến độ</small>
                                    <small class="text-muted">${project.completion_percentage}%</small>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: ${project.completion_percentage}%"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <small class="text-muted">${formatCurrency(project.current_amount)}</small>
                                    <small class="text-muted">${formatCurrency(project.goal_amount)}</small>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-primary btn-sm" onclick="editProject(${project.id})">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="deleteProject(${project.id}, '${project.title}')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Display pagination
        function displayPagination(pagination) {
            const container = document.getElementById('pagination');
            const totalPages = pagination.total_pages;
            const currentPage = pagination.page;
            
            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let paginationHTML = '';
            
            // Previous button
            paginationHTML += `
                <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="loadProjects(${currentPage - 1})">Trước</a>
                </li>
            `;
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                    paginationHTML += `
                        <li class="page-item ${i === currentPage ? 'active' : ''}">
                            <a class="page-link" href="#" onclick="loadProjects(${i})">${i}</a>
                        </li>
                    `;
                } else if (i === currentPage - 2 || i === currentPage + 2) {
                    paginationHTML += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }
            
            // Next button
            paginationHTML += `
                <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="loadProjects(${currentPage + 1})">Sau</a>
                </li>
            `;
            
            container.innerHTML = paginationHTML;
        }

        // Create project
        async function createProject() {
            const form = document.getElementById('addProjectForm');
            const formData = new FormData(form);
            
            const projectData = {
                title: formData.get('title'),
                description: formData.get('description'),
                short_description: formData.get('short_description'),
                category: formData.get('category'),
                goal_amount: parseFloat(formData.get('goal_amount')),
                organization: formData.get('organization'),
                start_date: formData.get('start_date'),
                end_date: formData.get('end_date'),
                image_url: formData.get('image_url'),
                location: formData.get('location'),
                province_code: formData.get('province_code'),
                is_urgent: formData.has('is_urgent'),
                is_featured: formData.has('is_featured')
            };
            
            try {
                const response = await fetch('api/projects.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(projectData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('Tạo dự án thành công!', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('addProjectModal')).hide();
                    form.reset();
                    loadProjects(1);
                } else {
                    showAlert('Lỗi tạo dự án: ' + (data.details ? data.details.join(', ') : data.error), 'danger');
                }
            } catch (error) {
                console.error('Error creating project:', error);
                showAlert('Lỗi kết nối khi tạo dự án', 'danger');
            }
        }

        // Delete project
        async function deleteProject(id, title) {
            if (!confirm(`Bạn có chắc muốn xóa dự án "${title}"?`)) return;
            
            try {
                const response = await fetch(`api/projects.php?id=${id}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('Xóa dự án thành công!', 'success');
                    loadProjects(currentPage);
                } else {
                    showAlert('Lỗi xóa dự án: ' + data.error, 'danger');
                }
            } catch (error) {
                console.error('Error deleting project:', error);
                showAlert('Lỗi kết nối khi xóa dự án', 'danger');
            }
        }

        // Helper functions
        function getCategoryName(category) {
            const names = {
                'TreEm': 'Trẻ em',
                'YTe': 'Y tế',
                'KhanCap': 'Khẩn cấp',
                'GiaoDuc': 'Giáo dục',
                'MoiTruong': 'Môi trường',
                'CongDong': 'Cộng đồng'
            };
            return names[category] || category;
        }

        function getCategoryColor(category) {
            const colors = {
                'TreEm': 'primary',
                'YTe': 'success',
                'KhanCap': 'danger',
                'GiaoDuc': 'info',
                'MoiTruong': 'warning',
                'CongDong': 'secondary'
            };
            return colors[category] || 'secondary';
        }

        function getStatusName(status) {
            const names = {
                'ongoing': 'Đang diễn ra',
                'completed': 'Hoàn thành',
                'paused': 'Tạm dừng',
                'cancelled': 'Đã hủy'
            };
            return names[status] || status;
        }

        function getStatusColor(status) {
            const colors = {
                'ongoing': 'success',
                'completed': 'primary',
                'paused': 'warning',
                'cancelled': 'danger'
            };
            return colors[status] || 'secondary';
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND'
            }).format(amount);
        }

        function editProject(id) {
            // TODO: Implement edit functionality
            showAlert('Chức năng chỉnh sửa đang phát triển', 'info');
        }
    </script>
</body>
</html>
