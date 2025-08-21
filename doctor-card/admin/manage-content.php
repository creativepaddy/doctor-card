<?php
/**
 * Content Management Page
 * Manage services, gallery, videos, documents for doctors
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/doctor-functions.php';
require_once __DIR__ . '/../includes/content-functions.php';

$auth = requireAuth();
$doctorManager = new DoctorManager();
$contentManager = new ContentManager();

$doctor_id = $_GET['doctor_id'] ?? null;
$message = '';
$error = '';

// Get doctor info
if (!$doctor_id) {
    header('Location: manage-doctors.php');
    exit;
}

$doctor = $doctorManager->getDoctor($doctor_id);
if (!$doctor) {
    header('Location: manage-doctors.php?error=doctor_not_found');
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        checkCSRF();
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_service':
                $service_id = $contentManager->addService($doctor_id, $_POST, $_FILES['image'] ?? null);
                echo json_encode(['success' => true, 'id' => $service_id]);
                break;
                
            case 'delete_service':
                $contentManager->deleteService($_POST['id']);
                echo json_encode(['success' => true]);
                break;
                
            case 'add_gallery_images':
                $images = $contentManager->addGalleryImages($doctor_id, $_FILES['images'], $_POST['captions'] ?? []);
                echo json_encode(['success' => true, 'images' => $images]);
                break;
                
            case 'delete_gallery_image':
                $contentManager->deleteGalleryImage($_POST['id']);
                echo json_encode(['success' => true]);
                break;
                
            case 'add_video':
                $video_id = $contentManager->addVideo($doctor_id, $_POST);
                echo json_encode(['success' => true, 'id' => $video_id]);
                break;
                
            case 'delete_video':
                $contentManager->deleteVideo($_POST['id']);
                echo json_encode(['success' => true]);
                break;
                
            case 'add_document':
                $doc_id = $contentManager->addDocument($doctor_id, $_FILES['file'], $_POST['description'] ?? '');
                echo json_encode(['success' => true, 'id' => $doc_id]);
                break;
                
            case 'delete_document':
                $contentManager->deleteDocument($_POST['id']);
                echo json_encode(['success' => true]);
                break;
                
            case 'add_service_item':
                $item_id = $contentManager->addServiceListItem($doctor_id, $_POST['item_text'], $_POST['icon'] ?? '');
                echo json_encode(['success' => true, 'id' => $item_id]);
                break;
                
            case 'delete_service_item':
                $contentManager->deleteServiceListItem($_POST['id']);
                echo json_encode(['success' => true]);
                break;
                
            default:
                echo json_encode(['error' => 'Unknown action']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// Get content
$content = $contentManager->getDoctorContent($doctor_id);
$services = $content['services'];
$serviceList = $content['service_list'];
$gallery = $content['gallery'];
$videos = $content['videos'];
$documents = $content['documents'];

$currentUser = $auth->getCurrentUser();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Content - <?php echo htmlspecialchars($doctor['name']); ?></title>
    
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
        
        /* Sidebar styles (same as previous files) */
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
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 0;
            min-height: 100vh;
        }
        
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
        
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 10px;
        }
        
        .content-item {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            position: relative;
        }
        
        .content-item:hover {
            border-color: var(--primary-color);
            box-shadow: 0 3px 10px rgba(233, 30, 99, 0.1);
        }
        
        .content-item .delete-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            font-size: 12px;
            cursor: pointer;
        }
        
        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .upload-area:hover, .upload-area.dragover {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
        }
        
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .gallery-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .gallery-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        
        .gallery-item .overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .gallery-item:hover .overlay {
            opacity: 1;
        }
        
        .video-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .video-thumbnail {
            width: 120px;
            height: 80px;
            background: #f8f9fa;
            border-radius: 5px;
            margin-right: 15px;
            background-size: cover;
            background-position: center;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .modal-header {
            background: var(--primary-color);
            color: white;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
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
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="manage-doctors.php" class="menu-item">
                <i class="fas fa-users-cog"></i>
                Manage Doctors
            </a>
            <a href="manage-content.php" class="menu-item active">
                <i class="fas fa-edit"></i>
                Manage Content
            </a>
            <div style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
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
            <h1 class="page-title">Manage Content - <?php echo htmlspecialchars($doctor['name']); ?></h1>
            
            <div class="user-menu">
                <div class="dropdown">
                    <button class="btn dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                        <div class="user-avatar me-2">
                            <?php echo strtoupper(substr($currentUser['name'] ?: $currentUser['username'], 0, 1)); ?>
                        </div>
                        <span><?php echo htmlspecialchars($currentUser['name'] ?: $currentUser['username']); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="container-fluid p-4">
            <!-- Doctor Info Banner -->
            <div class="alert alert-info border-0 mb-4">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="mb-1">Managing content for: <?php echo htmlspecialchars($doctor['name']); ?></h5>
                        <small>
                            <?php echo htmlspecialchars($doctor['designation'] ?: 'Doctor'); ?>
                            <?php if ($doctor['company_name']): ?>
                                at <?php echo htmlspecialchars($doctor['company_name']); ?>
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="col-auto">
                        <a href="../profile.php?id=<?php echo $doctor['url_slug']; ?>" 
                           class="btn btn-outline-primary btn-sm" target="_blank">
                            <i class="fas fa-eye me-1"></i>Preview Card
                        </a>
                        <a href="manage-doctors.php?action=edit&id=<?php echo $doctor['id']; ?>" 
                           class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-edit me-1"></i>Edit Profile
                        </a>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Services -->
                <div class="col-lg-6">
                    <div class="content-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="section-title mb-0">
                                <i class="fas fa-briefcase"></i>
                                Services
                            </h2>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                                <i class="fas fa-plus"></i> Add Service
                            </button>
                        </div>
                        
                        <?php if (empty($services)): ?>
                            <div class="empty-state">
                                <i class="fas fa-briefcase"></i>
                                <h5>No services added</h5>
                                <p>Start by adding your first service</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($services as $service): ?>
                                <div class="content-item">
                                    <button class="delete-btn" onclick="deleteContent('service', <?php echo $service['id']; ?>, '<?php echo htmlspecialchars($service['title']); ?>')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <h5><?php echo htmlspecialchars($service['title']); ?></h5>
                                    <p class="mb-2"><?php echo htmlspecialchars($service['description']); ?></p>
                                    <?php if ($service['price']): ?>
                                        <span class="badge bg-success">Price: <?php echo htmlspecialchars($service['price']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($service['is_featured']): ?>
                                        <span class="badge bg-warning">Featured</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Service List -->
                <div class="col-lg-6">
                    <div class="content-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="section-title mb-0">
                                <i class="fas fa-list"></i>
                                Service List
                            </h2>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addServiceItemModal">
                                <i class="fas fa-plus"></i> Add Item
                            </button>
                        </div>
                        
                        <?php if (empty($serviceList)): ?>
                            <div class="empty-state">
                                <i class="fas fa-list"></i>
                                <h5>No service items added</h5>
                                <p>Add quick service list items</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($serviceList as $item): ?>
                                <div class="content-item">
                                    <button class="delete-btn" onclick="deleteContent('service_item', <?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['item_text']); ?>')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php if ($item['icon']): ?>
                                        <i class="<?php echo htmlspecialchars($item['icon']); ?> me-2"></i>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($item['item_text']); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Gallery -->
                <div class="col-lg-8">
                    <div class="content-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="section-title mb-0">
                                <i class="fas fa-images"></i>
                                Photo Gallery
                            </h2>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGalleryModal">
                                <i class="fas fa-plus"></i> Add Images
                            </button>
                        </div>
                        
                        <?php if (empty($gallery)): ?>
                            <div class="empty-state">
                                <i class="fas fa-images"></i>
                                <h5>No images in gallery</h5>
                                <p>Upload your first images</p>
                            </div>
                        <?php else: ?>
                            <div class="gallery-grid">
                                <?php foreach ($gallery as $image): ?>
                                    <div class="gallery-item">
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($image['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($image['alt_text']); ?>">
                                        <div class="overlay">
                                            <button class="btn btn-danger btn-sm" 
                                                    onclick="deleteContent('gallery_image', <?php echo $image['id']; ?>, 'image')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Videos -->
                <div class="col-lg-4">
                    <div class="content-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="section-title mb-0">
                                <i class="fas fa-video"></i>
                                Videos
                            </h2>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addVideoModal">
                                <i class="fas fa-plus"></i> Add Video
                            </button>
                        </div>
                        
                        <?php if (empty($videos)): ?>
                            <div class="empty-state">
                                <i class="fas fa-video"></i>
                                <h5>No videos added</h5>
                                <p>Add YouTube videos</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($videos as $video): ?>
                                <div class="video-item">
                                    <div class="video-thumbnail" 
                                         style="background-image: url('<?php echo htmlspecialchars($video['thumbnail']); ?>');">
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6><?php echo htmlspecialchars($video['title'] ?: 'Video'); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($video['youtube_url']); ?></small>
                                        <div class="mt-2">
                                            <button class="btn btn-danger btn-sm" 
                                                    onclick="deleteContent('video', <?php echo $video['id']; ?>, '<?php echo htmlspecialchars($video['title'] ?: 'video'); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Documents -->
            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="section-title mb-0">
                        <i class="fas fa-file"></i>
                        Documents
                    </h2>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addDocumentModal">
                        <i class="fas fa-plus"></i> Add Document
                    </button>
                </div>
                
                <?php if (empty($documents)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file"></i>
                        <h5>No documents added</h5>
                        <p>Upload PDF, DOC, or other documents</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($documents as $doc): ?>
                            <div class="col-md-4">
                                <div class="content-item">
                                    <button class="delete-btn" onclick="deleteContent('document', <?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['file_name']); ?>')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <div class="text-center">
                                        <i class="fas fa-file-pdf fa-2x text-danger mb-2"></i>
                                        <h6><?php echo htmlspecialchars($doc['file_name']); ?></h6>
                                        <?php if ($doc['description']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($doc['description']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modals -->
    
    <!-- Add Service Modal -->
    <div class="modal fade" id="addServiceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="addServiceForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Service</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Service Title *</label>
                                    <input type="text" class="form-control" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Price</label>
                                    <input type="text" class="form-control" name="price" placeholder="e.g., ₹1000/session">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Service Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_featured" value="1">
                                <label class="form-check-label">Featured Service</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Service Item Modal -->
    <div class="modal fade" id="addServiceItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addServiceItemForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Service Item</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Item Text *</label>
                            <input type="text" class="form-control" name="item_text" required 
                                   placeholder="e.g., Emergency Care">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Icon (Font Awesome class)</label>
                            <input type="text" class="form-control" name="icon" 
                                   placeholder="e.g., fas fa-ambulance">
                            <small class="text-muted">Optional. Use Font Awesome icon classes.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Gallery Modal -->
    <div class="modal fade" id="addGalleryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addGalleryForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Gallery Images</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Images *</label>
                            <input type="file" class="form-control" name="images[]" multiple accept="image/*" required>
                            <small class="text-muted">You can select multiple images at once.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upload Images</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Video Modal -->
    <div class="modal fade" id="addVideoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addVideoForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Add YouTube Video</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">YouTube URL *</label>
                            <input type="url" class="form-control" name="youtube_url" required 
                                   placeholder="https://www.youtube.com/watch?v=...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Video Title</label>
                            <input type="text" class="form-control" name="title" 
                                   placeholder="Optional title for the video">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Optional description"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Video</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Document Modal -->
    <div class="modal fade" id="addDocumentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="addDocumentForm" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Document</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Document File *</label>
                            <input type="file" class="form-control" name="file" required 
                                   accept=".pdf,.doc,.docx,.txt">
                            <small class="text-muted">Supported formats: PDF, DOC, DOCX, TXT (Max 5MB)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Optional description of the document"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upload Document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="delete-item-name"></strong>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // CSRF Token
        const csrfToken = '<?php echo csrfToken(); ?>';
        
        // Show loading state
        function showLoading(button) {
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        }
        
        // Hide loading state
        function hideLoading(button, originalText) {
            button.disabled = false;
            button.innerHTML = originalText;
        }
        
        // Show toast notification
        function showToast(message, type = 'success') {
            const toastHtml = `
                <div class="toast align-items-center text-white bg-${type} border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">${message}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                </div>`;
            
            const toastContainer = document.querySelector('.toast-container') || document.body;
            toastContainer.insertAdjacentHTML('beforeend', toastHtml);
            
            const toast = toastContainer.lastElementChild;
            new bootstrap.Toast(toast).show();
            
            setTimeout(() => toast.remove(), 5000);
        }
        
        // Generic form submission
        function submitForm(formId, action) {
            const form = document.getElementById(formId);
            const formData = new FormData(form);
            formData.append('ajax', '1');
            formData.append('action', action);
            formData.append('csrf_token', csrfToken);
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            showLoading(submitBtn);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading(submitBtn, originalText);
                
                if (data.success) {
                    showToast('Content added successfully!');
                    bootstrap.Modal.getInstance(form.closest('.modal')).hide();
                    form.reset();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.error || 'An error occurred', 'danger');
                }
            })
            .catch(error => {
                hideLoading(submitBtn, originalText);
                showToast('Network error occurred', 'danger');
            });
        }
        
        // Form event listeners
        document.getElementById('addServiceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitForm('addServiceForm', 'add_service');
        });
        
        document.getElementById('addServiceItemForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitForm('addServiceItemForm', 'add_service_item');
        });
        
        document.getElementById('addGalleryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitForm('addGalleryForm', 'add_gallery_images');
        });
        
        document.getElementById('addVideoForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitForm('addVideoForm', 'add_video');
        });
        
        document.getElementById('addDocumentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            submitForm('addDocumentForm', 'add_document');
        });
        
        // Delete content
        let deleteAction = '';
        let deleteId = 0;
        
        function deleteContent(type, id, name) {
            deleteAction = 'delete_' + type;
            deleteId = id;
            document.getElementById('delete-item-name').textContent = name;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
        
        document.getElementById('confirmDelete').addEventListener('click', function() {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', deleteAction);
            formData.append('id', deleteId);
            formData.append('csrf_token', csrfToken);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Content deleted successfully!');
                    bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.error || 'An error occurred', 'danger');
                }
            })
            .catch(error => {
                showToast('Network error occurred', 'danger');
            });
        });
    </script>
</body>
</html>
