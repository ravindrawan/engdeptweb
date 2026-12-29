<?php
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/secure_core/security.php';

nwp_send_security_headers('admin_panel');
nwp_require_admin_page('staff');

if (isset($conn) && $conn && (!isset($db_connection_error) || $db_connection_error === null)) {
    nwp_ensure_security_schema($conn);
    $uid = (int)$_SESSION['admin_id'];
    $uStmt = @$conn->prepare("SELECT totp_enabled, must_change_password FROM users WHERE id = ? LIMIT 1");
    if ($uStmt) {
        $uStmt->bind_param('i', $uid);
        $uStmt->execute();
        $uRes = $uStmt->get_result();
        if ($uRow = $uRes->fetch_assoc()) {
            $_SESSION['must_change_password'] = ((int)$uRow['must_change_password'] === 1);
            $userTotpEnabled = ((int)$uRow['totp_enabled'] === 1);
        } else {
            $userTotpEnabled = false;
        }
        $uStmt->close();
    } else {
        $userTotpEnabled = false;
    }
} else {
    $userTotpEnabled = false;
}

$csrfToken = nwp_csrf_token();
$currentUsername = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'admin';
$currentRole = isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : 'staff';
$isAdminRole = ($currentRole === 'admin');
$mustChangePassword = !empty($_SESSION['must_change_password']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="<?= nwp_e($csrfToken) ?>">
    <title>Admin Control Panel - NWP Engineering Department</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600&family=Noto+Sans+Tamil:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const origFetch = window.fetch;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

            window.fetch = function (input, init) {
                const opts = Object.assign({}, init || {});
                const url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                const method = (opts.method || 'GET').toUpperCase();
                const isSameOrigin = !/^https?:\/\//i.test(url) || url.indexOf(window.location.origin) === 0;

                if (isSameOrigin) {
                    opts.credentials = 'same-origin';
                    if (method !== 'GET' && method !== 'HEAD') {
                        const headers = new Headers(opts.headers || {});
                        if (csrfToken && !headers.has('X-CSRF-Token')) {
                            headers.set('X-CSRF-Token', csrfToken);
                        }
                        opts.headers = headers;
                    }
                }

                return origFetch.call(this, input, opts).then(function (resp) {
                    if (resp.status === 401 && isSameOrigin) {
                        window.location.href = 'nwp-ctrl-login.php';
                    }
                    return resp;
                });
            };
        })();
    </script>
    <style>
        :root {
            --portal-dark: #0A1128;
            --portal-blue: #122340;
            --portal-light-blue: #1E3A8A;
            --accent-gold: #D4AF37;
            --portal-bg: #E2E8F0;
            --glass-bg: rgba(255, 255, 255, 0.85);
            --border-glass: rgba(255, 255, 255, 0.3);
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', 'Noto Sans Sinhala', 'Noto Sans Tamil', sans-serif;
        }

        .tri-group {
            grid-column: span 2;
            background: rgba(255, 255, 255, 0.72);
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 14px 16px;
        }
        .tri-group-title {
            font-weight: 700;
            color: var(--portal-blue);
            font-size: 0.92rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .tri-row-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        .tri-col label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 5px;
        }
        .tri-col input, .tri-col textarea {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            font-size: 0.9rem;
        }
        .tri-col textarea {
            min-height: 76px;
            resize: vertical;
        }
        .lang-badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .lang-badge.en { background: #dbeafe; color: #1e40af; }
        .lang-badge.si { background: #fef3c7; color: #92400e; }
        .lang-badge.ta { background: #dcfce7; color: #166534; }
        @media (max-width: 900px) {
            .tri-row-3 { grid-template-columns: 1fr; }
            .tri-group { grid-column: span 1; }
        }

        body {
            background: linear-gradient(135deg, #cbd5e1 0%, #f1f5f9 100%);
            color: var(--text-dark);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* Premium Sidebar */
        .sidebar {
            width: 280px;
            background: var(--portal-dark);
            color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 10px 0 30px rgba(0, 0, 0, 0.15);
            z-index: 50;
            position: relative;
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://www.transparenttextures.com/patterns/carbon-fibre.png') opacity(0.05);
            pointer-events: none;
        }

        .sidebar-header {
            padding: 30px 20px;
            text-align: center;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0.4), transparent);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            position: relative;
        }

        .sidebar-header h2 {
            font-size: 1.1rem;
            margin-top: 15px;
            font-weight: 400;
            letter-spacing: 2px;
            color: var(--accent-gold);
            text-transform: uppercase;
        }

        .sidebar-menu {
            flex: 1;
            overflow-y: auto;
            padding: 20px 0;
            list-style: none;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
        }

        .menu-category {
            padding: 10px 25px;
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #475569;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-top: 20px;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .sidebar-menu li a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: var(--accent-gold);
            transition: width 0.3s ease;
            z-index: -1;
        }

        .sidebar-menu li a:hover {
            color: white;
            background: rgba(255, 255, 255, 0.05);
            padding-left: 30px;
        }

        .sidebar-menu li a.active {
            color: var(--portal-dark);
            font-weight: 600;
        }

        .sidebar-menu li a.active::before {
            width: 100%;
        }

        .sidebar-menu li a.active i {
            color: var(--portal-dark);
            transform: scale(1.1);
        }

        .sidebar-menu li a i {
            width: 30px;
            font-size: 1.1rem;
            transition: transform 0.3s, color 0.3s;
        }

        /* Main Workspace */
        .main-workspace {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        .main-workspace::after {
            content: '';
            position: fixed;
            top: -200px;
            right: -200px;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
            z-index: -1;
            pointer-events: none;
        }

        /* Top Navbar */
        .top-nav {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(12px);
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 1px solid var(--border-glass);
            z-index: 10;
        }

        .top-nav .page-header-title {
            font-size: 1.2rem;
            color: var(--portal-blue);
            font-weight: 600;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 20px;
            background: white;
            padding: 8px 20px;
            border-radius: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-glass);
        }

        .logout-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 18px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.3);
        }

        /* Content Area Container */
        .content-area {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
            position: relative;
            z-index: 1;
        }

        .page-title {
            font-size: 2rem;
            margin-bottom: 30px;
            color: var(--portal-dark);
            font-weight: 300;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-title span {
            font-weight: 700;
            background: linear-gradient(135deg, var(--portal-blue), var(--portal-light-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Content Views */
        .view-section {
            display: none;
            animation: slideUpFade 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        .view-section.active {
            display: block;
        }

        @keyframes slideUpFade {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Modern Glass Cards (Grid) */
        .officers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        .officer-card {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            border: 1px solid var(--border-glass);
            border-radius: 20px;
            padding: 30px 20px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .officer-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--portal-blue), var(--accent-gold));
        }

        .officer-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border-color: rgba(212, 175, 55, 0.4);
        }

        .img-ring {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, var(--portal-blue), var(--accent-gold));
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .officer-card img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
        }

        .officer-card h4 {
            color: var(--portal-blue);
            margin-bottom: 5px;
            font-size: 1.3rem;
            font-weight: 600;
        }

        .officer-card p.title {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .officer-card p.contact {
            background: rgba(18, 35, 64, 0.04);
            padding: 10px 15px;
            border-radius: 12px;
            font-weight: 500;
            color: var(--portal-blue);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 1rem;
        }

        .officer-card p.contact i {
            color: var(--accent-gold);
        }

        /* Premium Downloads List */
        .downloads-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .download-item {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid var(--border-glass);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .download-item::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 0;
            height: 3px;
            background: var(--accent-gold);
            transition: width 0.4s ease;
        }

        .download-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
            background: white;
        }

        .download-item:hover::after {
            width: 100%;
        }

        .download-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .icon-box {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(29, 78, 216, 0.1), rgba(212, 175, 55, 0.1));
            color: var(--portal-blue);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .dl-text strong {
            display: block;
            font-size: 1.1rem;
            color: var(--portal-dark);
            margin-bottom: 2px;
        }

        .dl-text p {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .dl-btn {
            background: var(--portal-blue);
            color: white;
            padding: 10px 25px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(18, 35, 64, 0.2);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dl-btn:hover {
            background: var(--accent-gold);
            color: var(--portal-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 175, 55, 0.3);
        }

        .admin-tab-btn {
            padding: 10px 20px;
            background: var(--portal-bg);
            border: 1px solid var(--border-glass);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: var(--portal-dark);
            transition: 0.3s;
        }

        .admin-tab-btn.active {
            background: var(--portal-blue);
            color: white;
        }

        /* Responsive Sidebar Toggle */
        .mobile-toggle {
            display: none;
            background: var(--portal-dark);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 15px;
            font-size: 1.1rem;
        }

        /* Sidebar overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9998;
        }
        .sidebar-overlay.active { display: block; }

        /* =====================================================
           RESPONSIVE — members portal
           Breakpoints: 1200px | 992px | 768px | 576px | 400px
           ===================================================== */

        /* --- Laptop (≤1200px) --- */
        @media (max-width: 1200px) {
            .sidebar { width: 240px; }
            .officers-grid {
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            }
        }

        /* --- Tablet (≤992px) --- */
        @media (max-width: 992px) {
            body {
                flex-direction: column;
                overflow-y: auto;
                height: auto;
                min-height: 100vh;
            }

            /* Sidebar becomes a slide-in drawer */
            .sidebar {
                position: fixed;
                left: -280px;
                top: 0;
                bottom: 0;
                width: 280px !important;
                height: 100vh;
                transition: left 0.3s ease;
                z-index: 9999 !important;
                box-shadow: 10px 0 40px rgba(0,0,0,0.3);
            }
            .sidebar.active { left: 0; }

            .mobile-toggle { display: block; }

            /* Main workspace fills viewport */
            .main-workspace {
                width: 100%;
                height: auto;
                min-height: 100vh;
                overflow-y: visible;
            }

            /* Top nav */
            .top-nav {
                padding: 0 15px;
                height: 60px;
                position: sticky;
                top: 0;
                z-index: 100;
                background: white;
                box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            }

            /* Content area */
            .content-area {
                padding: 20px 15px;
                overflow-y: visible;
            }

            .page-title {
                font-size: 1.4rem;
                margin-bottom: 20px;
                gap: 10px;
            }

            /* Officers */
            .officers-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }

            /* Downloads */
            .download-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
                padding: 18px;
            }
            .download-info { flex-direction: column; gap: 10px; }
            .dl-btn { width: 100%; justify-content: center; }

            /* Admin tab buttons — scrollable row */
            #admin-panel > div:first-of-type {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 6px;
                flex-wrap: nowrap !important;
            }
            .admin-tab-btn {
                flex-shrink: 0;
                font-size: 0.82rem;
                padding: 8px 14px;
            }

            /* Admin forms — single column */
            #addOfficerForm,
            #addDownloadForm {
                grid-template-columns: 1fr !important;
            }
            #addOfficerForm > div[style*="span 2"],
            #addDownloadForm > div[style*="span 2"] {
                grid-column: span 1 !important;
            }

            /* User profile condensed */
            .user-profile {
                padding: 6px 12px;
                gap: 10px;
            }
            #loggedUserRole { display: none; }
        }

        /* --- Mobile (≤768px) --- */
        @media (max-width: 768px) {
            .top-nav {
                padding: 0 10px;
                height: 55px;
            }

            .content-area {
                padding: 15px 10px;
            }

            .page-title {
                font-size: 1.2rem;
                margin-bottom: 16px;
            }
            .page-title i { font-size: 1rem; }

            /* Officers — single column */
            .officers-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            /* Officer card compact */
            .officer-card {
                padding: 20px 15px;
                border-radius: 14px;
            }
            .img-ring { width: 90px; height: 90px; }
            .officer-card h4 { font-size: 1.05rem; }

            /* Admin form compact */
            #addUserForm {
                flex-direction: column;
            }
            #addUserForm input,
            #addUserForm select,
            #addUserForm button {
                width: 100%;
                flex: none;
                min-width: 0;
            }

            /* Download items */
            .icon-box { width: 40px; height: 40px; font-size: 1.2rem; }
            .dl-text strong { font-size: 0.95rem; }
            .dl-text p { font-size: 0.82rem; }

            /* User profile very compact */
            .user-profile {
                padding: 5px 8px;
                gap: 6px;
            }
            #loggedUserName { font-size: 0.8rem; }
            .logout-btn { padding: 6px 12px; font-size: 0.8rem; }
        }

        /* --- Small Mobile (≤576px) --- */
        @media (max-width: 576px) {
            .top-nav { height: 50px; }
            .page-title { font-size: 1.05rem; }

            .content-area { padding: 12px 8px; }

            .officer-card { padding: 16px 12px; }
            .img-ring { width: 78px; height: 78px; }

            /* Admin tab scroll */
            .admin-tab-btn { font-size: 0.75rem; padding: 7px 10px; }

            /* Admin container compact */
            .admin-container { padding: 15px !important; }

            /* Settings form grid → single col */
            #settingsForm > div > div[style*="grid-template-columns"] {
                grid-template-columns: 1fr !important;
            }
        }

        /* --- Small Phone (≤400px) --- */
        @media (max-width: 400px) {
            .sidebar { width: 250px !important; }
            .page-title { font-size: 0.95rem; }
            .officer-card h4 { font-size: 0.95rem; }
            .img-ring { width: 68px; height: 68px; }
        }
    </style>
</head>

<body>

    <!-- Mobile Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Premium Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-shield-halved"
                style="font-size: 3rem; color:var(--accent-gold); filter: drop-shadow(0 0 10px rgba(212,175,55,0.4));"></i>
            <h2>Admin Control</h2>
        </div>

        <ul class="sidebar-menu">
            <li class="menu-category">Security &amp; Access</li>
            <li><a class="nav-link active" data-admin-tab="security" onclick="navigateSidebarTab('security', this)"><i class="fas fa-user-shield"></i> Security Center</a></li>
            <?php if ($isAdminRole): ?>
            <li><a class="nav-link" data-admin-tab="users" onclick="navigateSidebarTab('users', this)"><i class="fas fa-users-cog"></i> Admin Users</a></li>
            <?php endif; ?>

            <li class="menu-category">Website Content</li>
            <li><a class="nav-link" data-admin-tab="settings" onclick="navigateSidebarTab('settings', this)"><i class="fas fa-sliders-h"></i> Site Settings &amp; Slider</a></li>
            <li><a class="nav-link" data-admin-tab="scrollbar" onclick="navigateSidebarTab('scrollbar', this)"><i class="fas fa-scroll"></i> Scroll Bar</a></li>
            <li><a class="nav-link" data-admin-tab="orgchart" onclick="navigateSidebarTab('orgchart', this)"><i class="fas fa-sitemap"></i> Organization Chart</a></li>
            <li><a class="nav-link" data-admin-tab="news" onclick="navigateSidebarTab('news', this)"><i class="fas fa-newspaper"></i> Latest News</a></li>
            <li><a class="nav-link" data-admin-tab="announcements" onclick="navigateSidebarTab('announcements', this)"><i class="fas fa-bullhorn"></i> Announcements</a></li>
            <li><a class="nav-link" data-admin-tab="projects" onclick="navigateSidebarTab('projects', this)"><i class="fas fa-helmet-safety"></i> Projects</a></li>
            <li><a class="nav-link" data-admin-tab="gallery" onclick="navigateSidebarTab('gallery', this)"><i class="fas fa-images"></i> Gallery</a></li>

            <li class="menu-category">Department &amp; Docs</li>
            <li><a class="nav-link" data-admin-tab="officers" onclick="navigateSidebarTab('officers', this)"><i class="fas fa-user-tie"></i> Officers Directory</a></li>
            <li><a class="nav-link" data-admin-tab="divisions" onclick="navigateSidebarTab('divisions', this)"><i class="fas fa-network-wired"></i> Divisions Info</a></li>
            <li><a class="nav-link" data-admin-tab="downloads" onclick="navigateSidebarTab('downloads', this)"><i class="fas fa-file-arrow-down"></i> Downloads</a></li>
            <li><a class="nav-link" data-admin-tab="procurements" onclick="navigateSidebarTab('procurements', this)"><i class="fas fa-file-invoice"></i> Procurements</a></li>
            <li><a class="nav-link" data-admin-tab="citizen_charter" onclick="navigateSidebarTab('citizen_charter', this)"><i class="fas fa-file-contract"></i> Citizens' Charter</a></li>
            <li><a class="nav-link" data-admin-tab="rti_officers" onclick="navigateSidebarTab('rti_officers', this)"><i class="fas fa-scale-balanced"></i> RTI Officers</a></li>
            <li><a class="nav-link" data-admin-tab="feedback" onclick="navigateSidebarTab('feedback', this)"><i class="fas fa-comment-dots"></i> Public Feedback</a></li>
        </ul>
    </aside>

    <!-- Main Workspace -->
    <main class="main-workspace">
        <header class="top-nav">
            <div class="page-header-title">
                <button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button>
                <i class="fas fa-shield-alt" style="color:var(--accent-gold);"></i> <span>NWP Engineering — Hardened Admin Console</span>
            </div>
            <div class="user-profile">
                <div style="text-align:right;">
                    <strong id="loggedUserName"
                        style="display:block; font-size:0.9rem; color:var(--portal-dark); text-transform: capitalize;"><?= nwp_e($currentUsername) ?></strong>
                    <span id="loggedUserRole" style="font-size:0.75rem; color:var(--text-muted);"><?= $isAdminRole ? 'System Admin' : 'Staff Admin' ?> • <span id="idleCountdownText">30:00</span></span>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUsername) ?>&background=122340&color=fff"
                    style="width:35px; border-radius:50%;" alt="User">
                <button type="button" class="logout-btn" onclick="adminSecureLogout()" title="Secure Sign Out"><i
                        class="fas fa-power-off"></i> Logout</button>
            </div>
        </header>

        <div class="content-area">

            <!-- Admin Panel -->
            <div class="view-section active" id="admin-panel">
                <h2 class="page-title"><i class="fas fa-database" style="color:var(--accent-gold);"></i> <span>Database
                        &amp; Security Management</span></h2>

                <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap: wrap;">
                    <button class="admin-tab-btn active" data-tab="security" onclick="switchAdminTab('security', this)"><i class="fas fa-shield-halved"></i> Security Center</button>
                    <?php if ($isAdminRole): ?>
                    <button class="admin-tab-btn" data-tab="users" onclick="switchAdminTab('users', this)">Users</button>
                    <?php endif; ?>
                    <button class="admin-tab-btn" data-tab="officers" onclick="switchAdminTab('officers', this)">Officers</button>
                    <button class="admin-tab-btn" data-tab="downloads" onclick="switchAdminTab('downloads', this)">Downloads</button>
                    <button class="admin-tab-btn" data-tab="settings" onclick="switchAdminTab('settings', this)">Site Settings</button>
                    <button class="admin-tab-btn" data-tab="scrollbar" onclick="switchAdminTab('scrollbar', this)"><i class="fas fa-scroll"></i> Scroll Bar</button>
                    <button class="admin-tab-btn" data-tab="orgchart" onclick="switchAdminTab('orgchart', this)"><i class="fas fa-sitemap"></i> Org Chart</button>
                    <button class="admin-tab-btn" data-tab="divisions" onclick="switchAdminTab('divisions', this)">Divisions Info</button>
                    <button class="admin-tab-btn" data-tab="services" onclick="switchAdminTab('services', this)">Services Info</button>
                    <button class="admin-tab-btn" data-tab="procurements" onclick="switchAdminTab('procurements', this)">Procurements</button>
                    <button class="admin-tab-btn" data-tab="projects" onclick="switchAdminTab('projects', this)">Projects</button>
                    <button class="admin-tab-btn" data-tab="gallery" onclick="switchAdminTab('gallery', this)">Gallery</button>
                    <button class="admin-tab-btn" data-tab="announcements" onclick="switchAdminTab('announcements', this)">Announcements</button>
                    <button class="admin-tab-btn" data-tab="news" onclick="switchAdminTab('news', this)">Latest News</button>
                    <button class="admin-tab-btn" data-tab="courses" onclick="switchAdminTab('courses', this)">Courses / Events</button>
                    <button class="admin-tab-btn" data-tab="links" onclick="switchAdminTab('links', this)">Important Links</button>
                    <button class="admin-tab-btn" data-tab="achievements" onclick="switchAdminTab('achievements', this)">Achievements</button>
                    <button class="admin-tab-btn" data-tab="citizen_charter" onclick="switchAdminTab('citizen_charter', this)">Citizens' Charter</button>
                    <button class="admin-tab-btn" data-tab="rti_officers" onclick="switchAdminTab('rti_officers', this)">RTI Officers</button>
                    <button class="admin-tab-btn" data-tab="feedback" onclick="switchAdminTab('feedback', this)">Feedback</button>
                </div>

                <!-- Security Center Tab -->
                <div id="admin-tab-security" class="admin-tab-content" style="display:block;">
                    <div class="admin-container" style="background: var(--glass-bg); backdrop-filter: blur(10px); border-radius: 16px; border: 1px solid var(--border-glass); padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                        <div style="background: linear-gradient(135deg, #0f172a, #1e3a8a); color: white; padding: 20px 24px; border-radius: 14px; margin-bottom: 24px; display: flex; flex-wrap: wrap; gap: 15px; align-items: center; justify-content: space-between;">
                            <div>
                                <h3 style="margin-bottom: 6px; color: #f8fafc; font-size: 1.25rem;"><i class="fas fa-shield-halved" style="color: var(--accent-gold);"></i> Maximum Security Posture Active</h3>
                                <p style="font-size: 0.86rem; color: #cbd5e1;">Server-side sessions, CSRF protection, upload firewall, brute-force lockout, and security audit logging are enforced on all endpoints.</p>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span style="background: rgba(16,185,129,0.2); border: 1px solid rgba(52,211,153,0.4); color: #6ee7b7; padding: 5px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 600;"><i class="fas fa-check-circle"></i> <?= nwp_e(nwp_password_algo_label()) ?></span>
                                <span style="background: rgba(16,185,129,0.2); border: 1px solid rgba(52,211,153,0.4); color: #6ee7b7; padding: 5px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 600;"><i class="fas fa-check-circle"></i> CSRF + Prepared SQL</span>
                                <span id="secPosture2faBadge" style="background: <?= $userTotpEnabled ? 'rgba(16,185,129,0.2)' : 'rgba(245,158,11,0.2)' ?>; border: 1px solid <?= $userTotpEnabled ? 'rgba(52,211,153,0.4)' : 'rgba(251,191,36,0.5)' ?>; color: <?= $userTotpEnabled ? '#6ee7b7' : '#fde68a' ?>; padding: 5px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 600;">
                                    <i class="fas <?= $userTotpEnabled ? 'fa-lock' : 'fa-exclamation-triangle' ?>"></i> <?= $userTotpEnabled ? '2FA Enabled' : '2FA Recommended' ?>
                                </span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px;">
                            <!-- Change Password Card -->
                            <div style="background: white; padding: 22px; border-radius: 14px; border: 1px solid #e2e8f0;">
                                <h4 style="color: var(--portal-blue); margin-bottom: 12px;"><i class="fas fa-key" style="color: var(--accent-gold);"></i> Rotate Admin Password</h4>
                                <p style="font-size: 0.82rem; color: #64748b; margin-bottom: 14px;">Minimum 12 characters with uppercase, lowercase, number, and special symbol.</p>
                                <form id="secChangePassForm" style="display: grid; gap: 10px;">
                                    <input type="password" id="secCurrPass" placeholder="Current Password" required style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <input type="password" id="secNewPass" placeholder="New Strong Password (12+ chars)" required style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <input type="password" id="secConfirmPass" placeholder="Confirm New Password" required style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <div id="secPassStrengthHints" style="font-size: 0.78rem; color: #64748b; line-height: 1.5;"></div>
                                    <button type="submit" class="dl-btn" style="border: none; cursor: pointer; justify-content: center; padding: 10px 18px;"><i class="fas fa-save"></i> Update Password</button>
                                </form>
                            </div>

                            <!-- Two-Factor Authentication Card -->
                            <div style="background: white; padding: 22px; border-radius: 14px; border: 1px solid #e2e8f0;">
                                <h4 style="color: var(--portal-blue); margin-bottom: 12px;"><i class="fas fa-mobile-screen-button" style="color: var(--accent-gold);"></i> Two-Factor Authentication (2FA)</h4>
                                <div id="sec2faDisabledPanel" style="display: <?= $userTotpEnabled ? 'none' : 'block' ?>;">
                                    <p style="font-size: 0.84rem; color: #64748b; margin-bottom: 14px;">Protect your admin account with Google Authenticator or Authy so stolen passwords alone cannot log in.</p>
                                    <button type="button" id="secStart2faBtn" onclick="startTotpSetup()" class="dl-btn" style="border: none; cursor: pointer; justify-content: center; width: 100%;"><i class="fas fa-qrcode"></i> Setup Authenticator 2FA</button>
                                    <div id="sec2faSetupBox" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #cbd5e1;">
                                        <p style="font-size: 0.82rem; color: #334155; margin-bottom: 10px;">1. Scan this QR code in Google Authenticator / Authy (generated locally in your browser):</p>
                                        <div id="secQrContainer" style="display: flex; justify-content: center; padding: 12px; background: #f8fafc; border-radius: 10px; margin-bottom: 10px;"></div>
                                        <p style="font-size: 0.78rem; color: #475569; word-break: break-all; margin-bottom: 10px;">Manual Secret: <strong id="secTotpSecretText"></strong></p>
                                        <div style="display: flex; gap: 8px;">
                                            <input type="text" id="secTotpVerifyCode" placeholder="6-digit code" maxlength="6" style="flex: 1; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; text-align: center; font-weight: 700; letter-spacing: 3px;">
                                            <button type="button" onclick="confirmEnableTotp()" class="dl-btn" style="border: none; cursor: pointer; padding: 10px 16px;">Activate</button>
                                        </div>
                                    </div>
                                    <div id="secBackupCodesBox" style="display: none; margin-top: 14px; background: #fefce8; border: 1px solid #fde047; padding: 14px; border-radius: 10px;">
                                        <strong style="color: #854d0e; font-size: 0.86rem; display: block; margin-bottom: 6px;"><i class="fas fa-triangle-exclamation"></i> Save These One-Time Recovery Codes Now!</strong>
                                        <p style="font-size: 0.78rem; color: #713f12; margin-bottom: 8px;">Each code works once if you lose your phone. They will not be shown again.</p>
                                        <pre id="secBackupCodesList" style="background: white; padding: 10px; border-radius: 6px; font-size: 0.85rem; line-height: 1.5; border: 1px solid #e2e8f0;"></pre>
                                        <button type="button" onclick="downloadBackupCodes()" style="margin-top: 8px; background: #122340; color: white; border: none; padding: 7px 14px; border-radius: 6px; cursor: pointer; font-size: 0.8rem;"><i class="fas fa-download"></i> Download Backup Codes (.txt)</button>
                                    </div>
                                </div>
                                <div id="sec2faEnabledPanel" style="display: <?= $userTotpEnabled ? 'block' : 'none' ?>;">
                                    <div style="background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px; border-radius: 10px; font-size: 0.86rem; margin-bottom: 14px;">
                                        <i class="fas fa-circle-check"></i> <strong>2FA is Active.</strong> Remaining backup codes: <span id="secBackupCount">-</span>
                                    </div>
                                    <form id="secDisable2faForm" style="display: grid; gap: 10px;">
                                        <input type="password" id="secDisable2faPass" placeholder="Enter current password to disable 2FA" required style="padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1;">
                                        <button type="submit" style="background: #ef4444; color: white; border: none; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-weight: 600;"><i class="fas fa-ban"></i> Disable 2FA</button>
                                    </form>
                                </div>
                            </div>

                            <!-- Active Session Card -->
                            <div style="background: white; padding: 22px; border-radius: 14px; border: 1px solid #e2e8f0;">
                                <h4 style="color: var(--portal-blue); margin-bottom: 12px;"><i class="fas fa-clock" style="color: var(--accent-gold);"></i> Active Session Monitor</h4>
                                <div id="secSessionDetails" style="font-size: 0.86rem; color: #334155; line-height: 1.8;">
                                    Loading session telemetry...
                                </div>
                                <button type="button" onclick="adminSecureLogout()" style="margin-top: 14px; width: 100%; background: #ef4444; color: white; border: none; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-weight: 600;"><i class="fas fa-power-off"></i> Terminate Session Now</button>
                            </div>

                            <!-- Persistent File Vault Card -->
                            <div style="background: white; padding: 22px; border-radius: 14px; border: 1px solid #e2e8f0;">
                                <h4 style="color: var(--portal-blue); margin-bottom: 12px;"><i class="fas fa-database" style="color: var(--accent-gold);"></i> Persistent File Vault (Auto-Restore)</h4>
                                <p style="font-size: 0.82rem; color: #64748b; margin-bottom: 10px;">Every uploaded PDF, document, and image is backed up in MySQL in 384 KB chunks. Missing files on disk auto-restore automatically on download — preventing <em>Failed - No file</em> errors.</p>
                                <div id="secFileVaultDetails" style="font-size: 0.86rem; color: #334155; line-height: 1.8;">
                                    Loading vault status...
                                </div>
                                <button type="button" id="secSyncVaultBtn" onclick="syncFileVaultNow()" class="dl-btn" style="margin-top: 12px; width: 100%; border: none; cursor: pointer; justify-content: center; padding: 10px 16px;"><i class="fas fa-rotate"></i> Sync &amp; Restore Missing Files</button>
                            </div>
                        </div>

                        <?php if ($isAdminRole): ?>
                        <!-- Security Audit Log -->
                        <div style="background: white; padding: 22px; border-radius: 14px; border: 1px solid #e2e8f0;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                                <div>
                                    <h4 style="color: var(--portal-blue);"><i class="fas fa-clipboard-list" style="color: var(--accent-gold);"></i> Security Audit Log (Latest 100 Events)</h4>
                                    <span id="secFailed24h" style="font-size: 0.8rem; color: #64748b;"></span>
                                </div>
                                <button type="button" onclick="loadSecurityAuditLogs()" style="background: var(--portal-blue); color: white; border: none; padding: 7px 14px; border-radius: 8px; cursor: pointer; font-size: 0.84rem;"><i class="fas fa-rotate"></i> Refresh</button>
                            </div>
                            <div style="overflow-x: auto; max-height: 360px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.84rem;">
                                    <thead style="background: #f1f5f9; color: var(--portal-blue); position: sticky; top: 0;">
                                        <tr>
                                            <th style="padding: 10px 12px;">Time</th>
                                            <th style="padding: 10px 12px;">User</th>
                                            <th style="padding: 10px 12px;">Event</th>
                                            <th style="padding: 10px 12px;">Details</th>
                                            <th style="padding: 10px 12px;">IP Address</th>
                                        </tr>
                                    </thead>
                                    <tbody id="secAuditLogBody"></tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Users Tab -->
                <div id="admin-tab-users" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); backdrop-filter: blur(10px); border-radius: 16px; border: 1px solid var(--border-glass); padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                        <div style="margin-bottom: 40px;">
                            <h3 style="margin-bottom: 8px; color: var(--portal-blue); font-size: 1.2rem;"><i class="fas fa-user-plus"></i> Add New Administrator</h3>
                            <p style="font-size: 0.82rem; color: #64748b; margin-bottom: 16px;">Password policy: minimum 12 characters including uppercase, lowercase, number, and symbol.</p>
                            <form id="addUserForm" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                                <input type="text" id="newUsername" placeholder="Username (letters/numbers/_)" required style="flex: 1; min-width: 200px; padding: 12px 20px; border-radius: 10px; border: 1px solid var(--border-glass); background: white; outline: none;">
                                <input type="password" id="newPassword" placeholder="Strong Password (12+ chars)" required style="flex: 1; min-width: 200px; padding: 12px 20px; border-radius: 10px; border: 1px solid var(--border-glass); background: white; outline: none;">
                                <select id="newRole" style="padding: 12px 20px; border-radius: 10px; border: 1px solid var(--border-glass); background: white; outline: none; cursor: pointer;">
                                    <option value="staff">Staff Admin</option>
                                    <option value="admin">System Admin</option>
                                </select>
                                <button type="submit" class="dl-btn" style="border: none; cursor: pointer; padding: 12px 25px;"><i class="fas fa-plus-circle"></i> Create Admin</button>
                            </form>
                        </div>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue); font-size: 1.2rem;"><i class="fas fa-users"></i> Authorized Administrators</h3>
                        <div style="background: white; border-radius: 12px; border: 1px solid var(--border-glass); overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                                <thead style="background: var(--portal-blue); color: white;">
                                    <tr>
                                        <th style="padding: 15px 20px; font-weight: 500;">Username</th>
                                        <th style="padding: 15px 20px; font-weight: 500;">Access Level</th>
                                        <th style="padding: 15px 20px; font-weight: 500;">2FA</th>
                                        <th style="padding: 15px 20px; font-weight: 500; text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="userTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Officers Tab -->
                <div id="admin-tab-officers" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="officerFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-plus"></i> Add Officer</h3>
                        <form id="addOfficerForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="officerId" value="">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-user"></i> Officer Name (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Name</label><input type="text" id="offName" placeholder="Name (e.g. Eng. A. Kumara)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> නම</label><input type="text" id="offNameSi" placeholder="නම සිංහලෙන් (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> பெயர்</label><input type="text" id="offNameTa" placeholder="பெயர் தமிழில் (Optional)"></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-id-badge"></i> Designation / Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Designation</label><input type="text" id="offTitle" placeholder="Title/Designation" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> තනතුර</label><input type="text" id="offTitleSi" placeholder="තනතුර සිංහලෙන් (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> பதவி</label><input type="text" id="offTitleTa" placeholder="பதவி தமிழில் (Optional)"></div>
                                </div>
                            </div>
                            <input type="text" id="offPhone" placeholder="Phone" required style="padding: 10px; border-radius: 8px; border: 1px solid var(--border-glass);">
                            <input type="email" id="offEmail" placeholder="Email Address" style="padding: 10px; border-radius: 8px; border: 1px solid var(--border-glass);">
                            <select id="offCategory" style="padding: 10px; border-radius: 8px; border: 1px solid var(--border-glass);">
                                <option value="executive">Executive Officer (HQ)</option>
                                <option value="admin">Administrative Officer (HQ)</option>
                                <option value="technical">Technical Officer (HQ)</option>
                                <option value="div">Division Officer</option>
                                <option value="hq">General HQ Staff</option>
                            </select>
                            <input type="text" id="offDivision" placeholder="Division Name (e.g. Kurunegala, Maho, Head Office)" required style="padding: 10px; border-radius: 8px; border: 1px solid var(--border-glass);">
                            
                            <div style="grid-column: span 2; display: flex; flex-direction: column; gap: 5px;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 2px;">Officer Profile Photo (Optional)</label>
                                <input type="file" id="offPhoto" accept="image/*" style="padding: 10px; border-radius: 8px; border: 1px solid var(--border-glass); background: white;">
                            </div>
                            
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="officerSubmitBtn" class="dl-btn" style="border: none; cursor: pointer; flex: 1; justify-content: center; padding: 12px 25px;"><i class="fas fa-plus-circle"></i> Add Officer</button>
                                <button type="button" id="officerCancelBtn" onclick="cancelOfficerEdit()" style="display:none; background:#64748b; color:white; border:none; padding:12px 25px; border-radius:30px; font-size:0.95rem; font-weight:500; cursor:pointer; justify-content:center; align-items:center; gap:8px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Officers</h3>
                        <div id="admin-officers-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Downloads Tab -->
                <div id="admin-tab-downloads" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="downloadFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-plus"></i> Add Document</h3>
                        <form id="addDownloadForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="downloadId" value="">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-heading"></i> Document Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="dlTitle" placeholder="Document Title" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="dlTitleSi" placeholder="මාතෘකාව සිංහලෙන් (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="dlTitleTa" placeholder="தலைப்பு தமிழில் (Optional)"></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-align-left"></i> Description (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Description</label><input type="text" id="dlDesc" placeholder="Description" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> විස්තරය</label><input type="text" id="dlDescSi" placeholder="විස්තරය සිංහලෙන් (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> விளக்கம்</label><input type="text" id="dlDescTa" placeholder="விளக்கம் தமிழில் (Optional)"></div>
                                </div>
                            </div>
                            <select id="dlCategory" style="padding: 12px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                <option style="font-weight: bold; color: var(--primary-blue);" disabled>--- Public Downloads ---</option>
                                <option value="rate_books">Rate Books</option>
                                <option value="type_plans">Type Plans</option>
                                <option value="progress_reports">Progress Reports</option>
                                <option value="rti">Right to Information Act</option>
                                <option style="font-weight: bold; color: var(--primary-blue);" disabled>--- Private (Member Only) ---</option>
                                <option value="forms">Internal Formats</option>
                                <option value="transfers">Internal Transfers</option>
                                <option value="circulars">Circulars</option>
                                <option value="rate_analysis">Rate Analysis</option>
                            </select>
                            <input type="file" id="dlFile" style="padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="downloadSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-upload"></i> Upload & Save Document</button>
                                <button type="button" id="downloadCancelBtn" onclick="cancelDownloadEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Documents</h3>
                        <div id="admin-downloads-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Settings Tab -->
                <div id="admin-tab-settings" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-cog"></i> Update Website Text Blocks</h3>
                        <form id="settingsForm" style="display: grid; gap: 20px; margin-bottom: 30px;">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-eye"></i> Homepage Vision (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Vision</label><textarea id="setVisionEn" placeholder="Vision (English)" required></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> දැක්ම</label><textarea id="setVisionSi" placeholder="දැක්ම (Sinhala)"></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> நோக்கம்</label><textarea id="setVisionTa" placeholder="நோக்கம் (Tamil)"></textarea></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-bullseye"></i> Homepage Mission (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Mission</label><textarea id="setMissionEn" placeholder="Mission (English)" required></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මෙහෙවර</label><textarea id="setMissionSi" placeholder="මෙහෙවර (Sinhala)"></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> செயற்பணி</label><textarea id="setMissionTa" placeholder="செயற்பணி (Tamil)"></textarea></div>
                                </div>
                            </div>
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Section: About Us - Overview</label>
                                <textarea id="setOverviewEn" placeholder="Overview (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setOverviewSi" placeholder="Overview (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setOverviewTa" placeholder="Overview (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Section: About Us - Objectives</label>
                                <textarea id="setObjectivesEn" placeholder="Objectives (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setObjectivesSi" placeholder="Objectives (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setObjectivesTa" placeholder="Objectives (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                                <div class="tri-group">
                                    <div class="tri-group-title"><i class="fas fa-map-marker-alt"></i> Footer Contact Address (EN / සිංහල / தமிழ்)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Address</label><input type="text" id="setAddressEn" required></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> ලිපිනය</label><input type="text" id="setAddressSi" required></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> முகவரி</label><input type="text" id="setAddressTa" placeholder="Tamil Address"></div>
                                    </div>
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Contact Info: Phone</label>
                                    <input type="text" id="setPhone" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Contact Info: Fax</label>
                                    <input type="text" id="setFax" placeholder="037-2223186" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div style="grid-column: span 2;">
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Contact Info: Email</label>
                                    <input type="text" id="setEmail" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div style="grid-column: span 2;">
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Contact Info: Google Maps Embed URL</label>
                                    <input type="text" id="setMapUrl" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Total Visitor Counter</label>
                                <input type="number" id="setVisitorCount" required style="width:100%; max-width: 300px; padding:10px; border-radius:8px; border:1px solid #ddd;" min="0">
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:14px 16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                                <div>
                                    <strong style="color:var(--portal-blue); display:block;"><i class="fas fa-scroll" style="color:var(--accent-gold);"></i> Scroll Bar / News Ticker</strong>
                                    <span style="font-size:0.84rem; color:#64748b;">Scroll Bar text, colors, speed, direction, icon &amp; visibility are managed in the dedicated Scroll Bar tab.</span>
                                </div>
                                <button type="button" onclick="navigateSidebarTab('scrollbar', document.querySelector('.sidebar-menu a[data-admin-tab=scrollbar]'))" class="dl-btn" style="border:none; cursor:pointer; padding:9px 18px; font-size:0.86rem;">
                                    <i class="fas fa-arrow-right"></i> Open Scroll Bar Manager
                                </button>
                            </div>
                            <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:14px 16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                                <div>
                                    <strong style="color:var(--portal-blue); display:block;"><i class="fas fa-sitemap" style="color:var(--accent-gold);"></i> Department Organization Chart</strong>
                                    <span style="font-size:0.84rem; color:#64748b;">Upload or update the official Department Organizational Chart image (Main / Sinhala / Tamil) and caption in the dedicated Org Chart tab.</span>
                                </div>
                                <button type="button" onclick="navigateSidebarTab('orgchart', document.querySelector('.sidebar-menu a[data-admin-tab=orgchart]'))" class="dl-btn" style="border:none; cursor:pointer; padding:9px 18px; font-size:0.86rem;">
                                    <i class="fas fa-arrow-right"></i> Open Org Chart Manager
                                </button>
                            </div>
                            <button type="submit" class="dl-btn" style="border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Website Text & Settings</button>
                        </form>

                        <hr style="border:none; border-top:1.5px solid var(--accent-gold); margin: 40px 0;">

                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-images"></i> Manage Home Page Slideshow (Slider)</h3>
                        <div id="homeSliderManager" style="margin-bottom: 30px;">
                            <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 15px;">You can upload and display up to 6 photos in the homepage slideshow. The default slides will be shown if no custom photos are uploaded.</p>
                            
                            <!-- Upload New Slide Form -->
                            <form id="uploadSlideForm" style="display: flex; gap: 15px; align-items: center; margin-bottom: 25px; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 250px;">
                                    <input type="file" id="slideFile" accept="image/*" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; background: white;">
                                </div>
                                <button type="submit" id="uploadSlideBtn" class="dl-btn" style="border: none; cursor: pointer; padding: 11px 25px;"><i class="fas fa-plus-circle"></i> Add New Slide</button>
                            </form>

                            <!-- Current Slides Grid -->
                            <h4 style="margin-bottom: 15px; color: var(--portal-blue); font-size: 1rem;"><i class="fas fa-photo-video"></i> Current Slideshow Photos (<span id="slideCount">0</span>/6)</h4>
                            <div id="slidesGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px;">
                                <!-- Slides will load dynamically here -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Scroll Bar Tab -->
                <div id="admin-tab-scrollbar" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
                            <div>
                                <h3 style="color: var(--portal-blue); margin-bottom:4px;"><i class="fas fa-scroll" style="color:var(--accent-gold);"></i> Website Scroll Bar &amp; Ticker Manager</h3>
                                <p style="font-size:0.86rem; color:#64748b;">Customize the homepage scrolling ticker text (EN / සිංහල / தமிழ்), colors, speed, direction, icon, and box scroll speeds.</p>
                            </div>
                            <span id="sbPreviewStatusBadge" style="background:#d1fae5; color:#065f46; padding:5px 12px; border-radius:999px; font-size:0.8rem; font-weight:700;">Visible on Homepage</span>
                        </div>

                        <!-- Live Preview -->
                        <div style="margin-bottom: 24px;">
                            <label style="font-weight:600; font-size:0.82rem; color:#475569; display:block; margin-bottom:6px;"><i class="fas fa-eye"></i> Live Scroll Bar Preview (English)</label>
                            <div id="sbPreviewStrip" style="background: linear-gradient(135deg, #122340, #1e3a8a); color: #ffffff; padding: 12px 16px; border-radius: 10px; border-bottom: 2px solid #d4af37; font-size: 1.05rem; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
                                <marquee id="sbPreviewMarquee" behavior="scroll" direction="left" scrollamount="5">
                                    <i id="sbPreviewIcon" class="fas fa-bullhorn" style="color: #fbbf24; margin-right: 10px;"></i>
                                    <span id="sbPreviewText">Welcome to the Official Web Portal of the North Western Province Engineering Department</span>
                                </marquee>
                            </div>
                        </div>

                        <form id="scrollBarForm" style="display: grid; gap: 18px;">
                            <!-- Visibility Toggle -->
                            <div style="background:white; padding:16px 20px; border-radius:12px; border:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
                                <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-weight:600; color:var(--portal-blue);">
                                    <input type="checkbox" id="sbEnabled" checked style="width:18px; height:18px; cursor:pointer;">
                                    <span>Show Scroll Bar on Homepage</span>
                                </label>
                                <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-weight:500; color:#334155;">
                                    <input type="checkbox" id="sbPauseHover" checked style="width:17px; height:17px; cursor:pointer;">
                                    <span>Pause scrolling when mouse hovers</span>
                                </label>
                            </div>

                            <!-- Trilingual Scroll Text -->
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-language"></i> Scroll Bar Text (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Text</label><textarea id="sbTextEn" placeholder="Scrolling announcement text (English)" required></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> පෙළ</label><textarea id="sbTextSi" placeholder="සිංහල පණිවිඩය (Optional)"></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> உரை</label><textarea id="sbTextTa" placeholder="தமிழ் செய்தி (Optional)"></textarea></div>
                                </div>
                            </div>

                            <!-- Optional Link -->
                            <div style="background:white; padding:16px 20px; border-radius:12px; border:1px solid #e2e8f0;">
                                <label style="font-weight:600; font-size:0.86rem; color:var(--portal-blue); display:block; margin-bottom:6px;"><i class="fas fa-link"></i> Optional Clickable Link URL (Leave blank for text-only)</label>
                                <input type="text" id="sbLinkUrl" placeholder="e.g. https://... or #news or division.html?id=kurunegala" style="width:100%; padding:10px 14px; border-radius:8px; border:1px solid #cbd5e1;">
                            </div>

                            <!-- Appearance & Color Presets -->
                            <div style="background:white; padding:20px; border-radius:12px; border:1px solid #e2e8f0;">
                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                                    <h4 style="color:var(--portal-blue);"><i class="fas fa-palette" style="color:var(--accent-gold);"></i> Colors, Icon &amp; Font Size</h4>
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <button type="button" onclick="applyScrollBarPreset('#122340','#1e3a8a','#ffffff','#fbbf24')" style="background:#122340; color:white; border:none; padding:5px 11px; border-radius:6px; font-size:0.78rem; cursor:pointer;">Official Navy</button>
                                        <button type="button" onclick="applyScrollBarPreset('#991b1b','#dc2626','#ffffff','#fde047')" style="background:#b91c1c; color:white; border:none; padding:5px 11px; border-radius:6px; font-size:0.78rem; cursor:pointer;">Urgent Red</button>
                                        <button type="button" onclick="applyScrollBarPreset('#065f46','#059669','#ffffff','#fde68a')" style="background:#047857; color:white; border:none; padding:5px 11px; border-radius:6px; font-size:0.78rem; cursor:pointer;">Emerald Green</button>
                                        <button type="button" onclick="applyScrollBarPreset('#92400e','#d97706','#ffffff','#ffffff')" style="background:#b45309; color:white; border:none; padding:5px 11px; border-radius:6px; font-size:0.78rem; cursor:pointer;">Gold Banner</button>
                                    </div>
                                </div>
                                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap:14px;">
                                    <div>
                                        <label style="font-size:0.82rem; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Background Start</label>
                                        <input type="color" id="sbBgColor" value="#122340" style="width:100%; height:40px; padding:2px; border-radius:8px; border:1px solid #cbd5e1; cursor:pointer;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.82rem; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Background End</label>
                                        <input type="color" id="sbBgColor2" value="#1e3a8a" style="width:100%; height:40px; padding:2px; border-radius:8px; border:1px solid #cbd5e1; cursor:pointer;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.82rem; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Text Color</label>
                                        <input type="color" id="sbTextColor" value="#ffffff" style="width:100%; height:40px; padding:2px; border-radius:8px; border:1px solid #cbd5e1; cursor:pointer;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.82rem; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Icon Color</label>
                                        <input type="color" id="sbIconColor" value="#fbbf24" style="width:100%; height:40px; padding:2px; border-radius:8px; border:1px solid #cbd5e1; cursor:pointer;">
                                    </div>
                                    <div>
                                        <label style="font-size:0.82rem; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Leading Icon</label>
                                        <select id="sbIcon" style="width:100%; padding:9px 10px; border-radius:8px; border:1px solid #cbd5e1; background:white;">
                                            <option value="fa-bullhorn">Bullhorn (Announcement)</option>
                                            <option value="fa-bell">Bell (Alert)</option>
                                            <option value="fa-circle-info">Info Circle</option>
                                            <option value="fa-triangle-exclamation">Warning Triangle</option>
                                            <option value="fa-newspaper">Newspaper</option>
                                            <option value="fa-star">Star</option>
                                            <option value="fa-bolt">Bolt (Urgent)</option>
                                            <option value="none">No Icon</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style="font-size:0.82rem; font-weight:600; color:#475569; display:block; margin-bottom:4px;">Text Size</label>
                                        <select id="sbFontSize" style="width:100%; padding:9px 10px; border-radius:8px; border:1px solid #cbd5e1; background:white;">
                                            <option value="0.95rem">Small (0.95rem)</option>
                                            <option value="1.05rem" selected>Normal (1.05rem)</option>
                                            <option value="1.15rem">Large (1.15rem)</option>
                                            <option value="1.25rem">Extra Large (1.25rem)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Motion & Vertical Box Speeds -->
                            <div style="background:white; padding:20px; border-radius:12px; border:1px solid #e2e8f0; display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px;">
                                <div>
                                    <label style="font-size:0.84rem; font-weight:600; color:#475569; display:flex; justify-content:space-between; margin-bottom:6px;">
                                        <span>Ticker Scroll Speed</span>
                                        <strong id="sbSpeedVal" style="color:var(--portal-blue);">5</strong>
                                    </label>
                                    <input type="range" id="sbSpeed" min="1" max="15" value="5" style="width:100%; cursor:pointer;">
                                    <div style="display:flex; justify-content:space-between; font-size:0.74rem; color:#94a3b8;"><span>Slow (1)</span><span>Fast (15)</span></div>
                                </div>
                                <div>
                                    <label style="font-size:0.84rem; font-weight:600; color:#475569; display:block; margin-bottom:6px;">Scroll Direction</label>
                                    <select id="sbDirection" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1; background:white;">
                                        <option value="left">Right to Left (Default)</option>
                                        <option value="right">Left to Right</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="font-size:0.84rem; font-weight:600; color:#475569; display:block; margin-bottom:6px;">Announcements Box Scroll Speed (0–10)</label>
                                    <input type="number" id="sbAnnSpeed" min="0" max="10" value="2" style="width:100%; padding:9px 12px; border-radius:8px; border:1px solid #cbd5e1;">
                                    <span style="font-size:0.74rem; color:#94a3b8;">0 = Paused / Static</span>
                                </div>
                                <div>
                                    <label style="font-size:0.84rem; font-weight:600; color:#475569; display:block; margin-bottom:6px;">Latest News Box Scroll Speed (0–10)</label>
                                    <input type="number" id="sbNewsSpeed" min="0" max="10" value="2" style="width:100%; padding:9px 12px; border-radius:8px; border:1px solid #cbd5e1;">
                                    <span style="font-size:0.74rem; color:#94a3b8;">0 = Paused / Static</span>
                                </div>
                            </div>

                            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                                <button type="submit" class="dl-btn" style="flex:1; min-width:220px; border:none; cursor:pointer; justify-content:center; padding:13px 25px;">
                                    <i class="fas fa-save"></i> Save Scroll Bar Settings
                                </button>
                                <button type="button" onclick="resetScrollBarDefaults()" style="background:#64748b; color:white; border:none; padding:13px 22px; border-radius:30px; cursor:pointer; font-weight:500; display:inline-flex; align-items:center; gap:8px;">
                                    <i class="fas fa-undo"></i> Reset Default Style
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Organization Chart Tab -->
                <div id="admin-tab-orgchart" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
                            <div>
                                <h3 style="color: var(--portal-blue); margin-bottom:4px;"><i class="fas fa-sitemap" style="color:var(--accent-gold);"></i> Department Organization Chart Manager</h3>
                                <p style="font-size:0.86rem; color:#64748b;">Update the Department Organizational Chart shown under About Us &rarr; Organization Chart. Upload a main chart (used for all languages) and optional Sinhala or Tamil charts.</p>
                            </div>
                            <span id="orgChartStatusBadge" style="background:#e2e8f0; color:#334155; padding:5px 12px; border-radius:999px; font-size:0.8rem; font-weight:700;">Using Official Default</span>
                        </div>

                        <!-- Live Main Preview Card -->
                        <div style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:18px; margin-bottom:24px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                                <strong style="color:var(--portal-blue); font-size:0.95rem;"><i class="fas fa-eye" style="color:var(--accent-gold);"></i> Current Active Organization Chart (Main / English)</strong>
                                <a id="orgChartPreviewLink" href="DEPARTMENT%20ORGANISATION%20CHRT%201-Model.jpg%20(1).jpeg" target="_blank" rel="noopener" style="font-size:0.82rem; font-weight:600; color:var(--portal-light-blue); text-decoration:none;">
                                    <i class="fas fa-up-right-from-square"></i> Open Full Size
                                </a>
                            </div>
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; text-align:center;">
                                <img id="orgChartPreviewEn" src="DEPARTMENT ORGANISATION CHRT 1-Model.jpg (1).jpeg" alt="Organization Chart Preview" style="max-width:100%; max-height:420px; width:auto; height:auto; object-fit:contain; border-radius:6px; display:block; margin:0 auto;">
                            </div>
                        </div>

                        <!-- Upload Form -->
                        <form id="orgChartUploadForm" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:20px; margin-bottom:24px; display:grid; gap:18px;">
                            <div>
                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
                                    <label style="font-weight:700; color:var(--portal-blue);"><span class="lang-badge en">MAIN / EN</span> Main / English Organization Chart Image</label>
                                    <button type="button" id="orgChartRemoveEnBtn" onclick="resetOrgChart('en')" style="display:none; background:#fee2e2; color:#991b1b; border:1px solid #fecaca; padding:4px 10px; border-radius:6px; cursor:pointer; font-size:0.78rem; font-weight:600;"><i class="fas fa-trash"></i> Revert EN to Default</button>
                                </div>
                                <p style="font-size:0.82rem; color:#64748b; margin-bottom:8px;">Used for all languages unless a dedicated Sinhala or Tamil chart is uploaded below. Supports JPG, PNG, WebP (max 10 MB).</p>
                                <input type="file" id="orgChartFileEn" accept="image/*" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1; background:#f8fafc;">
                            </div>

                            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:16px;">
                                <!-- Optional Sinhala Chart -->
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                                        <label style="font-weight:700; font-size:0.86rem; color:#334155;"><span class="lang-badge si">සිං</span> Optional Sinhala Chart</label>
                                        <button type="button" id="orgChartRemoveSiBtn" onclick="resetOrgChart('si')" style="display:none; background:#fee2e2; color:#991b1b; border:1px solid #fecaca; padding:3px 9px; border-radius:6px; cursor:pointer; font-size:0.75rem; font-weight:600;"><i class="fas fa-times"></i> Remove SI</button>
                                    </div>
                                    <input type="file" id="orgChartFileSi" accept="image/*" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1; background:#ffffff; font-size:0.84rem;">
                                    <div id="orgChartPreviewSiWrap" style="display:none; margin-top:10px; text-align:center; background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:8px;">
                                        <img id="orgChartPreviewSi" src="" alt="Sinhala Org Chart Preview" style="max-width:100%; max-height:170px; object-fit:contain; display:block; margin:0 auto;">
                                    </div>
                                </div>

                                <!-- Optional Tamil Chart -->
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                                        <label style="font-weight:700; font-size:0.86rem; color:#334155;"><span class="lang-badge ta">த</span> Optional Tamil Chart</label>
                                        <button type="button" id="orgChartRemoveTaBtn" onclick="resetOrgChart('ta')" style="display:none; background:#fee2e2; color:#991b1b; border:1px solid #fecaca; padding:3px 9px; border-radius:6px; cursor:pointer; font-size:0.75rem; font-weight:600;"><i class="fas fa-times"></i> Remove TA</button>
                                    </div>
                                    <input type="file" id="orgChartFileTa" accept="image/*" style="width:100%; padding:8px; border-radius:8px; border:1px solid #cbd5e1; background:#ffffff; font-size:0.84rem;">
                                    <div id="orgChartPreviewTaWrap" style="display:none; margin-top:10px; text-align:center; background:#ffffff; border:1px solid #e2e8f0; border-radius:6px; padding:8px;">
                                        <img id="orgChartPreviewTa" src="" alt="Tamil Org Chart Preview" style="max-width:100%; max-height:170px; object-fit:contain; display:block; margin:0 auto;">
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex; gap:12px; flex-wrap:wrap; padding-top:4px;">
                                <button type="submit" class="dl-btn" style="flex:1; min-width:220px; border:none; cursor:pointer; justify-content:center; padding:12px 24px;">
                                    <i class="fas fa-upload"></i> Upload &amp; Save Chart
                                </button>
                                <button type="button" onclick="resetOrgChart('all')" style="background:#ef4444; color:white; border:none; padding:12px 20px; border-radius:8px; cursor:pointer; font-weight:600; display:inline-flex; align-items:center; gap:8px;">
                                    <i class="fas fa-undo"></i> Reset All to Default Chart
                                </button>
                            </div>
                        </form>

                        <!-- Optional Trilingual Caption / Note Form -->
                        <form id="orgChartCaptionForm" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:20px; display:grid; gap:14px;">
                            <div class="tri-group" style="grid-column:auto; border:none; padding:0; background:transparent;">
                                <div class="tri-group-title"><i class="fas fa-comment-alt" style="color:var(--accent-gold);"></i> Optional Note / Effective Date Below Chart (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> English Note</label><input type="text" id="orgChartCaptionEn" placeholder="e.g., Effective from 2026 (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> සිංහල සටහන</label><input type="text" id="orgChartCaptionSi" placeholder="උදා: 2026 සිට ක්‍රියාත්මකයි"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தமிழ் குறிப்பு</label><input type="text" id="orgChartCaptionTa" placeholder="உதா: 2026 முதல் அமுல்"></div>
                                </div>
                            </div>
                            <button type="submit" class="dl-btn" style="width:fit-content; border:none; cursor:pointer; padding:11px 22px;">
                                <i class="fas fa-save"></i> Save Organization Chart Note
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Divisions Tab -->
                <div id="admin-tab-divisions" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-network-wired"></i> Update Division Office Details</h3>
                        <div style="margin-bottom: 20px;">
                            <label style="font-weight:600; display:block; margin-bottom:5px;">Select Division Office to Edit:</label>
                            <select id="divisionSelect" onchange="populateDivisionEditForm()" style="width:100%; padding:12px; border-radius:8px; border:1px solid #ddd; background:white; cursor:pointer;">
                                <option value="">-- Choose Division --</option>
                            </select>
                        </div>
                        <form id="divisionEditForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; display:none;">
                            <input type="hidden" id="divSlug">
                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Division Name (English)</label>
                                    <input type="text" id="divNameEn" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Division Name (Sinhala)</label>
                                    <input type="text" id="divNameSi" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Division Name (Tamil)</label>
                                    <input type="text" id="divNameTa" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>
                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Location (English)</label>
                                    <input type="text" id="divLocEn" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Location (Sinhala)</label>
                                    <input type="text" id="divLocSi" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Location (Tamil)</label>
                                    <input type="text" id="divLocTa" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Address (English)</label>
                                <input type="text" id="divAddrEn" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Address (Sinhala)</label>
                                <input type="text" id="divAddrSi" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Address (Tamil)</label>
                                <input type="text" id="divAddrTa" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-user-tie"></i> Key Staff Roles Summary (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Key Staff Roles</label><input type="text" id="divKeyStaffEn" placeholder="e.g. Divisional Engineer, Divisional Assistant"></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> ප්‍රධාන කාර්ය මණ්ඩලය</label><input type="text" id="divKeyStaffSi" placeholder="උදා: ප්‍රාදේශීය ඉංජිනේරු, ප්‍රාදේශීය සහකාර"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> முக்கிய ஊழியர்கள்</label><input type="text" id="divKeyStaffTa" placeholder="பிரதேச பொறியியலாளர்..."></div>
                                </div>
                            </div>
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Phone Number</label>
                                <input type="text" id="divPhone" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Fax Number</label>
                                <input type="text" id="divFax" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Email Address</label>
                                <input type="email" id="divEmail" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Division Banner Image (Optional)</label>
                                <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">
                                    <input type="file" id="divBanner" accept="image/*" style="flex: 1; padding:10px; border-radius:8px; border:1px solid #ddd; background: white;">
                                    <button type="button" id="divRemoveBannerBtn" onclick="removeDivisionBanner()" style="display: none; background: #ef4444; color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; transition: background 0.3s; align-items: center; gap: 5px;"><i class="fas fa-trash"></i> Remove Banner</button>
                                </div>
                                <input type="hidden" id="divRemoveBannerFlag" value="0">
                                <div id="divBannerPreviewContainer" style="margin-top:10px; display:none;">
                                    <span style="font-size:0.85rem; color:#64748b; display:block; margin-bottom:5px;">Current Banner:</span>
                                    <img id="divBannerPreview" src="" style="max-width: 100%; max-height: 180px; border-radius: 8px; border: 1px solid #ddd; object-fit: contain; background: #f8fafc;">
                                </div>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Division Profile Photo / Logo (Optional)</label>
                                <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">
                                    <input type="file" id="divLogo" accept="image/*" style="flex: 1; padding:10px; border-radius:8px; border:1px solid #ddd; background: white;">
                                    <button type="button" id="divRemoveLogoBtn" onclick="removeDivisionLogo()" style="display: none; background: #ef4444; color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; transition: background 0.3s; align-items: center; gap: 5px;"><i class="fas fa-trash"></i> Remove Logo</button>
                                </div>
                                <input type="hidden" id="divRemoveLogoFlag" value="0">
                                <div id="divLogoPreviewContainer" style="margin-top:10px; display:none;">
                                    <img id="divLogoPreview" src="" style="max-width: 180px; max-height: 120px; border-radius: 12px; border: 2px solid #d4af37; object-fit: contain; background: white;">
                                </div>
                            </div>
                            <button type="submit" class="dl-btn" style="border: none; cursor: pointer; grid-column: span 2; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Division Details</button>
                        </form>
                        
                        <div id="divisionStaffSection" style="display: none; margin-top: 40px; border-top: 1px dashed var(--border-glass); padding-top: 30px;">
                            <h3 style="margin-bottom: 20px; color: var(--portal-blue); font-size: 1.2rem;"><i class="fas fa-users"></i> Division Key Staff</h3>
                            
                            <!-- List of current staff in this division -->
                            <div id="division-staff-list" style="display: grid; gap: 10px; margin-bottom: 20px;"></div>
                            
                            <!-- Sub-form to add/edit division staff -->
                            <div style="background: white; padding: 20px; border-radius: 12px; border: 1px solid var(--border-glass);">
                                <h4 id="divStaffFormHeader" style="margin-bottom: 15px; color: var(--portal-blue); font-size: 1.05rem; font-weight: 600;"><i class="fas fa-user-plus"></i> Add Division Staff Member</h4>
                                <form id="divStaffForm" style="display: grid; gap: 12px; grid-template-columns: 1fr 1fr;">
                                    <input type="hidden" id="divStaffId" value="">
                                    <div class="tri-group">
                                        <div class="tri-group-title"><i class="fas fa-user"></i> Staff Name (EN / සිංහල / தமிழ்)</div>
                                        <div class="tri-row-3">
                                            <div class="tri-col"><label><span class="lang-badge en">EN</span> Name</label><input type="text" id="divStaffName" placeholder="Staff Name (e.g. Eng. K. Kumara)" required></div>
                                            <div class="tri-col"><label><span class="lang-badge si">සිං</span> නම</label><input type="text" id="divStaffNameSi" placeholder="නම සිංහලෙන් (Optional)"></div>
                                            <div class="tri-col"><label><span class="lang-badge ta">த</span> பெயர்</label><input type="text" id="divStaffNameTa" placeholder="பெயர் தமிழில் (Optional)"></div>
                                        </div>
                                    </div>
                                    <div class="tri-group">
                                        <div class="tri-group-title"><i class="fas fa-id-badge"></i> Designation (EN / සිංහල / தமிழ்)</div>
                                        <div class="tri-row-3">
                                            <div class="tri-col"><label><span class="lang-badge en">EN</span> Designation</label><input type="text" id="divStaffTitle" placeholder="Designation (e.g. Divisional Engineer)" required></div>
                                            <div class="tri-col"><label><span class="lang-badge si">සිං</span> තනතුර</label><input type="text" id="divStaffTitleSi" placeholder="තනතුර සිංහලෙන් (Optional)"></div>
                                            <div class="tri-col"><label><span class="lang-badge ta">த</span> பதவி</label><input type="text" id="divStaffTitleTa" placeholder="பதவி தமிழில் (Optional)"></div>
                                        </div>
                                    </div>
                                    <input type="text" id="divStaffPhone" placeholder="Phone Number" required style="padding: 10px; border-radius: 8px; border: 1px solid #ddd;">
                                    <input type="email" id="divStaffEmail" placeholder="Email Address (Optional)" style="padding: 10px; border-radius: 8px; border: 1px solid #ddd;">
                                    
                                    <div style="grid-column: span 2; display: flex; gap: 10px; margin-top: 5px;">
                                        <button type="submit" id="divStaffSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 10px 20px;"><i class="fas fa-save"></i> Save Staff Member</button>
                                        <button type="button" id="divStaffCancelBtn" onclick="cancelDivStaffEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 10px 20px;"><i class="fas fa-times"></i> Cancel</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <hr style="border:none; border-top:1.5px solid var(--accent-gold); margin: 35px 0;">

                        <!-- Divisional Engineers Divisions Map Image Manager -->
                        <h3 style="margin-bottom: 12px; color: var(--portal-blue);"><i class="fas fa-map-marked-alt"></i> Homepage Divisions Map Image</h3>
                        <p style="color:#64748b; font-size:0.9rem; margin-bottom:15px;">Upload a custom Divisional Engineers Divisions map image to display below Announcements on the homepage, or keep/reset to the official default map.</p>
                        <div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap; background:white; padding:20px; border-radius:12px; border:1px solid #e2e8f0;">
                            <img id="divMapPreviewImg" src="divisional_map.jpg?v=2" alt="Divisions Map Preview" style="width:150px; height:auto; border-radius:8px; border:1px solid #cbd5e1;">
                            <form id="divMapUploadForm" style="flex:1; min-width:250px; display:flex; flex-direction:column; gap:12px;">
                                <input type="file" id="divMapFile" accept="image/*" style="padding:10px; border-radius:8px; border:1px solid #ddd; background:#f8fafc;">
                                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                    <button type="submit" class="dl-btn" style="border:none; cursor:pointer; padding:10px 20px;"><i class="fas fa-upload"></i> Upload Map Image</button>
                                    <button type="button" id="divMapResetBtn" onclick="resetDivisionsMap()" style="background:#ef4444; color:white; border:none; padding:10px 18px; border-radius:30px; cursor:pointer; font-weight:500;"><i class="fas fa-undo"></i> Reset to Default Map</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Services Tab -->
                <div id="admin-tab-services" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-hand-holding-hand"></i> Update Services Details</h3>
                        <form id="servicesForm" style="display: grid; gap: 20px; margin-bottom: 30px;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Investigations & Feasibility (One item per line)</label>
                                <textarea id="setServiceInvEn" placeholder="Items (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceInvSi" placeholder="Items (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceInvTa" placeholder="Items (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Detailed Engineering (One item per line)</label>
                                <textarea id="setServiceEngEn" placeholder="Items (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceEngSi" placeholder="Items (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceEngTa" placeholder="Items (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <div style="margin-top: 10px;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Detailed Engineering Description</label>
                                <textarea id="setServiceEngDescEn" placeholder="Description (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceEngDescSi" placeholder="Description (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceEngDescTa" placeholder="Description (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Construction Management (One item per line)</label>
                                <textarea id="setServiceConstEn" placeholder="Items (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceConstSi" placeholder="Items (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceConstTa" placeholder="Items (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <div style="margin-top: 10px;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Construction Management Description</label>
                                <textarea id="setServiceConstDescEn" placeholder="Description (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceConstDescSi" placeholder="Description (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceConstDescTa" placeholder="Description (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Operation & Maintenance (One item per line)</label>
                                <textarea id="setServiceOpEn" placeholder="Items (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceOpSi" placeholder="Items (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceOpTa" placeholder="Items (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <hr style="border:none; border-top:1px solid #ddd;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Institutional & Manpower (One item per line)</label>
                                <textarea id="setServiceInstEn" placeholder="Items (English)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceInstSi" placeholder="Items (Sinhala)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd; margin-bottom:8px;"></textarea>
                                <textarea id="setServiceInstTa" placeholder="Items (Tamil)" required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <button type="submit" class="dl-btn" style="border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Services Details</button>
                        </form>
                    </div>
                </div>

                <!-- Procurements Tab -->
                <div id="admin-tab-procurements" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="procurementFormHeader" style="margin-bottom: 10px; color: var(--portal-blue);"><i class="fas fa-plus"></i> Add Procurement / Tender Notice</h3>
                        <p style="font-size: 0.85rem; color: #1e3a8a; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 9px 14px; margin-bottom: 18px;">
                            <i class="fas fa-clock" style="color: var(--accent-gold); margin-right: 6px;"></i>
                            <strong>Auto-Expiry Policy:</strong> Every procurement notice automatically expires at the end of <strong>1 month</strong> after its Publish Date.
                        </p>
                        <form id="addProcurementForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="procurementId" value="">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-file-invoice"></i> Tender / Notice Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="procTitle" placeholder="Tender Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="procTitleSi" placeholder="ටෙන්ඩර් මාතෘකාව (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="procTitleTa" placeholder="ஏலத் தலைப்பு (Optional)"></div>
                                </div>
                            </div>
                            <div>
                                <label style="font-weight: 600; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Publish Date</label>
                                <input type="date" id="procPublishDate" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            <div>
                                <label style="font-weight: 600; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Expiry Date (Auto: +1 Month)</label>
                                <input type="date" id="procExpiryDate" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            <input type="file" id="procFile" style="grid-column: span 2; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            <select id="procStatus" style="grid-column: span 2; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                <option value="active">Active</option>
                                <option value="expired">Expired</option>
                            </select>
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="procSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-upload"></i> Publish Notice</button>
                                <button type="button" id="procCancelBtn" onclick="cancelProcurementEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">All Procurement Notices (Active &amp; Expired)</h3>
                        <div id="admin-procurements-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Projects Tab -->
                <div id="admin-tab-projects" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="projectFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-plus"></i> Add Department Project</h3>
                        <form id="addProjectForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="projectId" value="">
                            <select id="projCategory" required style="grid-column: span 2; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                <option value="summary">Project Count/Financial Summary</option>
                                <option value="key">Key Ongoing Project</option>
                                <option value="completed">Completed Project</option>
                            </select>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-heading"></i> Project Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="projTitleEn" placeholder="Project Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="projTitleSi" placeholder="Project Title (Sinhala)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="projTitleTa" placeholder="Project Title (Tamil)"></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-align-left"></i> Project Description (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Description</label><textarea id="projDescEn" placeholder="Project Description (English)" required></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> විස්තරය</label><textarea id="projDescSi" placeholder="Project Description (Sinhala)"></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> விளக்கம்</label><textarea id="projDescTa" placeholder="Project Description (Tamil)"></textarea></div>
                                </div>
                            </div>
                            <input type="text" id="projFinancial" placeholder="Financial details (e.g. LKR 150 Million)" style="padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                            <div style="display:flex; flex-direction:column; justify-content:center;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Main Cover Images (Optional)</label>
                                <input type="file" id="projImage" multiple accept="image/*" style="width:100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                <span style="font-size:0.75rem; color:#64748b; margin-top:3px; margin-left:5px;">Select up to 4 images</span>
                            </div>
                            
                            <div style="grid-column: span 2;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Project Photo Gallery Type</label>
                                <select id="projGalleryType" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                    <option value="none">No Gallery / Photos</option>
                                    <option value="renovation">Before / After Renovation Photos</option>
                                    <option value="event">Event / Gallery Photos</option>
                                </select>
                            </div>
                            
                            <!-- Before/After Renovation inputs for projects -->
                            <div id="projRenovationPhotosContainer" style="grid-column: span 2; display: none; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Before Renovation Photos (Optional, Can upload multiple)</label>
                                    <input type="file" id="projImageBefore" multiple style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                </div>
                                <div>
                                    <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">After Renovation Photos (Optional, Can upload multiple)</label>
                                    <input type="file" id="projImageAfter" multiple style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                </div>
                            </div>
                            
                            <!-- Event Photos input for projects -->
                            <div id="projEventPhotosContainer" style="grid-column: span 2; display: none;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Event / Gallery Photos (Optional, Can upload multiple)</label>
                                <input type="file" id="projImageEvent" multiple style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="projSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Project</button>
                                <button type="button" id="projCancelBtn" onclick="cancelProjectEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Projects</h3>
                        <div id="admin-projects-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Gallery Tab -->
                <div id="admin-tab-gallery" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="galleryFormHeader" style="margin-bottom: 10px; color: var(--portal-blue);"><i class="fas fa-plus"></i> Create Event Photo Album (Gallery)</h3>
                        <p style="font-size: 0.85rem; color: #1e3a8a; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 9px 14px; margin-bottom: 18px;">
                            <i class="fas fa-images" style="color: var(--accent-gold); margin-right: 6px;"></i>
                            Upload up to <strong>20 photos</strong> together under a single <strong>Event / Topic</strong>. Visitors can click the Event to view all its photos; you can also edit an Event anytime to add or remove photos.
                        </p>
                        <form id="addGalleryForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="galleryId" value="">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-heading"></i> Event / Topic Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Event Title</label><input type="text" id="galTitle" placeholder="Event / Topic Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="galTitleSi" placeholder="වැඩසටහන් මාතෘකාව (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="galTitleTa" placeholder="நிகழ்வு தலைப்பு (Optional)"></div>
                                </div>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Event Date (Optional)</label>
                                <input type="date" id="galEventDate" style="width: 100%; max-width: 280px; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-align-left"></i> Event Description (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Description</label><input type="text" id="galDesc" placeholder="Brief Event Description (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> විස්තරය</label><input type="text" id="galDescSi" placeholder="විස්තරය සිංහලෙන් (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> விளக்கம்</label><input type="text" id="galDescTa" placeholder="விளக்கம் தமிழில் (Optional)"></div>
                                </div>
                            </div>
                            <div style="grid-column: span 2; display: flex; flex-direction: column;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Select Event Photo(s)</label>
                                <input type="file" id="galImage" multiple accept="image/*" style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                <span style="font-size:0.75rem; color:#64748b; margin-top:3px; margin-left:5px;">Select up to 20 photos for this event (when editing, newly chosen photos are added to this event)</span>
                            </div>
                            <div id="galExistingPhotosWrap" style="display:none; grid-column: span 2; background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; padding:12px;">
                                <label style="font-size: 0.84rem; font-weight: 700; color: var(--portal-blue); display: block; margin-bottom: 8px;"><i class="fas fa-photo-film"></i> Current Photos in This Event (Click &times; to remove individual photo)</label>
                                <div id="galExistingPhotosGrid" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap:10px;"></div>
                            </div>
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="galSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-upload"></i> Create Event Album</button>
                                <button type="button" id="galCancelBtn" onclick="cancelGalleryEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Event Albums</h3>
                        <div id="admin-gallery-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Announcements Tab -->
                <div id="admin-tab-announcements" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="announcementFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-bullhorn"></i> Add Announcement</h3>
                        <form id="addAnnouncementForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="announcementId" value="">
                            <select id="annCategory" required style="padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                <option value="internal">Internal Announcement</option>
                                <option value="outside">Outside Announcement</option>
                            </select>
                            <input type="text" id="annUrl" placeholder="Link URL (optional, e.g. details.html)" style="padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-bullhorn"></i> Announcement Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="annTitle" placeholder="Announcement Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="annTitleSi" placeholder="නිවේදන මාතෘකාව (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="annTitleTa" placeholder="அறிவிப்பு தலைப்பு (Optional)"></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-tag"></i> Badge Text (Optional - EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Badge</label><input type="text" id="annBadge" placeholder="e.g. New, Hot"></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> ලේබලය</label><input type="text" id="annBadgeSi" placeholder="උදා: අලුත්"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> குறி</label><input type="text" id="annBadgeTa" placeholder="எ.கா. புதியது"></div>
                                </div>
                            </div>
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="annSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Announcement</button>
                                <button type="button" id="annCancelBtn" onclick="cancelAnnouncementEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Announcements</h3>
                        <div id="admin-announcements-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Latest News Tab -->
                <div id="admin-tab-news" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="newsFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-newspaper"></i> Add News Article</h3>
                        <form id="addNewsForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="newsId" value="">
                            <select id="newsCategory" required style="padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                <option value="dept-news">Department News</option>
                                <option value="prov-news">Provincial News</option>
                            </select>
                            <input type="date" id="newsDate" required style="padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-newspaper"></i> News Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="newsTitle" placeholder="News Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="newsTitleSi" placeholder="පුවත් මාතෘකාව (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="newsTitleTa" placeholder="செய்தி தலைப்பு (Optional)"></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-align-left"></i> News Content (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Content</label><textarea id="newsContent" placeholder="News Content (English)" required></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> විස්තරය</label><textarea id="newsContentSi" placeholder="පුවත් විස්තරය (Optional)"></textarea></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> உள்ளடக்கம்</label><textarea id="newsContentTa" placeholder="செய்தி விபரம் (Optional)"></textarea></div>
                                </div>
                            </div>
                            <input type="text" id="newsUrl" placeholder="Read More Link URL (optional)" style="grid-column: span 2; padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                            
                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr; gap: 15px;">
                                <div>
                                    <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Main News Cover Photo (Optional)</label>
                                    <input type="file" id="newsImage" style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                </div>
                            </div>
                            
                            <div style="grid-column: span 2;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">News Photo Gallery Type</label>
                                <select id="newsGalleryType" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                    <option value="none">No Gallery / Photos</option>
                                    <option value="renovation">Before / After Renovation Photos</option>
                                    <option value="event">Event / Gallery Photos</option>
                                </select>
                            </div>
                            
                            <!-- Before/After Renovation inputs -->
                            <div id="newsRenovationPhotosContainer" style="grid-column: span 2; display: none; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Before Renovation Photos (Optional, Can upload multiple)</label>
                                    <input type="file" id="newsImageBefore" multiple style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                </div>
                                <div>
                                    <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">After Renovation Photos (Optional, Can upload multiple)</label>
                                    <input type="file" id="newsImageAfter" multiple style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                                </div>
                            </div>
                            
                            <!-- Event Photos input -->
                            <div id="newsEventPhotosContainer" style="grid-column: span 2; display: none;">
                                <label style="font-size: 0.85rem; font-weight: 600; color: #475569; display: block; margin-bottom: 5px;">Event / Gallery Photos (Optional, Can upload multiple)</label>
                                <input type="file" id="newsImageEvent" multiple style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="newsSubmitBtn" class="dl-btn" style="border: none; cursor: pointer; flex: 1; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Publish News</button>
                                <button type="button" id="newsCancelBtn" onclick="cancelNewsEdit()" style="display:none; background:#64748b; color:white; border:none; padding:12px 25px; border-radius:30px; font-size:0.95rem; font-weight:500; cursor:pointer; justify-content:center; align-items:center; gap:8px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Articles</h3>
                        <div id="admin-news-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Courses Tab -->
                <div id="admin-tab-courses" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="courseFormHeader" style="margin-bottom: 10px; color: var(--portal-blue);"><i class="fas fa-graduation-cap"></i> Add Course / Event</h3>
                        <p style="font-size: 0.85rem; color: #1e3a8a; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 9px 14px; margin-bottom: 18px;">
                            <i class="fas fa-clock" style="color: var(--accent-gold); margin-right: 6px;"></i>
                            <strong>Auto-Expiry:</strong> Set an optional <strong>Expire Date</strong> to automatically expire and hide this course/event from the homepage after that date.
                        </p>
                        <form id="addCourseForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="courseId" value="">
                            <div style="grid-column: span 2;">
                                <label style="font-weight: 600; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Category</label>
                                <select id="courseCategory" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                    <option value="upcoming">Upcoming Course/Event</option>
                                    <option value="completed">Completed Course/Event</option>
                                </select>
                            </div>
                            <div>
                                <label style="font-weight: 600; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Event Date</label>
                                <input type="date" id="courseDate" required style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            <div>
                                <label style="font-weight: 600; font-size: 0.85rem; color: #475569; display: block; margin-bottom: 5px;">Expire Date (Optional)</label>
                                <input type="date" id="courseExpiryDate" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-graduation-cap"></i> Course / Event Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="courseTitle" placeholder="Course Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="courseTitleSi" placeholder="පාඨමාලා නාමය (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="courseTitleTa" placeholder="பயிற்சி தலைப்பு (Optional)"></div>
                                </div>
                            </div>
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-location-dot"></i> Location (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Location</label><input type="text" id="courseLocation" placeholder="Location (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> ස්ථානය</label><input type="text" id="courseLocationSi" placeholder="ස්ථානය සිංහලෙන් (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> இடம்</label><input type="text" id="courseLocationTa" placeholder="இடம் தமிழில் (Optional)"></div>
                                </div>
                            </div>
                            <input type="text" id="courseUrl" placeholder="Event Details URL (optional)" style="grid-column: span 2; padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px; color:#475569; font-size:0.9rem;">Icon Style</label>
                                    <select id="courseIcon" style="width:100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white; cursor:pointer;">
                                        <option value="fa-graduation-cap">Graduation Cap (fa-graduation-cap)</option>
                                        <option value="fa-laptop-code">Laptop Code (fa-laptop-code)</option>
                                        <option value="fa-user-gear">User Gear (fa-user-gear)</option>
                                        <option value="fa-calculator">Calculator (fa-calculator)</option>
                                        <option value="fa-calendar-days">Calendar (fa-calendar-days)</option>
                                        <option value="fa-book">Book (fa-book)</option>
                                        <option value="fa-award">Award (fa-award)</option>
                                        <option value="fa-users">Users / Team (fa-users)</option>
                                        <option value="fa-chalkboard-user">Chalkboard User (fa-chalkboard-user)</option>
                                        <option value="fa-network-wired">Network Wired (fa-network-wired)</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px; color:#475569; font-size:0.9rem;">Custom Icon Class (Optional)</label>
                                    <input type="text" id="courseIconCustom" placeholder="e.g. fa-flag (overrides selection)" style="width:100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                                </div>
                            </div>
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="courseSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Course</button>
                                <button type="button" id="courseCancelBtn" onclick="cancelCourseEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Courses & Events</h3>
                        <div id="admin-courses-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Links Tab -->
                <div id="admin-tab-links" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="linkFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-link"></i> Add Important Link</h3>
                        <form id="addLinkForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="linkId" value="">
                            <select id="linkCategory" required style="padding: 12px; border-radius: 10px; border: 1px solid #ddd; background:white;">
                                <option value="govt-links">Government Link</option>
                                <option value="tech-links">Engineering Link</option>
                            </select>
                            <input type="url" id="linkUrl" placeholder="Target URL (e.g. https://govt.lk)" required style="padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                            <div class="tri-group">
                                <div class="tri-group-title"><i class="fas fa-link"></i> Link Title (EN / සිංහල / தமிழ்)</div>
                                <div class="tri-row-3">
                                    <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="linkTitle" placeholder="Link Text Title (English)" required></div>
                                    <div class="tri-col"><label><span class="lang-badge si">සිං</span> මාතෘකාව</label><input type="text" id="linkTitleSi" placeholder="සබැඳි නාමය (Optional)"></div>
                                    <div class="tri-col"><label><span class="lang-badge ta">த</span> தலைப்பு</label><input type="text" id="linkTitleTa" placeholder="இணைப்பு பெயர் (Optional)"></div>
                                </div>
                            </div>
                            <input type="file" id="linkImage" style="grid-column: span 2; padding: 10px; border-radius: 10px; border: 1px solid #ddd; background: white;">
                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="linkSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Link</button>
                                <button type="button" id="linkCancelBtn" onclick="cancelLinkEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Links</h3>
                        <div id="admin-links-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- Achievements Tab -->
                <div id="admin-tab-achievements" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="achievementFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-trophy"></i> Add Achievement</h3>
                        <form id="addAchievementForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="achievementId" value="">
                            
                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Title (English)</label>
                                    <input type="text" id="achTitleEn" placeholder="e.g. Construction Excellence" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Title (Sinhala)</label>
                                    <input type="text" id="achTitleSi" placeholder="ජයග්‍රහණයේ මාතෘකාව" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Title (Tamil)</label>
                                    <input type="text" id="achTitleTa" placeholder="தலைப்பு" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>

                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Description (English)</label>
                                <textarea id="achDescEn" placeholder="Describe the achievement in English..." required style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Description (Sinhala)</label>
                                <textarea id="achDescSi" placeholder="විස්තරය සිංහලෙන්..." style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Description (Tamil)</label>
                                <textarea id="achDescTa" placeholder="විස්තරය දෙමළෙන්..." style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #ddd;"></textarea>
                            </div>

                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Icon Style</label>
                                <select id="achIconClass" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; background:white; cursor:pointer;">
                                    <option value="fa-trophy">Trophy (fa-trophy)</option>
                                    <option value="fa-building">Building (fa-building)</option>
                                    <option value="fa-award">Award (fa-award)</option>
                                    <option value="fa-medal">Medal (fa-medal)</option>
                                    <option value="fa-star">Star (fa-star)</option>
                                    <option value="fa-graduation-cap">Graduation Cap (fa-graduation-cap)</option>
                                    <option value="fa-users">Users / Team (fa-users)</option>
                                    <option value="fa-check-double">Check Double (fa-check-double)</option>
                                    <option value="fa-chart-line">Chart Line (fa-chart-line)</option>
                                    <option value="fa-landmark">Landmark (fa-landmark)</option>
                                    <option value="fa-gears">Gears (fa-gears)</option>
                                </select>
                            </div>
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Custom Icon Class (Optional)</label>
                                <input type="text" id="achIconClassCustom" placeholder="e.g. fa-flag (overrides selection)" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>

                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="achSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save Achievement</button>
                                <button type="button" id="achCancelBtn" onclick="cancelAchievementEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing Achievements</h3>
                        <div id="admin-achievements-list" style="display: grid; gap: 10px;"></div>
                    </div>
                </div>

                <!-- RTI Officers Tab -->
                <div id="admin-tab-rti_officers" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 id="rtiOfficerFormHeader" style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-plus"></i> Add RTI Officer</h3>
                        <form id="addRtiOfficerForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr; margin-bottom: 30px;">
                            <input type="hidden" id="rtiOfficerId" value="">
                            
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Role Type</label>
                                <select id="rtiRoleType" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; background:white; cursor:pointer;">
                                    <option value="designated">Designated Officer (නම් කළ නිලධාරියා)</option>
                                    <option value="information">Information Officer (තොරතුරු නිලධාරි)</option>
                                </select>
                            </div>
                            
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Phone Number</label>
                                <input type="text" id="rtiPhone" placeholder="e.g. +94 37 222 4510" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>
                            
                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Full Name (English)</label>
                                    <input type="text" id="rtiNameEn" placeholder="e.g. T.H.M.D.C.E. Peiris" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Full Name (Sinhala)</label>
                                    <input type="text" id="rtiNameSi" placeholder="e.g. ටී.එච්.එම්.ඩී.සී.ඊ. පීරිස්" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Full Name (Tamil)</label>
                                    <input type="text" id="rtiNameTa" placeholder="e.g. டி.எச்.எம்.டி.சி.ஈ. பீரிஸ்" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>

                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Designation (English)</label>
                                    <input type="text" id="rtiDesignationEn" placeholder="e.g. Provincial Director" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Designation (Sinhala)</label>
                                    <input type="text" id="rtiDesignationSi" placeholder="e.g. පළාත් අධ්‍යක්ෂ" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Designation (Tamil)</label>
                                    <input type="text" id="rtiDesignationTa" placeholder="e.g. மாகாண பணிப்பாளர்" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>

                            <div style="grid-column: span 2;">
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Email Address</label>
                                <input type="email" id="rtiEmail" placeholder="e.g. peirishmd@yahoo.com" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                            </div>

                            <div style="grid-column: span 2; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Address (English)</label>
                                    <input type="text" id="rtiAddressEn" placeholder="e.g. Department of Engineering, NWP, Kurunegala" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Address (Sinhala)</label>
                                    <input type="text" id="rtiAddressSi" placeholder="e.g. ඉංජිනේරු දෙපාර්තමේන්තුව, වයඹ පළාත, කුරුණෑගල" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                                <div>
                                    <label style="font-weight:600; display:block; margin-bottom:5px;">Address (Tamil)</label>
                                    <input type="text" id="rtiAddressTa" placeholder="e.g. பொறியியல் திணைக்களம், வடமேல் மாகாணம், குருநாகல்" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                                </div>
                            </div>

                            <div style="grid-column: span 2; display: flex; gap: 10px;">
                                <button type="submit" id="rtiSubmitBtn" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-save"></i> Save RTI Officer</button>
                                <button type="button" id="rtiCancelBtn" onclick="cancelRtiOfficerEdit()" class="dl-btn" style="display: none; background: #64748b; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-times"></i> Cancel</button>
                            </div>
                        </form>
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);">Existing RTI Officers</h3>
                        <div id="admin-rti-officers-list" style="display: grid; gap: 10px; margin-bottom: 30px;"></div>

                        <!-- Separator line -->
                        <hr style="margin: 40px 0; border: none; border-top: 1px dashed #cbd5e1;">

                        <!-- RTI Application Form Upload Panel -->
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-file-pdf"></i> Official RTI Application Form (RTI 01)
                        </h3>
                        <form id="uploadRtiForm" style="display: grid; gap: 15px; grid-template-columns: 1fr 1fr 1fr; margin-bottom: 20px;">
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">English Version Form</label>
                                <input type="file" id="rtiFileEn" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; background:white;">
                                <div id="rtiFileStatusEn" style="margin-top: 5px; font-size: 0.8rem; color: #64748b; word-break: break-all;">No file uploaded</div>
                            </div>
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Sinhala Version Form</label>
                                <input type="file" id="rtiFileSi" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; background:white;">
                                <div id="rtiFileStatusSi" style="margin-top: 5px; font-size: 0.8rem; color: #64748b; word-break: break-all;">No file uploaded</div>
                            </div>
                            <div>
                                <label style="font-weight:600; display:block; margin-bottom:5px;">Tamil Version Form</label>
                                <input type="file" id="rtiFileTa" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; background:white;">
                                <div id="rtiFileStatusTa" style="margin-top: 5px; font-size: 0.8rem; color: #64748b; word-break: break-all;">No file uploaded</div>
                            </div>
                            <div style="grid-column: span 3; display: flex; gap: 10px;">
                                <button type="submit" class="dl-btn" style="flex: 1; border: none; cursor: pointer; justify-content: center; padding: 12px 25px;"><i class="fas fa-upload"></i> Upload & Save RTI Forms</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Citizens' Charter Tab -->
                <div id="admin-tab-citizen_charter" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:25px;">
                            <div>
                                <h3 style="color: var(--portal-blue); margin-bottom:4px;"><i class="fas fa-file-contract"></i> Citizens' / Clients' Charter Editor (EN / සිංහල / தமிழ்)</h3>
                                <p style="font-size:0.86rem; color:#64748b;">Edit all 8 Charter services, service standards, expectations, complaints officers, and Director details across all 3 languages.</p>
                            </div>
                            <button type="button" onclick="seedOfficialCharterDefaults(true)" class="dl-btn" style="border:none; cursor:pointer; background:#d97706; color:white; padding:10px 18px;">
                                <i class="fas fa-rotate"></i> Import / Restore Official 27.01.2025 Defaults
                            </button>
                        </div>

                        <!-- Section B: Charter Services (01 - 08) -->
                        <div style="background:white; padding:22px; border-radius:14px; border:1px solid #e2e8f0; margin-bottom:30px;">
                            <h4 id="ccServiceFormHeader" style="color:var(--portal-blue); margin-bottom:15px;"><i class="fas fa-plus-circle"></i> Add / Edit Charter Service Row</h4>
                            <form id="ccServiceForm" style="display:grid; gap:14px; grid-template-columns:1fr 1fr;">
                                <input type="hidden" id="ccSvcId" value="">
                                <div style="grid-column:span 2; display:grid; grid-template-columns:repeat(3,1fr); gap:12px;">
                                    <div>
                                        <label style="font-weight:600; font-size:0.82rem; display:block; margin-bottom:4px;">Main Service No (1–8)</label>
                                        <input type="text" id="ccSvcNo" placeholder="e.g. 1" required style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;">
                                    </div>
                                    <div>
                                        <label style="font-weight:600; font-size:0.82rem; display:block; margin-bottom:4px;">Sub-Service Code (e.g. 1.1 or 4)</label>
                                        <input type="text" id="ccSvcSubCode" placeholder="e.g. 1.1" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;">
                                    </div>
                                    <div>
                                        <label style="font-weight:600; font-size:0.82rem; display:block; margin-bottom:4px;">Display Order</label>
                                        <input type="number" id="ccSvcOrder" value="1" min="0" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;">
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Main Service Title (EN / සිංහල / தமிழ்)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Service Title</label><textarea id="ccSvcTitleEn" required></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> සේවාව</label><textarea id="ccSvcTitleSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> சேவை</label><textarea id="ccSvcTitleTa"></textarea></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Sub-Service Name (Optional, e.g. 1.1 Standard Plans)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Sub-Service</label><input type="text" id="ccSvcSubNameEn"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> උප සේවාව</label><input type="text" id="ccSvcSubNameSi"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> உப சேவை</label><input type="text" id="ccSvcSubNameTa"></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Documents / Info Required (One item per line)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Documents</label><textarea id="ccSvcDocsEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> ලේඛන</label><textarea id="ccSvcDocsSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> ஆவணங்கள்</label><textarea id="ccSvcDocsTa"></textarea></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Service Delivery Standard (Days / Weeks / Months)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Standard</label><input type="text" id="ccSvcStdEn" placeholder="e.g. 02 Weeks" required></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> ප්‍රමිතිය</label><input type="text" id="ccSvcStdSi" placeholder="උදා: සති 02"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> நியமம்</label><input type="text" id="ccSvcStdTa" placeholder="எ.கா. 02 வாரங்கள்"></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Applicable Laws / Regulations / Conditions</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Laws/Conditions</label><input type="text" id="ccSvcLawEn" value="-"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> නීති/කොන්දේසි</label><input type="text" id="ccSvcLawSi" value="-"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> சட்டம்/நிபந்தனை</label><input type="text" id="ccSvcLawTa" value="-"></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Assisting Officers</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Officers</label><textarea id="ccSvcOffEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> නිලධාරීන්</label><textarea id="ccSvcOffSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> அதிகாரிகள்</label><textarea id="ccSvcOffTa"></textarea></div>
                                    </div>
                                </div>

                                <div style="grid-column:span 2; display:flex; gap:10px;">
                                    <button type="submit" id="ccSvcSubmitBtn" class="dl-btn" style="flex:1; border:none; cursor:pointer; justify-content:center; padding:12px;"><i class="fas fa-save"></i> Save Charter Service Row</button>
                                    <button type="button" id="ccSvcCancelBtn" onclick="cancelCharterServiceEdit()" class="dl-btn" style="display:none; background:#64748b; border:none; cursor:pointer; justify-content:center; padding:12px 20px;"><i class="fas fa-times"></i> Cancel</button>
                                </div>
                            </form>

                            <h4 style="color:var(--portal-blue); margin:24px 0 12px;"><i class="fas fa-table-list"></i> Existing Charter Service Rows</h4>
                            <div id="admin-cc-services-list" style="display:grid; gap:8px; max-height:420px; overflow-y:auto;"></div>
                        </div>

                        <!-- Section C: Charter Pledge & Final Page (Expectations, Standards, Complaints, Director) -->
                        <div style="background:white; padding:22px; border-radius:14px; border:1px solid #e2e8f0;">
                            <h4 style="color:var(--portal-blue); margin-bottom:15px;"><i class="fas fa-handshake"></i> Charter Intro Pledge &amp; Final Page (Expectations, Standards, Complaints &amp; Director)</h4>
                            <form id="ccConfigForm" style="display:grid; gap:14px; grid-template-columns:1fr 1fr;">
                                <div style="grid-column:span 2;">
                                    <label style="font-weight:600; font-size:0.85rem; display:block; margin-bottom:4px;">Updated Date Badge</label>
                                    <input type="text" id="ccCfgUpdatedDate" value="27.01.2025" style="width:100%; max-width:260px; padding:10px; border-radius:8px; border:1px solid #cbd5e1;">
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Intro Commitment Pledge (EN / සිංහල / தமிழ்)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Pledge</label><textarea id="ccCfgPledgeEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> ප්‍රතිඥාව</label><textarea id="ccCfgPledgeSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> உறுதிமொழி</label><textarea id="ccCfgPledgeTa"></textarea></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Our Expectation (EN / සිංහල / தமிழ்)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Expectation</label><textarea id="ccCfgExpEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> අපේක්ෂාව</label><textarea id="ccCfgExpSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> எதிர்பார்ப்பு</label><textarea id="ccCfgExpTa"></textarea></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Our Standards (One point per line - EN / සිංහල / தமிழ்)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Standards</label><textarea id="ccCfgStdEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> ප්‍රමිතීන්</label><textarea id="ccCfgStdSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> தரம்</label><textarea id="ccCfgStdTa"></textarea></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Complaints &amp; Redressal Intro (EN / සිංහල / தமிழ்)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Intro</label><textarea id="ccCfgCompIntroEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> හැඳින්වීම</label><textarea id="ccCfgCompIntroSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> அறிமுகம்</label><textarea id="ccCfgCompIntroTa"></textarea></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Complaint Officer 1 (Additional Director) — Tel / Fax / Email</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Role</label><input type="text" id="ccCfgOff1RoleEn"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> තනතුර</label><input type="text" id="ccCfgOff1RoleSi"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> பதவி</label><input type="text" id="ccCfgOff1RoleTa"></div>
                                    </div>
                                    <div class="tri-row-3" style="margin-top:8px;">
                                        <div class="tri-col"><label>Telephone</label><input type="text" id="ccCfgOff1Phone"></div>
                                        <div class="tri-col"><label>Fax</label><input type="text" id="ccCfgOff1Fax"></div>
                                        <div class="tri-col"><label>Email</label><input type="email" id="ccCfgOff1Email"></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Complaint Officer 2 (Administrative Officer) — Tel / Fax / Email</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Role</label><input type="text" id="ccCfgOff2RoleEn"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> තනතුර</label><input type="text" id="ccCfgOff2RoleSi"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> பதவி</label><input type="text" id="ccCfgOff2RoleTa"></div>
                                    </div>
                                    <div class="tri-row-3" style="margin-top:8px;">
                                        <div class="tri-col"><label>Telephone</label><input type="text" id="ccCfgOff2Phone"></div>
                                        <div class="tri-col"><label>Fax</label><input type="text" id="ccCfgOff2Fax"></div>
                                        <div class="tri-col"><label>Email</label><input type="email" id="ccCfgOff2Email"></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Suggestions Points (One per line) &amp; Commitment Banner</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Suggestions</label><textarea id="ccCfgSugEn"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> යෝජනා</label><textarea id="ccCfgSugSi"></textarea></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> ஆலோசனைகள்</label><textarea id="ccCfgSugTa"></textarea></div>
                                    </div>
                                    <div class="tri-row-3" style="margin-top:8px;">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Commitment Banner</label><input type="text" id="ccCfgCommitEn"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> කැපවීම</label><input type="text" id="ccCfgCommitSi"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> உறுதிப்பாடு</label><input type="text" id="ccCfgCommitTa"></div>
                                    </div>
                                </div>

                                <div class="tri-group">
                                    <div class="tri-group-title">Provincial Engineering Director (Bottom Card)</div>
                                    <div class="tri-row-3">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Title</label><input type="text" id="ccCfgDirRoleEn"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> තනතුර</label><input type="text" id="ccCfgDirRoleSi"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> பதவி</label><input type="text" id="ccCfgDirRoleTa"></div>
                                    </div>
                                    <div class="tri-row-3" style="margin-top:8px;">
                                        <div class="tri-col"><label><span class="lang-badge en">EN</span> Address</label><input type="text" id="ccCfgDirAddrEn"></div>
                                        <div class="tri-col"><label><span class="lang-badge si">සිං</span> ලිපිනය</label><input type="text" id="ccCfgDirAddrSi"></div>
                                        <div class="tri-col"><label><span class="lang-badge ta">த</span> முகவரி</label><input type="text" id="ccCfgDirAddrTa"></div>
                                    </div>
                                    <div class="tri-row-3" style="margin-top:8px;">
                                        <div class="tri-col"><label>Telephone</label><input type="text" id="ccCfgDirPhone"></div>
                                        <div class="tri-col"><label>Fax</label><input type="text" id="ccCfgDirFax"></div>
                                        <div class="tri-col"><label>Email</label><input type="email" id="ccCfgDirEmail"></div>
                                    </div>
                                </div>

                                <button type="submit" class="dl-btn" style="grid-column:span 2; border:none; cursor:pointer; justify-content:center; padding:12px 25px;">
                                    <i class="fas fa-save"></i> Save Charter Pledge &amp; Final Page Settings
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Feedback Tab -->
                <div id="admin-tab-feedback" class="admin-tab-content" style="display:none;">
                    <div class="admin-container" style="background: var(--glass-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border-glass);">
                        <h3 style="margin-bottom: 20px; color: var(--portal-blue);"><i class="fas fa-comment-dots"></i> Public Suggestions &amp; Feedback</h3>
                        <div id="admin-feedback-list" style="display: grid; gap: 12px;"></div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <?php if ($mustChangePassword): ?>
    <!-- Mandatory Password Rotation Modal -->
    <div id="forcePassChangeModal" style="position:fixed; inset:0; background:rgba(6,13,31,0.92); backdrop-filter:blur(8px); z-index:99999; display:flex; align-items:center; justify-content:center; padding:20px;">
        <div style="background:white; max-width:440px; width:100%; border-radius:18px; padding:32px; box-shadow:0 25px 50px rgba(0,0,0,0.5); border:2px solid var(--accent-gold);">
            <div style="text-align:center; margin-bottom:18px;">
                <i class="fas fa-key" style="font-size:2.4rem; color:#d97706; margin-bottom:10px;"></i>
                <h3 style="color:var(--portal-blue); font-size:1.3rem;">Mandatory Password Update</h3>
                <p style="font-size:0.86rem; color:#64748b; margin-top:6px;">Your account is using a temporary or legacy password. Set a new strong password (12+ characters with uppercase, lowercase, number &amp; symbol) to unlock the Admin Panel.</p>
            </div>
            <div id="forcePassMsg" style="display:none; padding:10px; border-radius:8px; font-size:0.84rem; margin-bottom:12px;"></div>
            <form id="forcePassForm" style="display:grid; gap:12px;">
                <input type="password" id="forceCurrPass" placeholder="Current Password" required style="padding:11px 14px; border-radius:8px; border:1px solid #cbd5e1;">
                <input type="password" id="forceNewPass" placeholder="New Strong Password (12+ chars)" required style="padding:11px 14px; border-radius:8px; border:1px solid #cbd5e1;">
                <input type="password" id="forceConfPass" placeholder="Confirm New Password" required style="padding:11px 14px; border-radius:8px; border:1px solid #cbd5e1;">
                <button type="submit" class="dl-btn" style="border:none; cursor:pointer; justify-content:center; padding:12px;"><i class="fas fa-shield-check"></i> Update &amp; Unlock Admin Panel</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="portal_data.js?v=19"></script>
    <script>
        const NWP_ADMIN = <?= json_encode([
            'username' => $currentUsername,
            'role' => $currentRole,
            'isAdmin' => $isAdminRole,
            'mustChangePassword' => $mustChangePassword,
            'totpEnabled' => $userTotpEnabled
        ], JSON_UNESCAPED_UNICODE) ?>;

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function checkPasswordStrengthClient(pw) {
            if (!pw || pw.length < 12) return 'Password must be at least 12 characters long.';
            if (!/[A-Z]/.test(pw)) return 'Include at least one uppercase letter (A-Z).';
            if (!/[a-z]/.test(pw)) return 'Include at least one lowercase letter (a-z).';
            if (!/[0-9]/.test(pw)) return 'Include at least one number (0-9).';
            if (!/[^A-Za-z0-9]/.test(pw)) return 'Include at least one special character.';
            return null;
        }

        window.navigateSidebarTab = function(tab, linkEl) {
            document.querySelectorAll('.sidebar-menu .nav-link').forEach(l => l.classList.remove('active'));
            if (linkEl) linkEl.classList.add('active');
            const tabBtn = document.querySelector(`.admin-tab-btn[data-tab="${tab}"]`);
            if (tabBtn) switchAdminTab(tab, tabBtn);
        };

        window.adminSecureLogout = function() {
            const fd = new FormData();
            fd.append('action', 'logout');
            fetch('admin_security_api.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    window.location.href = (data && data.redirect) ? data.redirect : 'nwp-ctrl-login.php';
                })
                .catch(() => {
                    window.location.href = 'nwp-ctrl-login.php';
                });
        };

        // Mandatory password rotation handler
        const forcePassForm = document.getElementById('forcePassForm');
        if (forcePassForm) {
            forcePassForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const curr = document.getElementById('forceCurrPass').value;
                const nw = document.getElementById('forceNewPass').value;
                const cf = document.getElementById('forceConfPass').value;
                const msgBox = document.getElementById('forcePassMsg');

                const err = checkPasswordStrengthClient(nw);
                if (err) {
                    msgBox.style.display = 'block';
                    msgBox.style.background = '#fee2e2';
                    msgBox.style.color = '#991b1b';
                    msgBox.textContent = err;
                    return;
                }
                if (nw !== cf) {
                    msgBox.style.display = 'block';
                    msgBox.style.background = '#fee2e2';
                    msgBox.style.color = '#991b1b';
                    msgBox.textContent = 'New password and confirmation do not match.';
                    return;
                }

                const fd = new FormData();
                fd.append('action', 'change_password');
                fd.append('current_password', curr);
                fd.append('new_password', nw);
                fd.append('confirm_password', cf);
                const res = await fetch('admin_security_api.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.status === 'success') {
                    window.location.reload();
                } else {
                    msgBox.style.display = 'block';
                    msgBox.style.background = '#fee2e2';
                    msgBox.style.color = '#991b1b';
                    msgBox.textContent = data.message || 'Failed to update password.';
                }
            });
        }

        // Security Center Handlers
        let lastGeneratedBackupCodes = [];
        let idleSecondsRemaining = 1800;

        setInterval(() => {
            if (idleSecondsRemaining > 0) idleSecondsRemaining--;
            const mins = Math.floor(idleSecondsRemaining / 60);
            const secs = idleSecondsRemaining % 60;
            const el = document.getElementById('idleCountdownText');
            if (el) el.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
            if (idleSecondsRemaining === 0) {
                window.location.href = 'nwp-ctrl-login.php';
            }
        }, 1000);

        ['click', 'keydown'].forEach(evt => {
            document.addEventListener(evt, () => { idleSecondsRemaining = 1800; }, { passive: true });
        });

        function loadSecuritySessionStatus() {
            fetch('admin_security_api.php?action=session_status')
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.session) {
                        const s = data.session;
                        idleSecondsRemaining = s.idle_timeout || 1800;
                        const el = document.getElementById('secSessionDetails');
                        if (el) {
                            el.innerHTML = `
                                <div><strong>Signed In As:</strong> ${escapeHtml(s.username)} (${escapeHtml(s.role)})</div>
                                <div><strong>Current IP:</strong> ${escapeHtml(s.current_ip)}</div>
                                <div><strong>Last Login IP:</strong> ${escapeHtml(s.last_login_ip || 'Current')}</div>
                                <div><strong>Last Login Time:</strong> ${escapeHtml(s.last_login_at || 'Just now')}</div>
                                <div><strong>Password Hashing:</strong> ${escapeHtml(s.password_algo)}</div>
                                <div><strong>2FA Status:</strong> ${s.totp_enabled ? '<span style="color:#059669; font-weight:700;">Enabled</span>' : '<span style="color:#d97706; font-weight:700;">Disabled</span>'}</div>
                            `;
                        }
                        const bc = document.getElementById('secBackupCount');
                        if (bc) bc.textContent = s.backup_codes_remaining;
                    }
                })
                .catch(() => {});
            loadFileVaultStatus();
        }

        function formatVaultBytes(bytes) {
            const b = Number(bytes || 0);
            if (b < 1024) return b + ' B';
            if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
            return (b / 1048576).toFixed(2) + ' MB';
        }

        function loadFileVaultStatus() {
            fetch('admin_security_api.php?action=file_vault_status')
                .then(res => res.json())
                .then(data => {
                    const el = document.getElementById('secFileVaultDetails');
                    if (el && data.status === 'success' && data.vault) {
                        const v = data.vault;
                        const missColor = v.missing_on_disk > 0 ? '#dc2626' : '#059669';
                        el.innerHTML = `
                            <div><strong>Protected Files in DB:</strong> ${v.total_in_vault}</div>
                            <div><strong>Present on Disk:</strong> ${v.on_disk}</div>
                            <div><strong>Missing on Disk:</strong> <span style="color:${missColor}; font-weight:700;">${v.missing_on_disk}</span></div>
                            <div><strong>Total Vault Size:</strong> ${formatVaultBytes(v.vault_bytes)}</div>
                        `;
                    }
                })
                .catch(() => {});
        }

        window.syncFileVaultNow = function() {
            const btn = document.getElementById('secSyncVaultBtn');
            if (btn) btn.disabled = true;
            fetch('admin_security_api.php?action=sync_file_vault', { method: 'POST' })
                .then(res => res.json())
                .then(data => {
                    if (btn) btn.disabled = false;
                    if (data.status === 'success' && data.vault) {
                        const v = data.vault;
                        loadFileVaultStatus();
                        alert(`File Vault Synced!\nBacked up now: ${v.backed_up_now}\nRestored missing files: ${v.restored_now}\nTotal protected files: ${v.total_in_vault}`);
                    } else {
                        alert('Error: ' + (data.message || 'Sync failed.'));
                    }
                })
                .catch(() => {
                    if (btn) btn.disabled = false;
                    alert('Failed to sync file vault.');
                });
        };

        const secNewPassInput = document.getElementById('secNewPass');
        if (secNewPassInput) {
            secNewPassInput.addEventListener('input', () => {
                const v = secNewPassInput.value;
                const rules = [
                    [v.length >= 12, '12+ characters'],
                    [/[A-Z]/.test(v), 'Uppercase (A-Z)'],
                    [/[a-z]/.test(v), 'Lowercase (a-z)'],
                    [/[0-9]/.test(v), 'Number (0-9)'],
                    [/[^A-Za-z0-9]/.test(v), 'Symbol (!@#$)']
                ];
                document.getElementById('secPassStrengthHints').innerHTML = rules.map(([ok, lbl]) =>
                    `<span style="margin-right:10px; color:${ok ? '#059669' : '#94a3b8'};"><i class="fas ${ok ? 'fa-check-circle' : 'fa-circle'}"></i> ${lbl}</span>`
                ).join('');
            });
        }

        const secChangePassForm = document.getElementById('secChangePassForm');
        if (secChangePassForm) {
            secChangePassForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const curr = document.getElementById('secCurrPass').value;
                const nw = document.getElementById('secNewPass').value;
                const cf = document.getElementById('secConfirmPass').value;
                const err = checkPasswordStrengthClient(nw);
                if (err) { alert(err); return; }
                if (nw !== cf) { alert('New password and confirmation do not match.'); return; }

                const fd = new FormData();
                fd.append('action', 'change_password');
                fd.append('current_password', curr);
                fd.append('new_password', nw);
                fd.append('confirm_password', cf);

                const res = await fetch('admin_security_api.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.status === 'success') {
                    secChangePassForm.reset();
                    document.getElementById('secPassStrengthHints').innerHTML = '';
                    alert('Password updated successfully!');
                    if (NWP_ADMIN.isAdmin) loadSecurityAuditLogs();
                } else {
                    alert('Error: ' + (data.message || 'Could not update password.'));
                }
            });
        }

        window.startTotpSetup = async function() {
            const fd = new FormData();
            fd.append('action', 'totp_init');
            const res = await fetch('admin_security_api.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.status === 'success') {
                document.getElementById('sec2faSetupBox').style.display = 'block';
                document.getElementById('secTotpSecretText').textContent = data.secret;
                const qrEl = document.getElementById('secQrContainer');
                qrEl.innerHTML = '';
                if (typeof QRCode !== 'undefined') {
                    new QRCode(qrEl, { text: data.otpauth_uri, width: 168, height: 168 });
                } else {
                    qrEl.textContent = data.otpauth_uri;
                }
            } else {
                alert(data.message || 'Failed to initialize 2FA setup.');
            }
        };

        window.confirmEnableTotp = async function() {
            const code = document.getElementById('secTotpVerifyCode').value.trim();
            const fd = new FormData();
            fd.append('action', 'totp_enable');
            fd.append('code', code);
            const res = await fetch('admin_security_api.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.status === 'success') {
                lastGeneratedBackupCodes = data.backup_codes || [];
                document.getElementById('sec2faSetupBox').style.display = 'none';
                document.getElementById('secBackupCodesBox').style.display = 'block';
                document.getElementById('secBackupCodesList').textContent = lastGeneratedBackupCodes.join('\n');
                const badge = document.getElementById('secPosture2faBadge');
                if (badge) {
                    badge.style.background = 'rgba(16,185,129,0.2)';
                    badge.style.borderColor = 'rgba(52,211,153,0.4)';
                    badge.style.color = '#6ee7b7';
                    badge.innerHTML = '<i class="fas fa-lock"></i> 2FA Enabled';
                }
                loadSecuritySessionStatus();
                if (NWP_ADMIN.isAdmin) { loadUsers(); loadSecurityAuditLogs(); }
                alert('Two-Factor Authentication enabled! Please save your backup recovery codes now.');
            } else {
                alert(data.message || 'Verification failed.');
            }
        };

        window.downloadBackupCodes = function() {
            if (!lastGeneratedBackupCodes.length) return;
            const text = 'NWP Engineering Admin - 2FA Recovery Codes\nKeep these codes offline in a secure place. Each code can be used ONCE.\n\n' + lastGeneratedBackupCodes.join('\n') + '\n';
            const blob = new Blob([text], { type: 'text/plain' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'nwp-admin-2fa-backup-codes.txt';
            a.click();
        };

        const secDisable2faForm = document.getElementById('secDisable2faForm');
        if (secDisable2faForm) {
            secDisable2faForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!confirm('Disable Two-Factor Authentication for your admin account?')) return;
                const pw = document.getElementById('secDisable2faPass').value;
                const fd = new FormData();
                fd.append('action', 'totp_disable');
                fd.append('current_password', pw);
                const res = await fetch('admin_security_api.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.status === 'success') {
                    secDisable2faForm.reset();
                    document.getElementById('sec2faEnabledPanel').style.display = 'none';
                    document.getElementById('sec2faDisabledPanel').style.display = 'block';
                    loadSecuritySessionStatus();
                    if (NWP_ADMIN.isAdmin) { loadUsers(); loadSecurityAuditLogs(); }
                    alert('2FA has been disabled.');
                } else {
                    alert(data.message || 'Failed to disable 2FA.');
                }
            });
        }

        window.loadSecurityAuditLogs = function() {
            const tbody = document.getElementById('secAuditLogBody');
            if (!tbody || !NWP_ADMIN.isAdmin) return;
            fetch('admin_security_api.php?action=audit_logs')
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'success') return;
                    const f24 = document.getElementById('secFailed24h');
                    if (f24) f24.textContent = `Failed login attempts (last 24h): ${data.failed_attempts_24h || 0}`;
                    const rows = data.logs || [];
                    if (rows.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" style="padding:14px; color:#64748b; text-align:center;">No security events logged yet.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = rows.map(r => {
                        const act = String(r.action || '');
                        let color = '#1e40af', bg = '#dbeafe';
                        if (act.includes('fail') || act.includes('block')) { color = '#991b1b'; bg = '#fee2e2'; }
                        else if (act.includes('success') || act.includes('enabled') || act.includes('changed')) { color = '#065f46'; bg = '#d1fae5'; }
                        else if (act.includes('deleted') || act.includes('disabled')) { color = '#92400e'; bg = '#fef3c7'; }
                        return `
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <td style="padding:9px 12px; white-space:nowrap; color:#64748b;">${escapeHtml(r.created_at)}</td>
                                <td style="padding:9px 12px; font-weight:600;">${escapeHtml(r.username || '-')}</td>
                                <td style="padding:9px 12px;"><span style="background:${bg}; color:${color}; padding:3px 9px; border-radius:999px; font-size:0.75rem; font-weight:600;">${escapeHtml(act)}</span></td>
                                <td style="padding:9px 12px; color:#334155;">${escapeHtml(r.details || '')}</td>
                                <td style="padding:9px 12px; font-family:monospace; color:#475569;">${escapeHtml(r.ip_address)}</td>
                            </tr>
                        `;
                    }).join('');
                })
                .catch(() => {});
        };

        // --- CMS Backend Integration Logic ---
        let globalDivisions = [];
        let globalOfficers = [];

        // 1. Users
        const userTableBody = document.getElementById('userTableBody');
        const addUserForm = document.getElementById('addUserForm');

        function loadUsers() {
            if (!userTableBody || !NWP_ADMIN.isAdmin) return;
            fetch('manage_users.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    renderUserTable(data.users);
                }
            })
            .catch(err => console.error("User load error:", err));
        }

        function renderUserTable(users) {
            userTableBody.innerHTML = '';
            users.forEach((user) => {
                let badgeStyle = '';
                if (user.role === 'admin') {
                    badgeStyle = 'background: #fee2e2; color: #ef4444;';
                } else if (user.role === 'staff') {
                    badgeStyle = 'background: #fef3c7; color: #d97706;';
                } else {
                    badgeStyle = 'background: #e0e7ff; color: #4f46e5;';
                }
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid var(--border-glass)';
                const safeUser = escapeHtml(user.username);
                const safeRole = escapeHtml(user.role);
                const isProtected = user.username === 'admin' || user.username === NWP_ADMIN.username;
                const totpBadge = parseInt(user.totp_enabled || 0, 10) === 1
                    ? '<span style="background:#d1fae5; color:#065f46; padding:3px 9px; border-radius:999px; font-size:0.76rem; font-weight:600;">Enabled</span>'
                    : '<span style="background:#f1f5f9; color:#64748b; padding:3px 9px; border-radius:999px; font-size:0.76rem; font-weight:600;">Off</span>';
                tr.innerHTML = `
                    <td style="padding: 15px 20px; color: var(--text-dark);"><strong>${safeUser}</strong></td>
                    <td style="padding: 15px 20px; color: var(--text-muted); text-transform: capitalize;">
                        <span style="${badgeStyle} padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">${safeRole}</span>
                    </td>
                    <td style="padding: 15px 20px;">${totpBadge}</td>
                    <td style="padding: 15px 20px; text-align: right;">
                        ${!isProtected ? `<button data-del-user="${safeUser}" class="btn-del-user" style="background: #ef4444; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; transition: all 0.3s; font-size: 0.85rem;"><i class="fas fa-trash"></i> Delete</button>` : '<span style="color: #94a3b8; font-size: 0.85rem; font-style: italic;">Protected</span>'}
                    </td>
                `;
                const delBtn = tr.querySelector('.btn-del-user');
                if (delBtn) {
                    delBtn.addEventListener('click', () => deleteUser(user.username));
                }
                userTableBody.appendChild(tr);
            });
        }

        window.deleteUser = function(username) {
            if (!confirm(`Are you sure you want to remove access for ${username}?`)) return;
            fetch(`manage_users.php?username=${encodeURIComponent(username)}`, {
                method: 'DELETE'
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    loadUsers();
                    loadSecurityAuditLogs();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete user."));
        };

        if (addUserForm) {
            addUserForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const username = document.getElementById('newUsername').value.trim();
                const password = document.getElementById('newPassword').value;
                const role = document.getElementById('newRole').value;

                if (!username || !password) {
                    alert('Please enter both username and password.');
                    return;
                }
                const pwErr = checkPasswordStrengthClient(password);
                if (pwErr) {
                    alert(pwErr);
                    return;
                }

                const formData = new FormData();
                formData.append('username', username);
                formData.append('password', password);
                formData.append('role', role);

                fetch('manage_users.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        addUserForm.reset();
                        loadUsers();
                        loadSecurityAuditLogs();
                        alert("Admin account created successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Database connection failed."));
            });
        }

        // 2. Officers
        const addOfficerForm = document.getElementById('addOfficerForm');
        function loadOfficers() {
            fetch('manage_officers.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalOfficers = data.officers;
                    renderOfficers(data.officers);
                }
            })
            .catch(err => console.error("Error loading officers:", err));
        }

        function renderOfficers(officers) {
            // HQ Officers
            const hqGrid = document.getElementById('hq-officers-grid');
            if (hqGrid) {
                hqGrid.innerHTML = officers.filter(o => o.category === 'executive' || o.category === 'admin' || o.category === 'hq').map(o => `
                    <div class="officer-card">
                        <div class="img-ring"><img src="${o.photo_url ? o.photo_url : `https://ui-avatars.com/api/?name=${encodeURIComponent(o.name)}&background=random`}" alt="Photo"></div>
                        <h4>${o.name}</h4><p class="title">${o.title}</p><p class="contact"><i class="fas fa-phone"></i> ${o.phone}</p>
                        ${o.email ? `<p class="contact" style="font-size: 0.8rem; word-break: break-all;"><i class="far fa-envelope"></i> ${o.email}</p>` : ''}
                    </div>
                `).join('');
            }

            // Division Officers
            const divGrid = document.getElementById('div-officers-grid');
            if (divGrid) {
                divGrid.innerHTML = officers.filter(o => o.category === 'div').map(o => `
                    <div class="officer-card">
                        <div class="img-ring"><img src="${o.photo_url ? o.photo_url : `https://ui-avatars.com/api/?name=${encodeURIComponent(o.name)}&background=random`}" alt="Photo"></div>
                        <h4>${o.name}</h4><p class="title">${o.title}</p><p class="contact"><i class="fas fa-phone"></i> ${o.phone}</p>
                        <p class="contact" style="font-size:0.8rem;"><i class="fas fa-map-marker-alt"></i> ${o.division}</p>
                        ${o.email ? `<p class="contact" style="font-size: 0.8rem; word-break: break-all;"><i class="far fa-envelope"></i> ${o.email}</p>` : ''}
                    </div>
                `).join('');
            }

            // Admin Officers List
            const adminOffList = document.getElementById('admin-officers-list');
            if (adminOffList) {
                adminOffList.innerHTML = officers.map(o => `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span><i class="fas fa-user text-muted" style="margin-right:10px;"></i> <strong>${o.name}</strong> <span style="font-size:0.8rem; color:#64748b;">(${o.category} - ${o.division})</span></span>
                        <div style="display: flex; gap: 5px;">
                            <button type="button" onclick="editOfficer(${o.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteOfficer(${o.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
        }

        window.editOfficer = function(id) {
            const o = globalOfficers.find(item => item.id == id);
            if (!o) return;

            document.getElementById('officerId').value = o.id;
            document.getElementById('offName').value = o.name || '';
            document.getElementById('offNameSi').value = o.name_si || '';
            document.getElementById('offNameTa').value = o.name_ta || '';
            document.getElementById('offTitle').value = o.title || '';
            document.getElementById('offTitleSi').value = o.title_si || '';
            document.getElementById('offTitleTa').value = o.title_ta || '';
            document.getElementById('offPhone').value = o.phone || '';
            document.getElementById('offEmail').value = o.email || '';
            document.getElementById('offCategory').value = o.category || 'hq';
            document.getElementById('offDivision').value = o.division || '';

            document.getElementById('officerFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Officer`;
            document.getElementById('officerSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Officer`;
            document.getElementById('officerCancelBtn').style.display = 'inline-flex';

            document.getElementById('officerFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelOfficerEdit = function() {
            if (addOfficerForm) addOfficerForm.reset();
            document.getElementById('officerId').value = '';
            document.getElementById('officerFormHeader').innerHTML = `<i class="fas fa-plus"></i> Add Officer`;
            document.getElementById('officerSubmitBtn').innerHTML = `<i class="fas fa-plus-circle"></i> Add Officer`;
            document.getElementById('officerCancelBtn').style.display = 'none';
        };

        window.deleteOfficer = function(id) {
            if (!confirm("Are you sure you want to delete this officer?")) return;
            fetch(`manage_officers.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('officerId').value == id) {
                        cancelOfficerEdit();
                    }
                    loadOfficers();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete officer."));
        };

        if (addOfficerForm) {
            addOfficerForm.addEventListener('submit', e => {
                e.preventDefault();
                const officerIdVal = document.getElementById('officerId').value;
                const name = document.getElementById('offName').value.trim();
                const nameSi = document.getElementById('offNameSi').value.trim();
                const nameTa = document.getElementById('offNameTa').value.trim();
                const title = document.getElementById('offTitle').value.trim();
                const titleSi = document.getElementById('offTitleSi').value.trim();
                const titleTa = document.getElementById('offTitleTa').value.trim();
                const phone = document.getElementById('offPhone').value.trim();
                const email = document.getElementById('offEmail').value.trim();
                const category = document.getElementById('offCategory').value;
                const division = document.getElementById('offDivision').value.trim();
                const fileInput = document.getElementById('offPhoto');

                const formData = new FormData();
                if (officerIdVal) {
                    formData.append('id', officerIdVal);
                }
                formData.append('name', name);
                formData.append('name_si', nameSi || name);
                formData.append('name_ta', nameTa || name);
                formData.append('title', title);
                formData.append('title_si', titleSi || title);
                formData.append('title_ta', titleTa || title);
                formData.append('phone', phone);
                if (email) {
                    formData.append('email', email);
                }
                formData.append('category', category);
                formData.append('division', division);
                if (fileInput.files.length > 0) {
                    formData.append('photo', fileInput.files[0]);
                }

                fetch('manage_officers.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelOfficerEdit();
                        loadOfficers();
                        alert(officerIdVal ? "Officer updated successfully!" : "Officer added successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save officer."));
            });
        }

        // 3. Downloads
        let globalAdminDownloads = [];
        const addDownloadForm = document.getElementById('addDownloadForm');
        function loadDownloads() {
            fetch('manage_downloads.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalAdminDownloads = data.downloads;
                    renderDownloads(data.downloads);
                }
            })
            .catch(err => console.error("Error loading downloads:", err));
        }

        function renderDownloads(downloads) {
            const renderDl = (cat, elId) => {
                const el = document.getElementById(elId);
                if (!el) return;
                const filtered = downloads.filter(d => d.category === cat);
                el.innerHTML = filtered.length > 0 ? filtered.map(d => `
                    <div class="download-item">
                        <div class="download-info">
                            <div class="icon-box"><i class="fas ${d.icon_class || 'fa-file-alt'}"></i></div>
                            <div class="dl-text"><strong>${d.title}</strong><p>${d.description || ''}</p></div>
                        </div>
                        <a href="${d.file_url}" class="dl-btn" style="text-decoration:none;" download>
                            <i class="fas fa-cloud-download-alt"></i> Access
                        </a>
                    </div>
                `).join('') : '<p style="padding:20px; color:#64748b; text-align:center;">No documents available in this category.</p>';
            };

            renderDl('forms', 'formats-list');
            renderDl('transfers', 'transfers-list');
            renderDl('circulars', 'circulars-list');
            renderDl('rate_analysis', 'rate-list');

            // Render Admin Downloads List
            const adminDlList = document.getElementById('admin-downloads-list');
            if (adminDlList) {
                const catNames = {
                    rate_books: 'Rate Books (Public)',
                    type_plans: 'Type Plans (Public)',
                    progress_reports: 'Progress Reports (Public)',
                    rti: 'RTI Act (Public)',
                    forms: 'Internal Formats (Private)',
                    transfers: 'Internal Transfers (Private)',
                    circulars: 'Circulars (Private)',
                    rate_analysis: 'Rate Analysis (Private)',
                    rates: 'Rate Analysis (Legacy)'
                };
                adminDlList.innerHTML = downloads.map(d => `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span><i class="fas ${d.icon_class || 'fa-file-alt'} text-muted" style="margin-right:10px;"></i> <strong>${d.title}</strong> <span style="font-size:0.8rem; color:#64748b;">(${catNames[d.category] || d.category})</span></span>
                        <div style="display:flex; gap:8px;">
                            <button type="button" onclick="editDownload(${d.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteDownload(${d.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
        }

        window.editDownload = function(id) {
            const d = globalAdminDownloads.find(item => item.id == id);
            if (!d) return;

            document.getElementById('downloadId').value = d.id;
            document.getElementById('dlTitle').value = d.title || '';
            document.getElementById('dlTitleSi').value = d.title_si || '';
            document.getElementById('dlTitleTa').value = d.title_ta || '';
            document.getElementById('dlDesc').value = d.description || d.desc || '';
            document.getElementById('dlDescSi').value = d.description_si || '';
            document.getElementById('dlDescTa').value = d.description_ta || '';
            document.getElementById('dlCategory').value = d.category || 'forms';
            document.getElementById('dlFile').value = '';

            document.getElementById('downloadFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Document`;
            document.getElementById('downloadSubmitBtn').innerHTML = `<i class="fas fa-upload"></i> Update Document`;
            document.getElementById('downloadCancelBtn').style.display = 'inline-flex';

            document.getElementById('downloadFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelDownloadEdit = function() {
            if (addDownloadForm) addDownloadForm.reset();
            document.getElementById('downloadId').value = '';
            document.getElementById('downloadFormHeader').innerHTML = `<i class="fas fa-plus"></i> Add Document`;
            document.getElementById('downloadSubmitBtn').innerHTML = `<i class="fas fa-upload"></i> Upload & Save Document`;
            document.getElementById('downloadCancelBtn').style.display = 'none';
        };

        window.deleteDownload = function(id) {
            if (!confirm("Are you sure you want to delete this document?")) return;
            fetch(`manage_downloads.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('downloadId').value == id) {
                        cancelDownloadEdit();
                    }
                    loadDownloads();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete document."));
        };

        if (addDownloadForm) {
            addDownloadForm.addEventListener('submit', e => {
                e.preventDefault();
                const downloadIdVal = document.getElementById('downloadId').value;
                const fileInput = document.getElementById('dlFile');
                if (!downloadIdVal && !fileInput.files.length) {
                    alert("Please select a file to upload.");
                    return;
                }
                const title = document.getElementById('dlTitle').value.trim();
                const titleSi = document.getElementById('dlTitleSi').value.trim();
                const titleTa = document.getElementById('dlTitleTa').value.trim();
                const description = document.getElementById('dlDesc').value.trim();
                const descriptionSi = document.getElementById('dlDescSi').value.trim();
                const descriptionTa = document.getElementById('dlDescTa').value.trim();
                const category = document.getElementById('dlCategory').value;

                const formData = new FormData();
                if (downloadIdVal) {
                    formData.append('id', downloadIdVal);
                }
                formData.append('title', title);
                formData.append('title_si', titleSi || title);
                formData.append('title_ta', titleTa || title);
                formData.append('description', description);
                formData.append('description_si', descriptionSi || description);
                formData.append('description_ta', descriptionTa || description);
                formData.append('category', category);
                if (fileInput.files.length > 0) {
                    formData.append('file', fileInput.files[0]);
                }

                fetch('manage_downloads.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelDownloadEdit();
                        loadDownloads();
                        alert(downloadIdVal ? "Document updated successfully!" : "Document uploaded and saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save document."));
            });
        }

        // 4. Site Settings
        const settingsForm = document.getElementById('settingsForm');
        function loadSettings() {
            fetch('manage_settings.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const s = data.settings;
                    const defaultVision = {
                        en: 'Being the organization that provides the best engineering services in the island, adhering to the standards of development.',
                        si: 'සංවර්ධනය උදෙසා ප්‍රමිතීන්ට අනුකූලව දිවයිනේ විශිෂ්ඨතම ඉංජිනේරු සේවා සපයන ආයතනය බවට පත් වීම.',
                        ta: 'அபிவிருத்திக்காக வேண்டி தர நிலைகளுக்கு ஏற்ப நாட்டின் சிறந்த பொறியியல் சேவைகளை வழங்கும் நிறுவனமாக உருவாகுவதே நமது இலக்கு.'
                    };
                    const defaultMission = {
                        en: 'To sustainably develop the economic and social infrastructure within the North Western Province through excellent professional expertise and systematic resource management, with the aim of enhancing the quality of life of its people.',
                        si: 'වයඹ ජනතාවට උසස් ජීවන තත්ත්වයක් ළඟා කරනු වස් ප්‍රශස්ථ වෘත්තීමය නිපුණත්වය හා විධිමත් සම්පත් කළමනාකරණය තුළින් වයඹ පළාත තුළ ආර්ථික හා සමාජීය යටිතල පහසුකම් තිරසාරව සංවර්ධනය කර දීම.',
                        ta: 'வடமேல் மாகாணத்தில் உள்ள மக்களுக்கு உயர்ந்த வாழ்க்கைத் தரத்தை அடையும் வகையில், சிறந்த தொழில் முறை திறமை மற்றும் முறையான வள முகாமைத்துவத்தின் மூலம், பொருளாதார மற்றும் சமூக அடிப்படை வசதிகளை நிலைப்பாட்டுடன் அபிவிருத்தியை ஏற்படுத்துதல்.'
                    };
                    const officialHO = (typeof OFFICIAL_DIVISIONS_DATA !== 'undefined' && OFFICIAL_DIVISIONS_DATA['head-office']) ? OFFICIAL_DIVISIONS_DATA['head-office'] : null;

                    document.getElementById('setVisionEn').value = (s.vision_text && s.vision_text.en) ? s.vision_text.en : defaultVision.en;
                    document.getElementById('setVisionSi').value = (s.vision_text && s.vision_text.si) ? s.vision_text.si : defaultVision.si;
                    document.getElementById('setVisionTa').value = (s.vision_text && s.vision_text.ta) ? s.vision_text.ta : defaultVision.ta;

                    document.getElementById('setMissionEn').value = (s.mission_text && s.mission_text.en) ? s.mission_text.en : defaultMission.en;
                    document.getElementById('setMissionSi').value = (s.mission_text && s.mission_text.si) ? s.mission_text.si : defaultMission.si;
                    document.getElementById('setMissionTa').value = (s.mission_text && s.mission_text.ta) ? s.mission_text.ta : defaultMission.ta;

                    if (s.about_overview) {
                        document.getElementById('setOverviewEn').value = s.about_overview.en || '';
                        document.getElementById('setOverviewSi').value = s.about_overview.si || '';
                        document.getElementById('setOverviewTa').value = s.about_overview.ta || '';
                    }
                    if (s.about_objectives) {
                        document.getElementById('setObjectivesEn').value = s.about_objectives.en || '';
                        document.getElementById('setObjectivesSi').value = s.about_objectives.si || '';
                        document.getElementById('setObjectivesTa').value = s.about_objectives.ta || '';
                    }
                    document.getElementById('setAddressEn').value = (s.contact_address && s.contact_address.en) ? s.contact_address.en : (officialHO ? officialHO.address.en : '');
                    document.getElementById('setAddressSi').value = (s.contact_address && s.contact_address.si) ? s.contact_address.si : (officialHO ? officialHO.address.si : '');
                    document.getElementById('setAddressTa').value = (s.contact_address && s.contact_address.ta) ? s.contact_address.ta : (officialHO ? officialHO.address.ta : '');
                    document.getElementById('setPhone').value = (s.contact_phone && s.contact_phone.en) ? s.contact_phone.en : (officialHO ? officialHO.phone : '037-2222057');
                    document.getElementById('setFax').value = (s.contact_fax && s.contact_fax.en) ? s.contact_fax.en : (officialHO ? officialHO.fax : '037-2223186');
                    document.getElementById('setEmail').value = (s.contact_email && s.contact_email.en) ? s.contact_email.en : (officialHO ? officialHO.email : 'info@engdept.nw.gov.lk');
                    if (s.contact_map_url) document.getElementById('setMapUrl').value = s.contact_map_url.en || '';
                    if (typeof populateScrollBarForm === 'function') {
                        populateScrollBarForm(s);
                    }
                    if (typeof populateOrgChartForm === 'function') {
                        populateOrgChartForm(s);
                    }
                    if (s.visitor_count) {
                        document.getElementById('setVisitorCount').value = s.visitor_count.en || '';
                    }

                    // Update Divisions Map Preview in Divisions Tab
                    const mapPreviewImg = document.getElementById('divMapPreviewImg');
                    if (mapPreviewImg) {
                        mapPreviewImg.src = (s.divisions_map_url && s.divisions_map_url.en) ? s.divisions_map_url.en : 'divisional_map.jpg?v=2';
                    }

                    // Load homepage slides
                    loadSlides();
                } else {
                    console.error("Database Error:", data.message);
                    alert("Database Error: " + data.message + "\n\nPlease make sure to run http://[server]/db_setup.php to configure the database.");
                }
            })
            .catch(err => {
                console.error("Error loading settings:", err);
                alert("Failed to load settings from server. Please check database connection.");
            });
        }

        if (settingsForm) {
            settingsForm.addEventListener('submit', e => {
                e.preventDefault();
                
                const payload = [
                    {
                        key: 'vision_text',
                        en: document.getElementById('setVisionEn').value.trim(),
                        si: document.getElementById('setVisionSi').value.trim() || document.getElementById('setVisionEn').value.trim(),
                        ta: document.getElementById('setVisionTa').value.trim() || document.getElementById('setVisionEn').value.trim()
                    },
                    {
                        key: 'mission_text',
                        en: document.getElementById('setMissionEn').value.trim(),
                        si: document.getElementById('setMissionSi').value.trim() || document.getElementById('setMissionEn').value.trim(),
                        ta: document.getElementById('setMissionTa').value.trim() || document.getElementById('setMissionEn').value.trim()
                    },
                    {
                        key: 'about_overview',
                        en: document.getElementById('setOverviewEn').value,
                        si: document.getElementById('setOverviewSi').value,
                        ta: document.getElementById('setOverviewTa').value
                    },
                    {
                        key: 'about_objectives',
                        en: document.getElementById('setObjectivesEn').value,
                        si: document.getElementById('setObjectivesSi').value,
                        ta: document.getElementById('setObjectivesTa').value
                    },
                    {
                        key: 'contact_address',
                        en: document.getElementById('setAddressEn').value,
                        si: document.getElementById('setAddressSi').value,
                        ta: document.getElementById('setAddressTa').value.trim() || document.getElementById('setAddressEn').value
                    },
                    {
                        key: 'contact_phone',
                        en: document.getElementById('setPhone').value,
                        si: document.getElementById('setPhone').value,
                        ta: document.getElementById('setPhone').value
                    },
                    {
                        key: 'contact_fax',
                        en: document.getElementById('setFax').value.trim(),
                        si: document.getElementById('setFax').value.trim(),
                        ta: document.getElementById('setFax').value.trim()
                    },
                    {
                        key: 'contact_email',
                        en: document.getElementById('setEmail').value,
                        si: document.getElementById('setEmail').value,
                        ta: document.getElementById('setEmail').value
                    },
                    {
                        key: 'contact_map_url',
                        en: document.getElementById('setMapUrl').value,
                        si: document.getElementById('setMapUrl').value,
                        ta: document.getElementById('setMapUrl').value
                    },
                    {
                        key: 'visitor_count',
                        en: document.getElementById('setVisitorCount').value.trim(),
                        si: document.getElementById('setVisitorCount').value.trim(),
                        ta: document.getElementById('setVisitorCount').value.trim()
                    }
                ];

                let promises = payload.map(item => {
                    const formData = new FormData();
                    formData.append('section_key', item.key);
                    formData.append('content_en', item.en);
                    formData.append('content_si', item.si);
                    formData.append('content_ta', item.ta);
                    return fetch('manage_settings.php', { method: 'POST', body: formData }).then(res => res.json());
                });

                Promise.all(promises)
                .then(results => {
                    const errors = results.filter(r => r.status !== 'success');
                    if (errors.length === 0) {
                        alert("All site settings and text blocks updated successfully!");
                        loadSettings();
                    } else {
                        alert("Some settings failed to update: " + errors.map(e => e.message).join(', '));
                    }
                })
                .catch(err => alert("Failed to save settings."));
            });
        }

        // 4b. Scroll Bar Manager
        const defaultScrollBarCfg = {
            enabled: true,
            speed: 5,
            direction: 'left',
            pauseOnHover: true,
            bgColor: '#122340',
            bgColor2: '#1e3a8a',
            textColor: '#ffffff',
            icon: 'fa-bullhorn',
            iconColor: '#fbbf24',
            fontSize: '1.05rem',
            linkUrl: '',
            annSpeed: 2,
            newsSpeed: 2
        };

        window.updateScrollBarPreview = function() {
            const enabled = document.getElementById('sbEnabled')?.checked !== false;
            const bg1 = document.getElementById('sbBgColor')?.value || '#122340';
            const bg2 = document.getElementById('sbBgColor2')?.value || '#1e3a8a';
            const txtCol = document.getElementById('sbTextColor')?.value || '#ffffff';
            const ico = document.getElementById('sbIcon')?.value || 'fa-bullhorn';
            const icoCol = document.getElementById('sbIconColor')?.value || '#fbbf24';
            const fSize = document.getElementById('sbFontSize')?.value || '1.05rem';
            const speed = document.getElementById('sbSpeed')?.value || '5';
            const dir = document.getElementById('sbDirection')?.value || 'left';
            const textEn = document.getElementById('sbTextEn')?.value.trim() || 'Welcome to the Official Web Portal of the North Western Province Engineering Department';

            const speedValEl = document.getElementById('sbSpeedVal');
            if (speedValEl) speedValEl.textContent = speed;

            const badge = document.getElementById('sbPreviewStatusBadge');
            if (badge) {
                badge.textContent = enabled ? 'Visible on Homepage' : 'Hidden on Homepage';
                badge.style.background = enabled ? '#d1fae5' : '#fee2e2';
                badge.style.color = enabled ? '#065f46' : '#991b1b';
            }

            const strip = document.getElementById('sbPreviewStrip');
            if (strip) {
                strip.style.opacity = enabled ? '1' : '0.45';
                strip.style.background = `linear-gradient(135deg, ${bg1}, ${bg2})`;
                strip.style.color = txtCol;
                strip.style.fontSize = fSize;
            }

            const marq = document.getElementById('sbPreviewMarquee');
            if (marq) {
                marq.setAttribute('scrollamount', speed);
                marq.setAttribute('direction', dir);
            }

            const iconEl = document.getElementById('sbPreviewIcon');
            if (iconEl) {
                if (ico === 'none') {
                    iconEl.style.display = 'none';
                } else {
                    iconEl.style.display = '';
                    iconEl.className = `fas ${ico}`;
                    iconEl.style.color = icoCol;
                }
            }

            const textEl = document.getElementById('sbPreviewText');
            if (textEl) {
                textEl.textContent = textEn;
            }
        };

        window.applyScrollBarPreset = function(bg1, bg2, text, iconCol) {
            document.getElementById('sbBgColor').value = bg1;
            document.getElementById('sbBgColor2').value = bg2;
            document.getElementById('sbTextColor').value = text;
            document.getElementById('sbIconColor').value = iconCol;
            updateScrollBarPreview();
        };

        window.resetScrollBarDefaults = function() {
            document.getElementById('sbEnabled').checked = defaultScrollBarCfg.enabled;
            document.getElementById('sbPauseHover').checked = defaultScrollBarCfg.pauseOnHover;
            document.getElementById('sbBgColor').value = defaultScrollBarCfg.bgColor;
            document.getElementById('sbBgColor2').value = defaultScrollBarCfg.bgColor2;
            document.getElementById('sbTextColor').value = defaultScrollBarCfg.textColor;
            document.getElementById('sbIcon').value = defaultScrollBarCfg.icon;
            document.getElementById('sbIconColor').value = defaultScrollBarCfg.iconColor;
            document.getElementById('sbFontSize').value = defaultScrollBarCfg.fontSize;
            document.getElementById('sbSpeed').value = defaultScrollBarCfg.speed;
            document.getElementById('sbDirection').value = defaultScrollBarCfg.direction;
            document.getElementById('sbLinkUrl').value = '';
            document.getElementById('sbAnnSpeed').value = defaultScrollBarCfg.annSpeed;
            document.getElementById('sbNewsSpeed').value = defaultScrollBarCfg.newsSpeed;
            updateScrollBarPreview();
        };

        // === Organization Chart Manager Logic ===
        const DEFAULT_ORG_CHART_URL = 'DEPARTMENT ORGANISATION CHRT 1-Model.jpg (1).jpeg';

        function refreshOrgChartUI(urls) {
            const enUrl = (urls && urls.en && urls.en !== '#') ? urls.en : '';
            const siUrl = (urls && urls.si && urls.si !== '#') ? urls.si : '';
            const taUrl = (urls && urls.ta && urls.ta !== '#') ? urls.ta : '';

            const hasAnyCustom = Boolean(enUrl || siUrl || taUrl);
            const badge = document.getElementById('orgChartStatusBadge');
            if (badge) {
                badge.textContent = hasAnyCustom ? 'Custom Chart Active' : 'Using Official Default';
                badge.style.background = hasAnyCustom ? '#d1fae5' : '#e2e8f0';
                badge.style.color = hasAnyCustom ? '#065f46' : '#334155';
            }

            const activeMain = enUrl || DEFAULT_ORG_CHART_URL;
            const prevEn = document.getElementById('orgChartPreviewEn');
            const prevLink = document.getElementById('orgChartPreviewLink');
            const rmEnBtn = document.getElementById('orgChartRemoveEnBtn');
            if (prevEn) prevEn.src = activeMain;
            if (prevLink) prevLink.href = encodeURI(activeMain);
            if (rmEnBtn) rmEnBtn.style.display = enUrl ? 'inline-flex' : 'none';

            const prevSiWrap = document.getElementById('orgChartPreviewSiWrap');
            const prevSi = document.getElementById('orgChartPreviewSi');
            const rmSiBtn = document.getElementById('orgChartRemoveSiBtn');
            if (prevSiWrap && prevSi) {
                prevSi.src = siUrl || '';
                prevSiWrap.style.display = siUrl ? 'block' : 'none';
            }
            if (rmSiBtn) rmSiBtn.style.display = siUrl ? 'inline-flex' : 'none';

            const prevTaWrap = document.getElementById('orgChartPreviewTaWrap');
            const prevTa = document.getElementById('orgChartPreviewTa');
            const rmTaBtn = document.getElementById('orgChartRemoveTaBtn');
            if (prevTaWrap && prevTa) {
                prevTa.src = taUrl || '';
                prevTaWrap.style.display = taUrl ? 'block' : 'none';
            }
            if (rmTaBtn) rmTaBtn.style.display = taUrl ? 'inline-flex' : 'none';
        }

        function populateOrgChartForm(s) {
            refreshOrgChartUI(s.org_chart_url || {});
            const cap = s.org_chart_caption || {};
            if (document.getElementById('orgChartCaptionEn')) document.getElementById('orgChartCaptionEn').value = cap.en || '';
            if (document.getElementById('orgChartCaptionSi')) document.getElementById('orgChartCaptionSi').value = cap.si || '';
            if (document.getElementById('orgChartCaptionTa')) document.getElementById('orgChartCaptionTa').value = cap.ta || '';
        }

        function bindOrgPreviewInput(inputId, imgId, wrapId) {
            const inputEl = document.getElementById(inputId);
            if (!inputEl) return;
            inputEl.addEventListener('change', () => {
                const file = inputEl.files && inputEl.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = ev => {
                    const imgEl = document.getElementById(imgId);
                    if (imgEl) imgEl.src = ev.target.result;
                    if (wrapId) {
                        const wrapEl = document.getElementById(wrapId);
                        if (wrapEl) wrapEl.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            });
        }
        bindOrgPreviewInput('orgChartFileEn', 'orgChartPreviewEn', null);
        bindOrgPreviewInput('orgChartFileSi', 'orgChartPreviewSi', 'orgChartPreviewSiWrap');
        bindOrgPreviewInput('orgChartFileTa', 'orgChartPreviewTa', 'orgChartPreviewTaWrap');

        const orgChartUploadForm = document.getElementById('orgChartUploadForm');
        if (orgChartUploadForm) {
            orgChartUploadForm.addEventListener('submit', e => {
                e.preventDefault();
                const fEn = document.getElementById('orgChartFileEn');
                const fSi = document.getElementById('orgChartFileSi');
                const fTa = document.getElementById('orgChartFileTa');
                const hasEn = fEn && fEn.files.length > 0;
                const hasSi = fSi && fSi.files.length > 0;
                const hasTa = fTa && fTa.files.length > 0;

                if (!hasEn && !hasSi && !hasTa) {
                    alert("Please select at least one Organization Chart image file to upload.");
                    return;
                }

                const formData = new FormData();
                formData.append('section_key', 'org_chart_url');
                if (hasEn) formData.append('org_chart_en', fEn.files[0]);
                if (hasSi) formData.append('org_chart_si', fSi.files[0]);
                if (hasTa) formData.append('org_chart_ta', fTa.files[0]);

                fetch('manage_settings.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        orgChartUploadForm.reset();
                        refreshOrgChartUI(data.org_chart_url || {});
                        alert("Organization Chart updated successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(() => alert("Failed to upload Organization Chart image."));
            });
        }

        window.resetOrgChart = function(mode) {
            const msg = mode === 'all'
                ? "Reset ALL Organization Chart images back to the official default?"
                : (mode === 'en'
                    ? "Revert Main/English Organization Chart back to the official default?"
                    : `Remove custom ${mode.toUpperCase()} Organization Chart and fall back to Main/Default?`);
            if (!confirm(msg)) return;

            const formData = new FormData();
            formData.append('section_key', 'org_chart_url');
            if (mode === 'all') formData.append('reset_all', '1');
            else if (mode === 'en') formData.append('remove_org_en', '1');
            else if (mode === 'si') formData.append('remove_org_si', '1');
            else if (mode === 'ta') formData.append('remove_org_ta', '1');

            fetch('manage_settings.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (orgChartUploadForm) orgChartUploadForm.reset();
                    refreshOrgChartUI(data.org_chart_url || {});
                    alert("Organization Chart updated!");
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(() => alert("Failed to reset Organization Chart."));
        };

        const orgChartCaptionForm = document.getElementById('orgChartCaptionForm');
        if (orgChartCaptionForm) {
            orgChartCaptionForm.addEventListener('submit', e => {
                e.preventDefault();
                const en = document.getElementById('orgChartCaptionEn').value.trim();
                const si = document.getElementById('orgChartCaptionSi').value.trim();
                const ta = document.getElementById('orgChartCaptionTa').value.trim();

                const formData = new FormData();
                formData.append('section_key', 'org_chart_caption');
                formData.append('content_en', en);
                formData.append('content_si', si);
                formData.append('content_ta', ta);

                fetch('manage_settings.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        alert("Organization Chart note saved!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(() => alert("Failed to save Organization Chart note."));
            });
        }

        function populateScrollBarForm(s) {
            if (s.news_bar) {
                const enEl = document.getElementById('sbTextEn');
                const siEl = document.getElementById('sbTextSi');
                const taEl = document.getElementById('sbTextTa');
                if (enEl) enEl.value = s.news_bar.en || '';
                if (siEl) siEl.value = s.news_bar.si || '';
                if (taEl) taEl.value = s.news_bar.ta || '';
            }
            let cfg = Object.assign({}, defaultScrollBarCfg);
            if (s.scroll_bar_config && s.scroll_bar_config.en) {
                try {
                    const parsed = JSON.parse(s.scroll_bar_config.en);
                    if (parsed && typeof parsed === 'object') cfg = Object.assign({}, defaultScrollBarCfg, parsed);
                } catch (e) {}
            }
            if (document.getElementById('sbEnabled')) document.getElementById('sbEnabled').checked = (cfg.enabled !== false);
            if (document.getElementById('sbPauseHover')) document.getElementById('sbPauseHover').checked = (cfg.pauseOnHover !== false);
            if (document.getElementById('sbBgColor')) document.getElementById('sbBgColor').value = cfg.bgColor || defaultScrollBarCfg.bgColor;
            if (document.getElementById('sbBgColor2')) document.getElementById('sbBgColor2').value = cfg.bgColor2 || defaultScrollBarCfg.bgColor2;
            if (document.getElementById('sbTextColor')) document.getElementById('sbTextColor').value = cfg.textColor || defaultScrollBarCfg.textColor;
            if (document.getElementById('sbIcon')) document.getElementById('sbIcon').value = cfg.icon || defaultScrollBarCfg.icon;
            if (document.getElementById('sbIconColor')) document.getElementById('sbIconColor').value = cfg.iconColor || defaultScrollBarCfg.iconColor;
            if (document.getElementById('sbFontSize')) document.getElementById('sbFontSize').value = cfg.fontSize || defaultScrollBarCfg.fontSize;
            if (document.getElementById('sbSpeed')) document.getElementById('sbSpeed').value = cfg.speed || defaultScrollBarCfg.speed;
            if (document.getElementById('sbDirection')) document.getElementById('sbDirection').value = cfg.direction || defaultScrollBarCfg.direction;
            if (document.getElementById('sbLinkUrl')) document.getElementById('sbLinkUrl').value = cfg.linkUrl || '';
            if (document.getElementById('sbAnnSpeed')) document.getElementById('sbAnnSpeed').value = (cfg.annSpeed !== undefined) ? cfg.annSpeed : defaultScrollBarCfg.annSpeed;
            if (document.getElementById('sbNewsSpeed')) document.getElementById('sbNewsSpeed').value = (cfg.newsSpeed !== undefined) ? cfg.newsSpeed : defaultScrollBarCfg.newsSpeed;
            updateScrollBarPreview();
        }

        const scrollBarForm = document.getElementById('scrollBarForm');
        if (scrollBarForm) {
            scrollBarForm.querySelectorAll('input, select, textarea').forEach(el => {
                el.addEventListener('input', updateScrollBarPreview);
                el.addEventListener('change', updateScrollBarPreview);
            });

            scrollBarForm.addEventListener('submit', e => {
                e.preventDefault();
                const textEn = document.getElementById('sbTextEn').value.trim();
                const textSi = document.getElementById('sbTextSi').value.trim() || textEn;
                const textTa = document.getElementById('sbTextTa').value.trim() || textEn;

                const cfg = {
                    enabled: document.getElementById('sbEnabled').checked,
                    speed: Math.min(15, Math.max(1, parseInt(document.getElementById('sbSpeed').value, 10) || 5)),
                    direction: document.getElementById('sbDirection').value === 'right' ? 'right' : 'left',
                    pauseOnHover: document.getElementById('sbPauseHover').checked,
                    bgColor: document.getElementById('sbBgColor').value,
                    bgColor2: document.getElementById('sbBgColor2').value,
                    textColor: document.getElementById('sbTextColor').value,
                    icon: document.getElementById('sbIcon').value,
                    iconColor: document.getElementById('sbIconColor').value,
                    fontSize: document.getElementById('sbFontSize').value,
                    linkUrl: document.getElementById('sbLinkUrl').value.trim(),
                    annSpeed: Math.min(10, Math.max(0, parseInt(document.getElementById('sbAnnSpeed').value, 10) || 0)),
                    newsSpeed: Math.min(10, Math.max(0, parseInt(document.getElementById('sbNewsSpeed').value, 10) || 0))
                };
                const cfgJson = JSON.stringify(cfg);

                const req1 = new FormData();
                req1.append('section_key', 'news_bar');
                req1.append('content_en', textEn);
                req1.append('content_si', textSi);
                req1.append('content_ta', textTa);

                const req2 = new FormData();
                req2.append('section_key', 'scroll_bar_config');
                req2.append('content_en', cfgJson);
                req2.append('content_si', cfgJson);
                req2.append('content_ta', cfgJson);

                Promise.all([
                    fetch('manage_settings.php', { method: 'POST', body: req1 }).then(r => r.json()),
                    fetch('manage_settings.php', { method: 'POST', body: req2 }).then(r => r.json())
                ])
                .then(results => {
                    const errs = results.filter(r => r.status !== 'success');
                    if (errs.length === 0) {
                        alert('Scroll Bar settings saved successfully!');
                        loadSettings();
                    } else {
                        alert('Failed to save Scroll Bar: ' + errs.map(x => x.message).join(', '));
                    }
                })
                .catch(() => alert('Failed to save Scroll Bar settings.'));
            });
        }

        // 4.1 Homepage Slideshow Management
        const uploadSlideForm = document.getElementById('uploadSlideForm');
        let globalSlides = [];

        function loadSlides() {
            const grid = document.getElementById('slidesGrid');
            const countEl = document.getElementById('slideCount');
            const fileInput = document.getElementById('slideFile');
            const uploadBtn = document.getElementById('uploadSlideBtn');
            if (!grid) return;

            fetch('manage_slides.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalSlides = data.slides;
                    if (countEl) countEl.innerText = globalSlides.length;
                    
                    if (globalSlides.length === 0) {
                        grid.innerHTML = '<div style="grid-column: span 3; padding: 30px; text-align: center; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px;"><i class="fas fa-images" style="font-size: 2rem; margin-bottom: 8px; color: #94a3b8;"></i><p>No slideshow photos found. The homepage will display the default slideshow.</p></div>';
                    } else {
                        grid.innerHTML = globalSlides.map((slide, index) => `
                            <div class="slide-card" style="background: white; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; flex-direction: column; transition: all 0.3s;">
                                <div style="position: relative; height: 120px; background: #f1f5f9;">
                                    <img src="${slide.image_url}" style="width: 100%; height: 100%; object-fit: cover;">
                                    <span style="position: absolute; top: 8px; left: 8px; background: rgba(18, 35, 64, 0.85); color: white; padding: 3px 8px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">Slide ${index + 1}</span>
                                </div>
                                <div style="padding: 12px; display: flex; justify-content: space-between; align-items: center; background: #fafafa; border-top: 1px solid #f1f5f9;">
                                    <span style="font-size: 0.8rem; color: #64748b; font-family: monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 110px;" title="${slide.image_url.split('/').pop()}">${slide.image_url.split('/').pop()}</span>
                                    <button type="button" onclick="deleteSlide(${slide.id})" style="background: #fee2e2; color: #ef4444; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s; font-size: 0.8rem;" onmouseover="this.style.background='#fecaca'; this.style.color='#dc2626';" onmouseout="this.style.background='#fee2e2'; this.style.color='#ef4444';">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        `).join('');
                    }

                    if (fileInput && uploadBtn) {
                        if (globalSlides.length >= 6) {
                            fileInput.disabled = true;
                            uploadBtn.disabled = true;
                            uploadBtn.style.opacity = '0.5';
                            uploadBtn.style.cursor = 'not-allowed';
                            uploadBtn.innerHTML = `<i class="fas fa-exclamation-circle"></i> Slide Limit Reached`;
                        } else {
                            fileInput.disabled = false;
                            uploadBtn.disabled = false;
                            uploadBtn.style.opacity = '1';
                            uploadBtn.style.cursor = 'pointer';
                            uploadBtn.innerHTML = `<i class="fas fa-plus-circle"></i> Add New Slide`;
                        }
                    }
                } else {
                    console.error("Error loading slides:", data.message);
                    grid.innerHTML = `<div style="grid-column: span 3; padding: 20px; text-align: center; color: #ef4444; background: #fee2e2; border: 1px solid #fecaca; border-radius: 8px;"><i class="fas fa-exclamation-triangle" style="font-size: 1.5rem; margin-bottom: 5px;"></i><p>Database Error: ${data.message}</p></div>`;
                }
            })
            .catch(err => {
                console.error("Error loading slides:", err);
                grid.innerHTML = '<div style="grid-column: span 3; padding: 20px; text-align: center; color: #ef4444; background: #fee2e2; border: 1px solid #fecaca; border-radius: 8px;"><i class="fas fa-exclamation-triangle" style="font-size: 1.5rem; margin-bottom: 5px;"></i><p>Failed to load slides from server.</p></div>';
            });
        }

        if (uploadSlideForm) {
            uploadSlideForm.addEventListener('submit', e => {
                e.preventDefault();
                const fileInput = document.getElementById('slideFile');
                if (!fileInput || fileInput.files.length === 0) {
                    alert("Please select an image file to upload.");
                    return;
                }

                if (globalSlides.length >= 6) {
                    alert("Maximum limit of 6 slideshow photos reached. Please delete a photo before adding a new one.");
                    return;
                }

                const formData = new FormData();
                formData.append('image', fileInput.files[0]);

                fetch('manage_slides.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        uploadSlideForm.reset();
                        loadSlides();
                        alert("Slideshow photo uploaded successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => {
                    console.error("Upload failed:", err);
                    alert("Failed to upload slide.");
                });
            });
        }

        window.deleteSlide = function(id) {
            if (!confirm("Are you sure you want to delete this slideshow photo?")) return;

            fetch(`manage_slides.php?id=${id}`, {
                method: 'DELETE'
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    loadSlides();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => {
                console.error("Delete failed:", err);
                alert("Failed to delete slideshow photo.");
            });
        };

        // 4b. Services Info
        const servicesForm = document.getElementById('servicesForm');
        function loadServices() {
            fetch('manage_settings.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const s = data.settings;
                    
                    if (s.service_inv_list) {
                        document.getElementById('setServiceInvEn').value = s.service_inv_list.en || '';
                        document.getElementById('setServiceInvSi').value = s.service_inv_list.si || '';
                        document.getElementById('setServiceInvTa').value = s.service_inv_list.ta || '';
                    }
                    if (s.service_eng_list) {
                        document.getElementById('setServiceEngEn').value = s.service_eng_list.en || '';
                        document.getElementById('setServiceEngSi').value = s.service_eng_list.si || '';
                        document.getElementById('setServiceEngTa').value = s.service_eng_list.ta || '';
                    }
                    if (s.service_eng_desc) {
                        document.getElementById('setServiceEngDescEn').value = s.service_eng_desc.en || '';
                        document.getElementById('setServiceEngDescSi').value = s.service_eng_desc.si || '';
                        document.getElementById('setServiceEngDescTa').value = s.service_eng_desc.ta || '';
                    }
                    if (s.service_const_list) {
                        document.getElementById('setServiceConstEn').value = s.service_const_list.en || '';
                        document.getElementById('setServiceConstSi').value = s.service_const_list.si || '';
                        document.getElementById('setServiceConstTa').value = s.service_const_list.ta || '';
                    }
                    if (s.service_const_desc) {
                        document.getElementById('setServiceConstDescEn').value = s.service_const_desc.en || '';
                        document.getElementById('setServiceConstDescSi').value = s.service_const_desc.si || '';
                        document.getElementById('setServiceConstDescTa').value = s.service_const_desc.ta || '';
                    }
                    if (s.service_op_list) {
                        document.getElementById('setServiceOpEn').value = s.service_op_list.en || '';
                        document.getElementById('setServiceOpSi').value = s.service_op_list.si || '';
                        document.getElementById('setServiceOpTa').value = s.service_op_list.ta || '';
                    }
                    if (s.service_inst_list) {
                        document.getElementById('setServiceInstEn').value = s.service_inst_list.en || '';
                        document.getElementById('setServiceInstSi').value = s.service_inst_list.si || '';
                        document.getElementById('setServiceInstTa').value = s.service_inst_list.ta || '';
                    }
                }
            })
            .catch(err => console.error("Error loading services settings:", err));
        }

        if (servicesForm) {
            servicesForm.addEventListener('submit', e => {
                e.preventDefault();
                
                const payload = [
                    {
                        key: 'service_inv_list',
                        en: document.getElementById('setServiceInvEn').value,
                        si: document.getElementById('setServiceInvSi').value,
                        ta: document.getElementById('setServiceInvTa').value
                    },
                    {
                        key: 'service_eng_list',
                        en: document.getElementById('setServiceEngEn').value,
                        si: document.getElementById('setServiceEngSi').value,
                        ta: document.getElementById('setServiceEngTa').value
                    },
                    {
                        key: 'service_eng_desc',
                        en: document.getElementById('setServiceEngDescEn').value,
                        si: document.getElementById('setServiceEngDescSi').value,
                        ta: document.getElementById('setServiceEngDescTa').value
                    },
                    {
                        key: 'service_const_list',
                        en: document.getElementById('setServiceConstEn').value,
                        si: document.getElementById('setServiceConstSi').value,
                        ta: document.getElementById('setServiceConstTa').value
                    },
                    {
                        key: 'service_const_desc',
                        en: document.getElementById('setServiceConstDescEn').value,
                        si: document.getElementById('setServiceConstDescSi').value,
                        ta: document.getElementById('setServiceConstDescTa').value
                    },
                    {
                        key: 'service_op_list',
                        en: document.getElementById('setServiceOpEn').value,
                        si: document.getElementById('setServiceOpSi').value,
                        ta: document.getElementById('setServiceOpTa').value
                    },
                    {
                        key: 'service_inst_list',
                        en: document.getElementById('setServiceInstEn').value,
                        si: document.getElementById('setServiceInstSi').value,
                        ta: document.getElementById('setServiceInstTa').value
                    }
                ];

                let promises = payload.map(item => {
                    const formData = new FormData();
                    formData.append('section_key', item.key);
                    formData.append('content_en', item.en);
                    formData.append('content_si', item.si);
                    formData.append('content_ta', item.ta);
                    return fetch('manage_settings.php', { method: 'POST', body: formData }).then(res => res.json());
                });

                Promise.all(promises)
                .then(results => {
                    const errors = results.filter(r => r.status !== 'success');
                    if (errors.length === 0) {
                        alert("All services details updated successfully!");
                        loadServices();
                    } else {
                        alert("Some services failed to update: " + errors.map(e => e.message).join(', '));
                    }
                })
                .catch(err => alert("Failed to save services."));
            });
        }

        // 5. Divisions Info
        const divisionSelect = document.getElementById('divisionSelect');
        const divisionEditForm = document.getElementById('divisionEditForm');

        function loadDivisions() {
            if (!divisionSelect) return;
            fetch('manage_divisions.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalDivisions = data.divisions;
                    divisionSelect.innerHTML = '<option value="">-- Choose Division --</option>' + 
                        data.divisions.map(d => `<option value="${d.slug}">${d.name_en}</option>`).join('');
                }
            })
            .catch(err => console.error("Error loading divisions:", err));
        }

        window.removeDivisionBanner = function() {
            if (confirm("Are you sure you want to remove the current division banner image?")) {
                document.getElementById('divRemoveBannerFlag').value = '1';
                document.getElementById('divBannerPreviewContainer').style.display = 'none';
                document.getElementById('divRemoveBannerBtn').style.display = 'none';
                document.getElementById('divBanner').value = '';
            }
        };

        window.removeDivisionLogo = function() {
            if (confirm("Are you sure you want to remove the current division logo/profile photo?")) {
                document.getElementById('divRemoveLogoFlag').value = '1';
                document.getElementById('divLogoPreviewContainer').style.display = 'none';
                document.getElementById('divRemoveLogoBtn').style.display = 'none';
                document.getElementById('divLogo').value = '';
            }
        };

        function getDivisionOfficers(slug, d) {
            if (!d) return [];
            return globalOfficers.filter(off => {
                if (!off.division) return false;
                const divLow = off.division.toLowerCase();
                const dNameLow = d.name_en.toLowerCase();
                const dSlugLow = d.slug.toLowerCase();
                const slugLow = slug.toLowerCase();
                return divLow === dNameLow || 
                       divLow === dSlugLow || 
                       divLow === slugLow ||
                       dNameLow.includes(divLow) || 
                       divLow.includes(dSlugLow) ||
                       (dSlugLow === 'head-office' && divLow === 'head office');
            });
        }

        function renderDivisionStaff(divOfficers) {
            const listEl = document.getElementById('division-staff-list');
            if (!listEl) return;
            
            if (divOfficers.length === 0) {
                listEl.innerHTML = '<p style="color:#64748b; font-style:italic; font-size:0.9rem;">No staff configured for this division yet.</p>';
                return;
            }
            
            listEl.innerHTML = divOfficers.map(o => `
                <div style="background:#f8fafc; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                    <span>
                        <strong>${o.name}</strong> 
                        <span style="font-size:0.8rem; color:#64748b;">(${o.title})</span>
                        ${o.phone ? `<span style="font-size:0.8rem; color:#64748b; margin-left: 10px;"><i class="fas fa-phone"></i> ${o.phone}</span>` : ''}
                        ${o.email ? `<span style="font-size:0.8rem; color:#64748b; margin-left: 10px;"><i class="far fa-envelope"></i> ${o.email}</span>` : ''}
                    </span>
                    <div style="display: flex; gap: 5px;">
                        <button type="button" onclick="editDivStaff(${o.id})" style="background:#3b82f6; color:white; border:none; padding:4px 8px; border-radius:4px; cursor:pointer; font-size:0.8rem;"><i class="fas fa-edit"></i></button>
                        <button type="button" onclick="deleteDivStaff(${o.id})" style="background:#ef4444; color:white; border:none; padding:4px 8px; border-radius:4px; cursor:pointer; font-size:0.8rem;"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `).join('');
        }

        window.editDivStaff = function(id) {
            const o = globalOfficers.find(item => item.id == id);
            if (!o) return;
            
            document.getElementById('divStaffId').value = o.id;
            document.getElementById('divStaffName').value = o.name || '';
            document.getElementById('divStaffNameSi').value = o.name_si || '';
            document.getElementById('divStaffNameTa').value = o.name_ta || '';
            document.getElementById('divStaffTitle').value = o.title || '';
            document.getElementById('divStaffTitleSi').value = o.title_si || '';
            document.getElementById('divStaffTitleTa').value = o.title_ta || '';
            document.getElementById('divStaffPhone').value = o.phone || '';
            document.getElementById('divStaffEmail').value = o.email || '';
            
            document.getElementById('divStaffFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Division Staff Member`;
            document.getElementById('divStaffSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Staff Member`;
            document.getElementById('divStaffCancelBtn').style.display = 'inline-flex';
            
            document.getElementById('divStaffFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelDivStaffEdit = function() {
            const form = document.getElementById('divStaffForm');
            if (form) form.reset();
            document.getElementById('divStaffId').value = '';
            document.getElementById('divStaffFormHeader').innerHTML = `<i class="fas fa-user-plus"></i> Add Division Staff Member`;
            document.getElementById('divStaffSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Staff Member`;
            document.getElementById('divStaffCancelBtn').style.display = 'none';
        };

        window.deleteDivStaff = function(id) {
            if (!confirm("Are you sure you want to delete this staff member?")) return;
            fetch(`manage_officers.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    // Reload officers
                    fetch('manage_officers.php')
                    .then(res => res.json())
                    .then(data2 => {
                        if (data2.status === 'success') {
                            globalOfficers = data2.officers;
                            renderOfficers(data2.officers);
                            
                            const slug = divisionSelect.value;
                            const d = globalDivisions.find(item => item.slug === slug);
                            const divisionOfficers = getDivisionOfficers(slug, d);
                            renderDivisionStaff(divisionOfficers);
                        }
                    });
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete staff member."));
        };

        window.populateDivisionEditForm = function() {
            const slug = divisionSelect.value;
            if (!slug) {
                divisionEditForm.style.display = 'none';
                const staffSection = document.getElementById('divisionStaffSection');
                if (staffSection) staffSection.style.display = 'none';
                return;
            }
            const d = globalDivisions.find(item => item.slug === slug);
            if (d) {
                document.getElementById('divSlug').value = d.slug;
                document.getElementById('divNameEn').value = d.name_en || '';
                document.getElementById('divNameSi').value = d.name_si || '';
                document.getElementById('divNameTa').value = d.name_ta || '';
                document.getElementById('divLocEn').value = d.location_en || '';
                document.getElementById('divLocSi').value = d.location_si || '';
                document.getElementById('divLocTa').value = d.location_ta || '';
                document.getElementById('divAddrEn').value = d.address_en || '';
                document.getElementById('divAddrSi').value = d.address_si || '';
                document.getElementById('divAddrTa').value = d.address_ta || '';
                const officialDiv = (typeof OFFICIAL_DIVISIONS_DATA !== 'undefined' && OFFICIAL_DIVISIONS_DATA[d.slug]) ? OFFICIAL_DIVISIONS_DATA[d.slug] : null;
                document.getElementById('divKeyStaffEn').value = d.key_staff_en || (officialDiv ? officialDiv.keyStaffRoles.en : '');
                document.getElementById('divKeyStaffSi').value = d.key_staff_si || (officialDiv ? officialDiv.keyStaffRoles.si : '');
                document.getElementById('divKeyStaffTa').value = d.key_staff_ta || (officialDiv ? officialDiv.keyStaffRoles.ta : '');
                document.getElementById('divPhone').value = d.phone || '';
                document.getElementById('divFax').value = d.fax || '';
                document.getElementById('divEmail').value = d.email || '';
                
                // Reset file inputs and removal flags
                const bannerInput = document.getElementById('divBanner');
                if (bannerInput) bannerInput.value = '';
                document.getElementById('divRemoveBannerFlag').value = '0';

                const logoInput = document.getElementById('divLogo');
                if (logoInput) logoInput.value = '';
                document.getElementById('divRemoveLogoFlag').value = '0';
                
                const previewContainer = document.getElementById('divBannerPreviewContainer');
                const previewImg = document.getElementById('divBannerPreview');
                const removeBtn = document.getElementById('divRemoveBannerBtn');
                
                if (d.banner_url) {
                     previewImg.src = d.banner_url;
                     previewContainer.style.display = 'block';
                     if (removeBtn) removeBtn.style.display = 'inline-flex';
                } else {
                     previewContainer.style.display = 'none';
                     previewImg.src = '';
                     if (removeBtn) removeBtn.style.display = 'none';
                }

                const logoPreviewContainer = document.getElementById('divLogoPreviewContainer');
                const logoPreviewImg = document.getElementById('divLogoPreview');
                const removeLogoBtn = document.getElementById('divRemoveLogoBtn');

                if (d.logo_url) {
                     logoPreviewImg.src = d.logo_url;
                     logoPreviewContainer.style.display = 'block';
                     if (removeLogoBtn) removeLogoBtn.style.display = 'inline-flex';
                } else {
                     logoPreviewContainer.style.display = 'none';
                     logoPreviewImg.src = '';
                     if (removeLogoBtn) removeLogoBtn.style.display = 'none';
                }
                
                divisionEditForm.style.display = 'grid';

                // Show division staff section and load staff
                cancelDivStaffEdit();
                const staffSection = document.getElementById('divisionStaffSection');
                if (staffSection) staffSection.style.display = 'block';
                
                const divisionOfficers = getDivisionOfficers(slug, d);
                renderDivisionStaff(divisionOfficers);
            }
        };

        if (divisionEditForm) {
            divisionEditForm.addEventListener('submit', e => {
                e.preventDefault();
                const slug = document.getElementById('divSlug').value;

                const formData = new FormData();
                formData.append('slug', slug);
                formData.append('name_en', document.getElementById('divNameEn').value.trim());
                formData.append('name_si', document.getElementById('divNameSi').value.trim());
                formData.append('name_ta', document.getElementById('divNameTa').value.trim());
                formData.append('location_en', document.getElementById('divLocEn').value.trim());
                formData.append('location_si', document.getElementById('divLocSi').value.trim());
                formData.append('location_ta', document.getElementById('divLocTa').value.trim());
                formData.append('address_en', document.getElementById('divAddrEn').value.trim());
                formData.append('address_si', document.getElementById('divAddrSi').value.trim());
                formData.append('address_ta', document.getElementById('divAddrTa').value.trim());
                formData.append('key_staff_en', document.getElementById('divKeyStaffEn').value.trim());
                formData.append('key_staff_si', document.getElementById('divKeyStaffSi').value.trim());
                formData.append('key_staff_ta', document.getElementById('divKeyStaffTa').value.trim());
                formData.append('phone', document.getElementById('divPhone').value.trim());
                formData.append('fax', document.getElementById('divFax').value.trim());
                formData.append('email', document.getElementById('divEmail').value.trim());
                
                const bannerInput = document.getElementById('divBanner');
                if (bannerInput && bannerInput.files.length > 0) {
                    formData.append('banner', bannerInput.files[0]);
                }
                formData.append('remove_banner', document.getElementById('divRemoveBannerFlag').value);

                const logoInput = document.getElementById('divLogo');
                if (logoInput && logoInput.files.length > 0) {
                    formData.append('logo', logoInput.files[0]);
                }
                formData.append('remove_logo', document.getElementById('divRemoveLogoFlag').value);

                fetch('manage_divisions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        alert("Division details updated successfully!");
                        loadDivisions();
                        divisionEditForm.style.display = 'none';
                        const staffSection = document.getElementById('divisionStaffSection');
                        if (staffSection) staffSection.style.display = 'none';
                        divisionSelect.value = '';
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to update division details."));
            });
        }

        const divStaffForm = document.getElementById('divStaffForm');
        if (divStaffForm) {
            divStaffForm.addEventListener('submit', e => {
                e.preventDefault();
                const staffIdVal = document.getElementById('divStaffId').value;
                const name = document.getElementById('divStaffName').value.trim();
                const nameSi = document.getElementById('divStaffNameSi').value.trim();
                const nameTa = document.getElementById('divStaffNameTa').value.trim();
                const title = document.getElementById('divStaffTitle').value.trim();
                const titleSi = document.getElementById('divStaffTitleSi').value.trim();
                const titleTa = document.getElementById('divStaffTitleTa').value.trim();
                const phone = document.getElementById('divStaffPhone').value.trim();
                const email = document.getElementById('divStaffEmail').value.trim();
                
                const slug = divisionSelect.value;
                const d = globalDivisions.find(item => item.slug === slug);
                const divisionName = d.name_en;
                
                const formData = new FormData();
                if (staffIdVal) {
                    formData.append('id', staffIdVal);
                }
                formData.append('name', name);
                formData.append('name_si', nameSi || name);
                formData.append('name_ta', nameTa || name);
                formData.append('title', title);
                formData.append('title_si', titleSi || title);
                formData.append('title_ta', titleTa || title);
                formData.append('phone', phone);
                if (email) {
                    formData.append('email', email);
                }
                formData.append('category', slug === 'head-office' ? 'executive' : 'div');
                formData.append('division', divisionName);
                
                fetch('manage_officers.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelDivStaffEdit();
                        // Reload officers
                        fetch('manage_officers.php')
                        .then(res => res.json())
                        .then(data2 => {
                            if (data2.status === 'success') {
                                globalOfficers = data2.officers;
                                renderOfficers(data2.officers);
                                
                                const divisionOfficers = getDivisionOfficers(slug, d);
                                renderDivisionStaff(divisionOfficers);
                            }
                        });
                        alert(staffIdVal ? "Staff member updated successfully!" : "Staff member added successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save staff member."));
            });
        }

        // 5b. Divisions Map Image Upload & Reset
        const divMapUploadForm = document.getElementById('divMapUploadForm');
        if (divMapUploadForm) {
            divMapUploadForm.addEventListener('submit', e => {
                e.preventDefault();
                const fileIn = document.getElementById('divMapFile');
                if (!fileIn || fileIn.files.length === 0) {
                    alert("Please select a map image file to upload.");
                    return;
                }
                const formData = new FormData();
                formData.append('section_key', 'divisions_map_url');
                formData.append('banner', fileIn.files[0]);

                fetch('manage_settings.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        divMapUploadForm.reset();
                        const preview = document.getElementById('divMapPreviewImg');
                        if (preview) preview.src = data.banner_url || 'divisional_map.jpg?v=2';
                        alert("Homepage Divisions Map updated successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(() => alert("Failed to upload map image."));
            });
        }
        window.resetDivisionsMap = function() {
            if (!confirm("Reset homepage Divisions Map back to the default divisional_map.jpg?")) return;
            const formData = new FormData();
            formData.append('section_key', 'divisions_map_url');
            formData.append('remove_banner', '1');
            fetch('manage_settings.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const preview = document.getElementById('divMapPreviewImg');
                    if (preview) preview.src = 'divisional_map.jpg?v=2';
                    alert("Divisions Map reset to default!");
                } else {
                    alert("Error: " + data.message);
                }
            });
        };

        // 6. Procurements (Auto-expire 1 month from Publish Date)
        const addProcurementForm = document.getElementById('addProcurementForm');
        const procPublishDateEl = document.getElementById('procPublishDate');
        const procExpiryDateEl = document.getElementById('procExpiryDate');

        function addOneMonthIso(dateStr) {
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(dateStr || '').trim());
            let y, mo, d;
            if (m) {
                y = parseInt(m[1], 10);
                mo = parseInt(m[2], 10);
                d = parseInt(m[3], 10);
            } else {
                const now = new Date();
                y = now.getFullYear();
                mo = now.getMonth() + 1;
                d = now.getDate();
            }
            mo += 1;
            if (mo > 12) {
                mo = 1;
                y += 1;
            }
            const daysInMonth = new Date(y, mo, 0).getDate();
            const targetDay = Math.min(d, daysInMonth);
            return `${String(y).padStart(4, '0')}-${String(mo).padStart(2, '0')}-${String(targetDay).padStart(2, '0')}`;
        }

        function todayIsoLocal() {
            const now = new Date();
            return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        }

        function initProcurementDefaultDates() {
            const today = todayIsoLocal();
            if (procPublishDateEl) procPublishDateEl.value = today;
            if (procExpiryDateEl) procExpiryDateEl.value = addOneMonthIso(today);
        }

        if (procPublishDateEl && procExpiryDateEl) {
            initProcurementDefaultDates();
            procPublishDateEl.addEventListener('change', () => {
                if (procPublishDateEl.value) {
                    procExpiryDateEl.value = addOneMonthIso(procPublishDateEl.value);
                }
            });
        }

        function loadProcurements() {
            fetch('manage_procurements.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalProcurements = data.procurements;
                    renderProcurements(data.procurements);
                }
            })
            .catch(err => console.error("Error loading procurements:", err));
        }

        function renderProcurements(procurements) {
            const listEl = document.getElementById('admin-procurements-list');
            if (listEl) {
                listEl.innerHTML = procurements.map(p => {
                    const expDate = p.expiry_date || addOneMonthIso(p.publish_date);
                    return `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; gap:10px; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span>
                            <i class="fas fa-file-invoice text-muted" style="margin-right:10px;"></i> 
                            <strong>${p.title}</strong> 
                            <span style="font-size:0.8rem; color:#64748b;">(Published: ${p.publish_date} | Expires: ${expDate})</span>
                            <span style="font-size:0.8rem; font-weight:600; color:${p.status === 'active' ? '#10b981' : '#ef4444'}; margin-left: 8px;">(${p.status.toUpperCase()})</span>
                        </span>
                        <div style="display:flex; gap:8px; flex-shrink:0;">
                            <button type="button" onclick="editProcurement(${p.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteProcurement(${p.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `;
                }).join('');
            }
        }

        window.editProcurement = function(id) {
            const p = globalProcurements.find(item => item.id == id);
            if (!p) return;

            document.getElementById('procurementId').value = p.id;
            document.getElementById('procTitle').value = p.title || '';
            document.getElementById('procTitleSi').value = p.title_si || '';
            document.getElementById('procTitleTa').value = p.title_ta || '';
            if (procPublishDateEl) procPublishDateEl.value = p.publish_date || todayIsoLocal();
            if (procExpiryDateEl) procExpiryDateEl.value = p.expiry_date || addOneMonthIso(p.publish_date);
            document.getElementById('procStatus').value = p.status || 'active';

            document.getElementById('procurementFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Procurement / Tender Notice`;
            document.getElementById('procSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Notice`;
            document.getElementById('procCancelBtn').style.display = 'inline-flex';

            document.getElementById('procurementFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelProcurementEdit = function() {
            if (addProcurementForm) addProcurementForm.reset();
            document.getElementById('procurementId').value = '';
            initProcurementDefaultDates();
            document.getElementById('procurementFormHeader').innerHTML = `<i class="fas fa-plus"></i> Add Procurement / Tender Notice`;
            document.getElementById('procSubmitBtn').innerHTML = `<i class="fas fa-upload"></i> Publish Notice`;
            document.getElementById('procCancelBtn').style.display = 'none';
        };

        window.deleteProcurement = function(id) {
            if (!confirm("Are you sure you want to delete this procurement notice?")) return;
            fetch(`manage_procurements.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('procurementId').value == id) {
                        cancelProcurementEdit();
                    }
                    loadProcurements();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete notice."));
        };

        if (addProcurementForm) {
            addProcurementForm.addEventListener('submit', e => {
                e.preventDefault();
                const procurementIdVal = document.getElementById('procurementId').value;
                const fileInput = document.getElementById('procFile');
                const title = document.getElementById('procTitle').value.trim();
                const titleSi = document.getElementById('procTitleSi').value.trim();
                const titleTa = document.getElementById('procTitleTa').value.trim();
                const publishDateVal = procPublishDateEl ? procPublishDateEl.value : todayIsoLocal();
                const expiryDateVal = procExpiryDateEl ? procExpiryDateEl.value : addOneMonthIso(publishDateVal);
                const status = document.getElementById('procStatus').value;

                if (!procurementIdVal && !fileInput.files.length) {
                    alert("Please select a file to upload.");
                    return;
                }

                const formData = new FormData();
                if (procurementIdVal) {
                    formData.append('id', procurementIdVal);
                }
                formData.append('title', title);
                formData.append('title_si', titleSi || title);
                formData.append('title_ta', titleTa || title);
                if (publishDateVal) formData.append('publish_date', publishDateVal);
                if (expiryDateVal) formData.append('expiry_date', expiryDateVal);
                formData.append('status', status);
                if (fileInput.files.length > 0) {
                    formData.append('file', fileInput.files[0]);
                }

                fetch('manage_procurements.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelProcurementEdit();
                        loadProcurements();
                        alert(procurementIdVal ? "Procurement notice updated successfully!" : "Procurement tender published successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save procurement notice."));
            });
        }

        // 7. Projects
        const addProjectForm = document.getElementById('addProjectForm');
        const projGalleryTypeSelect = document.getElementById('projGalleryType');
        const projRenovationPhotosContainer = document.getElementById('projRenovationPhotosContainer');
        const projEventPhotosContainer = document.getElementById('projEventPhotosContainer');
        if (projGalleryTypeSelect) {
            projGalleryTypeSelect.addEventListener('change', function() {
                const val = this.value;
                if (val === 'renovation') {
                    projRenovationPhotosContainer.style.display = 'grid';
                    projEventPhotosContainer.style.display = 'none';
                } else if (val === 'event') {
                    projRenovationPhotosContainer.style.display = 'none';
                    projEventPhotosContainer.style.display = 'block';
                } else {
                    projRenovationPhotosContainer.style.display = 'none';
                    projEventPhotosContainer.style.display = 'none';
                }
            });
        }
        function loadProjects() {
            fetch('manage_projects.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalProjects = data.projects;
                    renderProjects(data.projects);
                }
            })
            .catch(err => console.error("Error loading projects:", err));
        }

        function renderProjects(projects) {
            const listEl = document.getElementById('admin-projects-list');
            if (listEl) {
                listEl.innerHTML = projects.map(p => `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span><i class="fas fa-building text-muted" style="margin-right:10px;"></i> <strong>${p.title_en}</strong> <span style="font-size:0.8rem; color:#64748b;">(${p.category} - ${p.financial_details || 'No Cost Specified'})</span></span>
                        <div style="display:flex; gap:8px;">
                            <button type="button" onclick="editProject(${p.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteProject(${p.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
        }

        window.editProject = function(id) {
            const p = globalProjects.find(item => item.id == id);
            if (!p) return;

            document.getElementById('projectId').value = p.id;
            document.getElementById('projCategory').value = p.category || 'summary';
            document.getElementById('projTitleEn').value = p.title_en || '';
            document.getElementById('projTitleSi').value = p.title_si || '';
            document.getElementById('projTitleTa').value = p.title_ta || '';
            document.getElementById('projDescEn').value = p.description_en || '';
            document.getElementById('projDescSi').value = p.description_si || '';
            document.getElementById('projDescTa').value = p.description_ta || '';
            document.getElementById('projFinancial').value = p.financial_details || '';

            const gType = p.gallery_type || 'none';
            if (projGalleryTypeSelect) {
                projGalleryTypeSelect.value = gType;
                projGalleryTypeSelect.dispatchEvent(new Event('change'));
            }

            document.getElementById('projectFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Department Project`;
            document.getElementById('projSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Project`;
            document.getElementById('projCancelBtn').style.display = 'inline-flex';

            document.getElementById('projectFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelProjectEdit = function() {
            if (addProjectForm) addProjectForm.reset();
            document.getElementById('projectId').value = '';
            if (projGalleryTypeSelect) {
                projGalleryTypeSelect.value = 'none';
                projGalleryTypeSelect.dispatchEvent(new Event('change'));
            }
            document.getElementById('projectFormHeader').innerHTML = `<i class="fas fa-plus"></i> Add Department Project`;
            document.getElementById('projSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Project`;
            document.getElementById('projCancelBtn').style.display = 'none';
        };

        window.deleteProject = function(id) {
            if (!confirm("Are you sure you want to delete this project?")) return;
            fetch(`manage_projects.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('projectId').value == id) {
                        cancelProjectEdit();
                    }
                    loadProjects();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete project."));
        };

        if (addProjectForm) {
            addProjectForm.addEventListener('submit', e => {
                e.preventDefault();
                const projectIdVal = document.getElementById('projectId').value;
                const category = document.getElementById('projCategory').value;
                const titleEn = document.getElementById('projTitleEn').value.trim();
                const titleSi = document.getElementById('projTitleSi').value.trim();
                const titleTa = document.getElementById('projTitleTa').value.trim();
                const descEn = document.getElementById('projDescEn').value.trim();
                const descSi = document.getElementById('projDescSi').value.trim();
                const descTa = document.getElementById('projDescTa').value.trim();
                const financial = document.getElementById('projFinancial').value.trim();
                const fileInput = document.getElementById('projImage');
                const fileInputBefore = document.getElementById('projImageBefore');
                const fileInputAfter = document.getElementById('projImageAfter');
                const fileInputEvent = document.getElementById('projImageEvent');
                
                const formData = new FormData();
                if (projectIdVal) {
                    formData.append('id', projectIdVal);
                }
                formData.append('category', category);
                formData.append('title_en', titleEn);
                formData.append('title_si', titleSi || titleEn);
                formData.append('title_ta', titleTa || titleEn);
                formData.append('description_en', descEn);
                formData.append('description_si', descSi || descEn);
                formData.append('description_ta', descTa || descEn);
                formData.append('financial_details', financial);
                
                const galleryTypeVal = projGalleryTypeSelect ? projGalleryTypeSelect.value : 'none';
                formData.append('gallery_type', galleryTypeVal);

                if (fileInput && fileInput.files.length > 0) {
                    for (let i = 0; i < Math.min(fileInput.files.length, 4); i++) {
                        formData.append('images[]', fileInput.files[i]);
                    }
                }
                
                if (galleryTypeVal === 'renovation') {
                    if (fileInputBefore && fileInputBefore.files.length > 0) {
                        for (let i = 0; i < fileInputBefore.files.length; i++) {
                            formData.append('image_before[]', fileInputBefore.files[i]);
                        }
                    }
                    if (fileInputAfter && fileInputAfter.files.length > 0) {
                        for (let i = 0; i < fileInputAfter.files.length; i++) {
                            formData.append('image_after[]', fileInputAfter.files[i]);
                        }
                    }
                } else if (galleryTypeVal === 'event') {
                    if (fileInputEvent && fileInputEvent.files.length > 0) {
                        for (let i = 0; i < fileInputEvent.files.length; i++) {
                            formData.append('image_before[]', fileInputEvent.files[i]);
                        }
                    }
                }

                fetch('manage_projects.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelProjectEdit();
                        loadProjects();
                        alert(projectIdVal ? "Project updated successfully!" : "Project saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save project."));
            });
        }

        // 8. Gallery (Event Photo Albums)
        const addGalleryForm = document.getElementById('addGalleryForm');
        function loadGallery() {
            fetch('manage_gallery.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalGallery = data.gallery || [];
                    renderGallery(globalGallery);
                    const editingId = document.getElementById('galleryId')?.value;
                    if (editingId) {
                        const updated = globalGallery.find(item => item.id == editingId);
                        if (updated) renderExistingGalleryPhotos(updated);
                    }
                }
            })
            .catch(err => console.error("Error loading gallery:", err));
        }

        function renderExistingGalleryPhotos(g) {
            const wrap = document.getElementById('galExistingPhotosWrap');
            const grid = document.getElementById('galExistingPhotosGrid');
            if (!wrap || !grid) return;
            const photos = (Array.isArray(g.photos) && g.photos.length > 0) ? g.photos : (g.image_url ? [g.image_url] : []);
            if (photos.length === 0) {
                wrap.style.display = 'none';
                grid.innerHTML = '';
                return;
            }
            wrap.style.display = 'block';
            grid.innerHTML = photos.map(url => `
                <div style="position:relative; background:#ffffff; border:1px solid #cbd5e1; border-radius:8px; padding:4px; height:90px; display:flex; align-items:center; justify-content:center;">
                    <img src="${url.replace(/"/g, '&quot;')}" alt="" style="max-width:100%; max-height:100%; object-fit:contain; display:block;">
                    <button type="button" data-remove-album-photo="1" data-album-id="${g.id}" data-photo-url="${url.replace(/"/g, '&quot;')}" title="Remove photo from event" style="position:absolute; top:-6px; right:-6px; width:22px; height:22px; border-radius:50%; background:#ef4444; color:white; border:2px solid white; cursor:pointer; font-size:0.75rem; line-height:1; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 5px rgba(0,0,0,0.2);">&times;</button>
                </div>
            `).join('');
        }

        const galExistingWrap = document.getElementById('galExistingPhotosWrap');
        if (galExistingWrap) {
            galExistingWrap.addEventListener('click', e => {
                const btn = e.target.closest('[data-remove-album-photo]');
                if (!btn) return;
                const albumId = btn.getAttribute('data-album-id');
                const photoUrl = btn.getAttribute('data-photo-url');
                if (!albumId || !photoUrl) return;
                if (!confirm("Remove this photo from the event album?")) return;

                const fd = new FormData();
                fd.append('action', 'remove_photo');
                fd.append('id', albumId);
                fd.append('photo_url', photoUrl);
                fetch('manage_gallery.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        loadGallery();
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(() => alert("Failed to remove photo."));
            });
        }

        function renderGallery(gallery) {
            const listEl = document.getElementById('admin-gallery-list');
            if (listEl) {
                listEl.innerHTML = gallery.map(g => {
                    const count = g.photo_count || (Array.isArray(g.photos) ? g.photos.length : 1);
                    const datePart = g.event_date ? ` &bull; ${g.event_date}` : '';
                    return `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; gap:12px; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span style="display:flex; align-items:center; gap:12px; min-width:0;">
                            <img src="${(g.image_url || '').replace(/"/g, '&quot;')}" alt="" style="width:54px; height:40px; object-fit:contain; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:6px; flex-shrink:0;">
                            <span style="min-width:0;">
                                <strong style="display:block; color:var(--portal-blue);">${g.title}</strong>
                                <span style="font-size:0.78rem; color:#64748b;"><span style="background:#dbeafe; color:#1e40af; padding:1px 7px; border-radius:10px; font-weight:700;">${count} ${count === 1 ? 'Photo' : 'Photos'}</span>${datePart}</span>
                            </span>
                        </span>
                        <div style="display:flex; gap:8px; flex-shrink:0;">
                            <button type="button" onclick="editGallery(${g.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteGallery(${g.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `;
                }).join('');
            }
        }

        window.editGallery = function(id) {
            const g = globalGallery.find(item => item.id == id);
            if (!g) return;

            document.getElementById('galleryId').value = g.id;
            document.getElementById('galTitle').value = g.title || '';
            document.getElementById('galTitleSi').value = g.title_si || '';
            document.getElementById('galTitleTa').value = g.title_ta || '';
            if (document.getElementById('galEventDate')) document.getElementById('galEventDate').value = g.event_date || '';
            document.getElementById('galDesc').value = g.description || '';
            document.getElementById('galDescSi').value = g.description_si || '';
            document.getElementById('galDescTa').value = g.description_ta || '';
            renderExistingGalleryPhotos(g);

            document.getElementById('galleryFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Event Album &amp; Add Photos`;
            document.getElementById('galSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Event / Add Chosen Photos`;
            document.getElementById('galCancelBtn').style.display = 'inline-flex';

            document.getElementById('galleryFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelGalleryEdit = function() {
            if (addGalleryForm) addGalleryForm.reset();
            document.getElementById('galleryId').value = '';
            if (document.getElementById('galEventDate')) document.getElementById('galEventDate').value = '';
            const wrap = document.getElementById('galExistingPhotosWrap');
            if (wrap) wrap.style.display = 'none';
            document.getElementById('galleryFormHeader').innerHTML = `<i class="fas fa-plus"></i> Create Event Photo Album (Gallery)`;
            document.getElementById('galSubmitBtn').innerHTML = `<i class="fas fa-upload"></i> Create Event Album`;
            document.getElementById('galCancelBtn').style.display = 'none';
        };

        window.deleteGallery = function(id) {
            if (!confirm("Are you sure you want to delete this entire Event Album and all its photos?")) return;
            fetch(`manage_gallery.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('galleryId').value == id) {
                        cancelGalleryEdit();
                    }
                    loadGallery();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete event album."));
        };

        if (addGalleryForm) {
            addGalleryForm.addEventListener('submit', e => {
                e.preventDefault();
                const galleryIdVal = document.getElementById('galleryId').value;
                const fileInput = document.getElementById('galImage');
                
                if (!galleryIdVal && !fileInput.files.length) {
                    alert("Please select at least one photo for the event.");
                    return;
                }
                if (fileInput.files.length > 20) {
                    alert("You can upload a maximum of 20 photos at a time.");
                    return;
                }
                const title = document.getElementById('galTitle').value.trim();
                const titleSi = document.getElementById('galTitleSi').value.trim();
                const titleTa = document.getElementById('galTitleTa').value.trim();
                const eventDate = (document.getElementById('galEventDate')?.value || '').trim();
                const desc = document.getElementById('galDesc').value.trim();
                const descSi = document.getElementById('galDescSi').value.trim();
                const descTa = document.getElementById('galDescTa').value.trim();

                const formData = new FormData();
                if (galleryIdVal) {
                    formData.append('id', galleryIdVal);
                }
                formData.append('title', title);
                formData.append('title_si', titleSi || title);
                formData.append('title_ta', titleTa || title);
                if (eventDate) formData.append('event_date', eventDate);
                formData.append('description', desc);
                formData.append('description_si', descSi || desc);
                formData.append('description_ta', descTa || desc);
                
                if (fileInput.files.length > 0) {
                    for (let i = 0; i < Math.min(fileInput.files.length, 20); i++) {
                        formData.append('image[]', fileInput.files[i]);
                    }
                }

                fetch('manage_gallery.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelGalleryEdit();
                        loadGallery();
                        alert(data.message || "Event album saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save event album."));
            });
        }

        window.switchAdminTab = function (tab, btn) {
            document.querySelectorAll('.admin-tab-content').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.admin-tab-btn').forEach(el => el.classList.remove('active'));
            const panel = document.getElementById('admin-tab-' + tab);
            if (panel) panel.style.display = 'block';
            if (btn) btn.classList.add('active');
            document.querySelectorAll('.sidebar-menu .nav-link').forEach(l => {
                l.classList.toggle('active', l.getAttribute('data-admin-tab') === tab);
            });
        };

        // 9. Announcements
        const addAnnouncementForm = document.getElementById('addAnnouncementForm');
        function loadAdminAnnouncements() {
            fetch('manage_announcements.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalAdminAnnouncements = data.announcements;
                    renderAdminAnnouncements(data.announcements);
                }
            })
            .catch(err => console.error("Error loading announcements:", err));
        }
        function renderAdminAnnouncements(announcements) {
            const listEl = document.getElementById('admin-announcements-list');
            if (listEl) {
                listEl.innerHTML = announcements.map(a => `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span><i class="fas fa-bullhorn text-muted" style="margin-right:10px;"></i> <strong>${a.title}</strong> <span style="font-size:0.8rem; color:#64748b;">(${a.category})</span></span>
                        <div style="display:flex; gap:8px;">
                            <button type="button" onclick="editAnnouncement(${a.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteAnnouncement(${a.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
        }
        window.editAnnouncement = function(id) {
            const a = globalAdminAnnouncements.find(item => item.id == id);
            if (!a) return;

            document.getElementById('announcementId').value = a.id;
            document.getElementById('annCategory').value = a.category || 'internal';
            document.getElementById('annTitle').value = a.title || '';
            document.getElementById('annTitleSi').value = a.title_si || '';
            document.getElementById('annTitleTa').value = a.title_ta || '';
            document.getElementById('annUrl').value = a.url || '';
            document.getElementById('annBadge').value = a.badge || '';
            document.getElementById('annBadgeSi').value = a.badge_si || '';
            document.getElementById('annBadgeTa').value = a.badge_ta || '';

            document.getElementById('announcementFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Announcement`;
            document.getElementById('annSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Announcement`;
            document.getElementById('annCancelBtn').style.display = 'inline-flex';

            document.getElementById('announcementFormHeader').scrollIntoView({ behavior: 'smooth' });
        };
        window.cancelAnnouncementEdit = function() {
            if (addAnnouncementForm) addAnnouncementForm.reset();
            document.getElementById('announcementId').value = '';
            document.getElementById('announcementFormHeader').innerHTML = `<i class="fas fa-bullhorn"></i> Add Announcement`;
            document.getElementById('annSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Announcement`;
            document.getElementById('annCancelBtn').style.display = 'none';
        };
        window.deleteAnnouncement = function(id) {
            if (!confirm("Are you sure you want to delete this announcement?")) return;
            fetch(`manage_announcements.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('announcementId').value == id) {
                        cancelAnnouncementEdit();
                    }
                    loadAdminAnnouncements();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete announcement."));
        };
        if (addAnnouncementForm) {
            addAnnouncementForm.addEventListener('submit', e => {
                e.preventDefault();
                const announcementIdVal = document.getElementById('announcementId').value;
                const formData = new FormData();
                if (announcementIdVal) {
                    formData.append('id', announcementIdVal);
                }
                const annTitleEn = document.getElementById('annTitle').value.trim();
                const annTitleSi = document.getElementById('annTitleSi').value.trim();
                const annTitleTa = document.getElementById('annTitleTa').value.trim();
                const annBadgeEn = document.getElementById('annBadge').value.trim();
                const annBadgeSi = document.getElementById('annBadgeSi').value.trim();
                const annBadgeTa = document.getElementById('annBadgeTa').value.trim();
                formData.append('category', document.getElementById('annCategory').value);
                formData.append('title', annTitleEn);
                formData.append('title_si', annTitleSi || annTitleEn);
                formData.append('title_ta', annTitleTa || annTitleEn);
                formData.append('url', document.getElementById('annUrl').value.trim());
                formData.append('badge', annBadgeEn);
                formData.append('badge_si', annBadgeSi || annBadgeEn);
                formData.append('badge_ta', annBadgeTa || annBadgeEn);

                fetch('manage_announcements.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelAnnouncementEdit();
                        loadAdminAnnouncements();
                        alert(announcementIdVal ? "Announcement updated successfully!" : "Announcement added successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                });
            });
        }

        // 10. News
        let globalAdminNews = [];
        const addNewsForm = document.getElementById('addNewsForm');
        const newsGalleryTypeSelect = document.getElementById('newsGalleryType');
        const newsRenovationPhotosContainer = document.getElementById('newsRenovationPhotosContainer');
        const newsEventPhotosContainer = document.getElementById('newsEventPhotosContainer');
        if (newsGalleryTypeSelect) {
            newsGalleryTypeSelect.addEventListener('change', function() {
                const val = this.value;
                if (val === 'renovation') {
                    newsRenovationPhotosContainer.style.display = 'grid';
                    newsEventPhotosContainer.style.display = 'none';
                } else if (val === 'event') {
                    newsRenovationPhotosContainer.style.display = 'none';
                    newsEventPhotosContainer.style.display = 'block';
                } else {
                    newsRenovationPhotosContainer.style.display = 'none';
                    newsEventPhotosContainer.style.display = 'none';
                }
            });
        }
        function loadAdminNews() {
            fetch('manage_news.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalAdminNews = data.news;
                    renderAdminNews(data.news);
                }
            })
            .catch(err => console.error("Error loading news:", err));
        }
        function renderAdminNews(news) {
            const listEl = document.getElementById('admin-news-list');
            if (listEl) {
                listEl.innerHTML = news.map(n => `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span><i class="fas fa-newspaper text-muted" style="margin-right:10px;"></i> <strong>${n.title}</strong> <span style="font-size:0.8rem; color:#64748b;">(${n.category} - ${n.news_date})</span></span>
                        <div style="display:flex; gap:6px;">
                            <button type="button" onclick="editNews(${n.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i> Edit</button>
                            <button type="button" onclick="deleteNews(${n.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
        }
        window.editNews = function(id) {
            const n = globalAdminNews.find(item => item.id == id);
            if (!n) return;
            
            document.getElementById('newsId').value = n.id;
            document.getElementById('newsCategory').value = n.category;
            document.getElementById('newsTitle').value = n.title || '';
            document.getElementById('newsTitleSi').value = n.title_si || '';
            document.getElementById('newsTitleTa').value = n.title_ta || '';
            document.getElementById('newsDate').value = n.news_date;
            document.getElementById('newsContent').value = n.content || '';
            document.getElementById('newsContentSi').value = n.content_si || '';
            document.getElementById('newsContentTa').value = n.content_ta || '';
            document.getElementById('newsUrl').value = n.url === '#' ? '' : n.url;
            
            const gType = n.gallery_type || 'none';
            if (newsGalleryTypeSelect) {
                newsGalleryTypeSelect.value = gType;
                newsGalleryTypeSelect.dispatchEvent(new Event('change'));
            }
            
            document.getElementById('newsFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit News Article`;
            document.getElementById('newsSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update News`;
            document.getElementById('newsCancelBtn').style.display = 'inline-flex';
            
            document.getElementById('newsFormHeader').scrollIntoView({ behavior: 'smooth' });
        };
        window.cancelNewsEdit = function() {
            if (addNewsForm) addNewsForm.reset();
            document.getElementById('newsId').value = '';
            if (newsGalleryTypeSelect) {
                newsGalleryTypeSelect.value = 'none';
                newsGalleryTypeSelect.dispatchEvent(new Event('change'));
            }
            document.getElementById('newsFormHeader').innerHTML = `<i class="fas fa-newspaper"></i> Add News Article`;
            document.getElementById('newsSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Publish News`;
            document.getElementById('newsCancelBtn').style.display = 'none';
        };
        window.deleteNews = function(id) {
            if (!confirm("Are you sure you want to delete this news article?")) return;
            fetch(`manage_news.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('newsId').value == id) {
                        cancelNewsEdit();
                    }
                    loadAdminNews();
                } else {
                    alert("Error: " + data.message);
                }
            });
        };
        if (addNewsForm) {
            addNewsForm.addEventListener('submit', e => {
                e.preventDefault();
                const newsIdVal = document.getElementById('newsId').value;
                const fileInput = document.getElementById('newsImage');
                const fileInputBefore = document.getElementById('newsImageBefore');
                const fileInputAfter = document.getElementById('newsImageAfter');
                const fileInputEvent = document.getElementById('newsImageEvent');
                
                const formData = new FormData();
                const nTitle = document.getElementById('newsTitle').value.trim();
                const nTitleSi = document.getElementById('newsTitleSi').value.trim();
                const nTitleTa = document.getElementById('newsTitleTa').value.trim();
                const nContent = document.getElementById('newsContent').value.trim();
                const nContentSi = document.getElementById('newsContentSi').value.trim();
                const nContentTa = document.getElementById('newsContentTa').value.trim();
                formData.append('category', document.getElementById('newsCategory').value);
                formData.append('title', nTitle);
                formData.append('title_si', nTitleSi || nTitle);
                formData.append('title_ta', nTitleTa || nTitle);
                formData.append('news_date', document.getElementById('newsDate').value);
                formData.append('content', nContent);
                formData.append('content_si', nContentSi || nContent);
                formData.append('content_ta', nContentTa || nContent);
                formData.append('url', document.getElementById('newsUrl').value.trim());
                
                const galleryTypeVal = newsGalleryTypeSelect ? newsGalleryTypeSelect.value : 'none';
                formData.append('gallery_type', galleryTypeVal);
                
                if (newsIdVal) {
                    formData.append('id', newsIdVal);
                }
                if (fileInput && fileInput.files.length > 0) {
                    formData.append('image', fileInput.files[0]);
                }
                
                if (galleryTypeVal === 'renovation') {
                    if (fileInputBefore && fileInputBefore.files.length > 0) {
                        for (let i = 0; i < fileInputBefore.files.length; i++) {
                            formData.append('image_before[]', fileInputBefore.files[i]);
                        }
                    }
                    if (fileInputAfter && fileInputAfter.files.length > 0) {
                        for (let i = 0; i < fileInputAfter.files.length; i++) {
                            formData.append('image_after[]', fileInputAfter.files[i]);
                        }
                    }
                } else if (galleryTypeVal === 'event') {
                    if (fileInputEvent && fileInputEvent.files.length > 0) {
                        for (let i = 0; i < fileInputEvent.files.length; i++) {
                            formData.append('image_before[]', fileInputEvent.files[i]);
                        }
                    }
                }

                fetch('manage_news.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        const isEdit = !!newsIdVal;
                        cancelNewsEdit();
                        loadAdminNews();
                        alert(isEdit ? "News updated successfully!" : "News published successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                });
            });
        }

        // 11. Courses
        let globalAdminCourses = [];
        const addCourseForm = document.getElementById('addCourseForm');
        function loadAdminCourses() {
            fetch('manage_courses.php?include_expired=1')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalAdminCourses = data.courses;
                    renderAdminCourses(data.courses);
                }
            })
            .catch(err => console.error("Error loading courses:", err));
        }
        function renderAdminCourses(courses) {
            const listEl = document.getElementById('admin-courses-list');
            if (listEl) {
                listEl.innerHTML = courses.map(c => {
                    const isExpired = (c.status === 'expired');
                    const badgeColor = isExpired ? '#ef4444' : '#10b981';
                    const expLabel = c.expiry_date ? ` | Expires: ${c.expiry_date}` : ' | No Expiry';
                    return `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; gap:10px; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span>
                            <i class="fas ${c.icon_class || 'fa-graduation-cap'} text-muted" style="margin-right:10px; width:16px; text-align:center;"></i>
                            <strong>${c.title}</strong>
                            <span style="font-size:0.8rem; color:#64748b;">(${c.category} | Event: ${c.event_date}${expLabel})</span>
                            <span style="font-size:0.78rem; font-weight:700; color:${badgeColor}; margin-left:6px;">(${isExpired ? 'EXPIRED' : 'ACTIVE'})</span>
                        </span>
                        <div style="display:flex; gap:8px; flex-shrink:0;">
                            <button type="button" onclick="editCourse(${c.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteCourse(${c.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `;
                }).join('');
            }
        }
        window.editCourse = function(id) {
            const c = globalAdminCourses.find(item => item.id == id);
            if (!c) return;

            document.getElementById('courseId').value = c.id;
            document.getElementById('courseCategory').value = c.category || 'upcoming';
            document.getElementById('courseTitle').value = c.title || '';
            document.getElementById('courseTitleSi').value = c.title_si || '';
            document.getElementById('courseTitleTa').value = c.title_ta || '';
            document.getElementById('courseDate').value = c.event_date || '';
            const expEl = document.getElementById('courseExpiryDate');
            if (expEl) expEl.value = c.expiry_date || '';
            document.getElementById('courseLocation').value = c.location || '';
            document.getElementById('courseLocationSi').value = c.location_si || '';
            document.getElementById('courseLocationTa').value = c.location_ta || '';
            const standardCourseIcons = ['fa-graduation-cap', 'fa-laptop-code', 'fa-user-gear', 'fa-calculator', 'fa-calendar-days', 'fa-book', 'fa-award', 'fa-users', 'fa-chalkboard-user', 'fa-network-wired'];
            if (standardCourseIcons.includes(c.icon_class)) {
                document.getElementById('courseIcon').value = c.icon_class;
                document.getElementById('courseIconCustom').value = '';
            } else {
                document.getElementById('courseIcon').value = 'fa-graduation-cap';
                document.getElementById('courseIconCustom').value = c.icon_class || '';
            }
            document.getElementById('courseUrl').value = c.url || '';

            document.getElementById('courseFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Course / Event`;
            document.getElementById('courseSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Course`;
            document.getElementById('courseCancelBtn').style.display = 'inline-flex';

            document.getElementById('courseFormHeader').scrollIntoView({ behavior: 'smooth' });
        };
        window.cancelCourseEdit = function() {
            if (addCourseForm) addCourseForm.reset();
            document.getElementById('courseId').value = '';
            const expEl = document.getElementById('courseExpiryDate');
            if (expEl) expEl.value = '';
            document.getElementById('courseIconCustom').value = '';
            document.getElementById('courseFormHeader').innerHTML = `<i class="fas fa-graduation-cap"></i> Add Course / Event`;
            document.getElementById('courseSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Course`;
            document.getElementById('courseCancelBtn').style.display = 'none';
        };
        window.deleteCourse = function(id) {
            if (!confirm("Are you sure you want to delete this course/event?")) return;
            fetch(`manage_courses.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('courseId').value == id) {
                        cancelCourseEdit();
                    }
                    loadAdminCourses();
                } else {
                    alert("Error: " + data.message);
                }
            });
        };
        if (addCourseForm) {
            addCourseForm.addEventListener('submit', e => {
                e.preventDefault();
                const courseIdVal = document.getElementById('courseId').value;
                const formData = new FormData();
                if (courseIdVal) {
                    formData.append('id', courseIdVal);
                }
                const cTitle = document.getElementById('courseTitle').value.trim();
                const cTitleSi = document.getElementById('courseTitleSi').value.trim();
                const cTitleTa = document.getElementById('courseTitleTa').value.trim();
                const cLoc = document.getElementById('courseLocation').value.trim();
                const cLocSi = document.getElementById('courseLocationSi').value.trim();
                const cLocTa = document.getElementById('courseLocationTa').value.trim();
                const expVal = (document.getElementById('courseExpiryDate')?.value || '').trim();
                formData.append('category', document.getElementById('courseCategory').value);
                formData.append('title', cTitle);
                formData.append('title_si', cTitleSi || cTitle);
                formData.append('title_ta', cTitleTa || cTitle);
                formData.append('event_date', document.getElementById('courseDate').value);
                formData.append('expiry_date', expVal);
                formData.append('location', cLoc);
                formData.append('location_si', cLocSi || cLoc);
                formData.append('location_ta', cLocTa || cLoc);
                const customIcon = document.getElementById('courseIconCustom').value.trim();
                const iconClass = customIcon ? customIcon : document.getElementById('courseIcon').value;
                formData.append('icon_class', iconClass);
                formData.append('url', document.getElementById('courseUrl').value.trim());

                fetch('manage_courses.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelCourseEdit();
                        loadAdminCourses();
                        alert(courseIdVal ? "Course/Event updated successfully!" : "Course/Event saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                });
            });
        }

        // 12. Links
        let globalAdminLinks = [];
        const addLinkForm = document.getElementById('addLinkForm');
        function loadAdminLinks() {
            fetch('manage_links.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalAdminLinks = data.links;
                    renderAdminLinks(data.links);
                }
            })
            .catch(err => console.error("Error loading links:", err));
        }
        function renderAdminLinks(links) {
            const listEl = document.getElementById('admin-links-list');
            if (listEl) {
                listEl.innerHTML = links.map(l => `
                    <div style="background:white; padding:12px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                        <span><i class="fas fa-link text-muted" style="margin-right:10px;"></i> <strong>${l.title}</strong> <span style="font-size:0.8rem; color:#64748b;">(${l.category})</span></span>
                        <div style="display:flex; gap:8px;">
                            <button type="button" onclick="editLink(${l.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                            <button type="button" onclick="deleteLink(${l.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `).join('');
            }
        }
        window.editLink = function(id) {
            const l = globalAdminLinks.find(item => item.id == id);
            if (!l) return;

            document.getElementById('linkId').value = l.id;
            document.getElementById('linkCategory').value = l.category || 'govt-links';
            document.getElementById('linkTitle').value = l.title || '';
            document.getElementById('linkTitleSi').value = l.title_si || '';
            document.getElementById('linkTitleTa').value = l.title_ta || '';
            document.getElementById('linkUrl').value = l.url || '';
            document.getElementById('linkImage').value = '';

            document.getElementById('linkFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Important Link`;
            document.getElementById('linkSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Link`;
            document.getElementById('linkCancelBtn').style.display = 'inline-flex';

            document.getElementById('linkFormHeader').scrollIntoView({ behavior: 'smooth' });
        };
        window.cancelLinkEdit = function() {
            if (addLinkForm) addLinkForm.reset();
            document.getElementById('linkId').value = '';
            document.getElementById('linkFormHeader').innerHTML = `<i class="fas fa-link"></i> Add Important Link`;
            document.getElementById('linkSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Link`;
            document.getElementById('linkCancelBtn').style.display = 'none';
        };
        window.deleteLink = function(id) {
            if (!confirm("Are you sure you want to delete this link?")) return;
            fetch(`manage_links.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('linkId').value == id) {
                        cancelLinkEdit();
                    }
                    loadAdminLinks();
                } else {
                    alert("Error: " + data.message);
                }
            });
        };
        if (addLinkForm) {
            addLinkForm.addEventListener('submit', e => {
                e.preventDefault();
                const linkIdVal = document.getElementById('linkId').value;
                const fileInput = document.getElementById('linkImage');
                const formData = new FormData();
                if (linkIdVal) {
                    formData.append('id', linkIdVal);
                }
                const lTitle = document.getElementById('linkTitle').value.trim();
                const lTitleSi = document.getElementById('linkTitleSi').value.trim();
                const lTitleTa = document.getElementById('linkTitleTa').value.trim();
                formData.append('category', document.getElementById('linkCategory').value);
                formData.append('title', lTitle);
                formData.append('title_si', lTitleSi || lTitle);
                formData.append('title_ta', lTitleTa || lTitle);
                formData.append('url', document.getElementById('linkUrl').value.trim());
                if (fileInput.files.length > 0) {
                    formData.append('image', fileInput.files[0]);
                }

                fetch('manage_links.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelLinkEdit();
                        loadAdminLinks();
                        alert(linkIdVal ? "Link updated successfully!" : "Link saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                });
            });
        }

        // 17. Achievements CRUD Javascript
        let globalAdminAchievements = [];
        const addAchievementForm = document.getElementById('addAchievementForm');
        
        function loadAdminAchievements() {
            fetch('manage_achievements.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalAdminAchievements = data.achievements;
                    renderAdminAchievements(data.achievements);
                }
            })
            .catch(err => console.error("Error loading achievements:", err));
        }

        function renderAdminAchievements(achievements) {
            const listEl = document.getElementById('admin-achievements-list');
            if (listEl) {
                if (achievements.length === 0) {
                    listEl.innerHTML = '<p style="padding:10px; color:#64748b;">No achievements available.</p>';
                    return;
                }
                listEl.innerHTML = achievements.map(a => `
                    <div style="background:white; padding:15px; border-radius:10px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 10px; box-shadow:0 2px 5px rgba(0,0,0,0.02);">
                        <div style="display:flex; align-items:center; gap:15px;">
                            <div style="width:40px; height:40px; background:#f1f5f9; color:#d4af37; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.2rem;">
                                <i class="fas ${a.icon_class || 'fa-trophy'}"></i>
                            </div>
                            <div>
                                <strong style="color:var(--portal-blue); display:block; font-size:1rem;">${a.title_en}</strong>
                                <span style="font-size:0.85rem; color:#64748b; display:block; max-width: 500px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${a.description_en}</span>
                            </div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <button type="button" onclick="editAchievement(${a.id})" style="background:#3b82f6; color:white; border:none; padding:8px 14px; border-radius:6px; cursor:pointer; transition:0.2s;"><i class="fas fa-edit"></i> Edit</button>
                            <button type="button" onclick="deleteAchievement(${a.id})" style="background:#ef4444; color:white; border:none; padding:8px 14px; border-radius:6px; cursor:pointer; transition:0.2s;"><i class="fas fa-trash"></i> Delete</button>
                        </div>
                    </div>
                `).join('');
            }
        }

        window.editAchievement = function(id) {
            const a = globalAdminAchievements.find(item => item.id == id);
            if (!a) return;

            document.getElementById('achievementId').value = a.id;
            document.getElementById('achTitleEn').value = a.title_en || '';
            document.getElementById('achTitleSi').value = a.title_si || '';
            document.getElementById('achTitleTa').value = a.title_ta || '';
            document.getElementById('achDescEn').value = a.description_en || '';
            document.getElementById('achDescSi').value = a.description_si || '';
            document.getElementById('achDescTa').value = a.description_ta || '';
            
            // Check if icon is standard
            const standardIcons = ['fa-trophy', 'fa-building', 'fa-award', 'fa-medal', 'fa-star', 'fa-graduation-cap', 'fa-users', 'fa-check-double', 'fa-chart-line', 'fa-landmark', 'fa-gears'];
            if (standardIcons.includes(a.icon_class)) {
                document.getElementById('achIconClass').value = a.icon_class;
                document.getElementById('achIconClassCustom').value = '';
            } else {
                document.getElementById('achIconClassCustom').value = a.icon_class || '';
            }

            document.getElementById('achievementFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Achievement`;
            document.getElementById('achSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Achievement`;
            document.getElementById('achCancelBtn').style.display = 'inline-flex';

            document.getElementById('achievementFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelAchievementEdit = function() {
            if (addAchievementForm) addAchievementForm.reset();
            document.getElementById('achievementId').value = '';
            document.getElementById('achievementFormHeader').innerHTML = `<i class="fas fa-trophy"></i> Add Achievement`;
            document.getElementById('achSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Achievement`;
            document.getElementById('achCancelBtn').style.display = 'none';
        };

        window.deleteAchievement = function(id) {
            if (!confirm("Are you sure you want to delete this achievement?")) return;
            fetch(`manage_achievements.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('achievementId').value == id) {
                        cancelAchievementEdit();
                    }
                    loadAdminAchievements();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete achievement."));
        };

        if (addAchievementForm) {
            addAchievementForm.addEventListener('submit', e => {
                e.preventDefault();
                const achievementIdVal = document.getElementById('achievementId').value;
                const formData = new FormData();
                if (achievementIdVal) {
                    formData.append('id', achievementIdVal);
                }
                
                const titleEn = document.getElementById('achTitleEn').value.trim();
                const titleSi = document.getElementById('achTitleSi').value.trim() || titleEn;
                const titleTa = document.getElementById('achTitleTa').value.trim() || titleEn;
                const descEn = document.getElementById('achDescEn').value.trim();
                const descSi = document.getElementById('achDescSi').value.trim() || descEn;
                const descTa = document.getElementById('achDescTa').value.trim() || descEn;
                
                const customIcon = document.getElementById('achIconClassCustom').value.trim();
                const iconClass = customIcon ? customIcon : document.getElementById('achIconClass').value;

                formData.append('title_en', titleEn);
                formData.append('title_si', titleSi);
                formData.append('title_ta', titleTa);
                formData.append('description_en', descEn);
                formData.append('description_si', descSi);
                formData.append('description_ta', descTa);
                formData.append('icon_class', iconClass);

                fetch('manage_achievements.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelAchievementEdit();
                        loadAdminAchievements();
                        alert(achievementIdVal ? "Achievement updated successfully!" : "Achievement added successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save achievement."));
            });
        }

        // 17. RTI Officers Management
        let globalRtiOfficers = [];
        const addRtiOfficerForm = document.getElementById('addRtiOfficerForm');

        function loadRtiOfficers() {
            fetch('manage_rti_officers.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    globalRtiOfficers = data.officers;
                    renderRtiOfficers(data.officers);
                }
            })
            .catch(err => console.error("Error loading RTI officers:", err));
        }

        function renderRtiOfficers(officers) {
            const listEl = document.getElementById('admin-rti-officers-list');
            if (listEl) {
                if (officers.length === 0) {
                    listEl.innerHTML = '<p style="padding:15px; color:#64748b; font-style:italic;">No RTI officers found.</p>';
                    return;
                }
                listEl.innerHTML = officers.map(o => {
                    const roleLabel = o.role_type === 'designated' ? 'Designated Officer' : 'Information Officer';
                    return `
                        <div style="background:white; padding:15px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; border:1px solid #e2e8f0; margin-bottom: 8px;">
                            <div>
                                <span style="background: ${o.role_type === 'designated' ? '#fef3c7' : '#dbeafe'}; color: ${o.role_type === 'designated' ? '#d97706' : '#2563eb'}; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; margin-right: 10px;">${roleLabel}</span>
                                <strong>${o.name_en}</strong>
                                <span style="font-size:0.85rem; color:#64748b; margin-left:10px;">(${o.designation_en})</span>
                            </div>
                            <div style="display: flex; gap: 5px;">
                                <button type="button" onclick="editRtiOfficer(${o.id})" style="background:#3b82f6; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i> Edit</button>
                                <button type="button" onclick="deleteRtiOfficer(${o.id})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i> Delete</button>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }

        window.editRtiOfficer = function(id) {
            const o = globalRtiOfficers.find(item => item.id == id);
            if (!o) return;

            document.getElementById('rtiOfficerId').value = o.id;
            document.getElementById('rtiRoleType').value = o.role_type || 'designated';
            document.getElementById('rtiPhone').value = o.phone || '';
            document.getElementById('rtiEmail').value = o.email || '';
            
            document.getElementById('rtiNameEn').value = o.name_en || '';
            document.getElementById('rtiNameSi').value = o.name_si || '';
            document.getElementById('rtiNameTa').value = o.name_ta || '';
            
            document.getElementById('rtiDesignationEn').value = o.designation_en || '';
            document.getElementById('rtiDesignationSi').value = o.designation_si || '';
            document.getElementById('rtiDesignationTa').value = o.designation_ta || '';
            
            document.getElementById('rtiAddressEn').value = o.address_en || '';
            document.getElementById('rtiAddressSi').value = o.address_si || '';
            document.getElementById('rtiAddressTa').value = o.address_ta || '';

            document.getElementById('rtiOfficerFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit RTI Officer`;
            document.getElementById('rtiSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update RTI Officer`;
            document.getElementById('rtiCancelBtn').style.display = 'inline-flex';

            document.getElementById('rtiOfficerFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelRtiOfficerEdit = function() {
            if (addRtiOfficerForm) addRtiOfficerForm.reset();
            document.getElementById('rtiOfficerId').value = '';
            document.getElementById('rtiOfficerFormHeader').innerHTML = `<i class="fas fa-plus"></i> Add RTI Officer`;
            document.getElementById('rtiSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save RTI Officer`;
            document.getElementById('rtiCancelBtn').style.display = 'none';
        };

        window.deleteRtiOfficer = function(id) {
            if (!confirm("Are you sure you want to delete this RTI officer?")) return;
            fetch(`manage_rti_officers.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('rtiOfficerId').value == id) {
                        cancelRtiOfficerEdit();
                    }
                    loadRtiOfficers();
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to delete RTI officer."));
        };

        if (addRtiOfficerForm) {
            addRtiOfficerForm.addEventListener('submit', e => {
                e.preventDefault();
                const rtiOfficerIdVal = document.getElementById('rtiOfficerId').value;
                const roleType = document.getElementById('rtiRoleType').value;
                const rtiPhone = document.getElementById('rtiPhone').value.trim();
                const rtiEmail = document.getElementById('rtiEmail').value.trim();
                
                const nameEn = document.getElementById('rtiNameEn').value.trim();
                const nameSi = document.getElementById('rtiNameSi').value.trim();
                const nameTa = document.getElementById('rtiNameTa').value.trim();
                
                const designationEn = document.getElementById('rtiDesignationEn').value.trim();
                const designationSi = document.getElementById('rtiDesignationSi').value.trim();
                const designationTa = document.getElementById('rtiDesignationTa').value.trim();
                
                const addressEn = document.getElementById('rtiAddressEn').value.trim();
                const addressSi = document.getElementById('rtiAddressSi').value.trim();
                const addressTa = document.getElementById('rtiAddressTa').value.trim();

                const formData = new FormData();
                if (rtiOfficerIdVal) {
                    formData.append('id', rtiOfficerIdVal);
                }
                formData.append('role_type', roleType);
                formData.append('phone', rtiPhone);
                formData.append('email', rtiEmail);
                
                formData.append('name_en', nameEn);
                formData.append('name_si', nameSi);
                formData.append('name_ta', nameTa);
                
                formData.append('designation_en', designationEn);
                formData.append('designation_si', designationSi);
                formData.append('designation_ta', designationTa);
                
                formData.append('address_en', addressEn);
                formData.append('address_si', addressSi);
                formData.append('address_ta', addressTa);

                fetch('manage_rti_officers.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelRtiOfficerEdit();
                        loadRtiOfficers();
                        alert(rtiOfficerIdVal ? "RTI Officer updated successfully!" : "RTI Officer added successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to save RTI officer."));
            });
        }

        // 18. RTI Application Forms Upload & Status
        function loadRtiApplicationFormStatus() {
            fetch('manage_settings.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const s = data.settings;
                    if (s.rti_application_form) {
                        const updateStatus = (statusElId, fileUrl, fileKey) => {
                            const statusEl = document.getElementById(statusElId);
                            if (statusEl) {
                                if (fileUrl && fileUrl !== '#') {
                                    const filename = fileUrl.split('/').pop();
                                    statusEl.innerHTML = `<i class="fas fa-file-pdf" style="color:#ef4444; margin-right:5px;"></i> <a href="${fileUrl}" target="_blank" style="color:var(--portal-light-blue); text-decoration:underline;">${filename}</a> <a href="#" onclick="removeRtiFile('${fileKey}', event)" style="color:#ef4444; margin-left:10px; font-weight:bold; text-decoration:none;" title="Delete file">&times;</a>`;
                                } else {
                                    statusEl.innerHTML = '<span style="color:#64748b; font-style:italic;">No file uploaded</span>';
                                }
                            }
                        };
                        updateStatus('rtiFileStatusEn', s.rti_application_form.en, 'en');
                        updateStatus('rtiFileStatusSi', s.rti_application_form.si, 'si');
                        updateStatus('rtiFileStatusTa', s.rti_application_form.ta, 'ta');
                    }
                }
            })
            .catch(err => console.error("Error loading RTI form status:", err));
        }

        window.removeRtiFile = function(lang, event) {
            event.preventDefault();
            if (!confirm(`Are you sure you want to remove the ${lang.toUpperCase()} RTI form?`)) return;
            
            const formData = new FormData();
            formData.append('section_key', 'rti_application_form');
            formData.append('remove_rti_' + lang, '1');
            
            fetch('manage_settings.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    loadRtiApplicationFormStatus();
                    alert("RTI Form removed successfully!");
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Failed to remove RTI Form."));
        };

        const uploadRtiForm = document.getElementById('uploadRtiForm');
        if (uploadRtiForm) {
            uploadRtiForm.addEventListener('submit', e => {
                e.preventDefault();
                
                const fileEn = document.getElementById('rtiFileEn');
                const fileSi = document.getElementById('rtiFileSi');
                const fileTa = document.getElementById('rtiFileTa');
                
                if (!fileEn.files.length && !fileSi.files.length && !fileTa.files.length) {
                    alert("Please select at least one file to upload.");
                    return;
                }
                
                const formData = new FormData();
                formData.append('section_key', 'rti_application_form');
                if (fileEn.files.length) formData.append('rti_file_en', fileEn.files[0]);
                if (fileSi.files.length) formData.append('rti_file_si', fileSi.files[0]);
                if (fileTa.files.length) formData.append('rti_file_ta', fileTa.files[0]);
                
                fetch('manage_settings.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        uploadRtiForm.reset();
                        loadRtiApplicationFormStatus();
                        alert("RTI application forms uploaded and saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Failed to upload RTI files."));
            });
        }

        // 18. Citizens' Charter Management (EN / SI / TA)
        let globalCharterServices = [];

        function buildOfficialCharterPayloadFromStatic() {
            if (typeof CITIZEN_CHARTER_DATA === 'undefined') return null;
            const enD = CITIZEN_CHARTER_DATA.en;
            const siD = CITIZEN_CHARTER_DATA.si;
            const taD = CITIZEN_CHARTER_DATA.ta;

            const flatServices = [];
            let order = 1;
            enD.services.forEach((svcEn, sIdx) => {
                const svcSi = siD.services[sIdx] || svcEn;
                const svcTa = taD.services[sIdx] || svcEn;
                svcEn.subServices.forEach((subEn, subIdx) => {
                    const subSi = (svcSi.subServices && svcSi.subServices[subIdx]) ? svcSi.subServices[subIdx] : subEn;
                    const subTa = (svcTa.subServices && svcTa.subServices[subIdx]) ? svcTa.subServices[subIdx] : subEn;
                    flatServices.push({
                        service_no: svcEn.no,
                        sub_code: subEn.code,
                        display_order: order++,
                        service_title_en: svcEn.title,
                        service_title_si: svcSi.title,
                        service_title_ta: svcTa.title,
                        sub_name_en: subEn.name,
                        sub_name_si: subSi.name,
                        sub_name_ta: subTa.name,
                        docs_en: (subEn.docs || []).join('\n'),
                        docs_si: (subSi.docs || []).join('\n'),
                        docs_ta: (subTa.docs || []).join('\n'),
                        standard_en: subEn.standard,
                        standard_si: subSi.standard,
                        standard_ta: subTa.standard,
                        laws_en: subEn.laws || '-',
                        laws_si: subSi.laws || '-',
                        laws_ta: subTa.laws || '-',
                        officers_en: svcEn.officers,
                        officers_si: svcSi.officers,
                        officers_ta: svcTa.officers
                    });
                });
            });

            const packLangConfig = (d) => ({
                deptTitle: d.deptTitle,
                charterTitle: d.charterTitle,
                updatedDate: d.updatedDate,
                introPledge: d.introPledge,
                finalPage: d.finalPage
            });

            return {
                services: flatServices,
                config_en: packLangConfig(enD),
                config_si: packLangConfig(siD),
                config_ta: packLangConfig(taD)
            };
        }

        function populateCharterConfigForm(cfgObj) {
            const def = typeof CITIZEN_CHARTER_DATA !== 'undefined' ? CITIZEN_CHARTER_DATA : null;
            const enC = (cfgObj && cfgObj.en) ? cfgObj.en : (def ? def.en : null);
            const siC = (cfgObj && cfgObj.si) ? cfgObj.si : (def ? def.si : null);
            const taC = (cfgObj && cfgObj.ta) ? cfgObj.ta : (def ? def.ta : null);
            if (!enC) return;

            document.getElementById('ccCfgUpdatedDate').value = enC.updatedDate || '27.01.2025';
            document.getElementById('ccCfgPledgeEn').value = enC.introPledge || '';
            document.getElementById('ccCfgPledgeSi').value = siC ? (siC.introPledge || '') : '';
            document.getElementById('ccCfgPledgeTa').value = taC ? (taC.introPledge || '') : '';

            const fpEn = enC.finalPage || {};
            const fpSi = (siC && siC.finalPage) ? siC.finalPage : {};
            const fpTa = (taC && taC.finalPage) ? taC.finalPage : {};

            document.getElementById('ccCfgExpEn').value = fpEn.expectationText || '';
            document.getElementById('ccCfgExpSi').value = fpSi.expectationText || '';
            document.getElementById('ccCfgExpTa').value = fpTa.expectationText || '';

            document.getElementById('ccCfgStdEn').value = (fpEn.standardsItems || []).join('\n');
            document.getElementById('ccCfgStdSi').value = (fpSi.standardsItems || []).join('\n');
            document.getElementById('ccCfgStdTa').value = (fpTa.standardsItems || []).join('\n');

            document.getElementById('ccCfgCompIntroEn').value = fpEn.complaintsIntro || '';
            document.getElementById('ccCfgCompIntroSi').value = fpSi.complaintsIntro || '';
            document.getElementById('ccCfgCompIntroTa').value = fpTa.complaintsIntro || '';

            const off1En = (fpEn.complaintOfficers && fpEn.complaintOfficers[0]) || {};
            const off1Si = (fpSi.complaintOfficers && fpSi.complaintOfficers[0]) || {};
            const off1Ta = (fpTa.complaintOfficers && fpTa.complaintOfficers[0]) || {};
            document.getElementById('ccCfgOff1RoleEn').value = off1En.role || 'Additional Director';
            document.getElementById('ccCfgOff1RoleSi').value = off1Si.role || 'අතිරේක අධ්‍යක්ෂ';
            document.getElementById('ccCfgOff1RoleTa').value = off1Ta.role || 'மேலதிக பணிப்பாளர்';
            document.getElementById('ccCfgOff1Phone').value = off1En.phone || '037-2233166';
            document.getElementById('ccCfgOff1Fax').value = off1En.fax || '037-2223186';
            document.getElementById('ccCfgOff1Email').value = off1En.email || 'info@engdept.nw.gov.lk';

            const off2En = (fpEn.complaintOfficers && fpEn.complaintOfficers[1]) || {};
            const off2Si = (fpSi.complaintOfficers && fpSi.complaintOfficers[1]) || {};
            const off2Ta = (fpTa.complaintOfficers && fpTa.complaintOfficers[1]) || {};
            document.getElementById('ccCfgOff2RoleEn').value = off2En.role || 'Administrative Officer';
            document.getElementById('ccCfgOff2RoleSi').value = off2Si.role || 'පරිපාලන නිලධාරී';
            document.getElementById('ccCfgOff2RoleTa').value = off2Ta.role || 'நிருவாக அதிகாரி';
            document.getElementById('ccCfgOff2Phone').value = off2En.phone || '037-2222700';
            document.getElementById('ccCfgOff2Fax').value = off2En.fax || '037-2223186';
            document.getElementById('ccCfgOff2Email').value = off2En.email || 'info@engdept.nw.gov.lk';

            document.getElementById('ccCfgSugEn').value = (fpEn.suggestionsPoints || []).join('\n');
            document.getElementById('ccCfgSugSi').value = (fpSi.suggestionsPoints || []).join('\n');
            document.getElementById('ccCfgSugTa').value = (fpTa.suggestionsPoints || []).join('\n');

            document.getElementById('ccCfgCommitEn').value = fpEn.commitmentBanner || '';
            document.getElementById('ccCfgCommitSi').value = fpSi.commitmentBanner || '';
            document.getElementById('ccCfgCommitTa').value = fpTa.commitmentBanner || '';

            const dirEn = fpEn.director || {};
            const dirSi = fpSi.director || {};
            const dirTa = fpTa.director || {};
            document.getElementById('ccCfgDirRoleEn').value = dirEn.role || 'Provincial Engineering Director';
            document.getElementById('ccCfgDirRoleSi').value = dirSi.role || 'පළාත් ඉංජිනේරු අධ්‍යක්ෂ';
            document.getElementById('ccCfgDirRoleTa').value = dirTa.role || 'மாகாண பொறியியல் பணிப்பாளர்';
            document.getElementById('ccCfgDirAddrEn').value = dirEn.address || '';
            document.getElementById('ccCfgDirAddrSi').value = dirSi.address || '';
            document.getElementById('ccCfgDirAddrTa').value = dirTa.address || '';
            document.getElementById('ccCfgDirPhone').value = dirEn.phone || '037-2233167';
            document.getElementById('ccCfgDirFax').value = dirEn.fax || '037-2223186';
            document.getElementById('ccCfgDirEmail').value = dirEn.email || 'info@engdept.nw.gov.lk';
        }

        window.seedOfficialCharterDefaults = function(forceConfirm) {
            if (forceConfirm && !confirm("This will restore all 8 official Citizens' Charter services and Final Page details (EN / SI / TA) into the database. Continue?")) {
                return;
            }
            const payload = buildOfficialCharterPayloadFromStatic();
            if (!payload) return;

            const formData = new FormData();
            formData.append('action', 'seed_defaults');
            formData.append('force', forceConfirm ? '1' : '0');
            formData.append('services', JSON.stringify(payload.services));
            formData.append('config_en', JSON.stringify(payload.config_en));
            formData.append('config_si', JSON.stringify(payload.config_si));
            formData.append('config_ta', JSON.stringify(payload.config_ta));

            fetch('manage_citizen_charter.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (forceConfirm) alert("Official Citizens' Charter restored successfully!");
                    loadAdminCitizenCharter(true);
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(() => console.error("Failed to seed Citizen Charter defaults"));
        };

        function loadAdminCitizenCharter(skipAutoSeed) {
            fetch('manage_citizen_charter.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (!skipAutoSeed && (!data.services || data.services.length === 0)) {
                        seedOfficialCharterDefaults(false);
                        return;
                    }
                    globalCharterServices = data.services || [];
                    renderAdminCharterServices(globalCharterServices);
                    populateCharterConfigForm(data.config || null);
                }
            })
            .catch(err => console.error("Error loading Citizens' Charter:", err));
        }

        function renderAdminCharterServices(services) {
            const listEl = document.getElementById('admin-cc-services-list');
            if (!listEl) return;
            if (!services || services.length === 0) {
                listEl.innerHTML = '<p style="color:#64748b; padding:12px;">No Citizens\' Charter service rows found. Click "Import / Restore Official 27.01.2025 Defaults" above.</p>';
                return;
            }
            listEl.innerHTML = services.map(s => `
                <div style="background:#f8fafc; padding:12px 14px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; gap:12px; border:1px solid #e2e8f0;">
                    <div style="flex:1; min-width:0;">
                        <span style="display:inline-block; background:#122340; color:#d4af37; padding:2px 8px; border-radius:12px; font-size:0.75rem; font-weight:700; margin-right:8px;">${s.sub_code || s.service_no}</span>
                        <strong style="color:var(--portal-blue); font-size:0.9rem;">${s.sub_name_en || s.service_title_en}</strong>
                        <span style="display:inline-block; background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:10px; font-size:0.72rem; font-weight:600; margin-left:8px;">${s.standard_en}</span>
                    </div>
                    <div style="display:flex; gap:6px; flex-shrink:0;">
                        <button type="button" onclick="editCharterService(${s.id})" style="background:#3b82f6; color:white; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;"><i class="fas fa-edit"></i></button>
                        <button type="button" onclick="deleteCharterService(${s.id})" style="background:#ef4444; color:white; border:none; padding:6px 10px; border-radius:6px; cursor:pointer;"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `).join('');
        }

        window.editCharterService = function(id) {
            const s = globalCharterServices.find(item => item.id == id);
            if (!s) return;
            document.getElementById('ccSvcId').value = s.id;
            document.getElementById('ccSvcNo').value = s.service_no || '';
            document.getElementById('ccSvcSubCode').value = s.sub_code || '';
            document.getElementById('ccSvcOrder').value = s.display_order || 0;
            document.getElementById('ccSvcTitleEn').value = s.service_title_en || '';
            document.getElementById('ccSvcTitleSi').value = s.service_title_si || '';
            document.getElementById('ccSvcTitleTa').value = s.service_title_ta || '';
            document.getElementById('ccSvcSubNameEn').value = s.sub_name_en || '';
            document.getElementById('ccSvcSubNameSi').value = s.sub_name_si || '';
            document.getElementById('ccSvcSubNameTa').value = s.sub_name_ta || '';
            document.getElementById('ccSvcDocsEn').value = s.docs_en || '';
            document.getElementById('ccSvcDocsSi').value = s.docs_si || '';
            document.getElementById('ccSvcDocsTa').value = s.docs_ta || '';
            document.getElementById('ccSvcStdEn').value = s.standard_en || '';
            document.getElementById('ccSvcStdSi').value = s.standard_si || '';
            document.getElementById('ccSvcStdTa').value = s.standard_ta || '';
            document.getElementById('ccSvcLawEn').value = s.laws_en || '-';
            document.getElementById('ccSvcLawSi').value = s.laws_si || '-';
            document.getElementById('ccSvcLawTa').value = s.laws_ta || '-';
            document.getElementById('ccSvcOffEn').value = s.officers_en || '';
            document.getElementById('ccSvcOffSi').value = s.officers_si || '';
            document.getElementById('ccSvcOffTa').value = s.officers_ta || '';

            document.getElementById('ccServiceFormHeader').innerHTML = `<i class="fas fa-edit"></i> Edit Charter Service Row (${s.sub_code || s.service_no})`;
            document.getElementById('ccSvcSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Update Charter Service Row`;
            document.getElementById('ccSvcCancelBtn').style.display = 'inline-flex';
            document.getElementById('ccServiceFormHeader').scrollIntoView({ behavior: 'smooth' });
        };

        window.cancelCharterServiceEdit = function() {
            const f = document.getElementById('ccServiceForm');
            if (f) f.reset();
            document.getElementById('ccSvcId').value = '';
            document.getElementById('ccServiceFormHeader').innerHTML = `<i class="fas fa-plus-circle"></i> Add / Edit Charter Service Row`;
            document.getElementById('ccSvcSubmitBtn').innerHTML = `<i class="fas fa-save"></i> Save Charter Service Row`;
            document.getElementById('ccSvcCancelBtn').style.display = 'none';
        };

        window.deleteCharterService = function(id) {
            if (!confirm("Delete this Citizens' Charter service row?")) return;
            fetch(`manage_citizen_charter.php?id=${id}`, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (document.getElementById('ccSvcId').value == id) cancelCharterServiceEdit();
                    loadAdminCitizenCharter(true);
                } else {
                    alert("Error: " + data.message);
                }
            });
        };

        const ccServiceForm = document.getElementById('ccServiceForm');
        if (ccServiceForm) {
            ccServiceForm.addEventListener('submit', e => {
                e.preventDefault();
                const formData = new FormData();
                formData.append('action', 'save_service');
                const idVal = document.getElementById('ccSvcId').value;
                if (idVal) formData.append('id', idVal);
                formData.append('service_no', document.getElementById('ccSvcNo').value.trim());
                formData.append('sub_code', document.getElementById('ccSvcSubCode').value.trim());
                formData.append('display_order', document.getElementById('ccSvcOrder').value || '0');
                formData.append('service_title_en', document.getElementById('ccSvcTitleEn').value.trim());
                formData.append('service_title_si', document.getElementById('ccSvcTitleSi').value.trim());
                formData.append('service_title_ta', document.getElementById('ccSvcTitleTa').value.trim());
                formData.append('sub_name_en', document.getElementById('ccSvcSubNameEn').value.trim());
                formData.append('sub_name_si', document.getElementById('ccSvcSubNameSi').value.trim());
                formData.append('sub_name_ta', document.getElementById('ccSvcSubNameTa').value.trim());
                formData.append('docs_en', document.getElementById('ccSvcDocsEn').value.trim());
                formData.append('docs_si', document.getElementById('ccSvcDocsSi').value.trim());
                formData.append('docs_ta', document.getElementById('ccSvcDocsTa').value.trim());
                formData.append('standard_en', document.getElementById('ccSvcStdEn').value.trim());
                formData.append('standard_si', document.getElementById('ccSvcStdSi').value.trim());
                formData.append('standard_ta', document.getElementById('ccSvcStdTa').value.trim());
                formData.append('laws_en', document.getElementById('ccSvcLawEn').value.trim());
                formData.append('laws_si', document.getElementById('ccSvcLawSi').value.trim());
                formData.append('laws_ta', document.getElementById('ccSvcLawTa').value.trim());
                formData.append('officers_en', document.getElementById('ccSvcOffEn').value.trim());
                formData.append('officers_si', document.getElementById('ccSvcOffSi').value.trim());
                formData.append('officers_ta', document.getElementById('ccSvcOffTa').value.trim());

                fetch('manage_citizen_charter.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        cancelCharterServiceEdit();
                        loadAdminCitizenCharter(true);
                        alert(idVal ? "Charter service updated!" : "Charter service saved!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(() => alert("Failed to save charter service."));
            });
        }

        const ccConfigForm = document.getElementById('ccConfigForm');
        if (ccConfigForm) {
            ccConfigForm.addEventListener('submit', e => {
                e.preventDefault();
                const def = typeof CITIZEN_CHARTER_DATA !== 'undefined' ? CITIZEN_CHARTER_DATA : null;
                const buildLangCfg = (lang, suffix) => {
                    const base = def ? def[lang] : {};
                    const baseFp = base.finalPage || {};
                    const addr1 = (baseFp.complaintOfficers && baseFp.complaintOfficers[0]) ? baseFp.complaintOfficers[0].address : 'Mihisara Building, 2nd Floor, Provincial Council Office Complex, Kurunegala';
                    const addr2 = (baseFp.complaintOfficers && baseFp.complaintOfficers[1]) ? baseFp.complaintOfficers[1].address : addr1;
                    return {
                        deptTitle: base.deptTitle || 'North Western Province Engineering Department',
                        charterTitle: base.charterTitle || "Citizens' / Clients' Charter",
                        updatedDate: document.getElementById('ccCfgUpdatedDate').value.trim() || '27.01.2025',
                        introPledge: document.getElementById('ccCfgPledge' + suffix).value.trim() || base.introPledge || '',
                        finalPage: {
                            expectationTitle: baseFp.expectationTitle || 'Our expectation',
                            expectationText: document.getElementById('ccCfgExp' + suffix).value.trim() || baseFp.expectationText || '',
                            standardsTitle: baseFp.standardsTitle || 'Our standards',
                            standardsItems: document.getElementById('ccCfgStd' + suffix).value.split('\n').map(l => l.trim()).filter(Boolean),
                            complaintsTitle: baseFp.complaintsTitle || 'Complaints and Redressal Procedure',
                            complaintsIntro: document.getElementById('ccCfgCompIntro' + suffix).value.trim() || baseFp.complaintsIntro || '',
                            complaintOfficers: [
                                {
                                    role: document.getElementById('ccCfgOff1Role' + suffix).value.trim(),
                                    address: addr1,
                                    phone: document.getElementById('ccCfgOff1Phone').value.trim(),
                                    fax: document.getElementById('ccCfgOff1Fax').value.trim(),
                                    email: document.getElementById('ccCfgOff1Email').value.trim()
                                },
                                {
                                    role: document.getElementById('ccCfgOff2Role' + suffix).value.trim(),
                                    address: addr2,
                                    phone: document.getElementById('ccCfgOff2Phone').value.trim(),
                                    fax: document.getElementById('ccCfgOff2Fax').value.trim(),
                                    email: document.getElementById('ccCfgOff2Email').value.trim()
                                }
                            ],
                            suggestionsIntro: baseFp.suggestionsIntro || '',
                            suggestionsPoints: document.getElementById('ccCfgSug' + suffix).value.split('\n').map(l => l.trim()).filter(Boolean),
                            commitmentBanner: document.getElementById('ccCfgCommit' + suffix).value.trim() || baseFp.commitmentBanner || '',
                            director: {
                                role: document.getElementById('ccCfgDirRole' + suffix).value.trim(),
                                address: document.getElementById('ccCfgDirAddr' + suffix).value.trim(),
                                phone: document.getElementById('ccCfgDirPhone').value.trim(),
                                fax: document.getElementById('ccCfgDirFax').value.trim(),
                                email: document.getElementById('ccCfgDirEmail').value.trim()
                            }
                        }
                    };
                };

                const formData = new FormData();
                formData.append('action', 'save_config');
                formData.append('config_en', JSON.stringify(buildLangCfg('en', 'En')));
                formData.append('config_si', JSON.stringify(buildLangCfg('si', 'Si')));
                formData.append('config_ta', JSON.stringify(buildLangCfg('ta', 'Ta')));

                fetch('manage_citizen_charter.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        alert("Charter Pledge & Final Page settings saved successfully!");
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(() => alert("Failed to save Charter settings."));
            });
        }

        // 19. Feedback Viewer
        function loadAdminFeedback() {
            const listEl = document.getElementById('admin-feedback-list');
            if (!listEl) return;
            fetch('manage_feedback.php?action=list')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const rows = data.feedback || [];
                    if (rows.length === 0) {
                        listEl.innerHTML = '<p style="color:#64748b; font-style:italic;">No feedback submissions yet.</p>';
                        return;
                    }
                    listEl.innerHTML = rows.map(f => `
                        <div style="background:white; padding:16px; border-radius:10px; border:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:flex-start; gap:14px;">
                            <div>
                                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:6px;">
                                    <strong style="color:var(--portal-blue);">${escapeHtml(f.name)}</strong>
                                    ${f.email ? `<span style="font-size:0.82rem; color:#64748b;">(${escapeHtml(f.email)})</span>` : ''}
                                    <span style="color:#f59e0b; font-size:0.9rem;">${'★'.repeat(Math.min(5, Math.max(0, parseInt(f.rating || 0, 10))))}${'☆'.repeat(5 - Math.min(5, Math.max(0, parseInt(f.rating || 0, 10))))}</span>
                                    <span style="font-size:0.78rem; color:#94a3b8;">${escapeHtml(f.submitted_at || '')}</span>
                                </div>
                                <p style="font-size:0.92rem; color:#334155; line-height:1.5; margin:0; white-space:pre-wrap;">${escapeHtml(f.message)}</p>
                            </div>
                            <button type="button" onclick="deleteAdminFeedback(${parseInt(f.id, 10)})" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer; flex-shrink:0;"><i class="fas fa-trash"></i></button>
                        </div>
                    `).join('');
                }
            })
            .catch(err => console.error("Error loading feedback:", err));
        }

        window.deleteAdminFeedback = function(id) {
            if (!confirm("Delete this feedback entry?")) return;
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            fetch('manage_feedback.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') loadAdminFeedback();
            });
        };

        function initDatabase() {
            loadSecuritySessionStatus();
            if (NWP_ADMIN.isAdmin) {
                loadUsers();
                loadSecurityAuditLogs();
            }
            loadOfficers();
            loadDownloads();
            loadSettings();
            loadDivisions();
            loadServices();
            loadProcurements();
            loadProjects();
            loadGallery();
            loadAdminAnnouncements();
            loadAdminNews();
            loadAdminCourses();
            loadAdminLinks();
            loadAdminAchievements();
            loadRtiOfficers();
            loadRtiApplicationFormStatus();
            loadAdminCitizenCharter(false);
            loadAdminFeedback();
        }

        // Mobile Sidebar Toggle
        const mobileToggle = document.getElementById('mobileToggle');
        const sidebar = document.querySelector('.sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function openSidebar() {
            sidebar.classList.add('active');
            if (sidebarOverlay) sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeSidebar() {
            sidebar.classList.remove('active');
            if (sidebarOverlay) sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        if (mobileToggle && sidebar) {
            mobileToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                sidebar.classList.contains('active') ? closeSidebar() : openSidebar();
            });

            // Close when clicking a nav link (mobile)
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 992) closeSidebar();
                });
            });

            // Close when clicking the overlay
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }
        }

        // Start
        initDatabase();
    </script>
</body>

</html>