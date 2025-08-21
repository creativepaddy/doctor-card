<?php
/**
 * Digital Cards Listing Page
 * Public directory of all active doctors
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/doctor-functions.php';

$doctorManager = new DoctorManager();

// Get search parameters
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

// Get doctors list
$result = $doctorManager->getDoctors($page, 12, $search, 'active');
$doctors = $result['doctors'];
$pagination = $result;

// Filter only active doctors for public view
$doctors = array_filter($doctors, function($doctor) {
    return $doctor['is_active'];
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSetting('site_name', 'Digital Doctor Cards'); ?> - Directory</title>
    
    <meta name="description" content="Browse our directory of professional doctors and healthcare providers. Find digital business cards with complete contact information and services.">
    <meta name="keywords" content="doctors, healthcare, digital cards, medical professionals, contact information">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/template7.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .header-section {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 2rem 0;
            color: white;
            text-align: center;
        }
        
        .header-section h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .header-section p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .search-section {
            background: white;
            padding: 2rem;
            margin: -50px auto 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 600px;
        }
        
        .doctor-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            padding: 2rem 0;
        }
        
        .doctor-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .doctor-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .doctor-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            overflow: hidden;
            border: 5px solid #e91e63;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .doctor-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .doctor-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .doctor-designation {
            color: #666;
            margin-bottom: 1rem;
        }
        
        .doctor-stats {
            display: flex;
            justify-content: space-around;
            margin: 1rem 0;
            padding: 1rem 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.2rem;
            font-weight: 700;
            color: #e91e63;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
            text-transform: uppercase;
        }
        
        .view-profile-btn {
            background: linear-gradient(135deg, #e91e63, #c2185b);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .view-profile-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(233, 30, 99, 0.3);
            color: white;
            text-decoration: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: white;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 2rem;
            opacity: 0.5;
        }
        
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 3rem;
        }
        
        .page-link {
            color: #e91e63;
            border-color: #e91e63;
        }
        
        .page-link:hover {
            background-color: #e91e63;
            border-color: #e91e63;
            color: white;
        }
        
        .page-item.active .page-link {
            background-color: #e91e63;
            border-color: #e91e63;
        }
        
        @media (max-width: 768px) {
            .header-section h1 {
                font-size: 2rem;
            }
            
            .doctor-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 1rem;
            }
            
            .search-section {
                margin: -30px 1rem 1rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="header-section">
        <div class="container">
            <h1><?php echo getSetting('site_name', 'Digital Doctor Cards'); ?></h1>
            <p>Professional Healthcare Digital Directory</p>
        </div>
    </div>

    <!-- Search Section -->
    <div class="container">
        <div class="search-section">
            <form method="GET" action="">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" 
                                   class="form-control" 
                                   name="search" 
                                   placeholder="Search doctors, specialties, hospitals..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <?php if (empty($doctors)): ?>
            <div class="empty-state">
                <i class="fas fa-user-md"></i>
                <h3>No doctors found</h3>
                <p>
                    <?php if ($search): ?>
                        No results found for "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        No doctors available at the moment.
                    <?php endif; ?>
                </p>
                <?php if ($search): ?>
                    <a href="index.php" class="btn btn-light">View All Doctors</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="doctor-grid">
                <?php foreach ($doctors as $doctor): ?>
                    <div class="doctor-card">
                        <div class="doctor-avatar">
                            <?php if ($doctor['profile_photo']): ?>
                                <img src="<?php echo UPLOAD_URL . htmlspecialchars($doctor['profile_photo']); ?>" 
                                     alt="<?php echo htmlspecialchars($doctor['name']); ?>">
                            <?php else: ?>
                                <i class="fas fa-user-md" style="font-size: 2rem; color: #e91e63;"></i>
                            <?php endif; ?>
                        </div>
                        
                        <h3 class="doctor-name"><?php echo htmlspecialchars($doctor['name']); ?></h3>
                        
                        <div class="doctor-designation">
                            <?php echo htmlspecialchars($doctor['designation'] ?: 'Doctor'); ?>
                            <?php if ($doctor['company_name']): ?>
                                <br><small>at <?php echo htmlspecialchars($doctor['company_name']); ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="doctor-stats">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo number_format($doctor['views']); ?></div>
                                <div class="stat-label">Views</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $doctor['services_count'] ?? 0; ?></div>
                                <div class="stat-label">Services</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $doctor['images_count'] ?? 0; ?></div>
                                <div class="stat-label">Images</div>
                            </div>
                        </div>
                        
                        <div class="contact-info">
                            <?php if ($doctor['phone']): ?>
                                <small class="d-block"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($doctor['phone']); ?></small>
                            <?php endif; ?>
                            <?php if ($doctor['email']): ?>
                                <small class="d-block"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($doctor['email']); ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-3">
                            <a href="profile.php?id=<?php echo $doctor['url_slug']; ?>" 
                               class="view-profile-btn">
                                <i class="fas fa-eye me-2"></i>View Profile
                            </a>
                        </div>
                        
                        <?php if ($doctor['featured']): ?>
                            <div class="position-absolute top-0 end-0 p-2">
                                <span class="badge bg-warning">
                                    <i class="fas fa-star"></i> Featured
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination-wrapper">
                    <nav aria-label="Doctors pagination">
                        <ul class="pagination">
                            <?php if ($pagination['page'] > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $pagination['page'] - 1; ?>&search=<?php echo urlencode($search); ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $pagination['page'] - 2); $i <= min($pagination['total_pages'], $pagination['page'] + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $pagination['page'] ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $pagination['page'] + 1; ?>&search=<?php echo urlencode($search); ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="text-center text-white py-5 mt-5" style="background: rgba(0,0,0,0.2);">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo getSetting('site_name', 'Digital Doctor Cards'); ?>. All rights reserved.</p>
            <p>
                <a href="admin/login.php" class="text-white">
                    <i class="fas fa-user-shield me-1"></i>Admin Login
                </a>
            </p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animate cards on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.doctor-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });

        // Search functionality enhancement
        document.querySelector('input[name="search"]').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    </script>
</body>
</html>
