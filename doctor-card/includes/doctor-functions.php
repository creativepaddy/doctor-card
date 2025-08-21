<?php
/**
 * Doctor Management Functions
 * Complete CRUD operations with enhanced security
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

class DoctorManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all doctors with pagination and filtering
     */
    public function getDoctors($page = 1, $per_page = 10, $search = '', $status = 'all') {
        $offset = ($page - 1) * $per_page;
        
        $where_clauses = [];
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $where_clauses[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR company_name LIKE ?)";
            $search_term = '%' . $search . '%';
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
            $types .= 'ssss';
        }
        
        if ($status !== 'all') {
            $where_clauses[] = "is_active = ?";
            $params[] = $status === 'active' ? 1 : 0;
            $types .= 'i';
        }
        
        $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
        
        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM doctors $where_sql";
        $stmt = $this->db->executeQuery($count_query, $types, $params);
        $result = $stmt->get_result();
        $total = $result->fetch_assoc()['total'];
        
        // Get doctors
        $query = "SELECT d.*, 
                         au.full_name as created_by_name,
                         (SELECT COUNT(*) FROM services WHERE doctor_id = d.id) as services_count,
                         (SELECT COUNT(*) FROM gallery_images WHERE doctor_id = d.id) as images_count
                  FROM doctors d
                  LEFT JOIN admin_users au ON d.created_by = au.id
                  $where_sql 
                  ORDER BY d.featured DESC, d.priority DESC, d.id DESC 
                  LIMIT ? OFFSET ?";
        
        $params[] = $per_page;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $this->db->executeQuery($query, $types, $params);
        $result = $stmt->get_result();
        $doctors = [];
        
        while ($row = $result->fetch_assoc()) {
            $doctors[] = $row;
        }
        
        return [
            'doctors' => $doctors,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => ceil($total / $per_page)
        ];
    }
    
    /**
     * Get single doctor by ID or slug
     */
    public function getDoctor($identifier, $by_slug = false) {
        $column = $by_slug ? 'url_slug' : 'id';
        $type = $by_slug ? 's' : 'i';
        
        $query = "SELECT d.*, 
                         au1.full_name as created_by_name,
                         au2.full_name as updated_by_name
                  FROM doctors d
                  LEFT JOIN admin_users au1 ON d.created_by = au1.id
                  LEFT JOIN admin_users au2 ON d.updated_by = au2.id
                  WHERE d.$column = ?";
        
        $stmt = $this->db->executeQuery($query, $type, [$identifier]);
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    /**
     * Create new doctor
     */
    public function createDoctor($data, $files = []) {
        // Validate required fields
        $validation_rules = [
            'name' => ['required' => true, 'max_length' => 100],
            'email' => ['type' => 'email', 'max_length' => 100],
            'phone' => ['type' => 'phone', 'max_length' => 20],
            'url_slug' => ['type' => 'slug', 'max_length' => 100],
            'website' => ['type' => 'url', 'max_length' => 255]
        ];
        
        $errors = Security::validateInput($data, $validation_rules);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . implode(', ', $errors));
        }
        
        // Generate URL slug if not provided
        if (empty($data['url_slug'])) {
            $data['url_slug'] = generateSlug($data['name']);
        }
        
        // Check if slug is unique
        if ($this->isSlugExists($data['url_slug'])) {
            $data['url_slug'] .= '-' . time();
        }
        
        // Handle file uploads
        $file_paths = $this->handleFileUploads($files);
        
        // Sanitize data
        $sanitized_data = [];
        $fields = [
            'url_slug', 'name', 'designation', 'company_name', 'phone', 'whatsapp',
            'email', 'website', 'address', 'about_company', 'year_established',
            'nature_of_business', 'about_description', 'paytm_number', 'phonepe_number',
            'googlepay_number', 'bank_name', 'account_holder', 'account_number',
            'account_type', 'ifsc_code', 'linkedin_url', 'facebook_url',
            'twitter_url', 'instagram_url', 'theme_color', 'seo_title',
            'seo_description', 'seo_keywords'
        ];
        
        foreach ($fields as $field) {
            $sanitized_data[$field] = isset($data[$field]) ? Security::sanitizeInput($data[$field]) : null;
        }
        
        // Add file paths
        $sanitized_data['profile_photo'] = $file_paths['profile_photo'] ?? null;
        $sanitized_data['company_logo'] = $file_paths['company_logo'] ?? null;
        $sanitized_data['paytm_qr'] = $file_paths['paytm_qr'] ?? null;
        $sanitized_data['googlepay_qr'] = $file_paths['googlepay_qr'] ?? null;
        $sanitized_data['phonepe_qr'] = $file_paths['phonepe_qr'] ?? null;
        
        // Add metadata
        $sanitized_data['is_active'] = isset($data['is_active']) ? 1 : 0;
        $sanitized_data['featured'] = isset($data['featured']) ? 1 : 0;
        $sanitized_data['priority'] = isset($data['priority']) ? (int)$data['priority'] : 0;
        $sanitized_data['created_by'] = $_SESSION['admin_id'] ?? null;
        
        try {
            $this->db->beginTransaction();
            
            // Build insert query
            $columns = array_keys($sanitized_data);
            $placeholders = str_repeat('?,', count($columns) - 1) . '?';
            $types = str_repeat('s', count($columns));
            
            $query = "INSERT INTO doctors (" . implode(', ', $columns) . ", created_at) 
                      VALUES ($placeholders, NOW())";
            
            $stmt = $this->db->executeQuery($query, $types, array_values($sanitized_data));
            $doctor_id = $this->db->getLastInsertId();
            
            $this->db->commit();
            
            Logger::log('DOCTOR_CREATED', 'doctors', $doctor_id, null, $sanitized_data);
            
            return $doctor_id;
            
        } catch (Exception $e) {
            $this->db->rollback();
            // Clean up uploaded files on error
            foreach ($file_paths as $path) {
                if ($path) FileUpload::deleteFile($path);
            }
            throw $e;
        }
    }
    
    /**
     * Update doctor
     */
    public function updateDoctor($id, $data, $files = []) {
        // Get existing doctor
        $existing = $this->getDoctor($id);
        if (!$existing) {
            throw new Exception('Doctor not found');
        }
        
        // Validate data
        $validation_rules = [
            'name' => ['required' => true, 'max_length' => 100],
            'email' => ['type' => 'email', 'max_length' => 100],
            'phone' => ['type' => 'phone', 'max_length' => 20],
            'url_slug' => ['type' => 'slug', 'max_length' => 100],
            'website' => ['type' => 'url', 'max_length' => 255]
        ];
        
        $errors = Security::validateInput($data, $validation_rules);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . implode(', ', $errors));
        }
        
        // Check slug uniqueness (excluding current record)
        if (!empty($data['url_slug']) && $data['url_slug'] !== $existing['url_slug']) {
            if ($this->isSlugExists($data['url_slug'], $id)) {
                throw new Exception('URL slug already exists');
            }
        }
        
        // Handle file uploads
        $file_paths = $this->handleFileUploads($files);
        
        // Prepare update data
        $sanitized_data = [];
        $fields = [
            'url_slug', 'name', 'designation', 'company_name', 'phone', 'whatsapp',
            'email', 'website', 'address', 'about_company', 'year_established',
            'nature_of_business', 'about_description', 'paytm_number', 'phonepe_number',
            'googlepay_number', 'bank_name', 'account_holder', 'account_number',
            'account_type', 'ifsc_code', 'linkedin_url', 'facebook_url',
            'twitter_url', 'instagram_url', 'theme_color', 'seo_title',
            'seo_description', 'seo_keywords'
        ];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $sanitized_data[$field] = Security::sanitizeInput($data[$field]);
            }
        }
        
        // Handle file updates
        $file_fields = ['profile_photo', 'company_logo', 'paytm_qr', 'googlepay_qr', 'phonepe_qr'];
        foreach ($file_fields as $field) {
            if (isset($file_paths[$field])) {
                // Delete old file
                if ($existing[$field]) {
                    FileUpload::deleteFile($existing[$field]);
                }
                $sanitized_data[$field] = $file_paths[$field];
            }
        }
        
        // Add metadata
        if (isset($data['is_active'])) {
            $sanitized_data['is_active'] = $data['is_active'] ? 1 : 0;
        }
        if (isset($data['featured'])) {
            $sanitized_data['featured'] = $data['featured'] ? 1 : 0;
        }
        if (isset($data['priority'])) {
            $sanitized_data['priority'] = (int)$data['priority'];
        }
        $sanitized_data['updated_by'] = $_SESSION['admin_id'] ?? null;
        
        try {
            $this->db->beginTransaction();
            
            // Build update query
            $set_clauses = [];
            $params = [];
            $types = '';
            
            foreach ($sanitized_data as $key => $value) {
                $set_clauses[] = "$key = ?";
                $params[] = $value;
                $types .= 's';
            }
            
            $params[] = $id;
            $types .= 'i';
            
            $query = "UPDATE doctors SET " . implode(', ', $set_clauses) . ", updated_at = NOW() WHERE id = ?";
            
            $stmt = $this->db->executeQuery($query, $types, $params);
            
            if ($this->db->getAffectedRows() === 0) {
                throw new Exception('No changes made or doctor not found');
            }
            
            $this->db->commit();
            
            Logger::log('DOCTOR_UPDATED', 'doctors', $id, $existing, $sanitized_data);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            // Clean up uploaded files on error
            foreach ($file_paths as $path) {
                if ($path) FileUpload::deleteFile($path);
            }
            throw $e;
        }
    }
    
    /**
     * Delete doctor
     */
    public function deleteDoctor($id) {
        $doctor = $this->getDoctor($id);
        if (!$doctor) {
            throw new Exception('Doctor not found');
        }
        
        try {
            $this->db->beginTransaction();
            
            // Delete associated files
            $file_fields = ['profile_photo', 'company_logo', 'paytm_qr', 'googlepay_qr', 'phonepe_qr'];
            foreach ($file_fields as $field) {
                if ($doctor[$field]) {
                    FileUpload::deleteFile($doctor[$field]);
                }
            }
            
            // Delete from database (cascade will handle related records)
            $stmt = $this->db->executeQuery("DELETE FROM doctors WHERE id = ?", 'i', [$id]);
            
            if ($this->db->getAffectedRows() === 0) {
                throw new Exception('Doctor not found');
            }
            
            $this->db->commit();
            
            Logger::log('DOCTOR_DELETED', 'doctors', $id, $doctor, null);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Toggle doctor active status
     */
    public function toggleStatus($id) {
        $stmt = $this->db->executeQuery(
            "UPDATE doctors SET is_active = NOT is_active, updated_by = ?, updated_at = NOW() WHERE id = ?",
            'ii',
            [$_SESSION['admin_id'] ?? null, $id]
        );
        
        if ($this->db->getAffectedRows() === 0) {
            throw new Exception('Doctor not found');
        }
        
        $doctor = $this->getDoctor($id);
        Logger::log('DOCTOR_STATUS_TOGGLED', 'doctors', $id, null, ['is_active' => $doctor['is_active']]);
        
        return $doctor['is_active'];
    }
    
    /**
     * Check if URL slug exists
     */
    private function isSlugExists($slug, $exclude_id = null) {
        $query = "SELECT id FROM doctors WHERE url_slug = ?";
        $params = [$slug];
        $types = 's';
        
        if ($exclude_id) {
            $query .= " AND id != ?";
            $params[] = $exclude_id;
            $types .= 'i';
        }
        
        $stmt = $this->db->executeQuery($query, $types, $params);
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    }
    
    /**
     * Handle file uploads
     */
    private function handleFileUploads($files) {
        $file_paths = [];
        
        $upload_configs = [
            'profile_photo' => ['folder' => 'profiles', 'types' => ALLOWED_IMAGE_TYPES],
            'company_logo' => ['folder' => 'logos', 'types' => ALLOWED_IMAGE_TYPES],
            'paytm_qr' => ['folder' => 'qr', 'types' => ALLOWED_IMAGE_TYPES],
            'googlepay_qr' => ['folder' => 'qr', 'types' => ALLOWED_IMAGE_TYPES],
            'phonepe_qr' => ['folder' => 'qr', 'types' => ALLOWED_IMAGE_TYPES]
        ];
        
        foreach ($upload_configs as $field => $config) {
            if (isset($files[$field]) && !empty($files[$field]['name'])) {
                try {
                    $file_paths[$field] = FileUpload::uploadFile(
                        $files[$field], 
                        $config['folder'], 
                        $config['types']
                    );
                } catch (Exception $e) {
                    throw new Exception("File upload failed for {$field}: " . $e->getMessage());
                }
            }
        }
        
        return $file_paths;
    }
    
    /**
     * Get doctor statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total doctors
        $stmt = $this->db->executeQuery("SELECT COUNT(*) as total FROM doctors");
        $result = $stmt->get_result();
        $stats['total_doctors'] = $result->fetch_assoc()['total'];
        
        // Active doctors
        $stmt = $this->db->executeQuery("SELECT COUNT(*) as total FROM doctors WHERE is_active = 1");
        $result = $stmt->get_result();
        $stats['active_doctors'] = $result->fetch_assoc()['total'];
        
        // Total views
        $stmt = $this->db->executeQuery("SELECT SUM(views) as total FROM doctors");
        $result = $stmt->get_result();
        $stats['total_views'] = $result->fetch_assoc()['total'] ?: 0;
        
        // Featured doctors
        $stmt = $this->db->executeQuery("SELECT COUNT(*) as total FROM doctors WHERE featured = 1");
        $result = $stmt->get_result();
        $stats['featured_doctors'] = $result->fetch_assoc()['total'];
        
        return $stats;
    }
    
    /**
     * Get popular doctors
     */
    public function getPopularDoctors($limit = 5) {
        $stmt = $this->db->executeQuery(
            "SELECT id, name, views, url_slug FROM doctors 
             WHERE is_active = 1 ORDER BY views DESC LIMIT ?",
            'i',
            [$limit]
        );
        
        $result = $stmt->get_result();
        $doctors = [];
        
        while ($row = $result->fetch_assoc()) {
            $doctors[] = $row;
        }
        
        return $doctors;
    }
    
    /**
     * Search doctors
     */
    public function searchDoctors($query, $limit = 10) {
        $search_term = '%' . $query . '%';
        
        $stmt = $this->db->executeQuery(
            "SELECT id, name, email, phone, url_slug, designation, company_name
             FROM doctors 
             WHERE (name LIKE ? OR email LIKE ? OR phone LIKE ? OR company_name LIKE ?)
             AND is_active = 1
             ORDER BY 
                CASE 
                    WHEN name LIKE ? THEN 1
                    WHEN company_name LIKE ? THEN 2
                    WHEN email LIKE ? THEN 3
                    ELSE 4
                END
             LIMIT ?",
            'sssssssi',
            [$search_term, $search_term, $search_term, $search_term, 
             $search_term, $search_term, $search_term, $limit]
        );
        
        $result = $stmt->get_result();
        $doctors = [];
        
        while ($row = $result->fetch_assoc()) {
            $doctors[] = $row;
        }
        
        return $doctors;
    }
}
?>
