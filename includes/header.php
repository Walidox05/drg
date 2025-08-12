<?php
require_once 'includes/functions.php';
requireLogin(); // Enable authentication check

// Force French language only
$language = 'fr';
$_SESSION['language'] = 'fr';
$theme = $_SESSION['theme'] ?? 'light';

// Charger le thème depuis la base de données si l'utilisateur est connecté
if (isset($_SESSION['user_id'])) {
    try {
        $sql = "SELECT theme FROM utilisateurs WHERE id = ?";
        $userTheme = fetchOne($sql, [$_SESSION['user_id']]);
        if ($userTheme && $userTheme['theme']) {
            $theme = $userTheme['theme'];
            $_SESSION['theme'] = $theme;
        }
    } catch (Exception $e) {
        // En cas d'erreur, utiliser le thème par défaut
        $theme = $_SESSION['theme'] ?? 'light';
    }
}

// Force LTR direction (French only)
$isRTL = false;
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, maximum-scale=1.0, minimum-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    
    <!-- Script pour éviter le flash blanc en mode sombre -->
    <script>
        (function() {
            // Récupérer le thème depuis localStorage ou sessionStorage
            let theme = localStorage.getItem('theme') || sessionStorage.getItem('theme') || '<?php echo $theme; ?>';
            
            // Appliquer le thème immédiatement
            document.documentElement.setAttribute('data-theme', theme);
            
            // Ajouter une classe pour masquer le contenu jusqu'à ce que le thème soit appliqué
            document.documentElement.classList.add('theme-loading');
            
            // Masquer le body pendant le chargement du thème
            document.body.style.visibility = 'hidden';
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.1s ease';
        })();
    </script>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@4.0.0/dist/chart.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.0.0/dist/chart.min.js"></script>
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            
            /* Light theme variables */
            --bg-primary: #f8f9fa;
            --bg-secondary: #ffffff;
            --bg-tertiary: #e9ecef;
            --text-primary: #212529;
            --text-secondary: #6c757d;
            --border-color: #dee2e6;
            --card-bg: #ffffff;
            --sidebar-bg: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            --navbar-bg: #ffffff;
            --shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        [data-theme="dark"] {
            /* Dark theme variables */
            --bg-primary: #1a1a1a;
            --bg-secondary: #2d2d2d;
            --bg-tertiary: #404040;
            --text-primary: #ffffff;
            --text-secondary: #b0b0b0;
            --border-color: #404040;
            --card-bg: #2d2d2d;
            --sidebar-bg: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 100%);
            --navbar-bg: #2d2d2d;
            --shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.3);
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.3s ease;
        }
        
        /* Styles pour éviter le flash blanc */
        .theme-loading {
            background-color: var(--bg-primary);
        }
        
        /* Masquer le contenu pendant le chargement du thème */
        body[style*="visibility: hidden"] {
            background-color: var(--bg-primary) !important;
        }
        
        .sidebar {
            background: var(--sidebar-bg);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            width: 250px;
            padding: 0;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.1);
        }
        
        .sidebar .nav {
            padding: 1rem 0;
        }
        
        .sidebar .nav-item {
            margin: 0;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            text-decoration: none;
            border: none;
            background: transparent;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            text-decoration: none;
        }
        
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            border-left: 3px solid white;
        }
        
        .sidebar .nav-link i {
            width: 1.5rem;
            text-align: center;
            font-size: 1.1rem;
        }
        
        .sidebar .nav-link span {
            font-weight: 500;
        }
        

        
        .sidebar.collapsed {
            width: 70px;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            text-align: center;
            color: white;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h4 {
            margin: 0;
            font-weight: 600;
        }
        
        .sidebar-header.collapsed h4 {
            display: none;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            padding: 1rem 1.5rem;
            border-radius: 0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .nav-link:hover {
            color: white !important;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .nav-link.active {
            color: white !important;
            background-color: rgba(255, 255, 255, 0.2);
            border-left: 4px solid white;
        }
        
        .nav-link i {
            width: 20px;
            text-align: center;
        }
        
        .sidebar.collapsed .nav-link span {
            display: none;
        }
        
        .main-content {
            margin-left: 250px;
            transition: all 0.3s ease;
            min-height: 100vh;
            background-color: var(--bg-primary);
        }
        

        

        
        .top-navbar {
            background-color: var(--navbar-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 2rem;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--text-primary);
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.3s ease;
        }
        
        .toggle-sidebar:hover {
            background-color: var(--bg-tertiary);
        }
        
        .content-wrapper {
            padding: 2rem;
        }
        
        .card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }
        
        .card-header {
            background-color: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
        }
        
        .stats-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stats-icon.sales {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stats-icon.profit {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .stats-icon.stock {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .stats-icon.credits {
            background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
        }
        
        .table {
            background-color: var(--card-bg);
            color: var(--text-primary);
        }
        
        .table th {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        .table td {
            border-color: var(--border-color);
        }
        
        .form-control, .form-select {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        .form-control:focus, .form-select:focus {
            background-color: var(--bg-secondary);
            border-color: var(--primary-color);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn {
            transition: all 0.3s ease;
        }
        
        .alert {
            border: 1px solid var(--border-color);
        }
        
        .modal-content {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
        }
        
        .modal-header {
            background-color: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-footer {
            background-color: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
        }
        
        .dropdown-menu {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
        }
        
        .dropdown-item {
            color: var(--text-primary);
        }
        
        .dropdown-item:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .list-group-item {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        .list-group-item:hover {
            background-color: var(--bg-tertiary);
        }
        
        .badge {
            color: var(--text-primary);
        }
        
        .text-muted {
            color: var(--text-secondary) !important;
        }
        
        /* Dark mode specific adjustments */
        [data-theme="dark"] .text-muted {
            color: #b0b0b0 !important;
        }
        
        [data-theme="dark"] .bg-light {
            background-color: var(--bg-secondary) !important;
        }
        
        [data-theme="dark"] .border {
            border-color: var(--border-color) !important;
        }
        
        [data-theme="dark"] .border-light {
            border-color: var(--border-color) !important;
        }
        
        /* Additional dark mode styles for complete coverage */
        [data-theme="dark"] .bg-white {
            background-color: var(--card-bg) !important;
        }
        
        [data-theme="dark"] .bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        [data-theme="dark"] .bg-success {
            background-color: var(--success-color) !important;
        }
        
        [data-theme="dark"] .bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        [data-theme="dark"] .bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        [data-theme="dark"] .bg-info {
            background-color: var(--info-color) !important;
        }
        
        [data-theme="dark"] .text-dark {
            color: var(--text-primary) !important;
        }
        
        [data-theme="dark"] .text-light {
            color: var(--text-secondary) !important;
        }
        
        [data-theme="dark"] .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        [data-theme="dark"] .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        [data-theme="dark"] .btn-outline-secondary {
            color: var(--text-secondary);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .btn-outline-secondary:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .btn-outline-success {
            color: var(--success-color);
            border-color: var(--success-color);
        }
        
        [data-theme="dark"] .btn-outline-success:hover {
            background-color: var(--success-color);
            color: white;
        }
        
        [data-theme="dark"] .btn-outline-warning {
            color: var(--warning-color);
            border-color: var(--warning-color);
        }
        
        [data-theme="dark"] .btn-outline-warning:hover {
            background-color: var(--warning-color);
            color: white;
        }
        
        [data-theme="dark"] .btn-outline-danger {
            color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        [data-theme="dark"] .btn-outline-danger:hover {
            background-color: var(--danger-color);
            color: white;
        }
        
        [data-theme="dark"] .btn-outline-info {
            color: var(--info-color);
            border-color: var(--info-color);
        }
        
        [data-theme="dark"] .btn-outline-info:hover {
            background-color: var(--info-color);
            color: white;
        }
        
        /* Form elements */
        [data-theme="dark"] .form-control::placeholder {
            color: var(--text-secondary);
        }
        
        [data-theme="dark"] .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23b0b0b0' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m1 6 7 7 7-7'/%3e%3c/svg%3e");
        }
        
        /* Table styles */
        [data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > td {
            background-color: var(--bg-tertiary);
        }
        
        [data-theme="dark"] .table-hover > tbody > tr:hover > td {
            background-color: var(--bg-tertiary);
        }
        
        /* Card styles */
        [data-theme="dark"] .card-body {
            background-color: var(--card-bg);
        }
        
        /* Alert styles */
        [data-theme="dark"] .alert-primary {
            background-color: rgba(102, 126, 234, 0.2);
            border-color: var(--primary-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            border-color: var(--success-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .alert-warning {
            background-color: rgba(255, 193, 7, 0.2);
            border-color: var(--warning-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .alert-danger {
            background-color: rgba(220, 53, 69, 0.2);
            border-color: var(--danger-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .alert-info {
            background-color: rgba(23, 162, 184, 0.2);
            border-color: var(--info-color);
            color: var(--text-primary);
        }
        
        /* Badge styles */
        [data-theme="dark"] .badge.bg-light {
            background-color: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
        }
        
        [data-theme="dark"] .badge.bg-secondary {
            background-color: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
        }
        
        /* Progress bar */
        [data-theme="dark"] .progress {
            background-color: var(--bg-tertiary);
        }
        
        /* Pagination */
        [data-theme="dark"] .page-link {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .page-link:hover {
            background-color: var(--bg-tertiary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        [data-theme="dark"] .page-item.disabled .page-link {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-secondary);
        }
        
        /* Nav tabs */
        [data-theme="dark"] .nav-tabs {
            border-bottom-color: var(--border-color);
        }
        
        [data-theme="dark"] .nav-tabs .nav-link {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .nav-tabs .nav-link:hover {
            background-color: var(--bg-tertiary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .nav-tabs .nav-link.active {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        /* Accordion */
        [data-theme="dark"] .accordion-item {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .accordion-button {
            background-color: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .accordion-button:not(.collapsed) {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .accordion-button::after {
            filter: invert(1);
        }
        
        /* Tooltip */
        [data-theme="dark"] .tooltip-inner {
            background-color: var(--card-bg);
            color: var(--text-primary);
        }
        
        /* Popover */
        [data-theme="dark"] .popover {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .popover-header {
            background-color: var(--bg-secondary);
            border-bottom-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .popover-body {
            color: var(--text-primary);
        }
        
        /* Breadcrumb */
        [data-theme="dark"] .breadcrumb-item + .breadcrumb-item::before {
            color: var(--text-secondary);
        }
        
        /* Close button */
        [data-theme="dark"] .btn-close {
            filter: invert(1);
        }
        
        /* Input group */
        [data-theme="dark"] .input-group-text {
            background-color: var(--bg-tertiary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        /* List group */
        [data-theme="dark"] .list-group {
            background-color: var(--card-bg);
        }
        
        /* Spinner */
        [data-theme="dark"] .spinner-border {
            color: var(--primary-color);
        }
        
        /* Offcanvas */
        [data-theme="dark"] .offcanvas {
            background-color: var(--card-bg);
        }
        
        [data-theme="dark"] .offcanvas-header {
            background-color: var(--bg-secondary);
            border-bottom-color: var(--border-color);
        }
        
        /* Toast */
        [data-theme="dark"] .toast {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .toast-header {
            background-color: var(--bg-secondary);
            border-bottom-color: var(--border-color);
            color: var(--text-primary);
        }
        
        /* User avatar */
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .user-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        /* User info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-left: auto;
        }
        
        .user-info .dropdown {
            position: relative;
        }
        
        .user-info .dropdown-toggle {
            display: flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            background: transparent;
            border: 1px solid transparent;
        }
        
        .user-info .dropdown-toggle:hover {
            background-color: var(--bg-tertiary);
            border-color: var(--border-color);
        }
        
        .user-info .dropdown-menu {
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            min-width: 200px;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border: 1px solid var(--border-color);
            background-color: var(--card-bg);
        }
        
        .user-info .dropdown-item {
            padding: 0.75rem 1rem;
            color: var(--text-primary);
            transition: all 0.3s ease;
        }
        
        .user-info .dropdown-item:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .user-info .dropdown-divider {
            border-color: var(--border-color);
            margin: 0.5rem 0;
        }
        
        /* Chart.js dark mode support */
        [data-theme="dark"] canvas {
            filter: invert(0.9) hue-rotate(180deg);
        }
        
        /* Custom scrollbar for dark mode */
        [data-theme="dark"] ::-webkit-scrollbar {
            width: 8px;
        }
        
        [data-theme="dark"] ::-webkit-scrollbar-track {
            background: var(--bg-primary);
        }
        
        [data-theme="dark"] ::-webkit-scrollbar-thumb {
            background: var(--bg-tertiary);
            border-radius: 4px;
        }
        
        [data-theme="dark"] ::-webkit-scrollbar-thumb:hover {
            background: var(--border-color);
        }
        
        /* Fix for Bootstrap components */
        [data-theme="dark"] .btn-link {
            color: var(--primary-color);
        }
        
        [data-theme="dark"] .btn-link:hover {
            color: var(--primary-color);
            opacity: 0.8;
        }
        

        
        /* Dark mode fixes for user info dropdown */
        [data-theme="dark"] .user-info .dropdown-toggle {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .user-info .dropdown-toggle:hover {
            background-color: var(--bg-tertiary);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .user-info .dropdown-menu {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
        }
        
        [data-theme="dark"] .user-info .dropdown-item {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .user-info .dropdown-item:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .user-info .dropdown-divider {
            border-color: var(--border-color);
        }
        
        /* Dark mode fixes for top navbar */
        [data-theme="dark"] .top-navbar {
            background-color: var(--navbar-bg);
            border-bottom-color: var(--border-color);
        }
        
        [data-theme="dark"] .toggle-sidebar {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .toggle-sidebar:hover {
            background-color: var(--bg-tertiary);
        }
        
        /* Dark mode fixes for sidebar */
        [data-theme="dark"] .sidebar {
            background: var(--sidebar-bg);
        }
        
        [data-theme="dark"] .sidebar-header {
            border-bottom-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Dark mode fixes for main content */
        [data-theme="dark"] .main-content {
            background-color: var(--bg-primary);
        }
        
        /* Dark mode fixes for cards */
        [data-theme="dark"] .card {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .card-header {
            background-color: var(--bg-secondary);
            border-bottom-color: var(--border-color);
        }
        
        [data-theme="dark"] .card-body {
            background-color: var(--card-bg);
            color: var(--text-primary);
        }
        
        /* Dark mode fixes for tables */
        [data-theme="dark"] .table {
            background-color: var(--card-bg);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .table th {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .table td {
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        /* Dark mode fixes for forms */
        [data-theme="dark"] .form-control,
        [data-theme="dark"] .form-select {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .form-control:focus,
        [data-theme="dark"] .form-select:focus {
            background-color: var(--bg-secondary);
            border-color: var(--primary-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .form-label {
            color: var(--text-primary);
        }
        
        /* Dark mode fixes for buttons */
        [data-theme="dark"] .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        [data-theme="dark"] .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        [data-theme="dark"] .btn-outline-secondary {
            color: var(--text-secondary);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .btn-outline-secondary:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        /* Dark mode fixes for badges */
        [data-theme="dark"] .badge {
            color: white !important;
        }
        
        [data-theme="dark"] .badge.bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-success {
            background-color: var(--success-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-info {
            background-color: var(--info-color) !important;
        }
        
        /* Dark mode fixes for text colors */
        [data-theme="dark"] .text-muted {
            color: var(--text-secondary) !important;
        }
        
        [data-theme="dark"] .text-primary {
            color: var(--primary-color) !important;
        }
        
        /* Dark mode fixes for modals */
        [data-theme="dark"] .modal-content {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .modal-header {
            background-color: var(--bg-secondary);
            border-bottom-color: var(--border-color);
        }
        
        [data-theme="dark"] .modal-body {
            background-color: var(--card-bg);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .modal-footer {
            background-color: var(--bg-secondary);
            border-top-color: var(--border-color);
        }
        
        [data-theme="dark"] .modal-title {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .btn-close {
            filter: invert(1);
        }
        
        /* Dark mode fixes for alerts */
        [data-theme="dark"] .alert {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border-color: var(--success-color);
            color: var(--success-color);
        }
        
        [data-theme="dark"] .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            border-color: var(--danger-color);
            color: var(--danger-color);
        }
        
        [data-theme="dark"] .alert-warning {
            background-color: rgba(255, 193, 7, 0.1);
            border-color: var(--warning-color);
            color: var(--warning-color);
        }
        
        [data-theme="dark"] .alert-info {
            background-color: rgba(23, 162, 184, 0.1);
            border-color: var(--info-color);
            color: var(--info-color);
        }
        
        /* Dark mode fixes for statistics cards */
        [data-theme="dark"] .stats-card {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .stats-card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.4);
        }
        
        /* Dark mode fixes for list groups */
        [data-theme="dark"] .list-group {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .list-group-item {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .list-group-item:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        /* Dark mode fixes for dropdowns */
        [data-theme="dark"] .dropdown-menu {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
        }
        
        [data-theme="dark"] .dropdown-item {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .dropdown-item:hover {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .dropdown-divider {
            border-color: var(--border-color);
        }
        
        /* Dark mode fixes for pagination */
        [data-theme="dark"] .page-link {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .page-link:hover {
            background-color: var(--bg-tertiary);
            border-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        /* Dark mode fixes for tooltips */
        [data-theme="dark"] .tooltip-inner {
            background-color: var(--card-bg);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .tooltip.bs-tooltip-top .tooltip-arrow::before {
            border-top-color: var(--card-bg);
        }
        
        [data-theme="dark"] .tooltip.bs-tooltip-bottom .tooltip-arrow::before {
            border-bottom-color: var(--card-bg);
        }
        
        [data-theme="dark"] .tooltip.bs-tooltip-start .tooltip-arrow::before {
            border-left-color: var(--card-bg);
        }
        
        [data-theme="dark"] .tooltip.bs-tooltip-end .tooltip-arrow::before {
            border-right-color: var(--card-bg);
        }
        
        /* Dark mode fixes for popovers */
        [data-theme="dark"] .popover {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }
        
        [data-theme="dark"] .popover-header {
            background-color: var(--bg-secondary);
            border-bottom-color: var(--border-color);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .popover-body {
            color: var(--text-primary);
        }
        
        /* Dark mode fixes for progress bars */
        [data-theme="dark"] .progress {
            background-color: var(--bg-tertiary);
        }
        
        /* Dark mode fixes for breadcrumbs */
        [data-theme="dark"] .breadcrumb {
            background-color: var(--card-bg);
        }
        
        [data-theme="dark"] .breadcrumb-item + .breadcrumb-item::before {
            color: var(--text-secondary);
        }
        
        /* Dark mode fixes for code blocks */
        [data-theme="dark"] code {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        [data-theme="dark"] pre {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
            border-color: var(--border-color);
        }
        
        /* Fix for form validation */
        [data-theme="dark"] .form-control.is-valid {
            border-color: var(--success-color);
        }
        
        [data-theme="dark"] .form-control.is-invalid {
            border-color: var(--danger-color);
        }
        
        /* Fix for disabled elements */
        [data-theme="dark"] .form-control:disabled {
            background-color: var(--bg-tertiary);
            color: var(--text-secondary);
        }
        
        /* Fix for readonly elements */
        [data-theme="dark"] .form-control[readonly] {
            background-color: var(--bg-tertiary);
            color: var(--text-secondary);
        }
        
        /* Additional fixes for Bootstrap components */
        [data-theme="dark"] .card.bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        [data-theme="dark"] .card.bg-success {
            background-color: var(--success-color) !important;
        }
        
        [data-theme="dark"] .card.bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        [data-theme="dark"] .card.bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        [data-theme="dark"] .card.bg-info {
            background-color: var(--info-color) !important;
        }
        
        [data-theme="dark"] .card.bg-secondary {
            background-color: var(--bg-tertiary) !important;
        }
        
        [data-theme="dark"] .card.bg-light {
            background-color: var(--bg-secondary) !important;
        }
        
        [data-theme="dark"] .card.bg-dark {
            background-color: var(--bg-primary) !important;
        }
        
        /* Fix for text colors in cards */
        [data-theme="dark"] .card.text-white {
            color: white !important;
        }
        
        [data-theme="dark"] .card.text-dark {
            color: var(--text-primary) !important;
        }
        
        /* Fix for badges */
        [data-theme="dark"] .badge.bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-success {
            background-color: var(--success-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        [data-theme="dark"] .badge.bg-info {
            background-color: var(--info-color) !important;
        }
        
        /* Fix for text colors */
        [data-theme="dark"] .text-primary {
            color: var(--primary-color) !important;
        }
        
        [data-theme="dark"] .text-success {
            color: var(--success-color) !important;
        }
        
        [data-theme="dark"] .text-warning {
            color: var(--warning-color) !important;
        }
        
        [data-theme="dark"] .text-danger {
            color: var(--danger-color) !important;
        }
        
        [data-theme="dark"] .text-info {
            color: var(--info-color) !important;
        }
        
        /* Fix for background colors */
        [data-theme="dark"] .bg-secondary {
            background-color: var(--bg-tertiary) !important;
        }
        
        [data-theme="dark"] .bg-dark {
            background-color: var(--bg-primary) !important;
        }
        
        /* Fix for borders */
        [data-theme="dark"] .border-primary {
            border-color: var(--primary-color) !important;
        }
        
        [data-theme="dark"] .border-success {
            border-color: var(--success-color) !important;
        }
        
        [data-theme="dark"] .border-warning {
            border-color: var(--warning-color) !important;
        }
        
        [data-theme="dark"] .border-danger {
            border-color: var(--danger-color) !important;
        }
        
        [data-theme="dark"] .border-info {
            border-color: var(--info-color) !important;
        }
        
        /* Fix for shadows */
        [data-theme="dark"] .shadow {
            box-shadow: var(--shadow) !important;
        }
        
        [data-theme="dark"] .shadow-sm {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
        }
        
        [data-theme="dark"] .shadow-lg {
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175) !important;
        }
        
        /* Fix for opacity */
        [data-theme="dark"] .opacity-75 {
            opacity: 0.75 !important;
        }
        
        [data-theme="dark"] .opacity-50 {
            opacity: 0.5 !important;
        }
        
        /* Fix for gradients */
        [data-theme="dark"] .bg-gradient {
            background-image: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%) !important;
        }
        
        /* Fix for utilities */
        [data-theme="dark"] .bg-transparent {
            background-color: transparent !important;
        }
        
        [data-theme="dark"] .text-reset {
            color: inherit !important;
        }
        
        /* Fix for focus states */
        [data-theme="dark"] .focus-ring {
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
        }
        
        /* Fix for active states */
        [data-theme="dark"] .active {
            background-color: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
        }
        
        /* Fix for disabled states */
        [data-theme="dark"] .disabled {
            opacity: 0.6 !important;
        }
        
        /* Fix for loading states */
        [data-theme="dark"] .loading {
            background-color: var(--bg-tertiary) !important;
        }
        
        /* Fix for hover states */
        [data-theme="dark"] .hover\:bg-gray-100:hover {
            background-color: var(--bg-tertiary) !important;
        }
        
        /* Fix for focus states */
        [data-theme="dark"] .focus\:bg-gray-100:focus {
            background-color: var(--bg-tertiary) !important;
        }
        
        /* Fix for active states */
        [data-theme="dark"] .active\:bg-gray-200:active {
            background-color: var(--bg-tertiary) !important;
        }
        
        /* Fix for selected states */
        [data-theme="dark"] .selected {
            background-color: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
        }
        
        /* Fix for highlighted states */
        [data-theme="dark"] .highlighted {
            background-color: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
        }
        
        /* Fix for error states */
        [data-theme="dark"] .error {
            background-color: rgba(220, 53, 69, 0.1) !important;
            border-color: var(--danger-color) !important;
            color: var(--danger-color) !important;
        }
        
        /* Fix for success states */
        [data-theme="dark"] .success {
            background-color: rgba(40, 167, 69, 0.1) !important;
            border-color: var(--success-color) !important;
            color: var(--success-color) !important;
        }
        
        /* Fix for warning states */
        [data-theme="dark"] .warning {
            background-color: rgba(255, 193, 7, 0.1) !important;
            border-color: var(--warning-color) !important;
            color: var(--warning-color) !important;
        }
        
        /* Fix for info states */
        [data-theme="dark"] .info {
            background-color: rgba(23, 162, 184, 0.1) !important;
            border-color: var(--info-color) !important;
            color: var(--info-color) !important;
        }
        
        /* Theme toggle in dropdown */
        .theme-toggle-item {
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .theme-toggle-item:hover {
            background-color: var(--bg-tertiary);
            transform: translateX(2px);
        }
        
        .theme-toggle-item i {
            transition: all 0.3s ease;
            width: 16px;
            text-align: center;
        }
        
        /* Dark mode specific styles for theme toggle in dropdown */
        [data-theme="dark"] .theme-toggle-item:hover {
            background-color: var(--bg-tertiary);
        }
        
        /* Sidebar simple pour mobile */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: -200px;
                width: 200px;
                height: 100vh;
                background: #2c3e50;
                z-index: 9999;
                transition: left 0.3s ease;
                overflow-y: auto;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            /* Styles du sidebar mobile */
            .sidebar .sidebar-header {
                padding: 15px;
                text-align: center;
                background: #1a252f;
                border-bottom: 2px solid #34495e;
            }
            
            .sidebar .sidebar-header h4 {
                color: white;
                font-size: 20px;
                margin: 0;
            }
            
            .sidebar .nav {
                padding: 15px 0;
            }
            
            .sidebar .nav-item {
                margin: 0;
            }
            
            .sidebar .nav-link {
                padding: 12px;
                margin: 5px 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                background: #34495e;
                border-radius: 8px;
                text-decoration: none;
                transition: all 0.3s ease;
                min-height: 45px;
            }
            
            .sidebar .nav-link:hover {
                background: #3498db;
                transform: scale(1.05);
            }
            
            .sidebar .nav-link.active {
                background: #e74c3c;
            }
            
            .sidebar .nav-link i {
                font-size: 20px;
                width: 25px;
                text-align: center;
            }
            
            .sidebar .nav-link span {
                display: none;
            }
            

            

            
            .main-content {
                margin-left: 0;
                width: 100%;
                transition: margin-left 0.3s ease;
            }
            
            .main-content.sidebar-open {
                margin-left: 200px;
                width: calc(100% - 200px);
            }
            
            .top-navbar {
                padding: 0.75rem 1rem;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            
            .page-title {
                font-size: 1.1rem;
                margin: 0;
            }
            
            .user-info .dropdown-toggle {
                padding: 0.5rem;
                font-size: 0.9rem;
            }
            
            .user-info .dropdown-toggle span {
                display: none;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }
            
            /* Bouton hamburger simple pour mobile */
            .toggle-sidebar {
                display: block;
                padding: 12px;
                font-size: 18px;
                background: #3498db;
                border: none;
                border-radius: 8px;
                color: white;
                cursor: pointer;
            }
            
            .toggle-sidebar:hover {
                background: #2980b9;
            }
            
            .content-wrapper {
                padding: 1rem;
            }
            
            .card {
                margin-bottom: 1rem;
            }
            
            .card-header {
                padding: 0.75rem 1rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .table-responsive {
                font-size: 0.85rem;
            }
            
            .table th,
            .table td {
                padding: 0.5rem 0.25rem;
                white-space: nowrap;
            }
            
            .btn {
                padding: 0.375rem 0.75rem;
                font-size: 0.875rem;
            }
            
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.8rem;
            }
            
            .form-control,
            .form-select {
                font-size: 0.9rem;
                padding: 0.5rem 0.75rem;
            }
            
            .modal-dialog {
                margin: 0.5rem;
                max-width: calc(100% - 1rem);
            }
            
            .modal-content {
                border-radius: 0.5rem;
            }
            
            .modal-header {
                padding: 1rem;
            }
            
            .modal-body {
                padding: 1rem;
            }
            
            .modal-footer {
                padding: 1rem;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .modal-footer .btn {
                width: 100%;
                margin: 0;
            }
            
            .dropdown-menu {
                min-width: 200px;
                font-size: 0.9rem;
            }
            
            .alert {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }
            
            .badge {
                font-size: 0.75rem;
            }
            
            .text-muted {
                font-size: 0.8rem;
            }
            
            .h1, h1 { font-size: 1.75rem; }
            .h2, h2 { font-size: 1.5rem; }
            .h3, h3 { font-size: 1.25rem; }
            .h4, h4 { font-size: 1.1rem; }
            .h5, h5 { font-size: 1rem; }
            .h6, h6 { font-size: 0.9rem; }
        }
        
        /* Extra small devices (phones, 576px and down) */
        @media (max-width: 576px) {
            .sidebar {
                width: 260px;
                left: -260px;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content.sidebar-open {
                margin-left: 260px;
                width: calc(100% - 260px);
            }
            

            
            .top-navbar {
                padding: 0.5rem;
            }
            
            .page-title {
                font-size: 1rem;
            }
            
            .content-wrapper {
                padding: 0.75rem;
            }
            
            .card-body {
                padding: 0.75rem;
            }
            
            .table-responsive {
                font-size: 0.8rem;
            }
            
            .table th,
            .table td {
                padding: 0.375rem 0.125rem;
            }
            
            .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.8rem;
            }
            
            .form-control,
            .form-select {
                font-size: 0.85rem;
                padding: 0.375rem 0.5rem;
            }
            
            .modal-dialog {
                margin: 0.25rem;
                max-width: calc(100% - 0.5rem);
            }
            
            .modal-header,
            .modal-body,
            .modal-footer {
                padding: 0.75rem;
            }
            
            .dropdown-menu {
                min-width: 180px;
                font-size: 0.85rem;
            }
            
            .alert {
                padding: 0.5rem 0.75rem;
                font-size: 0.85rem;
            }
            
            .h1, h1 { font-size: 1.5rem; }
            .h2, h2 { font-size: 1.25rem; }
            .h3, h3 { font-size: 1.1rem; }
            .h4, h4 { font-size: 1rem; }
            .h5, h5 { font-size: 0.9rem; }
            .h6, h6 { font-size: 0.85rem; }
        }
        /* Dynamic page transitions */
        .content-wrapper {
            animation: fadeIn 0.3s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Dynamic loading states */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid var(--primary-color);
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Dynamic card animations */
        .card {
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        /* Dynamic table animations */
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: var(--bg-tertiary);
            transform: scale(1.01);
        }
        
        /* Dynamic button animations */
        .btn {
            transition: all 0.2s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
        }
        
        /* Dynamic navigation active states */
        .nav-link {
            position: relative;
            overflow: hidden;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }
        
        .nav-link:hover::before {
            left: 100%;
        }
        
        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: white;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { width: 0; }
            to { width: 100%; }
        }
        
        /* Dynamic page title animations */
        .page-title {
            animation: slideDown 0.5s ease;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Dynamic stats cards */
        .stats-card {
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.6s ease;
            opacity: 0;
        }
        
        .stats-card:hover::before {
            opacity: 1;
            transform: rotate(45deg) translate(50%, 50%);
        }
        
        /* Dynamic refresh button */
        .btn-refresh {
            position: relative;
            overflow: hidden;
        }
        
        .btn-refresh.loading i {
            animation: spin 1s linear infinite;
        }
        
        /* Dynamic search animations */
        .search-container {
            position: relative;
        }
        
        .search-container input:focus {
            transform: scale(1.02);
        }
        
        /* Dynamic modal animations */
        .modal.fade .modal-dialog {
            transform: scale(0.8);
            transition: transform 0.3s ease;
        }
        
        .modal.show .modal-dialog {
            transform: scale(1);
        }
        
        /* Dynamic alert animations */
        .alert {
            animation: slideInRight 0.3s ease;
        }
        
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(100%); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        /* Dynamic dropdown animations */
        .dropdown-menu {
            animation: fadeInUp 0.2s ease;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Dynamic sidebar animations */
        .sidebar {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .sidebar.collapsed {
            transform: translateX(-180px);
        }
        
        /* Dynamic main content animations */
        .main-content {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .main-content.expanded {
            margin-left: 70px;
        }
        
        /* Dynamic top navbar animations */
        .top-navbar {
            animation: slideDown 0.3s ease;
        }
        
        /* Dynamic user avatar animations */
        .user-avatar {
            transition: all 0.3s ease;
        }
        
        .user-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.2);
        }
        
        /* Dynamic theme toggle animations */
        .theme-toggle-item {
            position: relative;
            overflow: hidden;
        }
        
        .theme-toggle-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.3s ease;
        }
        
        .theme-toggle-item:hover::before {
            left: 100%;
        }
        
        .theme-toggle-item i {
            transition: all 0.3s ease;
        }
        
        .theme-toggle-item:hover i {
            transform: rotate(180deg);
        }

        /* Notification styles */
        .notification-dropdown .btn-link {
            color: var(--text-primary);
            text-decoration: none;
            padding: 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.3s ease;
        }

        .notification-dropdown .btn-link:hover {
            background-color: var(--bg-tertiary);
            color: var(--primary-color);
        }

        .notification-menu {
            border: 1px solid var(--border-color);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }

        .notification-menu .dropdown-header {
            background-color: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
            padding: 0.75rem 1rem;
            font-weight: 600;
        }

        .notification-item {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            background-color: var(--bg-tertiary);
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-title {
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .notification-message {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        .notification-time {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .notification-badge {
            font-size: 0.7rem;
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        [data-theme="dark"] .notification-menu {
            background-color: var(--card-bg);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .notification-menu .dropdown-header {
            background-color: var(--bg-secondary);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .notification-item:hover {
            background-color: var(--bg-tertiary);
        }
    </style>
</head>
<body>


    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header" id="sidebar-header">
            <h4 class="text-white"><i class="fas fa-store me-2"></i><?php echo APP_NAME; ?></h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>" href="index.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span><?php echo 'Tableau de bord'; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'products.php' ? 'active' : ''; ?>" href="products.php">
                    <i class="fas fa-box"></i>
                    <span><?php echo 'Produits'; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'sales.php' ? 'active' : ''; ?>" href="sales.php">
                    <i class="fas fa-shopping-cart"></i>
                    <span><?php echo 'Ventes'; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'credits.php' ? 'active' : ''; ?>" href="credits.php">
                    <i class="fas fa-credit-card"></i>
                    <span><?php echo 'Crédits'; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'expenses.php' ? 'active' : ''; ?>" href="expenses.php">
                    <i class="fas fa-money-bill-wave"></i>
                    <span><?php echo 'Dépenses'; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span><?php echo 'Rapports'; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'contacts.php' ? 'active' : ''; ?>" href="contacts.php">
                    <i class="fas fa-address-book"></i>
                    <span>Contacts</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'notifications.php' ? 'active' : ''; ?>" href="notifications.php">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>" href="settings.php">
                    <i class="fas fa-cog"></i>
                    <span><?php echo 'Paramètres'; ?></span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="toggle-sidebar" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="mb-0 ms-3 page-title"><?php echo $pageTitle ?? APP_NAME; ?></h4>
            </div>
            
            <div class="d-flex align-items-center">
                <!-- Notification Bell -->
                <div class="notification-dropdown me-3">
                    <button class="btn btn-link position-relative" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell fa-lg"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" id="notificationBadge" style="display: none;">
                            0
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end notification-menu" aria-labelledby="notificationDropdown" style="width: 350px; max-height: 400px; overflow-y: auto;">
                        <li class="dropdown-header d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-bell me-2"></i>Notifications</span>
                            <a href="notifications.php" class="text-decoration-none small">Voir tout</a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <div id="notificationList">
                            <li class="dropdown-item text-center text-muted py-3">
                                <i class="fas fa-bell-slash fa-2x mb-2"></i>
                                <div>Aucune notification</div>
                            </li>
                        </div>
                    </ul>
                </div>
                
                <!-- User Info -->
                <div class="user-info">
                    <div class="dropdown">
                        <button class="dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
                            </div>
                            <span class="ms-3 fw-medium"><?php echo $_SESSION['user_name'] ?? 'Admin'; ?></span>
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="notifications.php"><i class="fas fa-bell me-2"></i>Notifications</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i><?php echo 'Paramètres'; ?></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item theme-toggle-item" id="themeToggle" href="#"><i class="fas fa-<?php echo $theme === 'dark' ? 'sun' : 'moon'; ?> me-2"></i><?php echo t('toggle_theme'); ?></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i><?php echo 'Déconnexion'; ?></a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="content-wrapper">
