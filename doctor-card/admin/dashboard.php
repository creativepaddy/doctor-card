<?php
/**
 * Admin Dashboard
 * Main overview page with statistics and quick actions
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/doctor-functions.php';

$auth = requireAuth();
$doctorManager = new DoctorManager();

// Get dashboard statistics
$stats = $doctorManager->getStatistics();
$popularDoctors = $doctorManager->getPopularDoctors(5);
$recentDoctors = $doctorManager->getDoctors(1, 5)['doctors'];

// Get current user info
$currentUser = $auth->getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo getSetting('site_name', 'Digital Doctor Cards'); ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #e91e63;
            --primary-dark: #c2185b;
            --primary-light: #f8bbd9;
            --sidebar-width: 250px;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .sidebar-header h4 {
            margin: 0;
            font-weight: 700;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            display: block;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover, .menu-item.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: white;
        }
        
        .menu-item i {
            width: 20px;
            text-align: center;
            margin-right: 10px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 0;
            min-height: 100vh;
        }
        
        /* Top Navigation */
        .top-nav {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            margin: 0;
            color: #333;
            font-weight: 600;
        }
        
        .user-menu {
            margin-left: auto;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border-left: 4px solid var(--primary-color);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-icon {
            float: right;
            font-size: 2rem;
            opacity: 0.3;
            color: var(--primary-color);
        }
        
        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .action-btn {
            display: block;
            padding: 20px;
            background: var(--primary-light);
            color: var(--primary-dark);
            text-decoration: none;
            border-radius: 10px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .action-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
        }
        
        .action-btn i {
            display: block;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        /* Recent Activity */
        .recent-activity {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-dark);
            margin-right: 15px;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .activity-meta {
            font-size: 0.85rem;
            color: #666;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-btn {
                display: block !important;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #333;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-user-md fa-2x mb-2"></i>
            <h4>Digital Cards</h4>
            <small>Admin Panel</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="manage-doctors.php" class="menu-item">
                <i class="fas fa-users-cog"></i>
                Manage Doctors
            </a>
            <a href="manage-content.php" class="menu-item">
                <i class="fas fa-edit"></i>
                Manage Content
            </a>
            <a href="analytics.php" class="menu-item">
                <i class="fas fa-chart-bar"></i>
                Analytics
            </a>
            <a href="settings.php" class="menu-item">
                <i class="fas fa-cog"></i>
                Settings
            </a>
            <div style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
                <a href="profile.php" class="menu-item">
                    <i class="fas fa-user"></i>
                    Profile
                </a>
                <a href="logout.php" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <div class="top-nav">
            <button class="mobile-menu-btn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            
            <h1 class="page-title">Dashboard</h1>
            
            <div class="user-menu">
                <div class="dropdown">
                    <button class="btn dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                        <div class="user-avatar me-2">
                            <?php echo strtoupper(substr($currentUser['name'] ?: $currentUser['username'], 0, 1)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($currentUser['name'] ?: $currentUser['username']); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="container-fluid p-4">
            <!-- Welcome Message -->
            <div class="alert alert-primary border-0 mb-4" style="background: linear-gradient(135deg, var(--primary-light), rgba(233, 30, 99, 0.1)); border-left: 4px solid var(--primary-color) !important;">
                <h4 class="alert-heading mb-2">
                    <i class="fas fa-hand-wave me-2"></i>
                    Welcome back, <?php echo htmlspecialchars($currentUser['name'] ?: $currentUser['username']); ?>!
                </h4>
                <p class="mb-0">Here's what's happening with your digital doctor cards today.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-user-md stat-icon"></i>
                    <div class="stat-value"><?php echo number_format($stats['total_doctors']); ?></div>
                    <div class="stat-label">Total Doctors</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-check-circle stat-icon"></i>
                    <div class="stat-value"><?php echo number_format($stats['active_doctors']); ?></div>
                    <div class="stat-label">Active Profiles</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-eye stat-icon"></i>
                    <div class="stat-value"><?php echo number_format($stats['total_views']); ?></div>
                    <div class="stat-label">Total Views</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-star stat-icon"></i>
                    <div class="stat-value"><?php echo number_format($stats['featured_doctors']); ?></div>
                    <div class="stat-label">Featured Profiles</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2 class="section-title">
                    <i class="fas fa-bolt me-2"></i>
                    Quick Actions
                </h2>
                
                <div class="action-grid">
                    <a href="manage-doctors.php?action=add" class="action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <strong>Add New Doctor</strong>
                        <small class="d-block">Create a new doctor profile</small>
                    </a>
                    
                    <a href="manage-doctors.php" class="action-btn">
                        <i class="fas fa-edit"></i>
                        <strong>Edit Profiles</strong>
                        <small class="d-block">Manage existing doctors</small>
                    </a>
                    
                    <a href="manage-content.php" class="action-btn">
                        <i class="fas fa-images"></i>
                        <strong>Manage Content</strong>
                        <small class="d-block">Update services & gallery</small>
                    </a>
                    
                    <a href="analytics.php" class="action-btn">
                        <i class="fas fa-chart-line"></i>
                        <strong>View Analytics</strong>
                        <small class="d-block">Check performance stats</small>
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Recent Doctors -->
                <div class="col-lg-6">
                    <div class="recent-activity">
                        <h2 class="section-title">
                            <i class="fas fa-clock me-2"></i>
                            Recent Doctors
                        </h2>
                        
                        <?php if (empty($recentDoctors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No doctors added yet</p>
                                <a href="manage-doctors.php?action=add" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add First Doctor
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentDoctors as $doctor): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-user-md"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($doctor['name']); ?></div>
                                        <div class="activity-meta">
                                            <?php echo htmlspecialchars($doctor['designation'] ?? 'Doctor'); ?>
                                            <?php if ($doctor['company_name']): ?>
                                                at <?php echo htmlspecialchars($doctor['company_name']); ?>
                                            <?php endif; ?>
                                            <br>
                                            <small>
                                                <i class="fas fa-eye me-1"></i><?php echo number_format($doctor['views']); ?> views
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-calendar me-1"></i><?php echo date('M j, Y', strtotime($doctor['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="activity-actions">
                                        <a href="manage-doctors.php?action=edit&id=<?php echo $doctor['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../profile.php?id=<?php echo $doctor['url_slug']; ?>" 
                                           class="btn btn-sm btn-outline-success ms-1" 
                                           target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="text-center mt-3">
                                <a href="manage-doctors.php" class="btn btn-outline-primary">
                                    <i class="fas fa-list me-2"></i>View All Doctors
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Popular Doctors -->
                <div class="col-lg-6">
                    <div class="recent-activity">
                        <h2 class="section-title">
                            <i class="fas fa-fire me-2"></i>
                            Popular Doctors
                        </h2>
                        
                        <?php if (empty($popularDoctors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No view data yet</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($popularDoctors as $index => $doctor): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <strong><?php echo $index + 1; ?></strong>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?php echo htmlspecialchars($doctor['name']); ?></div>
                                        <div class="activity-meta">
                                            <i class="fas fa-eye me-1"></i><?php echo number_format($doctor['views']); ?> views
                                        </div>
                                    </div>
                                    <div class="activity-actions">
                                        <a href="../profile.php?id=<?php echo $doctor['url_slug']; ?>" 
                                           class="btn btn-sm btn-outline-success" 
                                           target="_blank">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar for mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !menuBtn.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    </script>
</body>
</html>
