<?php
require_once '../config.php';

$db = getDB();
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_doctor') {
        $doctorId = $_POST['doctor_id'] ?? null;
        
        // Generate URL slug if new doctor
        $urlSlug = $_POST['url_slug'];
        if (empty($urlSlug)) {
            $urlSlug = generateSlug($_POST['name']);
        }
        
        // Handle file uploads
        $profilePhoto = $_POST['existing_profile_photo'] ?? '';
        if (!empty($_FILES['profile_photo']['name'])) {
            $uploaded = uploadFile($_FILES['profile_photo'], 'profiles');
            if ($uploaded) $profilePhoto = $uploaded;
        }
        
        $companyLogo = $_POST['existing_company_logo'] ?? '';
        if (!empty($_FILES['company_logo']['name'])) {
            $uploaded = uploadFile($_FILES['company_logo'], 'logos');
            if ($uploaded) $companyLogo = $uploaded;
        }
        
        // Handle QR uploads
        $paytmQr = $_POST['existing_paytm_qr'] ?? '';
        if (!empty($_FILES['paytm_qr']['name'])) {
            $uploaded = uploadFile($_FILES['paytm_qr'], 'qr');
            if ($uploaded) $paytmQr = $uploaded;
        }
        
        $googlepayQr = $_POST['existing_googlepay_qr'] ?? '';
        if (!empty($_FILES['googlepay_qr']['name'])) {
            $uploaded = uploadFile($_FILES['googlepay_qr'], 'qr');
            if ($uploaded) $googlepayQr = $uploaded;
        }
        
        $phonepeQr = $_POST['existing_phonepe_qr'] ?? '';
        if (!empty($_FILES['phonepe_qr']['name'])) {
            $uploaded = uploadFile($_FILES['phonepe_qr'], 'qr');
            if ($uploaded) $phonepeQr = $uploaded;
        }
        
        $data = [
            'url_slug' => $urlSlug,
            'name' => $_POST['name'],
            'designation' => $_POST['designation'],
            'company_name' => $_POST['company_name'],
            'company_logo' => $companyLogo,
            'profile_photo' => $profilePhoto,
            'phone' => $_POST['phone'],
            'whatsapp' => $_POST['whatsapp'],
            'email' => $_POST['email'],
            'website' => $_POST['website'],
            'address' => $_POST['address'],
            'about_company' => $_POST['about_company'],
            'year_established' => $_POST['year_established'],
            'nature_of_business' => $_POST['nature_of_business'],
            'about_description' => $_POST['about_description'],
            'paytm_number' => $_POST['paytm_number'],
            'phonepe_number' => $_POST['phonepe_number'],
            'googlepay_number' => $_POST['googlepay_number'],
            'bank_name' => $_POST['bank_name'],
            'account_holder' => $_POST['account_holder'],
            'account_number' => $_POST['account_number'],
            'account_type' => $_POST['account_type'],
            'ifsc_code' => $_POST['ifsc_code'],
            'paytm_qr' => $paytmQr,
            'googlepay_qr' => $googlepayQr,
            'phonepe_qr' => $phonepeQr,
            'linkedin_url' => $_POST['linkedin_url'],
            'facebook_url' => $_POST['facebook_url'],
            'twitter_url' => $_POST['twitter_url'],
            'instagram_url' => $_POST['instagram_url'],
            'theme_color' => $_POST['theme_color'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        if ($doctorId) {
            // Update existing
            $sql = "UPDATE doctors SET " . implode(', ', array_map(function($k) { return "$k = :$k"; }, array_keys($data))) . " WHERE id = :id";
            $data['id'] = $doctorId;
        } else {
            // Insert new
            $sql = "INSERT INTO doctors (" . implode(', ', array_keys($data)) . ") VALUES (:" . implode(', :', array_keys($data)) . ")";
        }
        
        $stmt = $db->prepare($sql);
        if ($stmt->execute($data)) {
            $message = "Doctor profile saved successfully!";
            if (!$doctorId) {
                $doctorId = $db->lastInsertId();
            }
        } else {
            $message = "Error saving profile!";
        }
    }
    
    if ($action === 'delete_doctor') {
        $stmt = $db->prepare("DELETE FROM doctors WHERE id = ?");
        $stmt->execute([$_POST['doctor_id']]);
        $message = "Doctor profile deleted!";
    }
}

// Fetch all doctors
$stmt = $db->query("SELECT * FROM doctors ORDER BY id DESC");
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Cards Admin Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .header { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .header h1 { color: #333; }
        
        .message { padding: 10px; background: #4CAF50; color: white; border-radius: 4px; margin-bottom: 20px; }
        
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; }
        .tab { padding: 10px 20px; background: #fff; border: 1px solid #ddd; cursor: pointer; border-radius: 4px; transition: all 0.3s; }
        .tab.active { background: #e91e63; color: white; }
        
        .content { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        
        .doctors-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .doctor-card { border: 1px solid #ddd; padding: 15px; border-radius: 8px; position: relative; }
        .doctor-card h3 { color: #e91e63; margin-bottom: 10px; }
        .doctor-card .info { margin: 5px 0; color: #666; font-size: 14px; }
        .doctor-card .actions { margin-top: 10px; }
        .doctor-card .actions button { padding: 5px 10px; margin-right: 5px; border: none; border-radius: 4px; cursor: pointer; }
        .edit-btn { background: #4CAF50; color: white; }
        .delete-btn { background: #f44336; color: white; }
        .view-btn { background: #2196F3; color: white; }
        .copy-btn { background: #FF9800; color: white; }
        
        .form-section { margin-bottom: 25px; }
        .form-section h3 { color: #333; margin-bottom: 15px; border-bottom: 2px solid #e91e63; padding-bottom: 5px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        
        .dropzone { border: 2px dashed #ccc; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer; transition: all 0.3s; margin-bottom: 10px; }
        .dropzone:hover { border-color: #e91e63; background: #fce4ec; }
        .dropzone.dragover { border-color: #e91e63; background: #fce4ec; }
        
        .image-preview { max-width: 200px; margin: 10px 0; }
        .image-preview img { width: 100%; border-radius: 4px; }
        
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; margin-top: 10px; }
        .gallery-item { position: relative; border: 1px solid #ddd; border-radius: 4px; overflow: hidden; }
        .gallery-item img { width: 100%; height: 150px; object-fit: cover; }
        .gallery-item .remove { position: absolute; top: 5px; right: 5px; background: red; color: white; border: none; padding: 5px 10px; cursor: pointer; border-radius: 4px; }
        
        .btn-primary { background: #e91e63; color: white; padding: 12px 30px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn-primary:hover { background: #c2185b; }
        
        .color-picker { width: 60px; height: 40px; padding: 5px; cursor: pointer; }
        
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            .doctors-list { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏥 Doctor Cards Admin Panel</h1>
            <p>Manage doctor profiles and their digital cards</p>
        </div>
        
        <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active" onclick="showTab('list')">📋 All Doctors</div>
            <div class="tab" onclick="showTab('add')">➕ Add New Doctor</div>
        </div>
        
        <div class="content">
            <!-- List View -->
            <div id="list-tab" class="tab-content">
                <h2>All Doctor Profiles</h2>
                <div class="doctors-list">
                    <?php foreach ($doctors as $doctor): ?>
                    <div class="doctor-card">
                        <h3><?php echo htmlspecialchars($doctor['name']); ?></h3>
                        <div class="info">📱 <?php echo htmlspecialchars($doctor['phone']); ?></div>
                        <div class="info">✉️ <?php echo htmlspecialchars($doctor['email']); ?></div>
                        <div class="info">🔗 <?php echo htmlspecialchars($doctor['url_slug']); ?></div>
                        <div class="info">👁️ Views: <?php echo $doctor['views']; ?></div>
                        <div class="info">Status: <?php echo $doctor['is_active'] ? '✅ Active' : '❌ Inactive'; ?></div>
                        
                        <div class="actions">
                            <button class="view-btn" onclick="window.open('../profile.php?id=<?php echo $doctor['url_slug']; ?>', '_blank')">View</button>
                            <button class="edit-btn" onclick="editDoctor(<?php echo $doctor['id']; ?>)">Edit</button>
                            <button class="copy-btn" onclick="copyLink('<?php echo SITE_URL . 'profile.php?id=' . $doctor['url_slug']; ?>')">Copy Link</button>
                            <button class="delete-btn" onclick="deleteDoctor(<?php echo $doctor['id']; ?>, '<?php echo htmlspecialchars($doctor['name']); ?>')">Delete</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Add/Edit Form -->
            <div id="add-tab" class="tab-content" style="display: none;">
                <h2>Add/Edit Doctor Profile</h2>
                
                <form method="POST" enctype="multipart/form-data" id="doctor-form">
                    <input type="hidden" name="action" value="save_doctor">
                    <input type="hidden" name="doctor_id" id="doctor_id">
                    
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h3>📝 Basic Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Doctor Name *</label>
                                <input type="text" name="name" id="name" required>
                            </div>
                            <div class="form-group">
                                <label>URL Slug (leave empty for auto-generate)</label>
                                <input type="text" name="url_slug" id="url_slug" placeholder="dr-john-doe">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Designation</label>
                                <input type="text" name="designation" id="designation" placeholder="Director, Surgeon, etc.">
                            </div>
                            <div class="form-group">
                                <label>Company/Hospital Name</label>
                                <input type="text" name="company_name" id="company_name">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Profile Photo</label>
                                <div class="dropzone" id="profile-dropzone" onclick="document.getElementById('profile_photo').click()">
                                    Drop image here or click to browse
                                </div>
                                <input type="file" name="profile_photo" id="profile_photo" accept="image/*" style="display: none;">
                                <input type="hidden" name="existing_profile_photo" id="existing_profile_photo">
                                <div class="image-preview" id="profile-preview"></div>
                            </div>
                            <div class="form-group">
                                <label>Company Logo</label>
                                <div class="dropzone" id="logo-dropzone" onclick="document.getElementById('company_logo').click()">
                                    Drop logo here or click to browse
                                </div>
                                <input type="file" name="company_logo" id="company_logo" accept="image/*" style="display: none;">
                                <input type="hidden" name="existing_company_logo" id="existing_company_logo">
                                <div class="image-preview" id="logo-preview"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact Information -->
                    <div class="form-section">
                        <h3>📞 Contact Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" id="phone">
                            </div>
                            <div class="form-group">
                                <label>WhatsApp Number</label>
                                <input type="tel" name="whatsapp" id="whatsapp">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="email">
                            </div>
                            <div class="form-group">
                                <label>Website</label>
                                <input type="url" name="website" id="website">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" id="address"></textarea>
                        </div>
                    </div>
                    
                    <!-- About Section -->
                    <div class="form-section">
                        <h3>ℹ️ About Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Year Established</label>
                                <input type="text" name="year_established" id="year_established">
                            </div>
                            <div class="form-group">
                                <label>Nature of Business</label>
                                <input type="text" name="nature_of_business" id="nature_of_business">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>About Company</label>
                            <textarea name="about_company" id="about_company"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>About Description</label>
                            <textarea name="about_description" id="about_description" rows="5"></textarea>
                        </div>
                    </div>
                    
                    <!-- Payment Information -->
                    <div class="form-section">
                        <h3>💳 Payment Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Paytm Number</label>
                                <input type="text" name="paytm_number" id="paytm_number">
                            </div>
                            <div class="form-group">
                                <label>Paytm QR Code</label>
                                <input type="file" name="paytm_qr" id="paytm_qr" accept="image/*">
                                <input type="hidden" name="existing_paytm_qr" id="existing_paytm_qr">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>PhonePe Number</label>
                                <input type="text" name="phonepe_number" id="phonepe_number">
                            </div>
                            <div class="form-group">
                                <label>PhonePe QR Code</label>
                                <input type="file" name="phonepe_qr" id="phonepe_qr" accept="image/*">
                                <input type="hidden" name="existing_phonepe_qr" id="existing_phonepe_qr">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Google Pay Number</label>
                                <input type="text" name="googlepay_number" id="googlepay_number">
                            </div>
                            <div class="form-group">
                                <label>Google Pay QR Code</label>
                                <input type="file" name="googlepay_qr" id="googlepay_qr" accept="image/*">
                                <input type="hidden" name="existing_googlepay_qr" id="existing_googlepay_qr">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Bank Name</label>
                                <input type="text" name="bank_name" id="bank_name">
                            </div>
                            <div class="form-group">
                                <label>Account Holder Name</label>
                                <input type="text" name="account_holder" id="account_holder">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Account Number</label>
                                <input type="text" name="account_number" id="account_number">
                            </div>
                            <div class="form-group">
                                <label>Account Type</label>
                                <select name="account_type" id="account_type">
                                    <option value="">Select</option>
                                    <option value="Savings Account">Savings Account</option>
                                    <option value="Current Account">Current Account</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>IFSC Code</label>
                            <input type="text" name="ifsc_code" id="ifsc_code">
                        </div>
                    </div>
                    
                    <!-- Social Media -->
                    <div class="form-section">
                        <h3>🌐 Social Media Links</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>LinkedIn URL</label>
                                <input type="url" name="linkedin_url" id="linkedin_url">
                            </div>
                            <div class="form-group">
                                <label>Facebook URL</label>
                                <input type="url" name="facebook_url" id="facebook_url">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Twitter URL</label>
                                <input type="url" name="twitter_url" id="twitter_url">
                            </div>
                            <div class="form-group">
                                <label>Instagram URL</label>
                                <input type="url" name="instagram_url" id="instagram_url">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Settings -->
                    <div class="form-section">
                        <h3>⚙️ Settings</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Theme Color</label>
                                <input type="color" name="theme_color" id="theme_color" value="#e91e63" class="color-picker">
                            </div>
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="is_active" id="is_active" checked>
                                    Profile Active
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary">💾 Save Doctor Profile</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Tab switching
        function showTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
            
            if (tab === 'list') {
                document.querySelector('.tab:nth-child(1)').classList.add('active');
                document.getElementById('list-tab').style.display = 'block';
            } else {
                document.querySelector('.tab:nth-child(2)').classList.add('active');
                document.getElementById('add-tab').style.display = 'block';
            }
        }
        
        // Copy link to clipboard
        function copyLink(url) {
            navigator.clipboard.writeText(url).then(() => {
                alert('Link copied to clipboard!');
            });
        }
        
        // Delete doctor
        function deleteDoctor(id, name) {
            if (confirm(`Are you sure you want to delete ${name}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_doctor">
                    <input type="hidden" name="doctor_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Edit doctor (simplified - in production, you'd fetch via AJAX)
        function editDoctor(id) {
            alert('To edit, please implement AJAX loading of doctor data');
            showTab('add');
            document.getElementById('doctor_id').value = id;
        }
        
        // Drag and drop for images
        ['profile-dropzone', 'logo-dropzone'].forEach(id => {
            const dropzone = document.getElementById(id);
            const inputId = id.replace('-dropzone', '');
            
            dropzone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropzone.classList.add('dragover');
            });
            
            dropzone.addEventListener('dragleave', () => {
                dropzone.classList.remove('dragover');
            });
            
            dropzone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzone.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    const input = document.getElementById(inputId === 'profile' ? 'profile_photo' : 'company_logo');
                    input.files = files;
                    previewImage(files[0], inputId + '-preview');
                }
            });
        });
        
        // Image preview
        function previewImage(file, previewId) {
            const reader = new FileReader();
            reader.onload = (e) => {
                document.getElementById(previewId).innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            };
            reader.readAsDataURL(file);
        }
        
        // Handle file input changes
        document.getElementById('profile_photo').addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                previewImage(e.target.files[0], 'profile-preview');
            }
        });
        
        document.getElementById('company_logo').addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                previewImage(e.target.files[0], 'logo-preview');
            }
        });
    </script>
</body>
</html>