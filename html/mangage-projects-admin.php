<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Dự Án - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --primary-light: #42a5f5;
            --secondary-color: #e3f2fd;
            --accent-color: #ff6b35;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --text-primary: #2c3e50;
            --text-secondary: #546e7a;
            --bg-light: #f8fafc;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.15);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.2);
            --border-radius: 12px;
            --border-radius-lg: 16px;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--text-primary);
            min-height: 100vh;
        }

        .admin-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        .admin-header .container {
            position: relative;
            z-index: 2;
        }

        .admin-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }

        .admin-header p {
            font-size: 1.1rem;
            opacity: 0.9;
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

        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border: 1px solid rgba(30, 136, 229, 0.1);
        }

        .form-select, .form-control {
            border: 2px solid #e1e8ed;
            border-radius: var(--border-radius);
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.1);
            outline: none;
        }
        
        .project-card {
            background: white;
            border: none;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--primary-color);
            position: relative;
        }
        
        .project-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .project-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--primary-light) 100%);
        }
        
        .project-image {
            width: 120px;
            height: 90px;
            object-fit: cover;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }

        .project-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .project-organization {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-ongoing { 
            background: linear-gradient(135deg, #e8f5e8 0%, #d4edda 100%); 
            color: #2e7d32; 
            border: 1px solid #a5d6a7;
        }
        .status-completed { 
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); 
            color: #1565c0; 
            border: 1px solid #90caf9;
        }
        .status-paused { 
            background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%); 
            color: #ef6c00; 
            border: 1px solid #ffcc02;
        }
        .status-cancelled { 
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%); 
            color: #c62828; 
            border: 1px solid #ef9a9a;
        }

        .badge-custom {
            background: linear-gradient(135deg, var(--accent-color) 0%, #ff8a50 100%);
            color: white;
            font-size: 0.7rem;
            padding: 0.3rem 0.6rem;
            border-radius: 12px;
            font-weight: 600;
        }

        .badge-urgent {
            background: linear-gradient(135deg, var(--danger-color) 0%, #ff6659 100%);
            animation: pulse 2s infinite;
        }

        .badge-featured {
            background: linear-gradient(135deg, var(--warning-color) 0%, #ffb74d 100%);
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(244, 67, 54, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(244, 67, 54, 0); }
            100% { box-shadow: 0 0 0 0 rgba(244, 67, 54, 0); }
        }

        .progress-container {
            margin: 1rem 0;
        }
        
        .progress-mini {
            height: 6px;
            background: #e8eaf6;
            border-radius: 3px;
            overflow: hidden;
            position: relative;
        }
        
        .progress-mini .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--primary-light) 100%);
            border-radius: 3px;
            transition: width 0.6s ease;
            position: relative;
        }

        .progress-mini .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 40%, rgba(255,255,255,0.3) 50%, transparent 60%);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .amount-info {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #f3f9ff 100%);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin: 1rem 0;
            border: 1px solid rgba(30, 136, 229, 0.2);
        }

        .amount-current {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .amount-goal {
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .completion-percentage {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--success-color);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem;
            border-radius: var(--border-radius);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 45px;
            height: 45px;
        }

        .btn-edit {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-color) 100%);
            transform: scale(1.05);
        }

        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color) 0%, #ff6659 100%);
            color: white;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #d32f2f 0%, var(--danger-color) 100%);
            transform: scale(1.05);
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

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-secondary {
            background: #6c757d;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 600;
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            text-align: center;
            border-top: 4px solid var(--primary-color);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Wizard Modal Styles */
        .wizard-modal {
            border: none;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
        }

        .modal-xl {
            max-width: 1200px;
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
            color: var(--text-primary);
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
            color: var(--text-primary);
            font-weight: 700;
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
        }

        .step-header p {
            color: var(--text-secondary);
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
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-hint {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }

        .funding-preview {
            background: var(--secondary-color);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            border: 1px solid rgba(30, 136, 229, 0.2);
        }

        .funding-preview h6 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .form-options {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            border: 1px solid #e9ecef;
        }

        .form-options h6 {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .custom-checkbox {
            background: white;
            padding: 1rem;
            border-radius: var(--border-radius);
            border: 2px solid #e9ecef;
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
            color: var(--text-secondary);
            font-size: 0.8rem;
        }

        .wizard-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
            margin-top: 2rem;
        }

        .wizard-navigation .btn {
            min-width: 140px;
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
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .upload-content p {
            color: var(--text-secondary);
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
            color: var(--text-secondary);
            font-size: 0.8rem;
        }

        .image-preview {
            position: relative;
            width: 100%;
            height: 250px;
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: var(--border-radius);
        }

        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            opacity: 0;
            transition: opacity 0.3s ease;
            border-radius: var(--border-radius);
        }

        .image-preview:hover .image-overlay {
            opacity: 1;
        }

        .btn-remove-image,
        .btn-change-image {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-remove-image {
            background: var(--danger-color);
            color: white;
        }

        .btn-remove-image:hover {
            background: #d32f2f;
            transform: scale(1.1);
        }

        .btn-change-image {
            background: var(--primary-color);
            color: white;
        }

        .btn-change-image:hover {
            background: var(--primary-dark);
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

        @media (max-width: 768px) {
            .admin-header h1 {
                font-size: 2rem;
            }
            
            .project-card .row {
                flex-direction: column;
            }
            
            .project-image {
                width: 100%;
                height: 200px;
                margin-bottom: 1rem;
            }
            
            .action-buttons {
                flex-direction: row;
                justify-content: center;
                margin-top: 1rem;
            }

            .wizard-content {
                padding: 1.5rem 1rem;
            }

            .wizard-navigation {
                flex-direction: column;
                gap: 1rem;
            }

            .wizard-navigation .btn {
                width: 100%;
            }

            .upload-content {
                padding: 2rem 1rem;
            }

            .upload-icon {
                font-size: 2.5rem;
            }

            .image-preview {
                height: 200px;
            }

            .btn-remove-image,
            .btn-change-image {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Đang xử lý...</span>
            </div>
            <p class="mt-3 mb-0" style="color: var(--primary-color); font-weight: 600;">Đang xử lý...</p>
        </div>
    </div>

    <!-- Header -->
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col">
                    <h1 class="mb-0"><i class="fas fa-tasks me-2"></i>Quản Lý Dự Án</h1>
                    <p class="mb-0 opacity-75">Thêm, sửa, xóa và quản lý các dự án gây quỹ</p>
                </div>
                <div class="col-auto">
                    <a href="manage-support-admin.php" class="btn btn-light me-2">
                        <i class="fas fa-life-ring me-2"></i>Quản lý hỗ trợ
                    </a>
                    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#projectModal" onclick="openAddModal()">
                        <i class="fas fa-plus me-2"></i>Thêm Dự Án Mới
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Statistics Overview -->
        <div class="stats-overview" id="statsOverview" style="display: none;">
            <div class="stat-card">
                <div class="stat-number" id="totalProjects">0</div>
                <div class="stat-label">Tổng dự án</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="ongoingProjects">0</div>
                <div class="stat-label">Đang gây quỹ</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="completedProjects">0</div>
                <div class="stat-label">Hoàn thành</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="totalRaised">0đ</div>
                <div class="stat-label">Tổng quyên góp</div>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="filter-section">
            <div class="row g-3">
            <div class="col-md-3">
                    <label for="categoryFilter" class="form-label">
                        <i class="fas fa-layer-group me-2"></i>Danh mục
                    </label>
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
                    <label for="statusFilter" class="form-label">
                        <i class="fas fa-flag me-2"></i>Trạng thái
                    </label>
                <select class="form-select" id="statusFilter">
                    <option value="">Tất cả trạng thái</option>
                    <option value="ongoing">Đang gây quỹ</option>
                    <option value="completed">Đã hoàn thành</option>
                    <option value="paused">Tạm dừng</option>
                    <option value="cancelled">Đã hủy</option>
                </select>
            </div>
            <div class="col-md-4">
                    <label for="searchInput" class="form-label">
                        <i class="fas fa-search me-2"></i>Tìm kiếm
                    </label>
                    <input type="text" class="form-control" id="searchInput" placeholder="Nhập tên dự án hoặc tổ chức...">
            </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary-custom w-100" onclick="loadProjects()">
                    <i class="fas fa-refresh me-2"></i>Làm mới
                </button>
                </div>
            </div>
        </div>

        <!-- Projects List -->
        <div id="projectsList">
            <!-- Projects will be loaded here -->
        </div>

        <!-- Pagination -->
        <nav id="pagination" style="display: none;">
            <ul class="pagination justify-content-center">
                <!-- Pagination will be generated here -->
            </ul>
        </nav>
    </div>

    <!-- Project Modal -->
    <div class="modal fade" id="projectModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content wizard-modal">
                <button type="button" class="btn-close wizard-close" data-bs-dismiss="modal"></button>
                
                <div class="wizard-container">
                    <!-- Sidebar Steps -->
                    <div class="wizard-sidebar">
                        <div class="wizard-header">
                            <h5 id="modalTitle">Thêm Dự Án Mới</h5>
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
                                    <label for="title" class="form-label">Tên dự án *</label>
                                                <input type="text" class="form-control" id="title" required 
                                                       placeholder="Nhập tên dự án gây quỹ">
                                                <div class="form-hint">Tên dự án sẽ hiển thị công khai</div>
                                </div>
                            </div>
                                        
                            <div class="col-md-4">
                                            <div class="form-group">
                                    <label for="category" class="form-label">Danh mục *</label>
                                    <select class="form-select" id="category" required>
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
                                                <label for="organization" class="form-label">Tổ chức thực hiện</label>
                                                <input type="text" class="form-control" id="organization" 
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
                            <label for="short_description" class="form-label">Mô tả ngắn</label>
                                                <input type="text" class="form-control" id="short_description" maxlength="200" 
                                                       placeholder="Tóm tắt ngắn gọn về dự án (tối đa 200 ký tự)">
                                                <div class="form-hint">Mô tả này sẽ hiển thị trong danh sách dự án</div>
                                            </div>
                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                            <label for="description" class="form-label">Mô tả chi tiết *</label>
                                                <textarea class="form-control" id="description" rows="6" required
                                                          placeholder="Mô tả chi tiết về dự án, mục đích, và tác động dự kiến..."></textarea>
                                                <div class="form-hint">Mô tả càng chi tiết càng thu hút được sự quan tâm</div>
                                            </div>
                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="project_image" class="form-label">Ảnh đại diện dự án</label>
                                                
                                                <!-- Image Upload Area -->
                                                <div class="image-upload-container" id="imageUploadContainer">
                                                    <div class="image-upload-area" id="imageUploadArea">
                                                        <div class="upload-content" id="uploadContent">
                                                            <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                                            <h6>Kéo thả ảnh vào đây</h6>
                                                            <p>hoặc <span class="upload-link">chọn từ máy tính</span></p>
                                                            <small>Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)<br>
                                                            Ảnh sẽ được lưu và tối ưu hóa trên server</small>
                                                        </div>
                                                        
                                                        <!-- Image Preview -->
                                                        <div class="image-preview" id="imagePreview" style="display: none;">
                                                            <img id="previewImage" src="" alt="Preview">
                                                            <div class="image-overlay">
                                                                <button type="button" class="btn-remove-image" onclick="removeImage()">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                                <button type="button" class="btn-change-image" onclick="changeImage()">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <input type="file" id="project_image" name="project_image" 
                                                           accept="image/*" style="display: none;">
                                                    <input type="hidden" id="image_url" name="image_url">
                                                </div>
                                                
                                                <div class="form-hint">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Ảnh đại diện giúp dự án thu hút sự quan tâm từ người quyên góp. 
                                                    Ảnh sẽ được lưu trên server khi bạn hoàn tất tạo dự án.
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
                                    <label for="goal_amount" class="form-label">Mục tiêu (VNĐ) *</label>
                                                <input type="number" class="form-control" id="goal_amount" min="1" required 
                                                       placeholder="100000000">
                                                <div class="form-hint">Số tiền mục tiêu cần đạt được</div>
                                </div>
                            </div>
                                        
                            <div class="col-md-6">
                                            <div class="form-group">
                                    <label for="current_amount" class="form-label">Đã quyên góp (VNĐ)</label>
                                                <input type="number" class="form-control" id="current_amount" min="0" value="0"
                                                       placeholder="0">
                                                <div class="form-hint">Số tiền đã nhận được (nếu có)</div>
                            </div>
                        </div>

                                        <div class="col-12">
                                            <div class="funding-preview">
                                                <h6>Xem trước tiến độ</h6>
                                                <div class="progress-container">
                                                    <div class="progress-mini">
                                                        <div class="progress-bar" id="previewProgress" style="width: 0%"></div>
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
                                    <label for="start_date" class="form-label">Ngày bắt đầu</label>
                                    <input type="date" class="form-control" id="start_date">
                                </div>
                            </div>
                                        
                            <div class="col-md-4">
                                            <div class="form-group">
                                    <label for="end_date" class="form-label">Ngày kết thúc</label>
                                    <input type="date" class="form-control" id="end_date">
                                </div>
                            </div>
                                        
                            <div class="col-md-4">
                                            <div class="form-group">
                                    <label for="status" class="form-label">Trạng thái</label>
                                    <select class="form-select" id="status">
                                        <option value="ongoing">Đang gây quỹ</option>
                                        <option value="completed">Đã hoàn thành</option>
                                        <option value="paused">Tạm dừng</option>
                                        <option value="cancelled">Đã hủy</option>
                                    </select>
                            </div>
                        </div>

                                        <div class="col-12">
                                            <div class="form-group">
                                    <label for="location" class="form-label">Địa điểm</label>
                                                <input type="text" class="form-control" id="location" 
                                                       placeholder="Thành phố, Tỉnh/Thành phố">
                                </div>
                            </div>
                                        
                                        <div class="col-12">
                                            <div class="form-options">
                                                <h6>Tùy chọn đặc biệt</h6>
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <div class="custom-checkbox">
                                    <input type="checkbox" class="form-check-input" id="is_urgent">
                                    <label class="form-check-label" for="is_urgent">
                                                                <i class="fas fa-exclamation-triangle"></i>
                                                                Dự án khẩn cấp
                                                                <small>Hiển thị nhãn khẩn cấp</small>
                                    </label>
                                </div>
                            </div>
                                                    
                                                    <div class="col-md-6">
                                                        <div class="custom-checkbox">
                                    <input type="checkbox" class="form-check-input" id="is_featured">
                                    <label class="form-check-label" for="is_featured">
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
                            <button type="button" class="btn btn-outline-secondary" id="prevBtn" onclick="previousStep()" style="display: none;">
                                <i class="fas fa-arrow-left me-2"></i>Quay lại
                            </button>
                            
                            <button type="button" class="btn btn-primary-custom" id="nextBtn" onclick="nextStep()">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let projects = [];
        let currentPage = 1;
        const itemsPerPage = 10;
        let currentWizardStep = 1;
        const totalWizardSteps = 4;

        // Category names mapping
        const categoryNames = {
            'TreEm': 'Trẻ em',
            'YTe': 'Y tế',
            'KhanCap': 'Khẩn cấp',
            'GiaoDuc': 'Giáo dục',
            'MoiTruong': 'Môi trường',
            'CongDong': 'Cộng đồng'
        };

        // Status names mapping
        const statusNames = {
            'ongoing': 'Đang gây quỹ',
            'completed': 'Đã hoàn thành',
            'paused': 'Tạm dừng',
            'cancelled': 'Đã hủy'
        };

        // Show loading overlay
        function showLoading(show = true) {
            document.getElementById('loadingOverlay').style.display = show ? 'flex' : 'none';
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            // Create toast element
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

        // Format currency
        function formatCurrency(amount) {
            return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
        }

        // Update statistics
        function updateStatistics() {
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
            
            // Show stats overview
            document.getElementById('statsOverview').style.display = 'grid';
        }

        // Wizard functions
        function nextStep() {
            if (currentWizardStep < totalWizardSteps) {
                if (validateCurrentStep()) {
                    currentWizardStep++;
                    updateWizardUI();
                }
            }
        }

        function previousStep() {
            if (currentWizardStep > 1) {
                currentWizardStep--;
                updateWizardUI();
            }
        }

        function goToStep(stepNumber) {
            if (stepNumber >= 1 && stepNumber <= totalWizardSteps) {
                // Validate all previous steps
                let valid = true;
                for (let i = 1; i < stepNumber; i++) {
                    if (!validateStep(i)) {
                        valid = false;
                        break;
                    }
                }
                
                if (valid || stepNumber <= currentWizardStep) {
                    currentWizardStep = stepNumber;
                    updateWizardUI();
                }
            }
        }

        function updateWizardUI() {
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

        function validateCurrentStep() {
            return validateStep(currentWizardStep);
        }

        function validateStep(stepNumber) {
            switch (stepNumber) {
                case 1:
                    const title = document.getElementById('title').value.trim();
                    const category = document.getElementById('category').value;
                    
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
                    const description = document.getElementById('description').value.trim();
                    
                    if (!description) {
                        showToast('Vui lòng nhập mô tả chi tiết', 'error');
                        return false;
                    }
                    // Image is optional, so no validation required
                    return true;

                case 3:
                    const goalAmount = parseFloat(document.getElementById('goal_amount').value);
                    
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
            const goalAmount = parseFloat(document.getElementById('goal_amount').value) || 0;
            const currentAmount = parseFloat(document.getElementById('current_amount').value) || 0;
            
            document.getElementById('previewGoal').textContent = formatCurrency(goalAmount);
            document.getElementById('previewCurrent').textContent = formatCurrency(currentAmount);
            
            const percentage = goalAmount > 0 ? Math.min((currentAmount / goalAmount) * 100, 100) : 0;
            document.getElementById('previewProgress').style.width = percentage + '%';
        }

        function resetWizard() {
            currentWizardStep = 1;
            updateWizardUI();
            document.getElementById('projectForm').reset();
            updateFundingPreview();
            resetImageUpload();
            
            // Clear pending image file
            window.pendingImageFile = null;
            
            // Set default dates
            const today = new Date().toISOString().split('T')[0];
            const nextYear = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
            document.getElementById('start_date').value = today;
            document.getElementById('end_date').value = nextYear;
        }

        // Image upload functions
        function initImageUpload() {
            const uploadArea = document.getElementById('imageUploadArea');
            const fileInput = document.getElementById('project_image');
            const uploadContent = document.getElementById('uploadContent');

            // Click to upload
            uploadContent.addEventListener('click', () => {
                fileInput.click();
            });

            // File input change
            fileInput.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) {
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
                    showToast('Vui lòng chỉ tải lên file ảnh', 'error');
                }
            });
        }

        function handleFileUpload(file) {
            console.log('Handling file upload:', file.name, file.type, file.size);
            
            // Validate file
            if (!validateImageFile(file)) {
                return;
            }

            // Show upload progress simulation
            showUploadProgress(file);
        }

        function validateImageFile(file) {
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];

            if (!allowedTypes.includes(file.type)) {
                showToast('Chỉ hỗ trợ file JPG, PNG, GIF', 'error');
                return false;
            }

            if (file.size > maxSize) {
                showToast('Kích thước file không được vượt quá 5MB', 'error');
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
                <h6>Đang chuẩn bị ảnh...</h6>
                <p class="small text-muted">Ảnh sẽ được upload khi lưu dự án</p>
                <div class="upload-progress">
                    <div class="upload-progress-bar" id="progressBar"></div>
                </div>
            `;

            // Simulate upload progress
            let progress = 0;
            const progressBar = document.getElementById('progressBar');
            
            const interval = setInterval(() => {
                progress += Math.random() * 20 + 10;
                if (progress >= 100) {
                    progress = 100;
                    clearInterval(interval);
                    
                    // Upload complete - show preview
                    setTimeout(() => {
                        showImagePreview(file);
                        uploadArea.classList.add('upload-success');
                        showToast('Đã chọn ảnh! Ảnh sẽ được upload khi lưu dự án.', 'success');
                    }, 300);
                }
                progressBar.style.width = progress + '%';
            }, 150);
        }

        async function showImagePreview(file) {
            try {
                // Store file for later upload and create preview immediately
                const uploadResult = await uploadImageToServer(file);
                
                if (uploadResult.success) {
                    const uploadContent = document.getElementById('uploadContent');
                    const imagePreview = document.getElementById('imagePreview');
                    const previewImage = document.getElementById('previewImage');
                    
                    // Hide upload content, show preview
                    uploadContent.style.display = 'none';
                    imagePreview.style.display = 'block';
                    
                    // Set preview image source to data URL for immediate display
                    previewImage.src = uploadResult.data.url; // This is now a data URL
                    
                    // Store data URL in hidden input (will be replaced with real URL after upload)
                    document.getElementById('image_url').value = uploadResult.data.url;
                    
                    showToast('Đã chọn ảnh! Ảnh sẽ được upload khi lưu dự án.', 'success');
                } else {
                    throw new Error(uploadResult.error || 'Upload failed');
                }
            } catch (error) {
                console.error('Preview error:', error);
                showToast('Lỗi hiển thị ảnh: ' + error.message, 'error');
                resetImageUpload();
            }
        }

        async function uploadImageToServer(file) {
            console.log('uploadImageToServer called with:', file.name, file.type);
            
            // Instead of separate API, we'll store the file data and upload with form
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    console.log('FileReader loaded successfully, data URL length:', e.target.result.length);
                    
                    // Store file data for form submission
                    window.pendingImageFile = {
                        file: file,
                        dataUrl: e.target.result,
                        name: file.name,
                        size: file.size,
                        type: file.type
                    };
                    
                    console.log('Stored pending image file:', window.pendingImageFile.name);
                    
                    resolve({
                        success: true,
                        data: {
                            url: e.target.result,
                            filename: file.name
                        }
                    });
                };
                reader.onerror = (error) => {
                    console.error('FileReader error:', error);
                    resolve({
                        success: false,
                        error: 'Không thể đọc file'
                    });
                };
                reader.readAsDataURL(file);
            });
        }

        async function removeImage() {
            const uploadContent = document.getElementById('uploadContent');
            const imagePreview = document.getElementById('imagePreview');
            const uploadArea = document.getElementById('imageUploadArea');
            const fileInput = document.getElementById('project_image');
            
            // Clear pending file
            window.pendingImageFile = null;
            
            // Reset to upload state
            uploadContent.style.display = 'block';
            imagePreview.style.display = 'none';
            uploadArea.classList.remove('upload-success', 'upload-error');
            fileInput.value = '';
            document.getElementById('image_url').value = '';
            
            // Reset upload content
            uploadContent.innerHTML = `
                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                <h6>Kéo thả ảnh vào đây</h6>
                <p>hoặc <span class="upload-link">chọn từ máy tính</span></p>
                <small>Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)<br>
                Ảnh sẽ được lưu và tối ưu hóa trên server</small>
            `;

            // Re-attach click event listener
            uploadContent.addEventListener('click', () => {
                document.getElementById('project_image').click();
            });
            
            showToast('Đã xóa ảnh', 'info');
        }

        async function deleteImageFromServer(imageUrl) {
            const response = await fetch(`api/delete-image.php?url=${encodeURIComponent(imageUrl)}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            if (!result.success) {
                throw new Error(result.error || 'Delete failed');
            }
            return result;
        }

        async function changeImage() {
            // Clear pending file
            window.pendingImageFile = null;
            
            // Clear current image URL
            document.getElementById('image_url').value = '';
            
            // Trigger file picker
            document.getElementById('project_image').click();
        }

        function resetImageUpload() {
            removeImage();
        }

        function showExistingImage(imageUrl) {
            const uploadContent = document.getElementById('uploadContent');
            const imagePreview = document.getElementById('imagePreview');
            const previewImage = document.getElementById('previewImage');
            
            // Show existing image
            uploadContent.style.display = 'none';
            imagePreview.style.display = 'block';
            
            // Handle different image URL formats
            if (imageUrl.startsWith('http')) {
                // Full URL (external)
                previewImage.src = imageUrl;
            } else if (imageUrl.startsWith('/')) {
                // Absolute path from root
                previewImage.src = imageUrl;
            } else {
                // Relative path - add / prefix
                previewImage.src = '/' + imageUrl;
            }
            
            document.getElementById('image_url').value = imageUrl;
            
            // Clear any pending file
            window.pendingImageFile = null;
        }

        // Load projects from API
        async function loadProjects() {
            try {
                showLoading();
                const response = await fetch('api/projects.php?limit=100');
                const result = await response.json();
                
                if (result.success && result.data) {
                    projects = result.data;
                    updateStatistics();
                    renderProjects();
                } else {
                    throw new Error(result.error || 'Không thể tải dữ liệu');
                }
            } catch (error) {
                console.error('Error loading projects:', error);
                showToast('Lỗi tải dữ liệu: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Filter and render projects
        function renderProjects() {
            const categoryFilter = document.getElementById('categoryFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const searchQuery = document.getElementById('searchInput').value.toLowerCase();

            let filtered = projects.filter(project => {
                const matchesCategory = !categoryFilter || project.category === categoryFilter;
                const matchesStatus = !statusFilter || project.status === statusFilter;
                const matchesSearch = !searchQuery || 
                    project.title.toLowerCase().includes(searchQuery) ||
                    (project.organization && project.organization.toLowerCase().includes(searchQuery));
                
                return matchesCategory && matchesStatus && matchesSearch;
            });

            // Pagination
            const totalPages = Math.ceil(filtered.length / itemsPerPage);
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const projectsToShow = filtered.slice(startIndex, endIndex);

            // Render project cards
            const container = document.getElementById('projectsList');
            if (projectsToShow.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h5 style="color: var(--text-primary); margin-bottom: 1rem;">Không tìm thấy dự án nào</h5>
                        <p style="color: var(--text-secondary);">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
                        <button class="btn btn-primary-custom mt-3" data-bs-toggle="modal" data-bs-target="#projectModal" onclick="openAddModal()">
                            <i class="fas fa-plus me-2"></i>Tạo dự án đầu tiên
                        </button>
                    </div>
                `;
                document.getElementById('pagination').style.display = 'none';
                return;
            }

            container.innerHTML = projectsToShow.map(project => {
                const completionPercentage = Math.round((project.current_amount / project.goal_amount) * 100);
                return `
                    <div class="project-card">
                        <div class="card-body p-4">
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <img src="${project.image_url ? (project.image_url.startsWith('http') ? project.image_url : (project.image_url.startsWith('/') ? project.image_url : '/' + project.image_url)) : 'https://via.placeholder.com/120x90?text=No+Image'}" 
                                         alt="${project.title}" class="project-image"
                                         onerror="this.src='https://via.placeholder.com/120x90?text=No+Image'"
                                         style="object-fit: cover; border-radius: 8px;">
                                </div>
                                <div class="col">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h6 class="project-title">${project.title}</h6>
                                            <div class="project-organization">
                                                <i class="fas fa-building"></i>
                                                ${project.organization || 'Chưa xác định'}
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 mb-2">
                                                <span class="badge bg-secondary rounded-pill">${categoryNames[project.category] || project.category}</span>
                                                <span class="status-badge status-${project.status}">${statusNames[project.status]}</span>
                                                ${project.is_urgent ? '<span class="badge-custom badge-urgent">Khẩn cấp</span>' : ''}
                                                ${project.is_featured ? '<span class="badge-custom badge-featured">Nổi bật</span>' : ''}
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="amount-info">
                                                <div class="amount-current">${formatCurrency(project.current_amount)}</div>
                                                <div class="amount-goal">của ${formatCurrency(project.goal_amount)}</div>
                                                <div class="progress-container">
                                            <div class="progress-mini">
                                                <div class="progress-bar" style="width: ${Math.min(completionPercentage, 100)}%"></div>
                                            </div>
                                                </div>
                                                <div class="completion-percentage">
                                                    <i class="fas fa-chart-line"></i>
                                                    ${completionPercentage}% hoàn thành
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <div class="action-buttons">
                                        <button class="btn btn-action btn-edit" onclick="editProject(${project.id})" title="Chỉnh sửa">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-action btn-delete" onclick="deleteProject(${project.id}, '${project.title}')" title="Xóa">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Render pagination
            if (totalPages > 1) {
                renderPagination(totalPages);
                document.getElementById('pagination').style.display = 'block';
            } else {
                document.getElementById('pagination').style.display = 'none';
            }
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
            if (page < 1 || page > Math.ceil(projects.length / itemsPerPage)) return;
            currentPage = page;
            renderProjects();
        }

        // Open add modal
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Thêm Dự Án Mới';
            resetWizard();
        }

        // Edit project
        async function editProject(id) {
            try {
                showLoading();
                const response = await fetch(`api/projects.php?id=${id}`);
                const result = await response.json();
                
                if (result.success && result.data) {
                    const project = result.data;
                    
                    document.getElementById('modalTitle').textContent = 'Sửa Dự Án';
                    document.getElementById('projectId').value = project.id;
                    document.getElementById('title').value = project.title;
                    document.getElementById('category').value = project.category;
                    document.getElementById('short_description').value = project.short_description || '';
                    document.getElementById('description').value = project.description;
                    document.getElementById('goal_amount').value = project.goal_amount;
                    document.getElementById('current_amount').value = project.current_amount;
                    document.getElementById('organization').value = project.organization || '';
                    
                    // Handle existing image
                    if (project.image_url) {
                        showExistingImage(project.image_url);
                    } else {
                        resetImageUpload();
                    }
                    
                    document.getElementById('start_date').value = project.start_date;
                    document.getElementById('end_date').value = project.end_date;
                    document.getElementById('status').value = project.status;
                    document.getElementById('location').value = project.location || '';
                    document.getElementById('is_urgent').checked = project.is_urgent;
                    document.getElementById('is_featured').checked = project.is_featured;
                    
                    // Reset wizard for edit mode
                    currentWizardStep = 1;
                    updateWizardUI();
                    updateFundingPreview();
                    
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

        // Save project
        async function saveProject() {
            // Validate all steps before saving
            for (let i = 1; i <= totalWizardSteps; i++) {
                if (!validateStep(i)) {
                    goToStep(i);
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

            try {
                showLoading();
                
                // Create FormData for file upload (like community.php)
                const formData = new FormData();
                
                // Add all form fields
                formData.append('action', isEdit ? 'update_project' : 'create_project');
                if (isEdit) formData.append('project_id', projectId);
                
                formData.append('title', document.getElementById('title').value);
                formData.append('category', document.getElementById('category').value);
                formData.append('short_description', document.getElementById('short_description').value);
                formData.append('description', document.getElementById('description').value);
                formData.append('goal_amount', document.getElementById('goal_amount').value);
                formData.append('current_amount', document.getElementById('current_amount').value || '0');
                formData.append('organization', document.getElementById('organization').value);
                formData.append('start_date', document.getElementById('start_date').value);
                formData.append('end_date', document.getElementById('end_date').value);
                formData.append('status', document.getElementById('status').value);
                formData.append('location', document.getElementById('location').value);
                formData.append('is_urgent', document.getElementById('is_urgent').checked ? '1' : '0');
                formData.append('is_featured', document.getElementById('is_featured').checked ? '1' : '0');
                
                // Add image file if exists
                if (window.pendingImageFile && window.pendingImageFile.file) {
                    formData.append('project_image', window.pendingImageFile.file);
                } else {
                    // If there's an existing image URL (not data URL), keep it
                    const currentImageUrl = document.getElementById('image_url').value;
                    if (currentImageUrl && !currentImageUrl.startsWith('data:')) {
                        formData.append('existing_image_url', currentImageUrl);
                    }
                }

                const response = await fetch('api/project-handler.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                
                if (result.success) {
                    showToast(isEdit ? 'Cập nhật dự án thành công!' : 'Thêm dự án thành công!');
                    bootstrap.Modal.getInstance(document.getElementById('projectModal')).hide();
                    resetWizard();
                    // Clear pending image
                    window.pendingImageFile = null;
                    loadProjects();
                } else {
                    throw new Error(result.error || 'Có lỗi xảy ra');
                }
            } catch (error) {
                console.error('Error saving project:', error);
                showToast('Lỗi lưu dự án: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Delete project
        async function deleteProject(id, title) {
            if (!confirm(`Bạn có chắc muốn xóa dự án "${title}"?`)) {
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
                    loadProjects();
                } else {
                    throw new Error(result.error || 'Có lỗi xảy ra');
                }
            } catch (error) {
                console.error('Error deleting project:', error);
                showToast('Lỗi xóa dự án: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Load projects on page load
            loadProjects();

            // Filter event listeners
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

            // Wizard step click handlers
            document.querySelectorAll('.wizard-step').forEach(step => {
                step.addEventListener('click', () => {
                    const stepNumber = parseInt(step.dataset.step);
                    goToStep(stepNumber);
                });
            });

            // Funding preview update
            document.getElementById('goal_amount').addEventListener('input', updateFundingPreview);
            document.getElementById('current_amount').addEventListener('input', updateFundingPreview);

            // Initialize wizard on modal show
            document.getElementById('projectModal').addEventListener('show.bs.modal', () => {
                setTimeout(() => {
                    updateWizardUI();
                    updateFundingPreview();
                }, 100);
            });

            // Initialize image upload
            initImageUpload();

            // Handle form submission with Enter key
            document.getElementById('projectForm').addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (currentWizardStep < totalWizardSteps) {
                        nextStep();
                    } else {
                        saveProject();
                    }
                }
            });
        });
    </script>
</body>
</html>
