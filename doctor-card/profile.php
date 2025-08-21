<?php
/**
 * Digital Card Profile Display
 * Integrated temp7 frontend design with secure backend
 * Displays doctor profile with dynamic content
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/doctor-functions.php';
require_once __DIR__ . '/includes/content-functions.php';

// Get doctor profile from URL
$slug = $_GET['id'] ?? '';
if (empty($slug)) {
    http_response_code(404);
    die("Profile not found");
}

$doctorManager = new DoctorManager();
$contentManager = new ContentManager();

// Fetch doctor data
$doctor = $doctorManager->getDoctor($slug, true);
if (!$doctor || !$doctor['is_active']) {
    http_response_code(404);
    die("Profile not found");
}

// Increment views
incrementViews($doctor['id']);
$doctor['views']++;

// Fetch all content
$content = $contentManager->getDoctorContent($doctor['id']);
$services = $content['services'];
$serviceList = $content['service_list'];
$gallery = $content['gallery'];
$videos = $content['videos'];
$documents = $content['documents'];

// Set theme color
$theme_color = $doctor['theme_color'] ?: '#e91e63';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <title><?php echo htmlspecialchars($doctor['seo_title'] ?: $doctor['name'] . ' - Digital Card'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($doctor['seo_description'] ?: $doctor['about_description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($doctor['seo_keywords'] ?: $doctor['name'] . ', ' . $doctor['designation'] . ', ' . $doctor['company_name']); ?>">
    
    <!-- Open Graph Tags -->
    <meta property="og:title" content="<?php echo htmlspecialchars($doctor['name']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($doctor['about_description']); ?>">
    <meta property="og:image" content="<?php echo $doctor['profile_photo'] ? UPLOAD_URL . $doctor['profile_photo'] : SITE_URL . 'assets/images/default-doctor.jpg'; ?>">
    <meta property="og:url" content="<?php echo SITE_URL . 'profile.php?id=' . $doctor['url_slug']; ?>">
    <meta property="og:type" content="profile">
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($doctor['name']); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($doctor['about_description']); ?>">
    <meta name="twitter:image" content="<?php echo $doctor['profile_photo'] ? UPLOAD_URL . $doctor['profile_photo'] : SITE_URL . 'assets/images/default-doctor.jpg'; ?>">
    
    <!-- PWA Support -->
    <meta name="theme-color" content="<?php echo $theme_color; ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/template7.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Dynamic Theme Color -->
    <style>
        :root {
            --theme-color: <?php echo $theme_color; ?>;
            --theme-color-light: <?php echo $theme_color; ?>26;
        }
    </style>
    
    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Person",
        "name": "<?php echo htmlspecialchars($doctor['name']); ?>",
        "jobTitle": "<?php echo htmlspecialchars($doctor['designation']); ?>",
        "worksFor": {
            "@type": "Organization",
            "name": "<?php echo htmlspecialchars($doctor['company_name']); ?>"
        },
        "email": "<?php echo htmlspecialchars($doctor['email']); ?>",
        "telephone": "<?php echo htmlspecialchars($doctor['phone']); ?>",
        "url": "<?php echo SITE_URL . 'profile.php?id=' . $doctor['url_slug']; ?>",
        "image": "<?php echo $doctor['profile_photo'] ? UPLOAD_URL . $doctor['profile_photo'] : SITE_URL . 'assets/images/default-doctor.jpg'; ?>",
        "description": "<?php echo htmlspecialchars($doctor['about_description']); ?>"
    }
    </script>
</head>
<body>
    <!-- Header Section -->
    <div class="headerbg">
        <div class="companylogo">
            <?php if ($doctor['company_logo']): ?>
                <img src="<?php echo UPLOAD_URL . htmlspecialchars($doctor['company_logo']); ?>" 
                     alt="<?php echo htmlspecialchars($doctor['company_name']); ?>">
            <?php endif; ?>
        </div>
        
        <div class="views">
            Views: <strong><?php echo number_format($doctor['views']); ?></strong>
        </div>
        
        <div class="clearfix"></div>
        
        <!-- Profile Photo -->
        <div class="personface">
            <?php if ($doctor['profile_photo']): ?>
                <img src="<?php echo UPLOAD_URL . htmlspecialchars($doctor['profile_photo']); ?>" 
                     alt="<?php echo htmlspecialchars($doctor['name']); ?>" 
                     class="img-responsive">
            <?php else: ?>
                <i class="fas fa-user-md" style="font-size: 50px; color: var(--theme-color); line-height: 100px;"></i>
            <?php endif; ?>
        </div>
        
        <!-- Name and Designation -->
        <div class="personname">
            <?php echo htmlspecialchars($doctor['name']); ?>
            <?php if ($doctor['designation']): ?>
                <br><span style="font-size: 18px; font-weight: normal;">
                    <?php echo htmlspecialchars($doctor['designation']); ?>
                    <?php if ($doctor['company_name']): ?>
                        at <?php echo htmlspecialchars($doctor['company_name']); ?>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
        
        <!-- Contact Icons -->
        <div class="contact-row">
            <?php if ($doctor['phone']): ?>
                <a href="tel:<?php echo htmlspecialchars($doctor['phone']); ?>" class="contact-icon">
                    <i class="fas fa-phone"></i>
                </a>
            <?php endif; ?>
            
            <?php if ($doctor['whatsapp']): ?>
                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $doctor['whatsapp']); ?>" 
                   class="contact-icon" target="_blank">
                    <i class="fab fa-whatsapp"></i>
                </a>
            <?php endif; ?>
            
            <?php if ($doctor['email']): ?>
                <a href="mailto:<?php echo htmlspecialchars($doctor['email']); ?>" class="contact-icon">
                    <i class="fas fa-envelope"></i>
                </a>
            <?php endif; ?>
            
            <?php if ($doctor['website']): ?>
                <a href="<?php echo htmlspecialchars($doctor['website']); ?>" 
                   class="contact-icon" target="_blank" rel="noopener">
                    <i class="fas fa-globe"></i>
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Social Media Links -->
        <div class="contact-row">
            <?php if ($doctor['linkedin_url']): ?>
                <a href="<?php echo htmlspecialchars($doctor['linkedin_url']); ?>" 
                   class="contact-icon" target="_blank" rel="noopener">
                    <i class="fab fa-linkedin"></i>
                </a>
            <?php endif; ?>
            
            <?php if ($doctor['facebook_url']): ?>
                <a href="<?php echo htmlspecialchars($doctor['facebook_url']); ?>" 
                   class="contact-icon" target="_blank" rel="noopener">
                    <i class="fab fa-facebook"></i>
                </a>
            <?php endif; ?>
            
            <?php if ($doctor['twitter_url']): ?>
                <a href="<?php echo htmlspecialchars($doctor['twitter_url']); ?>" 
                   class="contact-icon" target="_blank" rel="noopener">
                    <i class="fab fa-twitter"></i>
                </a>
            <?php endif; ?>
            
            <?php if ($doctor['instagram_url']): ?>
                <a href="<?php echo htmlspecialchars($doctor['instagram_url']); ?>" 
                   class="contact-icon" target="_blank" rel="noopener">
                    <i class="fab fa-instagram"></i>
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Action Buttons -->
        <div class="shadow-btn">
            <a href="#" class="addphonebook" onclick="addToContacts()">
                <i class="fas fa-user-plus"></i> Add to Contact
            </a>
            <a href="#" class="share" onclick="shareProfile()">
                <i class="fas fa-share"></i> Share
            </a>
        </div>
    </div>

    <!-- Main Content Wrapper -->
    <div class="main-wrapper">
        
        <!-- Contact Information -->
        <div class="page-container">
            <table class="contactdata">
                <?php if ($doctor['address']): ?>
                    <tr><td><i class="fas fa-map-marker-alt"></i></td><td><?php echo nl2br(htmlspecialchars($doctor['address'])); ?></td></tr>
                <?php endif; ?>
                
                <?php if ($doctor['email']): ?>
                    <tr><td><i class="fas fa-envelope"></i></td><td><?php echo htmlspecialchars($doctor['email']); ?></td></tr>
                <?php endif; ?>
                
                <?php if ($doctor['website']): ?>
                    <tr><td><i class="fas fa-globe"></i></td><td><a href="<?php echo htmlspecialchars($doctor['website']); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($doctor['website']); ?></a></td></tr>
                <?php endif; ?>
                
                <?php if ($doctor['phone']): ?>
                    <tr><td><i class="fas fa-phone"></i></td><td>+91 <?php echo htmlspecialchars($doctor['phone']); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <!-- About Us Section -->
        <?php if ($doctor['about_description'] || $doctor['company_name'] || !empty($serviceList) || !empty($documents)): ?>
        <div class="page-container">
            <h2 class="section-heading">About Us</h2>
            
            <!-- Company Info Table -->
            <?php if ($doctor['company_name'] || $doctor['year_established'] || $doctor['nature_of_business']): ?>
                <table class="about-tbl">
                    <?php if ($doctor['company_name']): ?>
                        <tr><td class="td-label">Company Name</td><td>: <?php echo htmlspecialchars($doctor['company_name']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['year_established']): ?>
                        <tr><td class="td-label">Year of Est.</td><td>: <?php echo htmlspecialchars($doctor['year_established']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['nature_of_business']): ?>
                        <tr><td class="td-label">Nature of Business</td><td>: <?php echo htmlspecialchars($doctor['nature_of_business']); ?></td></tr>
                    <?php endif; ?>
                </table>
            <?php endif; ?>
            
            <!-- About Description -->
            <?php if ($doctor['about_description']): ?>
                <div class="about-txt">
                    <?php echo nl2br(htmlspecialchars($doctor['about_description'])); ?>
                </div>
            <?php endif; ?>
            
            <!-- Service List -->
            <?php if (!empty($serviceList)): ?>
                <h3>Our Services:</h3>
                <ul class="unorderedList">
                    <?php foreach ($serviceList as $item): ?>
                        <li>
                            <?php if ($item['icon']): ?>
                                <i class="<?php echo htmlspecialchars($item['icon']); ?>"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($item['item_text']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <!-- Documents -->
            <?php if (!empty($documents)): ?>
                <h3>Documents</h3>
                <?php foreach ($documents as $doc): ?>
                    <a href="<?php echo UPLOAD_URL . htmlspecialchars($doc['file_path']); ?>" 
                       class="download" target="_blank" rel="noopener">
                        <div class="pdf-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <div class="pdf-number">
                            <?php echo htmlspecialchars($doc['file_name']); ?>
                            <?php if ($doc['description']): ?>
                                <br><small><?php echo htmlspecialchars($doc['description']); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="download-icon">
                            <i class="fas fa-download"></i>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Services Section -->
        <?php if (!empty($services)): ?>
        <div class="page-container">
            <h2 class="section-heading">Services</h2>
            
            <?php foreach ($services as $service): ?>
                <div class="card">
                    <h3 class="card-title"><?php echo htmlspecialchars($service['title']); ?></h3>
                    
                    <div class="product-description">
                        <?php echo nl2br(htmlspecialchars($service['description'])); ?>
                    </div>
                    
                    <?php if ($service['image']): ?>
                        <div style="margin: 15px 0;">
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($service['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($service['title']); ?>" 
                                 class="img-responsive">
                        </div>
                    <?php endif; ?>
                    
                    <div class="product-enquiry-section">
                        <div class="product-price">
                            Price: <?php echo htmlspecialchars($service['price']); ?>
                        </div>
                        <a href="<?php echo $doctor['whatsapp'] ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $doctor['whatsapp']) . '?text=Hi, I want to enquire about ' . urlencode($service['title']) : 'mailto:' . $doctor['email'] . '?subject=Enquiry about ' . urlencode($service['title']); ?>" 
                           class="product-enquiry-btn" target="_blank">
                            Enquiry
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Payment Section -->
        <?php if ($doctor['paytm_number'] || $doctor['phonepe_number'] || $doctor['googlepay_number'] || $doctor['bank_name']): ?>
        <div class="page-container">
            <h2 class="section-heading">Payment</h2>
            
            <!-- Payment Numbers -->
            <?php if ($doctor['paytm_number'] || $doctor['phonepe_number'] || $doctor['googlepay_number']): ?>
                <table class="about-tbl">
                    <?php if ($doctor['paytm_number']): ?>
                        <tr><td class="td-label">Paytm Number</td><td>: <?php echo htmlspecialchars($doctor['paytm_number']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['phonepe_number']): ?>
                        <tr><td class="td-label">Phone Pe Number</td><td>: <?php echo htmlspecialchars($doctor['phonepe_number']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['googlepay_number']): ?>
                        <tr><td class="td-label">Google Pay Number</td><td>: <?php echo htmlspecialchars($doctor['googlepay_number']); ?></td></tr>
                    <?php endif; ?>
                </table>
            <?php endif; ?>
            
            <!-- Bank Details -->
            <?php if ($doctor['bank_name']): ?>
                <h3>Account Details:</h3>
                <table class="about-tbl">
                    <tr><td class="td-label">Bank Name</td><td>: <?php echo htmlspecialchars($doctor['bank_name']); ?></td></tr>
                    
                    <?php if ($doctor['account_holder']): ?>
                        <tr><td class="td-label">Account Holder Name</td><td>: <?php echo htmlspecialchars($doctor['account_holder']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['account_number']): ?>
                        <tr><td class="td-label">Account Number</td><td>: <?php echo htmlspecialchars($doctor['account_number']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['account_type']): ?>
                        <tr><td class="td-label">Account Type</td><td>: <?php echo htmlspecialchars($doctor['account_type']); ?></td></tr>
                    <?php endif; ?>
                    
                    <?php if ($doctor['ifsc_code']): ?>
                        <tr><td class="td-label">IFSC code</td><td>: <?php echo htmlspecialchars($doctor['ifsc_code']); ?></td></tr>
                    <?php endif; ?>
                </table>
            <?php endif; ?>
            
            <!-- QR Codes -->
            <?php if ($doctor['paytm_qr'] || $doctor['googlepay_qr'] || $doctor['phonepe_qr']): ?>
                <h3>QR codes:</h3>
                
                <?php if ($doctor['paytm_qr']): ?>
                    <div style="margin: 20px 0;">
                        <h4>Paytm</h4>
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($doctor['paytm_qr']); ?>" 
                             alt="Paytm QR Code" class="qr-image">
                    </div>
                <?php endif; ?>
                
                <?php if ($doctor['googlepay_qr']): ?>
                    <div style="margin: 20px 0;">
                        <h4>Google Pay</h4>
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($doctor['googlepay_qr']); ?>" 
                             alt="Google Pay QR Code" class="qr-image">
                    </div>
                <?php endif; ?>
                
                <?php if ($doctor['phonepe_qr']): ?>
                    <div style="margin: 20px 0;">
                        <h4>PhonePe</h4>
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($doctor['phonepe_qr']); ?>" 
                             alt="PhonePe QR Code" class="qr-image">
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Gallery Section -->
        <?php if (!empty($gallery)): ?>
        <div class="page-container">
            <h2 class="section-heading">Gallery</h2>
            
            <div class="images-container">
                <?php foreach ($gallery as $image): ?>
                    <div class="image-wrapper">
                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($image['image_path']); ?>" 
                             alt="<?php echo htmlspecialchars($image['alt_text'] ?: $image['caption']); ?>"
                             onclick="openModal(this.src, '<?php echo htmlspecialchars($image['caption']); ?>')">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Videos Section -->
        <?php if (!empty($videos)): ?>
        <div class="page-container">
            <h2 class="section-heading">Videos</h2>
            
            <?php foreach ($videos as $video): ?>
                <?php if ($video['video_id']): ?>
                    <div style="margin: 20px 0;">
                        <iframe width="100%" height="215" 
                                src="https://www.youtube.com/embed/<?php echo htmlspecialchars($video['video_id']); ?>" 
                                frameborder="0" allowfullscreen
                                title="<?php echo htmlspecialchars($video['title'] ?: 'Video'); ?>">
                        </iframe>
                        <?php if ($video['title']): ?>
                            <h4 style="margin-top: 10px;"><?php echo htmlspecialchars($video['title']); ?></h4>
                        <?php endif; ?>
                        <?php if ($video['description']): ?>
                            <p><?php echo nl2br(htmlspecialchars($video['description'])); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="copyright">
            <div class="copyright-inner">
                © <?php echo date('Y'); ?> <?php echo htmlspecialchars($doctor['company_name'] ?: $doctor['name']); ?>
            </div>
        </div>
    </div>

    <!-- Fixed Footer Navigation -->
    <div class="footer">
        <ul class="footer-menu">
            <li>
                <a href="#" class="footer-menu-link">
                    <div class="footer-menu-icon"><i class="fas fa-home"></i></div>
                    <div class="footer-menu-text">Home</div>
                </a>
            </li>
            <li>
                <a href="#" class="footer-menu-link" onclick="scrollToSection('about')">
                    <div class="footer-menu-icon"><i class="fas fa-user"></i></div>
                    <div class="footer-menu-text">About Us</div>
                </a>
            </li>
            <?php if (!empty($services)): ?>
            <li>
                <a href="#" class="footer-menu-link" onclick="scrollToSection('services')">
                    <div class="footer-menu-icon"><i class="fas fa-briefcase"></i></div>
                    <div class="footer-menu-text">Services</div>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($doctor['paytm_number'] || $doctor['bank_name']): ?>
            <li>
                <a href="#" class="footer-menu-link" onclick="scrollToSection('payment')">
                    <div class="footer-menu-icon"><i class="fas fa-credit-card"></i></div>
                    <div class="footer-menu-text">Payment</div>
                </a>
            </li>
            <?php endif; ?>
            <?php if (!empty($gallery)): ?>
            <li>
                <a href="#" class="footer-menu-link" onclick="scrollToSection('gallery')">
                    <div class="footer-menu-icon"><i class="fas fa-images"></i></div>
                    <div class="footer-menu-text">Gallery</div>
                </a>
            </li>
            <?php endif; ?>
            <?php if (!empty($videos)): ?>
            <li>
                <a href="#" class="footer-menu-link" onclick="scrollToSection('videos')">
                    <div class="footer-menu-icon"><i class="fas fa-play"></i></div>
                    <div class="footer-menu-text">Videos</div>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
        <img class="modal-content" id="modalImage">
        <div id="caption"></div>
    </div>

    <!-- Share Modal -->
    <div id="shareModal" class="modal share-modal">
        <div class="share-form fadeInUpBig">
            <div class="share-form-header">
                <h3 class="share-form-header-text">Share Card</h3>
                <span class="close" onclick="closeShareModal()">&times;</span>
            </div>
            
            <div class="share-btn-heading">
                <p class="share-btn-heading-text">Share my Virtual Doctor Card in your network.</p>
            </div>
            
            <ul class="share-btn">
                <li><a href="#" onclick="shareWhatsApp()"><i class="fab fa-whatsapp share-btn-whatsapp"></i></a></li>
                <li><a href="#" onclick="shareFacebook()"><i class="fab fa-facebook share-btn-facebook"></i></a></li>
                <li><a href="#" onclick="shareTwitter()"><i class="fab fa-twitter share-btn-twitter"></i></a></li>
                <li><a href="#" onclick="shareLinkedIn()"><i class="fab fa-linkedin share-btn-linkedin"></i></a></li>
                <li><a href="#" onclick="shareEmail()"><i class="fas fa-envelope share-btn-mail"></i></a></li>
                <li><a href="#" onclick="copyLink()"><i class="fas fa-link share-btn-mail"></i></a></li>
            </ul>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <script>
        // Doctor-specific data for JavaScript
        const doctorData = <?php echo json_encode([
            'name' => $doctor['name'],
            'phone' => $doctor['phone'],
            'email' => $doctor['email'],
            'company' => $doctor['company_name'],
            'designation' => $doctor['designation'],
            'whatsapp' => $doctor['whatsapp']
        ]); ?>;

        // Analytics tracking (if Google Analytics is configured)
        <?php if (getSetting('google_analytics_id')): ?>
        gtag('config', '<?php echo getSetting('google_analytics_id'); ?>', {
            page_title: '<?php echo htmlspecialchars($doctor['name']); ?>',
            page_location: window.location.href
        });
        
        // Track profile views
        gtag('event', 'page_view', {
            event_category: 'Profile',
            event_label: '<?php echo htmlspecialchars($doctor['name']); ?>',
            value: <?php echo $doctor['views']; ?>
        });
        <?php endif; ?>
    </script>

    <!-- Google Analytics (if configured) -->
    <?php if (getSetting('google_analytics_id')): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo getSetting('google_analytics_id'); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo getSetting('google_analytics_id'); ?>');
    </script>
    <?php endif; ?>
</body>
</html>
