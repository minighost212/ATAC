<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Yêu Cầu Hỗ Trợ - Admin Panel</title>
       <link rel="icon" href="../images/logo.png" type="image/png">
    <link rel="shortcut icon" href="../images/logo.png" type="image/png">
    <link rel="apple-touch-icon" href="../images/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4a90e2;
            --primary-dark: #357abd;
            --primary-light: #6fa4e7;
            --secondary-color: #f8f9fa;
            --accent-color: #ff6b6b;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #3742fa;
            
            /* Light theme colors */
            --bg-light: #f8f9fa;
            --bg-lighter: #ffffff;
            --sidebar-bg: #ffffff;
            --sidebar-hover: #f8f9fa;
            --text-dark: #2c3e50;
            --text-muted: #6c757d;
            --border-light: #e9ecef;
            --card-light: #ffffff;
            
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.12);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
            --border-radius: 8px;
            --border-radius-lg: 12px;
        }

        /* Wizard Modal Styles */
        .wizard-modal {
            border: none;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
        }

        .wizard-close {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            z-index: 1000;
            background: rgba(255,255,255,0.9);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            font-size: 1.2rem;
            color: var(--text-dark);
            transition: all 0.3s ease;
        }

        .wizard-close:hover {
            background: white;
            transform: scale(1.1);
        }

        .wizard-container {
            display: flex;
            min-height: 600px;
            background: white;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .wizard-sidebar {
            width: 320px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .wizard-sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="wizardGrid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23wizardGrid)"/></svg>');
            opacity: 0.3;
        }

        .wizard-header {
            position: relative;
            z-index: 2;
            margin-bottom: 2rem;
        }

        .wizard-header h5 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .wizard-header p {
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .wizard-steps {
            position: relative;
            z-index: 2;
        }

        .wizard-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding: 1rem;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
            cursor: pointer;
            background: rgba(255,255,255,0.1);
        }

        .wizard-step.active {
            background: rgba(255,255,255,0.2);
            transform: translateX(10px);
        }

        .wizard-step.completed {
            background: rgba(255,255,255,0.15);
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 1rem;
            transition: all 0.3s ease;
        }

        .wizard-step.active .step-number {
            background: white;
            color: var(--primary-color);
            border-color: white;
        }

        .wizard-step.completed .step-number {
            background: var(--success-color);
            border-color: var(--success-color);
        }

        .wizard-step.completed .step-number::before {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }

        .step-content h6 {
            margin: 0 0 0.25rem 0;
            font-weight: 600;
            font-size: 1rem;
        }

        .step-content p {
            margin: 0;
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .wizard-progress {
            position: absolute;
            left: 2rem;
            top: 6rem;
            bottom: 2rem;
            width: 4px;
            background: rgba(255,255,255,0.2);
            border-radius: 2px;
            z-index: 1;
        }

        .wizard-progress .progress-bar {
            width: 100%;
            background: white;
            border-radius: 2px;
            transition: height 0.5s ease;
        }

        .wizard-content {
            flex: 1;
            padding: 3rem;
            display: flex;
            flex-direction: column;
        }

        .wizard-step-content {
            display: none;
            flex: 1;
        }

        .wizard-step-content.active {
            display: block;
        }

        .step-header {
            margin-bottom: 2rem;
        }

        .step-header h3 {
            color: var(--text-dark);
            font-weight: 700;
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
        }

        .step-header p {
            color: var(--text-muted);
            font-size: 1.1rem;
            margin: 0;
        }

        .form-section {
            flex: 1;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-hint {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        .funding-preview {
            background: var(--secondary-color);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            border: 1px solid rgba(74, 144, 226, 0.2);
        }

        .funding-preview h6 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .form-options {
            background: var(--bg-light);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            border: 1px solid var(--border-light);
        }

        .form-options h6 {
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .custom-checkbox {
            background: white;
            padding: 1rem;
            border-radius: var(--border-radius);
            border: 2px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .custom-checkbox:hover {
            border-color: var(--primary-color);
        }

        .custom-checkbox .form-check-input:checked ~ .form-check-label {
            color: var(--primary-color);
        }

        .custom-checkbox .form-check-label {
            display: flex;
            flex-direction: column;
            cursor: pointer;
            margin-left: 0.5rem;
        }

        .custom-checkbox .form-check-label i {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .custom-checkbox .form-check-label small {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        .wizard-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 2rem;
            border-top: 1px solid var(--border-light);
            margin-top: 2rem;
        }

        .wizard-navigation .btn {
            min-width: 140px;
        }

        @media (max-width: 992px) {
            .wizard-container {
                flex-direction: column;
                min-height: auto;
            }

            .wizard-sidebar {
                width: 100%;
                padding: 1.5rem;
            }

            .wizard-steps {
                display: flex;
                overflow-x: auto;
                gap: 1rem;
                padding-bottom: 1rem;
            }

            .wizard-step {
                min-width: 200px;
                margin-bottom: 0;
            }

            .wizard-progress {
                display: none;
            }

            .wizard-content {
                padding: 2rem 1.5rem;
            }

            .step-header h3 {
                font-size: 1.5rem;
            }
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--bg-light);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--text-dark);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar Navigation */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100vh;
            background: var(--sidebar-bg);
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar-logo {
            width: 40px;
            height: 40px;
            background: var(--primary-color);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .sidebar-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .sidebar-nav {
            padding: 1rem 0;
        }

        .nav-item {
            list-style: none;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.5rem;
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--text-dark);
            background: var(--sidebar-hover);
            border-left-color: var(--primary-color);
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        /* Top Header */
        .top-header {
            position: fixed;
            top: 0;
            left: 280px;
            right: 0;
            height: 70px;
            background: var(--card-light);
            border-bottom: 1px solid var(--border-light);
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .menu-toggle {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.2rem;
            cursor: pointer;
            display: none;
        }

        .search-box {
            position: relative;
        }

        .search-input {
            background: var(--bg-light);
            border: 1px solid var(--border-light);
            color: var(--text-dark);
            padding: 0.5rem 0.75rem 0.5rem 2.5rem;
            border-radius: var(--border-radius);
            width: 300px;
            font-size: 0.9rem;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
        }

        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .notification-badge {
            position: relative;
            color: var(--text-muted);
            font-size: 1.2rem;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .notification-badge:hover {
            color: var(--text-dark);
        }

        .home-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
            text-decoration: none;
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .home-btn:hover {
            color: var(--primary-color);
            background: var(--bg-light);
            border-color: var(--primary-color);
            text-decoration: none;
            transform: translateY(-1px);
        }

        .home-btn i {
            font-size: 1.1rem;
        }

        .home-btn span {
            font-weight: 500;
        }

        .badge-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            transition: background-color 0.3s ease;
        }

        .user-profile:hover {
            background: var(--bg-light);
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-info h6 {
            margin: 0;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .user-info small {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 2rem;
            min-height: calc(100vh - 70px);
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .breadcrumb {
            background: none;
            padding: 0;
            margin: 0.5rem 0 0 0;
        }

        .breadcrumb-item {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .breadcrumb-item.active {
            color: var(--primary-color);
        }

        .breadcrumb-item + .breadcrumb-item::before {
            content: '>';
            color: var(--text-muted);
        }

        /* Dashboard Stats */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--card-light);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-card.total .stat-card-icon {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
        }

        .stat-card.pending .stat-card-icon {
            background: linear-gradient(135deg, var(--warning-color), #ffb74d);
        }

        .stat-card.urgent .stat-card-icon {
            background: linear-gradient(135deg, var(--danger-color), #ff6659);
        }

        .stat-card.high .stat-card-icon {
            background: linear-gradient(135deg, #ff9800, #ffb74d);
        }

        .stat-card.resolved .stat-card-icon {
            background: linear-gradient(135deg, var(--success-color), #4caf50);
        }

        .stat-trend {
            font-size: 0.8rem;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-weight: 600;
        }

        .stat-trend.up {
            background: rgba(81, 216, 138, 0.2);
            color: var(--success-color);
        }

        .stat-trend.down {
            background: rgba(255, 71, 87, 0.2);
            color: var(--danger-color);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-progress {
            height: 4px;
            background: var(--bg-light);
            border-radius: 2px;
            overflow: hidden;
            margin-top: 1rem;
        }

        .stat-progress-bar {
            height: 100%;
            border-radius: 2px;
            transition: width 0.6s ease;
        }

        .stat-card.total .stat-progress-bar {
            background: var(--primary-color);
        }

        .stat-card.pending .stat-progress-bar {
            background: var(--warning-color);
        }

        .stat-card.urgent .stat-progress-bar {
            background: var(--danger-color);
        }

        .stat-card.high .stat-progress-bar {
            background: #ff9800;
        }

        .stat-card.resolved .stat-progress-bar {
            background: var(--success-color);
        }

        /* Content Cards */
        .content-card {
            background: var(--card-light);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            align-items: center;
            justify-content: between;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Form Controls */
        .form-select, .form-control {
            background: white;
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius);
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
            color: var(--text-dark);
            transition: all 0.3s ease;
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(74, 144, 226, 0.2);
            outline: none;
            background: white;
        }

        .form-select option {
            background: white;
            color: var(--text-dark);
        }

        .form-label {
            color: var(--text-dark);
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        /* Buttons */
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background: var(--text-muted);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 500;
        }

        .btn-secondary:hover {
            background: var(--text-light);
            color: var(--bg-dark);
        }

        .support-card {
            background: var(--card-light);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 1.5rem;
            position: relative;
        }

        .project-image {
            width: 120px;
            height: 90px;
            object-fit: cover;
            border-radius: var(--border-radius);
            border: 2px solid var(--border-light);
            transition: all 0.3s ease;
            margin: 0.75rem 0;
        }

        .project-image:hover {
            transform: scale(1.05);
            border-color: var(--primary-color);
        }

        .project-card-content {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            padding: 1rem;
        }

        .project-image-container {
            flex-shrink: 0;
            display: flex;
            align-items: center;
        }

        .project-info {
            flex: 1;
        }

        @media (max-width: 768px) {
            .project-card-content {
                flex-direction: column;
                padding: 1rem;
            }
            
            .project-image-container {
                align-self: center;
                margin-bottom: 1rem;
            }
            
            .project-image {
                width: 100%;
                height: 200px;
                margin: 0;
            }
        }

        /* Image Upload Styles */
        .image-upload-container {
            margin: 1rem 0;
        }

        .image-upload-area {
            position: relative;
            border: 2px dashed #d1d5db;
            border-radius: var(--border-radius);
            background: #f9fafb;
            transition: all 0.3s ease;
            overflow: hidden;
            min-height: 200px;
        }

        .image-upload-area:hover {
            border-color: var(--primary-color);
            background: var(--secondary-color);
        }

        .image-upload-area.dragover {
            border-color: var(--primary-color);
            background: var(--secondary-color);
            transform: scale(1.02);
        }

        .upload-content {
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
        }

        .upload-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
            display: block;
        }

        .upload-content h6 {
            color: var(--text-dark);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .upload-content p {
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .upload-link {
            color: var(--primary-color);
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
        }

        .upload-link:hover {
            color: var(--primary-dark);
        }

        .upload-content small {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        .image-preview {
            position: relative;
            width: 100%;
            height: 250px;
            display: none;
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: var(--border-radius);
        }

        .image-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            gap: 0.5rem;
        }

        .btn-change-image,
        .btn-remove-image {
            background: rgba(0, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-change-image:hover {
            background: var(--primary-color);
            transform: scale(1.1);
        }

        .btn-remove-image:hover {
            background: var(--danger-color);
            transform: scale(1.1);
        }

        .upload-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(255, 255, 255, 0.3);
            overflow: hidden;
        }

        .upload-progress-bar {
            height: 100%;
            background: var(--primary-color);
            width: 0%;
            transition: width 0.3s ease;
        }

        .upload-error {
            border-color: var(--danger-color) !important;
            background: #fef2f2 !important;
        }

        .upload-success {
            border-color: var(--success-color) !important;
            background: #f0fdf4 !important;
        }

        .support-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--primary-light) 100%);
        }

        .support-card.urgent::before {
            background: linear-gradient(90deg, var(--danger-color) 0%, #ff6659 100%);
            animation: urgentPulse 2s infinite;
        }

        .support-card.high::before {
            background: linear-gradient(90deg, var(--warning-color) 0%, #ffb74d 100%);
        }

        @keyframes urgentPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .support-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .support-header {
            padding: 1.5rem 1.5rem 0 1.5rem;
        }

        .support-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .support-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .badge-priority {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .priority-urgent { 
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); 
            color: #c62828; 
            border: 1px solid #ef9a9a;
            animation: urgentBadge 2s infinite;
        }

        .priority-high { 
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%); 
            color: #ef6c00; 
            border: 1px solid #ffcc02;
        }

        .priority-medium { 
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); 
            color: #1565c0; 
            border: 1px solid #90caf9;
        }

        .priority-low { 
            background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%); 
            color: #2e7d32; 
            border: 1px solid #a5d6a7;
        }

        @keyframes urgentBadge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { 
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%); 
            color: #ef6c00; 
            border: 1px solid #ffcc02;
        }

        .status-in-progress { 
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); 
            color: #1565c0; 
            border: 1px solid #90caf9;
        }

        .status-resolved { 
            background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%); 
            color: #2e7d32; 
            border: 1px solid #a5d6a7;
        }

        .status-cancelled { 
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); 
            color: #c62828; 
            border: 1px solid #ef9a9a;
        }

        .support-type {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #f3f9ff 100%);
            color: var(--primary-color);
            border: 1px solid rgba(30, 136, 229, 0.2);
        }

        .support-content {
            padding: 0 1.5rem 1.5rem 1.5rem;
        }

        .support-description {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .support-description.expanded {
            display: block;
            -webkit-line-clamp: unset;
        }

        .support-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .support-time {
            color: var(--text-secondary);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            border: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-view {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
        }

        .btn-view:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-color) 100%);
            transform: translateY(-1px);
        }

        .btn-edit {
            background: linear-gradient(135deg, var(--warning-color) 0%, #ffb74d 100%);
            color: white;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #f57c00 0%, var(--warning-color) 100%);
            transform: translateY(-1px);
        }

        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color) 0%, #ff6659 100%);
            color: white;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #d32f2f 0%, var(--danger-color) 100%);
            transform: translateY(-1px);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-content {
            text-align: center;
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(30, 136, 229, 0.2);
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
            border-width: 0.3rem;
            border-color: var(--primary-color);
            border-right-color: transparent;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }

        .pagination .page-link {
            border: none;
            padding: 0.75rem 1rem;
            margin: 0 0.2rem;
            border-radius: var(--border-radius);
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .pagination .page-link:hover {
            background: var(--secondary-color);
            color: var(--primary-color);
            transform: translateY(-1px);
        }

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
            padding: 1.5rem;
        }

        .modal-title {
            font-weight: 700;
            font-size: 1.3rem;
        }

        .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        .btn-close:hover {
            opacity: 1;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-color) 100%);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-content {
            text-align: center;
            background: var(--card-light);
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            border: 1px solid var(--border-light);
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
            border-width: 0.3rem;
            border-color: var(--primary-color);
            border-right-color: transparent;
        }

        /* Support Cards */
        .support-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--primary-light) 100%);
        }

        .support-card.urgent::before {
            background: linear-gradient(90deg, var(--danger-color) 0%, #ff6659 100%);
            animation: urgentPulse 2s infinite;
        }

        .support-card.high::before {
            background: linear-gradient(90deg, var(--warning-color) 0%, #ffb74d 100%);
        }

        @keyframes urgentPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .support-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .support-header {
            padding: 1.5rem 1.5rem 0 1.5rem;
        }

        .support-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .support-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .badge-priority {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .priority-urgent { 
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); 
            color: #c62828; 
            border: 1px solid #ef9a9a;
            animation: urgentBadge 2s infinite;
        }

        .priority-high { 
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%); 
            color: #ef6c00; 
            border: 1px solid #ffcc02;
        }

        .priority-medium { 
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); 
            color: #1565c0; 
            border: 1px solid #90caf9;
        }

        .priority-low { 
            background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%); 
            color: #2e7d32; 
            border: 1px solid #a5d6a7;
        }

        @keyframes urgentBadge {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { 
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%); 
            color: #ef6c00; 
            border: 1px solid #ffcc02;
        }

        .status-in-progress { 
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); 
            color: #1565c0; 
            border: 1px solid #90caf9;
        }

        .status-resolved { 
            background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%); 
            color: #2e7d32; 
            border: 1px solid #a5d6a7;
        }

        .status-cancelled { 
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); 
            color: #c62828; 
            border: 1px solid #ef9a9a;
        }

        .support-type {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
            border: 1px solid rgba(74, 144, 226, 0.3);
        }

        .support-content {
            padding: 0 1.5rem 1.5rem 1.5rem;
        }

        .support-description {
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .support-description.expanded {
            display: block;
            -webkit-line-clamp: unset;
        }

        .support-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .support-time {
            color: var(--text-muted);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            border: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-view {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
        }

        .btn-view:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-color) 100%);
            transform: translateY(-1px);
        }

        .btn-edit {
            background: linear-gradient(135deg, var(--warning-color) 0%, #ffb74d 100%);
            color: white;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #f57c00 0%, var(--warning-color) 100%);
            transform: translateY(-1px);
        }

        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color) 0%, #ff6659 100%);
            color: white;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #d32f2f 0%, var(--danger-color) 100%);
            transform: translateY(-1px);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--card-light);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-lg);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }

        .pagination .page-link {
            background: white;
            border: 1px solid var(--border-light);
            color: var(--text-dark);
            padding: 0.75rem 1rem;
            margin: 0 0.2rem;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
        }

        .pagination .page-item.active .page-link {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .pagination .page-link:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
            transform: translateY(-1px);
        }

        /* Modal Styles */
        .modal-content {
            background: var(--card-light);
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius-lg);
            color: var(--text-dark);
        }

        .modal-header {
            background: var(--primary-color);
            color: white;
            border-bottom: 1px solid var(--border-light);
            border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0;
            padding: 1.5rem;
        }

        .modal-title {
            font-weight: 700;
            font-size: 1.3rem;
        }

        .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        .btn-close:hover {
            opacity: 1;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .admin-sidebar {
                left: -280px;
                z-index: 1001;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .top-header {
                left: 0;
            }
            
            .menu-toggle {
                display: block !important;
            }

            .dashboard-stats {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .search-input {
                width: 200px;
            }

            .support-card .support-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .action-buttons {
                width: 100%;
                justify-content: space-between;
            }

            .user-info {
                display: none;
            }

            .header-right {
                gap: 1rem;
            }
        }

        @media (max-width: 480px) {
            .dashboard-stats {
                grid-template-columns: 1fr;
            }

            .search-input {
                width: 150px;
            }

            .page-title {
                font-size: 1.3rem;
            }

            .stat-number {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Đang tải...</span>
            </div>
            <p class="mt-3 mb-0" style="color: var(--primary-color); font-weight: 600;">Đang tải dữ liệu...</p>
        </div>
    </div>

    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">A</div>
            <div class="sidebar-title">Adminator</div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li class="nav-item">
                    <a href="#" class="nav-link" id="nav-projects" onclick="showProjects()">
                        <i class="fas fa-tasks"></i>
                        Dự Án
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="#" class="nav-link active" id="nav-support" onclick="showSupport()">
                        <i class="fas fa-life-ring"></i>
                        Hỗ Trợ
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Top Header -->
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-input" placeholder="Tìm kiếm..." />
            </div>
        </div>
        
        <div class="header-right">
            <div class="notification-badge">
                <i class="fas fa-bell"></i>
                <span class="badge-count">3</span>
            </div>
            <div class="notification-badge">
                <i class="fas fa-envelope"></i>
                <span class="badge-count">5</span>
            </div>
            <a href="../index.html" class="home-btn" title="Quay về trang chủ">
                <i class="fas fa-home"></i>
                <span>Trang chủ</span>
            </a>
            <div class="user-profile">
                <div class="user-avatar">Ch</div>
                <div class="user-info">
                    <h6>Chi</h6>
                    <small>Admin</small>
                </div>
                <i class="fas fa-chevron-down ms-2" style="color: var(--text-muted); font-size: 0.8rem;"></i>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Support Content -->
        <div id="support-content">
            <div class="page-header">
                <h1 class="page-title">Quản Lý Yêu Cầu Hỗ Trợ</h1>
                <nav class="breadcrumb">
                    <span class="breadcrumb-item">Admin</span>
                    <span class="breadcrumb-item active">Hỗ trợ</span>
                </nav>
            </div>

        <!-- Dashboard Statistics -->
        <div class="dashboard-stats">
            <div class="stat-card total">
                <div class="stat-card-header">
                    <div class="stat-card-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-trend up">+10%</div>
                </div>
                <div class="stat-number" id="totalRequests">0</div>
                <div class="stat-label">Tổng yêu cầu</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: 100%"></div>
                </div>
            </div>

            <div class="stat-card pending">
                <div class="stat-card-header">
                    <div class="stat-card-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-trend down">-7%</div>
                </div>
                <div class="stat-number" id="pendingRequests">0</div>
                <div class="stat-label">Chờ xử lý</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: 75%"></div>
                </div>
            </div>

            <div class="stat-card urgent">
                <div class="stat-card-header">
                    <div class="stat-card-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-trend down">-12%</div>
                </div>
                <div class="stat-number" id="urgentRequests">0</div>
                <div class="stat-label">Khẩn cấp</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: 33%"></div>
                </div>
            </div>

            <div class="stat-card high">
                <div class="stat-card-header">
                    <div class="stat-card-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-trend down">-8%</div>
                </div>
                <div class="stat-number" id="highRequests">0</div>
                <div class="stat-label">Ưu tiên cao</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: 50%"></div>
                </div>
            </div>

            <div class="stat-card resolved">
                <div class="stat-card-header">
                    <div class="stat-card-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-trend up">+33%</div>
                </div>
                <div class="stat-number" id="resolvedRequests">0</div>
                <div class="stat-label">Đã giải quyết</div>
                <div class="stat-progress">
                    <div class="stat-progress-bar" style="width: 90%"></div>
                </div>
            </div>
        </div>

        <!-- Content Cards -->
        <div class="row">
            <div class="col-12">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-inbox me-2"></i>Yêu cầu hỗ trợ
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Filter Controls -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-2">
                                <label for="statusFilter" class="form-label">
                                    <i class="fas fa-flag me-2"></i>Trạng thái
                                </label>
                                <select class="form-select" id="statusFilter">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="pending">Chờ xử lý</option>
                                    <option value="in_progress">Đang xử lý</option>
                                    <option value="resolved">Đã giải quyết</option>
                                    <option value="cancelled">Đã hủy</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="priorityFilter" class="form-label">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Ưu tiên
                                </label>
                                <select class="form-select" id="priorityFilter">
                                    <option value="">Tất cả mức độ</option>
                                    <option value="urgent">Khẩn cấp</option>
                                    <option value="high">Cao</option>
                                    <option value="medium">Trung bình</option>
                                    <option value="low">Thấp</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="typeFilter" class="form-label">
                                    <i class="fas fa-layer-group me-2"></i>Loại hỗ trợ
                                </label>
                                <select class="form-select" id="typeFilter">
                                    <option value="">Tất cả loại</option>
                                    <option value="tu-van-tam-ly">Tư vấn tâm lý</option>
                                    <option value="cai-nghien">Cai nghiện</option>
                                    <option value="gia-dinh">Gia đình</option>
                                    <option value="giao-duc">Giáo dục</option>
                                    <option value="phap-ly">Pháp lý</option>
                                    <option value="khan-cap">Khẩn cấp</option>
                                    <option value="khac">Khác</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="searchInput" class="form-label">
                                    <i class="fas fa-search me-2"></i>Tìm kiếm
                                </label>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm theo tên, SĐT hoặc nội dung...">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button class="btn btn-primary-custom w-100" onclick="loadSupportRequests()">
                                    <i class="fas fa-sync-alt me-2"></i>Làm mới
                                </button>
                            </div>
                        </div>

                        <!-- Support Requests List -->
                        <div id="supportRequestsList">
                            <!-- Support requests will be loaded here -->
                        </div>

                        <!-- Pagination -->
                        <nav id="pagination" style="display: none;">
                            <ul class="pagination justify-content-center">
                                <!-- Pagination will be generated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
        </div>
        <!-- End Support Content -->

        <!-- Projects Content -->
        <div id="projects-content" style="display: none;">
            <div class="page-header">
                <h1 class="page-title">Quản Lý Dự Án</h1>
                <nav class="breadcrumb">
                    <span class="breadcrumb-item">Admin</span>
                    <span class="breadcrumb-item active">Dự án</span>
                </nav>
            </div>

            <!-- Projects Statistics -->
            <div class="dashboard-stats">
                <div class="stat-card total">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="stat-trend up">+15%</div>
                    </div>
                    <div class="stat-number" id="totalProjects">0</div>
                    <div class="stat-label">Tổng dự án</div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: 100%"></div>
                    </div>
                </div>

                <div class="stat-card pending">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <i class="fas fa-play-circle"></i>
                        </div>
                        <div class="stat-trend up">+8%</div>
                    </div>
                    <div class="stat-number" id="ongoingProjects">0</div>
                    <div class="stat-label">Đang thực hiện</div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: 75%"></div>
                    </div>
                </div>

                <div class="stat-card high">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-trend up">+25%</div>
                    </div>
                    <div class="stat-number" id="totalRaised">0đ</div>
                    <div class="stat-label">Tổng quyên góp</div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: 85%"></div>
                    </div>
                </div>

                <div class="stat-card resolved">
                    <div class="stat-card-header">
                        <div class="stat-card-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-trend up">+12%</div>
                    </div>
                    <div class="stat-number" id="completedProjects">0</div>
                    <div class="stat-label">Hoàn thành</div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: 90%"></div>
                    </div>
                </div>
            </div>

            <!-- Projects Content Card -->
            <div class="row">
                <div class="col-12">
                    <div class="content-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title">
                                <i class="fas fa-tasks me-2"></i>Danh sách dự án
                            </h5>
                            <button class="btn btn-primary-custom" onclick="openAddProjectModal()">
                                <i class="fas fa-plus me-2"></i>Thêm dự án mới
                            </button>
                        </div>
                        <div class="card-body">
                            <!-- Projects Filter Controls -->
                            <div class="row g-3 mb-4">
                                <div class="col-md-2">
                                    <label for="projectStatusFilter" class="form-label">
                                        <i class="fas fa-flag me-2"></i>Trạng thái
                                    </label>
                                    <select class="form-select" id="projectStatusFilter">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="ongoing">Đang thực hiện</option>
                                        <option value="completed">Hoàn thành</option>
                                        <option value="paused">Tạm dừng</option>
                                        <option value="cancelled">Đã hủy</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="projectCategoryFilter" class="form-label">
                                        <i class="fas fa-layer-group me-2"></i>Danh mục
                                    </label>
                                    <select class="form-select" id="projectCategoryFilter">
                                        <option value="">Tất cả danh mục</option>
                                        <option value="TreEm">Trẻ em</option>
                                        <option value="YTe">Y tế</option>
                                        <option value="KhanCap">Khẩn cấp</option>
                                        <option value="GiaoDuc">Giáo dục</option>
                                        <option value="MoiTruong">Môi trường</option>
                                        <option value="CongDong">Cộng đồng</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="projectSearchInput" class="form-label">
                                        <i class="fas fa-search me-2"></i>Tìm kiếm
                                    </label>
                                    <input type="text" class="form-control" id="projectSearchInput" placeholder="Tìm theo tên dự án hoặc tổ chức...">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button class="btn btn-primary-custom w-100" onclick="loadProjects()">
                                        <i class="fas fa-sync-alt me-2"></i>Làm mới
                                    </button>
                                </div>
                            </div>

                            <!-- Projects List -->
                            <div id="projectsList">
                                <!-- Projects will be loaded here -->
                            </div>

                            <!-- Projects Pagination -->
                            <nav id="projectsPagination" style="display: none;">
                                <ul class="pagination justify-content-center">
                                    <!-- Pagination will be generated here -->
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Projects Content -->
    </main>

    <!-- Project Creation Modal -->
    <div class="modal fade" id="projectModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content wizard-modal">
                <button type="button" class="btn-close wizard-close" data-bs-dismiss="modal"></button>
                
                <div class="wizard-container">
                    <!-- Sidebar Steps -->
                    <div class="wizard-sidebar">
                        <div class="wizard-header">
                            <h5 id="projectModalTitle">Thêm Dự Án Mới</h5>
                            <p>Tạo dự án gây quỹ mới</p>
                        </div>
                        
                        <div class="wizard-steps">
                            <div class="wizard-step active" data-step="1">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h6>Thông tin cơ bản</h6>
                                    <p>Tên dự án và danh mục</p>
                                </div>
                            </div>
                            
                            <div class="wizard-step" data-step="2">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h6>Mô tả dự án</h6>
                                    <p>Chi tiết về dự án</p>
                                </div>
                            </div>
                            
                            <div class="wizard-step" data-step="3">
                                <div class="step-number">3</div>
                                <div class="step-content">
                                    <h6>Mục tiêu tài chính</h6>
                                    <p>Số tiền cần gây quỹ</p>
                                </div>
                            </div>
                            
                            <div class="wizard-step" data-step="4">
                                <div class="step-number">4</div>
                                <div class="step-content">
                                    <h6>Thông tin chi tiết</h6>
                                    <p>Địa điểm và thời gian</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="wizard-progress">
                            <div class="progress-bar" style="height: 25%"></div>
                        </div>
                    </div>
                    
                    <!-- Main Content -->
                    <div class="wizard-content">
                        <form id="projectForm">
                            <input type="hidden" id="projectId">
                            
                            <!-- Step 1: Basic Details -->
                            <div class="wizard-step-content active" data-step="1">
                                <div class="step-header">
                                    <h3>Thông tin cơ bản</h3>
                                    <p>Nhập tên và danh mục cho dự án của bạn</p>
                                </div>
                                
                                <div class="form-section">
                                    <div class="row g-4">
                                        <div class="col-md-8">
                                            <div class="form-group">
                                                <label for="project_title" class="form-label">Tên dự án *</label>
                                                <input type="text" class="form-control" id="project_title" required 
                                                       placeholder="Nhập tên dự án gây quỹ">
                                                <div class="form-hint">Tên dự án sẽ hiển thị công khai</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="project_category" class="form-label">Danh mục *</label>
                                                <select class="form-select" id="project_category" required>
                                                    <option value="">Chọn danh mục</option>
                                                    <option value="TreEm">Trẻ em</option>
                                                    <option value="YTe">Y tế</option>
                                                    <option value="KhanCap">Khẩn cấp</option>
                                                    <option value="GiaoDuc">Giáo dục</option>
                                                    <option value="MoiTruong">Môi trường</option>
                                                    <option value="CongDong">Cộng đồng</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="project_organization" class="form-label">Tổ chức thực hiện</label>
                                                <input type="text" class="form-control" id="project_organization" 
                                                       placeholder="Tên tổ chức hoặc cá nhân thực hiện">
                                                <div class="form-hint">Thông tin này sẽ hiển thị cho người quyên góp</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2: Description -->
                            <div class="wizard-step-content" data-step="2">
                                <div class="step-header">
                                    <h3>Mô tả dự án</h3>
                                    <p>Mô tả chi tiết về dự án để thu hút người quyên góp</p>
                                </div>
                                
                                <div class="form-section">
                                    <div class="row g-4">
                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="project_short_description" class="form-label">Mô tả ngắn</label>
                                                <input type="text" class="form-control" id="project_short_description" maxlength="200" 
                                                       placeholder="Tóm tắt ngắn gọn về dự án (tối đa 200 ký tự)">
                                                <div class="form-hint">Mô tả này sẽ hiển thị trong danh sách dự án</div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="project_description" class="form-label">Mô tả chi tiết *</label>
                                                <textarea class="form-control" id="project_description" rows="6" required
                                                          placeholder="Mô tả chi tiết về dự án, mục đích, và tác động dự kiến..."></textarea>
                                                <div class="form-hint">Mô tả càng chi tiết càng thu hút được sự quan tâm</div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="project_image" class="form-label">Ảnh đại diện dự án</label>
                                                
                                                <!-- Hidden file input -->
                                                <input type="file" id="project_image" accept="image/*" style="display: none;">
                                                
                                                <!-- Image Upload Area -->
                                                <div class="image-upload-container" id="imageUploadContainer">
                                                    <div class="image-upload-area" id="imageUploadArea">
                                                        <div class="upload-content" id="uploadContent">
                                                            <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                                            <h6>Kéo thả ảnh vào đây</h6>
                                                            <p>hoặc <span class="upload-link">chọn từ máy tính</span></p>
                                                            <small>Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)<br>
                                                            Ảnh sẽ được tối ưu hóa tự động</small>
                                                        </div>
                                                        
                                                        <!-- Image Preview -->
                                                        <div class="image-preview" id="imagePreview" style="display: none;">
                                                            <img id="previewImage" src="" alt="Preview">
                                                            <div class="image-overlay">
                                                                <button type="button" class="btn-change-image" onclick="changeImage()" title="Đổi ảnh">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <button type="button" class="btn-remove-image" onclick="removeImage()" title="Xóa ảnh">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="form-hint">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Ảnh đại diện giúp thu hút người quyên góp (tùy chọn)
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Step 3: Financial Goals -->
                            <div class="wizard-step-content" data-step="3">
                                <div class="step-header">
                                    <h3>Mục tiêu tài chính</h3>
                                    <p>Đặt mục tiêu số tiền cần gây quỹ cho dự án</p>
                                </div>
                                
                                <div class="form-section">
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="project_goal_amount" class="form-label">Mục tiêu (VNĐ) *</label>
                                                <input type="number" class="form-control" id="project_goal_amount" min="1" required 
                                                       placeholder="100000000">
                                                <div class="form-hint">Số tiền mục tiêu cần đạt được</div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="project_current_amount" class="form-label">Đã quyên góp (VNĐ)</label>
                                                <input type="number" class="form-control" id="project_current_amount" min="0" value="0"
                                                       placeholder="0">
                                                <div class="form-hint">Số tiền đã nhận được (nếu có)</div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="funding-preview">
                                                <h6>Xem trước tiến độ</h6>
                                                <div class="progress-container">
                                                    <div class="stat-progress">
                                                        <div class="stat-progress-bar" id="previewProgress" style="width: 0%"></div>
                                                    </div>
                                                    <div class="d-flex justify-content-between mt-2">
                                                        <span id="previewCurrent">0đ</span>
                                                        <span id="previewGoal">0đ</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 4: Additional Details -->
                            <div class="wizard-step-content" data-step="4">
                                <div class="step-header">
                                    <h3>Thông tin chi tiết</h3>
                                    <p>Hoàn thiện thông tin dự án</p>
                                </div>

                                <div class="form-section">
                                    <div class="row g-4">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="project_start_date" class="form-label">Ngày bắt đầu</label>
                                                <input type="date" class="form-control" id="project_start_date">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="project_end_date" class="form-label">Ngày kết thúc</label>
                                                <input type="date" class="form-control" id="project_end_date">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="project_status" class="form-label">Trạng thái</label>
                                                <select class="form-select" id="project_status">
                                                    <option value="ongoing">Đang gây quỹ</option>
                                                    <option value="completed">Đã hoàn thành</option>
                                                    <option value="paused">Tạm dừng</option>
                                                    <option value="cancelled">Đã hủy</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="project_location" class="form-label">Địa điểm</label>
                                                <input type="text" class="form-control" id="project_location" 
                                                       placeholder="Thành phố, Tỉnh/Thành phố">
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="form-options">
                                                <h6>Tùy chọn đặc biệt</h6>
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <div class="custom-checkbox">
                                                            <input type="checkbox" class="form-check-input" id="project_is_urgent">
                                                            <label class="form-check-label" for="project_is_urgent">
                                                                <i class="fas fa-exclamation-triangle"></i>
                                                                Dự án khẩn cấp
                                                                <small>Hiển thị nhãn khẩn cấp</small>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="col-md-6">
                                                        <div class="custom-checkbox">
                                                            <input type="checkbox" class="form-check-input" id="project_is_featured">
                                                            <label class="form-check-label" for="project_is_featured">
                                                                <i class="fas fa-star"></i>
                                                                Dự án nổi bật
                                                                <small>Hiển thị ở vị trí ưu tiên</small>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Navigation -->
                        <div class="wizard-navigation">
                            <button type="button" class="btn btn-outline-secondary" id="prevBtn" onclick="previousProjectStep()" style="display: none;">
                                <i class="fas fa-arrow-left me-2"></i>Quay lại
                            </button>
                            
                            <button type="button" class="btn btn-primary-custom" id="nextBtn" onclick="nextProjectStep()">
                                Tiếp tục <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                            
                            <button type="button" class="btn btn-primary-custom" id="submitBtn" onclick="saveProject()" style="display: none;">
                                <i class="fas fa-save me-2"></i>Lưu dự án
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Support Request Detail Modal -->
    <div class="modal fade" id="supportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Chi tiết yêu cầu hỗ trợ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalBody">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary" id="updateStatusBtn" onclick="updateSupportRequest()">Cập nhật</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let supportRequests = [];
        let currentPage = 1;
        const itemsPerPage = 10;
        let currentRequestId = null;

        // Support type names mapping
        const supportTypeNames = {
            'tu-van-tam-ly': 'Tư vấn tâm lý & điều trị',
            'cai-nghien': 'Hỗ trợ cai nghiện',
            'gia-dinh': 'Hỗ trợ gia đình & cộng đồng',
            'giao-duc': 'Giáo dục & phòng ngừa',
            'phap-ly': 'Tư vấn pháp lý',
            'khan-cap': 'Hỗ trợ khẩn cấp',
            'khac': 'Khác'
        };

        // Status names mapping
        const statusNames = {
            'pending': 'Chờ xử lý',
            'in_progress': 'Đang xử lý',
            'resolved': 'Đã giải quyết',
            'cancelled': 'Đã hủy'
        };

        // Priority names mapping
        const priorityNames = {
            'urgent': 'Khẩn cấp',
            'high': 'Cao',
            'medium': 'Trung bình',
            'low': 'Thấp'
        };

        // Show loading overlay
        function showLoading(show = true) {
            document.getElementById('loadingOverlay').style.display = show ? 'flex' : 'none';
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 10000; min-width: 300px;';
            toast.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.remove();
                }
            }, 5000);
        }

        // Format date
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('vi-VN', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Format currency
        function formatCurrency(amount) {
            return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
        }

        // Get time ago
        function getTimeAgo(dateString) {
            const now = new Date();
            const date = new Date(dateString);
            const diffMs = now - date;
            const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
            const diffDays = Math.floor(diffHours / 24);

            if (diffHours < 1) {
                return 'Vừa xong';
            } else if (diffHours < 24) {
                return `${diffHours} giờ trước`;
            } else if (diffDays < 7) {
                return `${diffDays} ngày trước`;
            } else {
                return formatDate(dateString);
            }
        }

        // Update statistics
        function updateStatistics(stats) {
            // Safely update statistics with null checks
            const elements = {
                'totalRequests': stats?.total_requests || 0,
                'pendingRequests': stats?.pending_requests || 0,
                'urgentRequests': stats?.urgent_requests || 0,
                'highRequests': stats?.high_requests || 0,
                'resolvedRequests': stats?.resolved_requests || 0
            };

            Object.entries(elements).forEach(([elementId, value]) => {
                const element = document.getElementById(elementId);
                if (element) {
                    element.textContent = value;
                } else {
                    console.warn(`Element with ID '${elementId}' not found in DOM`);
                }
            });
        }

        // Load support requests from API
        async function loadSupportRequests() {
            try {
                showLoading();
                
                // Build query parameters
                const params = new URLSearchParams({
                    action: 'get_support_requests',
                    page: currentPage,
                    limit: itemsPerPage
                });

                const status = document.getElementById('statusFilter').value;
                if (status) params.append('status', status);

                const priority = document.getElementById('priorityFilter').value;
                if (priority) params.append('priority', priority);

                const supportType = document.getElementById('typeFilter').value;
                if (supportType) params.append('support_type', supportType);

                const search = document.getElementById('searchInput').value.trim();
                if (search) params.append('search', search);

                const response = await fetch(`../api/support-handler.php?${params.toString()}`);
                const result = await response.json();
                
                console.log('API Response:', result); // Debug log
                
                if (result.success) {
                    supportRequests = result.data || [];
                    updateStatistics(result.statistics || {});
                    renderSupportRequests();
                    
                    if (result.pagination && result.pagination.total_pages > 1) {
                        renderPagination(result.pagination.total_pages);
                        document.getElementById('pagination').style.display = 'block';
                    } else {
                        document.getElementById('pagination').style.display = 'none';
                    }
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu');
                }
            } catch (error) {
                console.error('Error loading support requests:', error);
                showToast('Lỗi tải dữ liệu: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Render support requests
        function renderSupportRequests() {
            const container = document.getElementById('supportRequestsList');
            
            if (supportRequests.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h5 style="color: var(--text-primary); margin-bottom: 1rem;">Không có yêu cầu hỗ trợ nào</h5>
                        <p style="color: var(--text-secondary);">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = supportRequests.map(request => {
                return `
                    <div class="support-card ${request.priority}">
                        <div class="support-header">
                            <h6 class="support-title">${request.full_name}</h6>
                            <div class="support-meta">
                                <span class="badge-priority priority-${request.priority}">${priorityNames[request.priority]}</span>
                                <span class="status-badge status-${request.status}">${statusNames[request.status]}</span>
                                <span class="badge support-type">${supportTypeNames[request.support_type]}</span>
                            </div>
                        </div>
                        
                        <div class="support-content">
                            <div class="support-description" id="desc-${request.id}">
                                ${request.description}
                            </div>
                            
                            <div class="support-footer">
                                <div class="support-time">
                                    <i class="fas fa-clock"></i>
                                    ${getTimeAgo(request.created_at)}
                                    <span class="ms-3">
                                        <i class="fas fa-phone"></i>
                                        ${request.phone}
                                    </span>
                                </div>
                                
                                <div class="action-buttons">
                                    <button class="btn btn-action btn-view" onclick="viewSupportRequest(${request.id})" title="Xem chi tiết">
                                        <i class="fas fa-eye"></i>
                                        Chi tiết
                                    </button>
                                    <button class="btn btn-action btn-edit" onclick="editSupportRequest(${request.id})" title="Chỉnh sửa">
                                        <i class="fas fa-edit"></i>
                                        Cập nhật
                                    </button>
                                    <button class="btn btn-action btn-delete" onclick="deleteSupportRequest(${request.id}, '${request.full_name}')" title="Xóa">
                                        <i class="fas fa-trash"></i>
                                        Xóa
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Add click handlers for expanding descriptions
            supportRequests.forEach(request => {
                const descElement = document.getElementById(`desc-${request.id}`);
                if (descElement && descElement.scrollHeight > descElement.clientHeight) {
                    descElement.style.cursor = 'pointer';
                    descElement.title = 'Click để xem đầy đủ';
                    descElement.addEventListener('click', function() {
                        this.classList.toggle('expanded');
                    });
                }
            });
        }

        // Render pagination
        function renderPagination(totalPages) {
            const pagination = document.getElementById('pagination').querySelector('ul');
            let html = '';

            // Previous button
            html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="changePage(${currentPage - 1})">&laquo;</a>
            </li>`;

            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                    html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="changePage(${i})">${i}</a>
                    </li>`;
                } else if (i === currentPage - 3 || i === currentPage + 3) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }

            // Next button
            html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="changePage(${currentPage + 1})">&raquo;</a>
            </li>`;

            pagination.innerHTML = html;
        }

        // Change page
        function changePage(page) {
            if (page < 1) return;
            currentPage = page;
            loadSupportRequests();
        }

        // View support request details
        async function viewSupportRequest(id) {
            try {
                showLoading();
                const response = await fetch(`../api/support-handler.php?action=get_support_request&id=${id}`);
                const result = await response.json();
                
                if (result.success) {
                    const request = result.data;
                    currentRequestId = id;
                    
                    document.getElementById('modalTitle').textContent = `Chi tiết yêu cầu hỗ trợ - ${request.full_name}`;
                    
                    document.getElementById('modalBody').innerHTML = `
                        <div class="row g-3">
                            <div class="col-md-6">
                                <strong>Họ và tên:</strong><br>
                                ${request.full_name}
                            </div>
                            <div class="col-md-6">
                                <strong>Số điện thoại:</strong><br>
                                <a href="tel:${request.phone}" class="text-primary">${request.phone}</a>
                            </div>
                            <div class="col-md-6">
                                <strong>Loại hỗ trợ:</strong><br>
                                ${supportTypeNames[request.support_type]}
                            </div>
                            <div class="col-md-6">
                                <strong>Mức độ ưu tiên:</strong><br>
                                <span class="badge-priority priority-${request.priority}">${priorityNames[request.priority]}</span>
                            </div>
                            <div class="col-md-6">
                                <strong>Trạng thái:</strong><br>
                                <span class="status-badge status-${request.status}">${statusNames[request.status]}</span>
                            </div>
                            <div class="col-md-6">
                                <strong>Thời gian gửi:</strong><br>
                                ${formatDate(request.created_at)}
                            </div>
                            <div class="col-12">
                                <strong>Mô tả chi tiết:</strong><br>
                                <div class="p-3 bg-light rounded mt-2" style="white-space: pre-line;">${request.description}</div>
                            </div>
                            ${request.admin_notes ? `
                                <div class="col-12">
                                    <strong>Ghi chú của admin:</strong><br>
                                    <div class="p-3 bg-info bg-opacity-10 rounded mt-2">${request.admin_notes}</div>
                                </div>
                            ` : ''}
                            ${request.resolved_at ? `
                                <div class="col-12">
                                    <strong>Thời gian giải quyết:</strong><br>
                                    ${formatDate(request.resolved_at)}
                                </div>
                            ` : ''}
                        </div>
                    `;
                    
                    new bootstrap.Modal(document.getElementById('supportModal')).show();
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu');
                }
            } catch (error) {
                console.error('Error loading support request:', error);
                showToast('Lỗi tải dữ liệu: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Edit support request status
        async function editSupportRequest(id) {
            try {
                showLoading();
                const response = await fetch(`../api/support-handler.php?action=get_support_request&id=${id}`);
                const result = await response.json();
                
                if (result.success) {
                    const request = result.data;
                    currentRequestId = id;
                    
                    document.getElementById('modalTitle').textContent = `Cập nhật trạng thái - ${request.full_name}`;
                    
                    document.getElementById('modalBody').innerHTML = `
                        <form id="updateForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Trạng thái</label>
                                    <select class="form-select" id="updateStatus" required>
                                        <option value="pending" ${request.status === 'pending' ? 'selected' : ''}>Chờ xử lý</option>
                                        <option value="in_progress" ${request.status === 'in_progress' ? 'selected' : ''}>Đang xử lý</option>
                                        <option value="resolved" ${request.status === 'resolved' ? 'selected' : ''}>Đã giải quyết</option>
                                        <option value="cancelled" ${request.status === 'cancelled' ? 'selected' : ''}>Đã hủy</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Mức độ ưu tiên</label>
                                    <select class="form-select" id="updatePriority" required>
                                        <option value="low" ${request.priority === 'low' ? 'selected' : ''}>Thấp</option>
                                        <option value="medium" ${request.priority === 'medium' ? 'selected' : ''}>Trung bình</option>
                                        <option value="high" ${request.priority === 'high' ? 'selected' : ''}>Cao</option>
                                        <option value="urgent" ${request.priority === 'urgent' ? 'selected' : ''}>Khẩn cấp</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Ghi chú của admin</label>
                                    <textarea class="form-control" id="updateNotes" rows="4" 
                                              placeholder="Thêm ghi chú về quá trình xử lý...">${request.admin_notes || ''}</textarea>
                                </div>
                            </div>
                        </form>
                    `;
                    
                    new bootstrap.Modal(document.getElementById('supportModal')).show();
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu');
                }
            } catch (error) {
                console.error('Error loading support request:', error);
                showToast('Lỗi tải dữ liệu: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Update support request
        async function updateSupportRequest() {
            if (!currentRequestId) return;
            
            const form = document.getElementById('updateForm');
            if (!form || !form.checkValidity()) {
                if (form) form.reportValidity();
                return;
            }
            
            try {
                showLoading();
                
                const data = {
                    id: currentRequestId,
                    status: document.getElementById('updateStatus').value,
                    priority: document.getElementById('updatePriority').value,
                    admin_notes: document.getElementById('updateNotes').value
                };
                
                const response = await fetch('../api/support-handler.php?action=update_support_request', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Cập nhật thành công!');
                    bootstrap.Modal.getInstance(document.getElementById('supportModal')).hide();
                    currentRequestId = null;
                    loadSupportRequests();
                } else {
                    throw new Error(result.error || 'Có lỗi xảy ra');
                }
            } catch (error) {
                console.error('Error updating support request:', error);
                showToast('Lỗi cập nhật: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Delete support request
        async function deleteSupportRequest(id, name) {
            if (!confirm(`Bạn có chắc muốn xóa yêu cầu hỗ trợ của "${name}"?`)) {
                return;
            }

            try {
                showLoading();
                
                const response = await fetch(`../api/support-handler.php?id=${id}`, {
                    method: 'DELETE'
                });

                const result = await response.json();
                
                if (result.success) {
                    showToast('Xóa yêu cầu thành công!');
                    loadSupportRequests();
                } else {
                    throw new Error(result.error || 'Có lỗi xảy ra');
                }
            } catch (error) {
                console.error('Error deleting support request:', error);
                showToast('Lỗi xóa yêu cầu: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Load support requests on page load (default view)
            loadSupportRequests();

            // Support Filter event listeners
            document.getElementById('statusFilter').addEventListener('change', () => {
                currentPage = 1;
                loadSupportRequests();
            });

            document.getElementById('priorityFilter').addEventListener('change', () => {
                currentPage = 1;
                loadSupportRequests();
            });

            document.getElementById('typeFilter').addEventListener('change', () => {
                currentPage = 1;
                loadSupportRequests();
            });

            document.getElementById('searchInput').addEventListener('input', debounce(() => {
                currentPage = 1;
                loadSupportRequests();
            }, 500));

            // Projects Filter event listeners
            document.getElementById('projectStatusFilter').addEventListener('change', () => {
                currentProjectPage = 1;
                renderProjects();
            });

            document.getElementById('projectCategoryFilter').addEventListener('change', () => {
                currentProjectPage = 1;
                renderProjects();
            });

            document.getElementById('projectSearchInput').addEventListener('input', debounce(() => {
                currentProjectPage = 1;
                renderProjects();
            }, 500));

            // Wizard step click handlers
            document.querySelectorAll('.wizard-step').forEach(step => {
                step.addEventListener('click', () => {
                    const stepNumber = parseInt(step.dataset.step);
                    goToProjectStep(stepNumber);
                });
            });

            // Funding preview update
            document.getElementById('project_goal_amount').addEventListener('input', updateFundingPreview);
            document.getElementById('project_current_amount').addEventListener('input', updateFundingPreview);

            // Initialize wizard on modal show
            document.getElementById('projectModal').addEventListener('show.bs.modal', () => {
                setTimeout(() => {
                    updateProjectWizardUI();
                    updateFundingPreview();
                    initImageUpload();
                }, 100);
            });

            // Handle form submission with Enter key
            document.getElementById('projectForm').addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (currentWizardStep < totalWizardSteps) {
                        nextProjectStep();
                    } else {
                        saveProject();
                    }
                }
            });

            // Modal cleanup
            document.getElementById('supportModal').addEventListener('hidden.bs.modal', function () {
                currentRequestId = null;
            });

            // Mobile menu toggle (if needed)
            const menuToggle = document.querySelector('.menu-toggle');
            const sidebar = document.querySelector('.admin-sidebar');
            
            if (menuToggle) {
                menuToggle.addEventListener('click', () => {
                    sidebar.style.left = sidebar.style.left === '-280px' ? '0' : '-280px';
                });
            }

            // Initialize sidebar for mobile
            handleResize();
            window.addEventListener('resize', handleResize);
        });

        // Debounce function for search input
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        // Handle responsive layout
        function handleResize() {
            const sidebar = document.querySelector('.admin-sidebar');
            const mainContent = document.querySelector('.main-content');
            const topHeader = document.querySelector('.top-header');
            const menuToggle = document.querySelector('.menu-toggle');

            if (window.innerWidth <= 768) {
                // Mobile layout
                sidebar.style.left = '-280px';
                mainContent.style.marginLeft = '0';
                topHeader.style.left = '0';
                menuToggle.style.display = 'block';
            } else {
                // Desktop layout
                sidebar.style.left = '0';
                mainContent.style.marginLeft = '280px';
                topHeader.style.left = '280px';
                menuToggle.style.display = 'none';
            }
        }

        // Navigation functions
        function showSupport() {
            document.getElementById('support-content').style.display = 'block';
            document.getElementById('projects-content').style.display = 'none';
            
            // Update nav links
            document.getElementById('nav-support').classList.add('active');
            document.getElementById('nav-projects').classList.remove('active');
            
            // Update page title
            document.title = 'Quản Lý Yêu Cầu Hỗ Trợ - Admin Panel';
            
            // Load support data
            loadSupportRequests();
        }

        function showProjects() {
            document.getElementById('support-content').style.display = 'none';
            document.getElementById('projects-content').style.display = 'block';
            
            // Update nav links
            document.getElementById('nav-projects').classList.add('active');
            document.getElementById('nav-support').classList.remove('active');
            
            // Update page title
            document.title = 'Quản Lý Dự Án - Admin Panel';
            
            // Load projects data
            loadProjectsData();
        }

        // Projects related variables
        let projects = [];
        let currentProjectPage = 1;
        const projectsPerPage = 10;

        // Projects data loading
        async function loadProjectsData() {
            try {
                showLoading();
                const response = await fetch('api/projects.php?limit=100');
                const result = await response.json();
                
                if (result.success && result.data) {
                    projects = result.data;
                    updateProjectsStatistics();
                    renderProjects();
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu dự án');
                }
            } catch (error) {
                console.error('Error loading projects:', error);
                showToast('Lỗi tải dữ liệu dự án: ' + error.message, 'error');
                // Show empty state
                document.getElementById('projectsList').innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-tasks"></i>
                        <h5 style="color: var(--text-dark); margin-bottom: 1rem;">Không có dữ liệu dự án</h5>
                        <p style="color: var(--text-muted);">Vui lòng kiểm tra kết nối API hoặc tạo dự án mới</p>
                        <button class="btn btn-primary-custom mt-3" onclick="openAddProjectModal()">
                            <i class="fas fa-plus me-2"></i>Tạo dự án đầu tiên
                        </button>
                    </div>
                `;
            } finally {
                showLoading(false);
            }
        }

        // Update projects statistics
        function updateProjectsStatistics() {
            if (!projects || projects.length === 0) return;
            
            const stats = {
                total: projects.length,
                ongoing: projects.filter(p => p.status === 'ongoing').length,
                completed: projects.filter(p => p.status === 'completed').length,
                totalRaised: projects.reduce((sum, p) => sum + (p.current_amount || 0), 0)
            };

            document.getElementById('totalProjects').textContent = stats.total;
            document.getElementById('ongoingProjects').textContent = stats.ongoing;
            document.getElementById('completedProjects').textContent = stats.completed;
            document.getElementById('totalRaised').textContent = formatCurrency(stats.totalRaised);
        }

        // Render projects list
        function renderProjects() {
            if (!projects || projects.length === 0) {
                document.getElementById('projectsList').innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-tasks"></i>
                        <h5 style="color: var(--text-dark); margin-bottom: 1rem;">Chưa có dự án nào</h5>
                        <p style="color: var(--text-muted);">Hãy tạo dự án đầu tiên</p>
                        <button class="btn btn-primary-custom mt-3" onclick="openAddProjectModal()">
                            <i class="fas fa-plus me-2"></i>Tạo dự án đầu tiên
                        </button>
                    </div>
                `;
                return;
            }

            const categoryNames = {
                'TreEm': 'Trẻ em',
                'YTe': 'Y tế',
                'KhanCap': 'Khẩn cấp',
                'GiaoDuc': 'Giáo dục',
                'MoiTruong': 'Môi trường',
                'CongDong': 'Cộng đồng'
            };

            const statusNames = {
                'ongoing': 'Đang thực hiện',
                'completed': 'Hoàn thành',
                'paused': 'Tạm dừng',
                'cancelled': 'Đã hủy'
            };

            // Apply filters
            const statusFilter = document.getElementById('projectStatusFilter').value;
            const categoryFilter = document.getElementById('projectCategoryFilter').value;
            const searchQuery = document.getElementById('projectSearchInput').value.toLowerCase();

            let filtered = projects.filter(project => {
                const matchesStatus = !statusFilter || project.status === statusFilter;
                const matchesCategory = !categoryFilter || project.category === categoryFilter;
                const matchesSearch = !searchQuery || 
                    project.title.toLowerCase().includes(searchQuery) ||
                    (project.organization && project.organization.toLowerCase().includes(searchQuery));
                
                return matchesStatus && matchesCategory && matchesSearch;
            });

            // Pagination
            const totalPages = Math.ceil(filtered.length / projectsPerPage);
            const startIndex = (currentProjectPage - 1) * projectsPerPage;
            const endIndex = startIndex + projectsPerPage;
            const projectsToShow = filtered.slice(startIndex, endIndex);

            // Render project cards
            const container = document.getElementById('projectsList');
            container.innerHTML = projectsToShow.map(project => {
                const completionPercentage = Math.round((project.current_amount / project.goal_amount) * 100);
                return `
                    <div class="support-card">
                        <div class="support-content">
                            <div class="project-card-content">
                                <div class="project-image-container">
                                    <img src="${project.image_url ? (project.image_url.startsWith('http') ? project.image_url : (project.image_url.startsWith('/') ? project.image_url : '/' + project.image_url)) : 'https://via.placeholder.com/120x90?text=No+Image'}" 
                                         alt="${project.title}" class="project-image"
                                         onerror="this.src='https://via.placeholder.com/120x90?text=No+Image'">
                                </div>
                                
                                <div class="project-info">
                                    <div class="support-header">
                                        <h6 class="support-title">${project.title}</h6>
                                        <div class="support-meta">
                                            <span class="badge support-type">${categoryNames[project.category] || project.category}</span>
                                            <span class="status-badge status-${project.status}">${statusNames[project.status]}</span>
                                            ${project.is_urgent ? '<span class="badge-priority priority-urgent">Khẩn cấp</span>' : ''}
                                            ${project.is_featured ? '<span class="badge-priority priority-high">Nổi bật</span>' : ''}
                                        </div>
                                    </div>
                                    
                                    <div class="support-description">
                                        ${project.description || project.short_description || 'Không có mô tả'}
                                    </div>
                                    
                                    <div class="support-footer">
                                        <div class="support-time">
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>${formatCurrency(project.current_amount)}</strong> / ${formatCurrency(project.goal_amount)}
                                            </div>
                                            <div class="stat-progress" style="width: 200px;">
                                                <div class="stat-progress-bar" style="width: ${Math.min(completionPercentage, 100)}%; background: var(--primary-color);"></div>
                                            </div>
                                            <div style="font-size: 0.8rem; margin-top: 0.25rem;">${completionPercentage}% hoàn thành</div>
                                        </div>
                                        
                                        <div class="action-buttons">
                                            <button class="btn btn-action btn-view" onclick="viewProject(${project.id})" title="Xem chi tiết">
                                                <i class="fas fa-eye"></i>
                                                Chi tiết
                                            </button>
                                            <button class="btn btn-action btn-edit" onclick="editProject(${project.id})" title="Chỉnh sửa">
                                                <i class="fas fa-edit"></i>
                                                Sửa
                                            </button>
                                            <button class="btn btn-action btn-delete" onclick="deleteProject(${project.id}, '${project.title}')" title="Xóa">
                                                <i class="fas fa-trash"></i>
                                                Xóa
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Render pagination if needed
            if (totalPages > 1) {
                renderProjectsPagination(totalPages);
                document.getElementById('projectsPagination').style.display = 'block';
            } else {
                document.getElementById('projectsPagination').style.display = 'none';
            }
        }

        // Render projects pagination
        function renderProjectsPagination(totalPages) {
            const pagination = document.getElementById('projectsPagination').querySelector('ul');
            let html = '';

            // Previous button
            html += `<li class="page-item ${currentProjectPage === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="changeProjectPage(${currentProjectPage - 1})">&laquo;</a>
            </li>`;

            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentProjectPage - 2 && i <= currentProjectPage + 2)) {
                    html += `<li class="page-item ${i === currentProjectPage ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="changeProjectPage(${i})">${i}</a>
                    </li>`;
                } else if (i === currentProjectPage - 3 || i === currentProjectPage + 3) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }

            // Next button
            html += `<li class="page-item ${currentProjectPage === totalPages ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="changeProjectPage(${currentProjectPage + 1})">&raquo;</a>
            </li>`;

            pagination.innerHTML = html;
        }

        // Change project page
        function changeProjectPage(page) {
            if (page < 1) return;
            currentProjectPage = page;
            renderProjects();
        }

        // Project wizard variables
        let currentWizardStep = 1;
        const totalWizardSteps = 4;

        // Project action functions
        function openAddProjectModal() {
            // Open project creation modal instead of redirect
            document.getElementById('projectModalTitle').textContent = 'Thêm Dự Án Mới';
            resetProjectWizard();
            new bootstrap.Modal(document.getElementById('projectModal')).show();
        }

        // Wizard functions
        function nextProjectStep() {
            if (currentWizardStep < totalWizardSteps) {
                if (validateCurrentProjectStep()) {
                    currentWizardStep++;
                    updateProjectWizardUI();
                }
            }
        }

        function previousProjectStep() {
            if (currentWizardStep > 1) {
                currentWizardStep--;
                updateProjectWizardUI();
            }
        }

        function goToProjectStep(stepNumber) {
            if (stepNumber >= 1 && stepNumber <= totalWizardSteps) {
                // Validate all previous steps
                let valid = true;
                for (let i = 1; i < stepNumber; i++) {
                    if (!validateProjectStep(i)) {
                        valid = false;
                        break;
                    }
                }
                
                if (valid || stepNumber <= currentWizardStep) {
                    currentWizardStep = stepNumber;
                    updateProjectWizardUI();
                }
            }
        }

        function updateProjectWizardUI() {
            // Update step indicators
            document.querySelectorAll('.wizard-step').forEach(step => {
                const stepNum = parseInt(step.dataset.step);
                step.classList.remove('active', 'completed');
                
                if (stepNum === currentWizardStep) {
                    step.classList.add('active');
                } else if (stepNum < currentWizardStep) {
                    step.classList.add('completed');
                }
            });

            // Update step content
            document.querySelectorAll('.wizard-step-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelector(`.wizard-step-content[data-step="${currentWizardStep}"]`).classList.add('active');

            // Update progress bar
            const progressHeight = (currentWizardStep / totalWizardSteps) * 100;
            document.querySelector('.wizard-progress .progress-bar').style.height = progressHeight + '%';

            // Update navigation buttons
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');

            prevBtn.style.display = currentWizardStep > 1 ? 'block' : 'none';
            
            if (currentWizardStep === totalWizardSteps) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'block';
            } else {
                nextBtn.style.display = 'block';
                submitBtn.style.display = 'none';
            }
        }

        function validateCurrentProjectStep() {
            return validateProjectStep(currentWizardStep);
        }

        function validateProjectStep(stepNumber) {
            switch (stepNumber) {
                case 1:
                    const title = document.getElementById('project_title').value.trim();
                    const category = document.getElementById('project_category').value;
                    
                    if (!title) {
                        showToast('Vui lòng nhập tên dự án', 'error');
                        return false;
                    }
                    if (!category) {
                        showToast('Vui lòng chọn danh mục', 'error');
                        return false;
                    }
                    return true;

                case 2:
                    const description = document.getElementById('project_description').value.trim();
                    
                    if (!description) {
                        showToast('Vui lòng nhập mô tả chi tiết', 'error');
                        return false;
                    }
                    return true;

                case 3:
                    const goalAmount = parseFloat(document.getElementById('project_goal_amount').value);
                    
                    if (!goalAmount || goalAmount <= 0) {
                        showToast('Vui lòng nhập mục tiêu số tiền hợp lệ', 'error');
                        return false;
                    }
                    return true;

                case 4:
                    // Optional step - no required validation
                    return true;

                default:
                    return true;
            }
        }

        function updateFundingPreview() {
            const goalAmount = parseFloat(document.getElementById('project_goal_amount').value) || 0;
            const currentAmount = parseFloat(document.getElementById('project_current_amount').value) || 0;
            
            document.getElementById('previewGoal').textContent = formatCurrency(goalAmount);
            document.getElementById('previewCurrent').textContent = formatCurrency(currentAmount);
            
            const percentage = goalAmount > 0 ? Math.min((currentAmount / goalAmount) * 100, 100) : 0;
            document.getElementById('previewProgress').style.width = percentage + '%';
        }

        function resetProjectWizard() {
            currentWizardStep = 1;
            updateProjectWizardUI();
            document.getElementById('projectForm').reset();
            updateFundingPreview();
            resetImageUpload();
            
            // Reset image variables
            currentImageFile = null;
            currentImageUrl = null;
            
            // Set default dates
            const today = new Date().toISOString().split('T')[0];
            const nextYear = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
            document.getElementById('project_start_date').value = today;
            document.getElementById('project_end_date').value = nextYear;
        }

        // Save project
        async function saveProject() {
            // Validate all steps before saving
            for (let i = 1; i <= totalWizardSteps; i++) {
                if (!validateProjectStep(i)) {
                    goToProjectStep(i);
                    return;
                }
            }

            const form = document.getElementById('projectForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const projectId = document.getElementById('projectId').value;
            const isEdit = !!projectId;

            console.log('SaveProject - projectId:', projectId, 'isEdit:', isEdit);

            try {
                showLoading();
                
                // Build project data
                const projectData = {
                    title: document.getElementById('project_title').value,
                    category: document.getElementById('project_category').value,
                    short_description: document.getElementById('project_short_description').value,
                    description: document.getElementById('project_description').value,
                    goal_amount: parseFloat(document.getElementById('project_goal_amount').value),
                    current_amount: parseFloat(document.getElementById('project_current_amount').value) || 0,
                    organization: document.getElementById('project_organization').value,
                    start_date: document.getElementById('project_start_date').value,
                    end_date: document.getElementById('project_end_date').value,
                    status: document.getElementById('project_status').value,
                    location: document.getElementById('project_location').value,
                    image_url: currentImageUrl || '',
                    is_urgent: document.getElementById('project_is_urgent').checked,
                    is_featured: document.getElementById('project_is_featured').checked
                };

                // Build URL - for update, include ID in query parameter
                const apiUrl = isEdit ? `api/projects.php?id=${projectId}` : 'api/projects.php';
                
                const response = await fetch(apiUrl, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(projectData)
                });

                const result = await response.json();
                
                if (result.success) {
                    showToast(isEdit ? 'Cập nhật dự án thành công!' : 'Tạo dự án thành công!');
                    bootstrap.Modal.getInstance(document.getElementById('projectModal')).hide();
                    resetProjectWizard();
                    loadProjectsData(); // Reload projects list
                } else {
                    throw new Error(result.error || result.message || 'Có lỗi xảy ra');
                }
            } catch (error) {
                console.error('Error saving project:', error);
                showToast('Lỗi lưu dự án: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        function viewProject(id) {
            // Show project details in modal
            const project = projects.find(p => p.id === id);
            if (project) {
                showProjectModal(project);
            }
        }

        async function editProject(id) {
            try {
                showLoading();
                const response = await fetch(`api/projects.php?id=${id}`);
                const result = await response.json();
                
                if (result.success && result.data) {
                    const project = result.data;
                    
                    // Set modal title and project ID
                    document.getElementById('projectModalTitle').textContent = `Chỉnh sửa: ${project.title}`;
                    document.getElementById('projectId').value = project.id;
                    
                    // Fill form fields
                    document.getElementById('project_title').value = project.title;
                    document.getElementById('project_category').value = project.category;
                    document.getElementById('project_short_description').value = project.short_description || '';
                    document.getElementById('project_description').value = project.description;
                    document.getElementById('project_goal_amount').value = project.goal_amount;
                    document.getElementById('project_current_amount').value = project.current_amount || 0;
                    document.getElementById('project_organization').value = project.organization || '';
                    document.getElementById('project_start_date').value = project.start_date;
                    document.getElementById('project_end_date').value = project.end_date;
                    document.getElementById('project_status').value = project.status;
                    document.getElementById('project_location').value = project.location || '';
                    document.getElementById('project_is_urgent').checked = !!project.is_urgent;
                    document.getElementById('project_is_featured').checked = !!project.is_featured;
                    
                    // Load existing image if available
                    if (project.image_url) {
                        currentImageUrl = project.image_url;
                        showImagePreview(project.image_url);
                    } else {
                        resetImageUpload();
                        currentImageUrl = null;
                    }
                    
                    // Reset wizard for edit mode
                    currentWizardStep = 1;
                    updateProjectWizardUI();
                    updateFundingPreview();
                    
                    // Show modal
                    new bootstrap.Modal(document.getElementById('projectModal')).show();
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu dự án');
                }
            } catch (error) {
                console.error('Error loading project:', error);
                showToast('Lỗi tải dữ liệu: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        async function deleteProject(id, title) {
            if (!confirm(`Bạn có chắc muốn xóa dự án "${title}"?\n\nHành động này không thể hoàn tác.`)) {
                return;
            }

            try {
                showLoading();
                
                const response = await fetch(`api/projects.php?id=${id}`, {
                    method: 'DELETE'
                });

                const result = await response.json();
                
                if (result.success) {
                    showToast('Xóa dự án thành công!');
                    loadProjectsData(); // Reload projects list
                } else {
                    throw new Error(result.error || 'Có lỗi xảy ra khi xóa dự án');
                }
            } catch (error) {
                console.error('Error deleting project:', error);
                showToast('Lỗi xóa dự án: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Show project details modal
        function showProjectModal(project) {
            const categoryNames = {
                'TreEm': 'Trẻ em', 'YTe': 'Y tế', 'KhanCap': 'Khẩn cấp',
                'GiaoDuc': 'Giáo dục', 'MoiTruong': 'Môi trường', 'CongDong': 'Cộng đồng'
            };
            
            const statusNames = {
                'ongoing': 'Đang thực hiện', 'completed': 'Hoàn thành',
                'paused': 'Tạm dừng', 'cancelled': 'Đã hủy'
            };

            const completionPercentage = Math.round((project.current_amount / project.goal_amount) * 100);

            document.getElementById('modalTitle').textContent = `Chi tiết dự án - ${project.title}`;
            
            document.getElementById('modalBody').innerHTML = `
                <div class="row g-3">
                    <div class="col-12">
                        <div class="project-image-container mb-3">
                            ${project.image_url ? `<img src="${project.image_url}" alt="${project.title}" class="img-fluid rounded" style="max-height: 200px; width: 100%; object-fit: cover;">` : ''}
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <strong>Tên dự án:</strong><br>
                        ${project.title}
                    </div>
                    <div class="col-md-6">
                        <strong>Danh mục:</strong><br>
                        <span class="badge support-type">${categoryNames[project.category] || project.category}</span>
                    </div>
                    
                    <div class="col-md-6">
                        <strong>Trạng thái:</strong><br>
                        <span class="status-badge status-${project.status}">${statusNames[project.status]}</span>
                    </div>
                    <div class="col-md-6">
                        <strong>Tổ chức thực hiện:</strong><br>
                        ${project.organization || 'Chưa xác định'}
                    </div>
                    
                    <div class="col-12">
                        <strong>Mô tả dự án:</strong><br>
                        <div class="p-3 bg-light rounded mt-2" style="white-space: pre-line;">${project.description || project.short_description || 'Không có mô tả'}</div>
                    </div>
                    
                    <div class="col-md-6">
                        <strong>Mục tiêu:</strong><br>
                        ${formatCurrency(project.goal_amount)}
                    </div>
                    <div class="col-md-6">
                        <strong>Đã quyên góp:</strong><br>
                        ${formatCurrency(project.current_amount)} (${completionPercentage}%)
                    </div>
                    
                    <div class="col-12">
                        <strong>Tiến độ:</strong>
                        <div class="stat-progress mt-2">
                            <div class="stat-progress-bar" style="width: ${Math.min(completionPercentage, 100)}%; background: var(--primary-color);"></div>
                        </div>
                    </div>
                    
                    ${project.location ? `
                        <div class="col-md-6">
                            <strong>Địa điểm:</strong><br>
                            ${project.location}
                        </div>
                    ` : ''}
                    
                    ${project.start_date || project.end_date ? `
                        <div class="col-md-6">
                            <strong>Thời gian:</strong><br>
                            ${project.start_date ? formatDate(project.start_date) : 'Chưa xác định'} 
                            ${project.end_date ? ` - ${formatDate(project.end_date)}` : ''}
                        </div>
                    ` : ''}
                    
                    ${project.is_urgent || project.is_featured ? `
                        <div class="col-12">
                            <strong>Đặc biệt:</strong><br>
                            ${project.is_urgent ? '<span class="badge-priority priority-urgent me-2">Khẩn cấp</span>' : ''}
                            ${project.is_featured ? '<span class="badge-priority priority-high">Nổi bật</span>' : ''}
                        </div>
                    ` : ''}
                </div>
                
                <div class="d-flex justify-content-end mt-4 gap-2">
                    <button class="btn btn-outline-primary" onclick="editProject(${project.id})">
                        <i class="fas fa-edit me-2"></i>Chỉnh sửa
                    </button>
                    <button class="btn btn-outline-danger" onclick="deleteProject(${project.id}, '${project.title}'); bootstrap.Modal.getInstance(document.getElementById('supportModal')).hide();">
                        <i class="fas fa-trash me-2"></i>Xóa
                    </button>
                </div>
            `;
            
            new bootstrap.Modal(document.getElementById('supportModal')).show();
        }

        // Image upload functions
        let currentImageFile = null;
        let currentImageUrl = null;

        function initImageUpload() {
            const uploadArea = document.getElementById('imageUploadArea');
            const fileInput = document.getElementById('project_image');
            const uploadContent = document.getElementById('uploadContent');

            if (!uploadArea || !fileInput || !uploadContent) return;

            // Click to upload
            uploadContent.addEventListener('click', () => {
                fileInput.click();
            });

            // File input change
            fileInput.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file && file.type.startsWith('image/')) {
                    handleFileUpload(file);
                }
            });

            // Drag and drop events
            uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadArea.classList.add('dragover');
            });

            uploadArea.addEventListener('dragleave', (e) => {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
            });

            uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
                
                const file = e.dataTransfer.files[0];
                if (file && file.type.startsWith('image/')) {
                    handleFileUpload(file);
                } else {
                    showToast('Vui lòng chọn file ảnh hợp lệ', 'error');
                }
            });
        }

        function handleFileUpload(file) {
            console.log('Handling file upload:', file.name, file.type, file.size);
            
            // Validate file
            if (!validateImageFile(file)) {
                return;
            }

            // Show upload progress and upload to server
            showUploadProgress(file);
        }

        function validateImageFile(file) {
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];

            if (file.size > maxSize) {
                showToast('File quá lớn. Vui lòng chọn file nhỏ hơn 5MB', 'error');
                return false;
            }

            if (!allowedTypes.includes(file.type)) {
                showToast('Chỉ chấp nhận file ảnh (JPG, PNG, GIF)', 'error');
                return false;
            }

            return true;
        }

        function showUploadProgress(file) {
            const uploadArea = document.getElementById('imageUploadArea');
            const uploadContent = document.getElementById('uploadContent');
            
            // Add progress bar
            uploadContent.innerHTML = `
                <i class="fas fa-cloud-upload-alt fa-spin upload-icon"></i>
                <h6>Đang upload ảnh...</h6>
                <p class="small text-muted">Vui lòng đợi...</p>
                <div class="upload-progress">
                    <div class="upload-progress-bar" id="progressBar"></div>
                </div>
            `;

            // Upload to server
            uploadImageToServer(file);
        }

        async function uploadImageToServer(file) {
            try {
                const formData = new FormData();
                formData.append('image', file);

                const response = await fetch('../html/api/upload-image.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                
                console.log('Upload API response:', result);
                
                if (result.success) {
                    currentImageFile = file;
                    
                    // Fix URL path for storage
                    let fixedUrl = result.data.url;
                    if (fixedUrl.startsWith('api/uploads/')) {
                        fixedUrl = '../' + fixedUrl;
                    }
                    
                    currentImageUrl = fixedUrl;
                    
                    console.log('Image URL from API:', result.data.url);
                    console.log('Fixed URL for storage:', fixedUrl);
                    
                    showImagePreview(result.data.url);
                    document.getElementById('imageUploadArea').classList.add('upload-success');
                    showToast('Upload ảnh thành công!', 'success');
                } else {
                    throw new Error(result.error || 'Lỗi upload ảnh');
                }
            } catch (error) {
                console.error('Upload error:', error);
                showToast('Lỗi upload ảnh: ' + error.message, 'error');
                resetImageUpload();
            }
        }

        function showImagePreview(imageUrl) {
            console.log('showImagePreview called with URL:', imageUrl);
            
            const uploadContent = document.getElementById('uploadContent');
            const imagePreview = document.getElementById('imagePreview');
            const previewImage = document.getElementById('previewImage');
            
            console.log('Elements found:', {
                uploadContent: !!uploadContent,
                imagePreview: !!imagePreview,
                previewImage: !!previewImage
            });
            
            if (!uploadContent || !imagePreview || !previewImage) {
                console.error('Missing required elements for image preview');
                return;
            }
            
            // Hide upload content, show preview
            uploadContent.style.display = 'none';
            imagePreview.style.display = 'block';
            
            // Fix URL path - convert to correct relative path
            let finalImageUrl = imageUrl;
            if (imageUrl.startsWith('html/api/uploads/')) {
                finalImageUrl = '../' + imageUrl; // Convert api/uploads/ to ../api/uploads/
            }
            
            // Set preview image source with error handling
            previewImage.onload = function() {
                console.log('Image loaded successfully:', finalImageUrl);
            };
            
            previewImage.onerror = function() {
                console.error('Failed to load image:', finalImageUrl);
                showToast('Không thể hiển thị ảnh đã upload', 'error');
            };
            
            previewImage.src = finalImageUrl;
            
            console.log('Image preview updated:', {
                originalUrl: imageUrl,
                finalUrl: finalImageUrl,
                uploadContentDisplay: uploadContent.style.display,
                imagePreviewDisplay: imagePreview.style.display,
                previewImageSrc: previewImage.src
            });
        }

        function changeImage() {
            document.getElementById('project_image').click();
        }

        function removeImage() {
            if (confirm('Bạn có chắc muốn xóa ảnh này?')) {
                resetImageUpload();
                currentImageFile = null;
                currentImageUrl = null;
                showToast('Đã xóa ảnh', 'info');
            }
        }

        function resetImageUpload() {
            const uploadArea = document.getElementById('imageUploadArea');
            const uploadContent = document.getElementById('uploadContent');
            const imagePreview = document.getElementById('imagePreview');
            
            // Reset classes
            uploadArea.classList.remove('upload-success', 'upload-error');
            
            // Show upload content, hide preview
            uploadContent.style.display = 'block';
            imagePreview.style.display = 'none';
            
            // Reset content
            uploadContent.innerHTML = `
                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                <h6>Kéo thả ảnh vào đây</h6>
                <p>hoặc <span class="upload-link">chọn từ máy tính</span></p>
                <small>Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)<br>
                Ảnh sẽ được tối ưu hóa tự động</small>
            `;
            
            // Reset file input
            document.getElementById('project_image').value = '';
        }
    </script>
</body>
</html>
