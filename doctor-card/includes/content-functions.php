<?php
/**
 * Content Management System
 * Handles services, gallery, videos, documents, and service lists
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

class ContentManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // ========== SERVICES MANAGEMENT ==========
    
    /**
     * Get services for a doctor
     */
    public function getServices($doctor_id, $active_only = false) {
        $query = "SELECT * FROM services WHERE doctor_id = ?";
        if ($active_only) {
            $query .= " AND is_featured = 1";
        }
        $query .= " ORDER BY display_order ASC, id DESC";
        
        $stmt = $this->db->executeQuery($query, 'i', [$doctor_id]);
        $result = $stmt->get_result();
        $services = [];
        
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
        
        return $services;
    }
    
    /**
     * Add new service
     */
    public function addService($doctor_id, $data, $image_file = null) {
        // Validate input
        $validation_rules = [
            'title' => ['required' => true, 'max_length' => 200],
            'description' => ['max_length' => 1000],
            'price' => ['max_length' => 100]
        ];
        
        $errors = Security::validateInput($data, $validation_rules);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . implode(', ', $errors));
        }
        
        // Handle image upload
        $image_path = null;
        if ($image_file && !empty($image_file['name'])) {
            $image_path = FileUpload::uploadFile($image_file, 'services', ALLOWED_IMAGE_TYPES);
        }
        
        // Prepare data
        $service_data = [
            'doctor_id' => (int)$doctor_id,
            'title' => Security::sanitizeInput($data['title']),
            'description' => Security::sanitizeInput($data['description'], 'html'),
            'price' => Security::sanitizeInput($data['price']),
            'image' => $image_path,
            'is_featured' => isset($data['is_featured']) ? 1 : 0,
            'display_order' => isset($data['display_order']) ? (int)$data['display_order'] : 0
        ];
        
        try {
            $this->db->beginTransaction();
            
            $query = "INSERT INTO services (doctor_id, title, description, price, image, is_featured, display_order, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->db->executeQuery(
                $query,
                'issssii',
                array_values($service_data)
            );
            
            $service_id = $this->db->getLastInsertId();
            
            $this->db->commit();
            
            Logger::log('SERVICE_CREATED', 'services', $service_id, null, $service_data);
            
            return $service_id;
            
        } catch (Exception $e) {
            $this->db->rollback();
            if ($image_path) {
                FileUpload::deleteFile($image_path);
            }
            throw $e;
        }
    }
    
    /**
     * Delete service
     */
    public function deleteService($id) {
        $stmt = $this->db->executeQuery("SELECT * FROM services WHERE id = ?", 'i', [$id]);
        $result = $stmt->get_result();
        $service = $result->fetch_assoc();
        
        if (!$service) {
            throw new Exception('Service not found');
        }
        
        try {
            $this->db->beginTransaction();
            
            // Delete image file
            if ($service['image']) {
                FileUpload::deleteFile($service['image']);
            }
            
            // Delete from database
            $stmt = $this->db->executeQuery("DELETE FROM services WHERE id = ?", 'i', [$id]);
            
            if ($this->db->getAffectedRows() === 0) {
                throw new Exception('Service not found');
            }
            
            $this->db->commit();
            
            Logger::log('SERVICE_DELETED', 'services', $id, $service, null);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    // ========== GALLERY MANAGEMENT ==========
    
    /**
     * Get gallery images for a doctor
     */
    public function getGalleryImages($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT * FROM gallery_images WHERE doctor_id = ? ORDER BY display_order ASC, id DESC",
            'i',
            [$doctor_id]
        );
        
        $result = $stmt->get_result();
        $images = [];
        
        while ($row = $result->fetch_assoc()) {
            $images[] = $row;
        }
        
        return $images;
    }
    
    /**
     * Add gallery images (multiple)
     */
    public function addGalleryImages($doctor_id, $image_files, $captions = []) {
        $uploaded_images = [];
        $display_order = $this->getNextGalleryOrder($doctor_id);
        
        try {
            $this->db->beginTransaction();
            
            foreach ($image_files['name'] as $key => $filename) {
                if (empty($filename)) continue;
                
                $file = [
                    'name' => $image_files['name'][$key],
                    'type' => $image_files['type'][$key],
                    'tmp_name' => $image_files['tmp_name'][$key],
                    'error' => $image_files['error'][$key],
                    'size' => $image_files['size'][$key]
                ];
                
                $image_path = FileUpload::uploadFile($file, 'gallery', ALLOWED_IMAGE_TYPES);
                $caption = isset($captions[$key]) ? Security::sanitizeInput($captions[$key]) : '';
                $alt_text = $caption ?: pathinfo($filename, PATHINFO_FILENAME);
                
                $query = "INSERT INTO gallery_images (doctor_id, image_path, caption, alt_text, file_size, display_order, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, NOW())";
                
                $stmt = $this->db->executeQuery(
                    $query,
                    'isssii',
                    [$doctor_id, $image_path, $caption, $alt_text, $file['size'], $display_order]
                );
                
                $image_id = $this->db->getLastInsertId();
                $uploaded_images[] = [
                    'id' => $image_id,
                    'path' => $image_path,
                    'caption' => $caption
                ];
                
                $display_order++;
            }
            
            $this->db->commit();
            
            Logger::log('GALLERY_IMAGES_ADDED', 'gallery_images', null, null, [
                'doctor_id' => $doctor_id,
                'images_count' => count($uploaded_images)
            ]);
            
            return $uploaded_images;
            
        } catch (Exception $e) {
            $this->db->rollback();
            
            // Clean up uploaded files
            foreach ($uploaded_images as $img) {
                FileUpload::deleteFile($img['path']);
            }
            
            throw $e;
        }
    }
    
    /**
     * Delete gallery image
     */
    public function deleteGalleryImage($id) {
        $stmt = $this->db->executeQuery("SELECT * FROM gallery_images WHERE id = ?", 'i', [$id]);
        $result = $stmt->get_result();
        $image = $result->fetch_assoc();
        
        if (!$image) {
            throw new Exception('Image not found');
        }
        
        try {
            $this->db->beginTransaction();
            
            // Delete file
            FileUpload::deleteFile($image['image_path']);
            
            // Delete from database
            $stmt = $this->db->executeQuery("DELETE FROM gallery_images WHERE id = ?", 'i', [$id]);
            
            $this->db->commit();
            
            Logger::log('GALLERY_IMAGE_DELETED', 'gallery_images', $id, $image, null);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    // ========== VIDEOS MANAGEMENT ==========
    
    /**
     * Get videos for a doctor
     */
    public function getVideos($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT * FROM videos WHERE doctor_id = ? ORDER BY display_order ASC, id DESC",
            'i',
            [$doctor_id]
        );
        
        $result = $stmt->get_result();
        $videos = [];
        
        while ($row = $result->fetch_assoc()) {
            $videos[] = $row;
        }
        
        return $videos;
    }
    
    /**
     * Add video
     */
    public function addVideo($doctor_id, $data) {
        // Validate input
        $validation_rules = [
            'youtube_url' => ['required' => true, 'type' => 'url'],
            'title' => ['max_length' => 255],
            'description' => ['max_length' => 500]
        ];
        
        $errors = Security::validateInput($data, $validation_rules);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . implode(', ', $errors));
        }
        
        // Extract YouTube video ID
        $video_id = getYouTubeVideoId($data['youtube_url']);
        if (!$video_id) {
            throw new Exception('Invalid YouTube URL');
        }
        
        // Prepare data
        $video_data = [
            'doctor_id' => (int)$doctor_id,
            'youtube_url' => Security::sanitizeInput($data['youtube_url'], 'url'),
            'video_id' => $video_id,
            'title' => Security::sanitizeInput($data['title']),
            'description' => Security::sanitizeInput($data['description'], 'html'),
            'thumbnail' => "https://img.youtube.com/vi/{$video_id}/maxresdefault.jpg",
            'display_order' => isset($data['display_order']) ? (int)$data['display_order'] : $this->getNextVideoOrder($doctor_id)
        ];
        
        $query = "INSERT INTO videos (doctor_id, youtube_url, video_id, title, description, thumbnail, display_order, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->db->executeQuery(
            $query,
            'isssssi',
            array_values($video_data)
        );
        
        $video_id_new = $this->db->getLastInsertId();
        
        Logger::log('VIDEO_ADDED', 'videos', $video_id_new, null, $video_data);
        
        return $video_id_new;
    }
    
    /**
     * Delete video
     */
    public function deleteVideo($id) {
        $stmt = $this->db->executeQuery("SELECT * FROM videos WHERE id = ?", 'i', [$id]);
        $result = $stmt->get_result();
        $video = $result->fetch_assoc();
        
        if (!$video) {
            throw new Exception('Video not found');
        }
        
        $stmt = $this->db->executeQuery("DELETE FROM videos WHERE id = ?", 'i', [$id]);
        
        if ($this->db->getAffectedRows() === 0) {
            throw new Exception('Video not found');
        }
        
        Logger::log('VIDEO_DELETED', 'videos', $id, $video, null);
        
        return true;
    }
    
    // ========== DOCUMENTS MANAGEMENT ==========
    
    /**
     * Get documents for a doctor
     */
    public function getDocuments($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT * FROM documents WHERE doctor_id = ? ORDER BY display_order ASC, id DESC",
            'i',
            [$doctor_id]
        );
        
        $result = $stmt->get_result();
        $documents = [];
        
        while ($row = $result->fetch_assoc()) {
            $documents[] = $row;
        }
        
        return $documents;
    }
    
    /**
     * Add document
     */
    public function addDocument($doctor_id, $file, $description = '') {
        if (!$file || empty($file['name'])) {
            throw new Exception('Document file is required');
        }
        
        $file_path = FileUpload::uploadFile($file, 'documents', ALLOWED_DOCUMENT_TYPES);
        
        $document_data = [
            'doctor_id' => (int)$doctor_id,
            'file_path' => $file_path,
            'file_name' => Security::sanitizeInput($file['name']),
            'file_size' => $file['size'],
            'file_type' => $file['type'],
            'description' => Security::sanitizeInput($description),
            'display_order' => $this->getNextDocumentOrder($doctor_id)
        ];
        
        try {
            $query = "INSERT INTO documents (doctor_id, file_path, file_name, file_size, file_type, description, display_order, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $stmt = $this->db->executeQuery(
                $query,
                'issiissi',
                array_values($document_data)
            );
            
            $document_id = $this->db->getLastInsertId();
            
            Logger::log('DOCUMENT_ADDED', 'documents', $document_id, null, $document_data);
            
            return $document_id;
            
        } catch (Exception $e) {
            FileUpload::deleteFile($file_path);
            throw $e;
        }
    }
    
    /**
     * Delete document
     */
    public function deleteDocument($id) {
        $stmt = $this->db->executeQuery("SELECT * FROM documents WHERE id = ?", 'i', [$id]);
        $result = $stmt->get_result();
        $document = $result->fetch_assoc();
        
        if (!$document) {
            throw new Exception('Document not found');
        }
        
        try {
            $this->db->beginTransaction();
            
            // Delete file
            FileUpload::deleteFile($document['file_path']);
            
            // Delete from database
            $stmt = $this->db->executeQuery("DELETE FROM documents WHERE id = ?", 'i', [$id]);
            
            $this->db->commit();
            
            Logger::log('DOCUMENT_DELETED', 'documents', $id, $document, null);
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    // ========== SERVICE LIST MANAGEMENT ==========
    
    /**
     * Get service list items for a doctor
     */
    public function getServiceList($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT * FROM service_list WHERE doctor_id = ? ORDER BY display_order ASC, id DESC",
            'i',
            [$doctor_id]
        );
        
        $result = $stmt->get_result();
        $items = [];
        
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        
        return $items;
    }
    
    /**
     * Add service list item
     */
    public function addServiceListItem($doctor_id, $item_text, $icon = '', $display_order = null) {
        if (empty($item_text)) {
            throw new Exception('Item text is required');
        }
        
        $data = [
            'doctor_id' => (int)$doctor_id,
            'item_text' => Security::sanitizeInput($item_text),
            'icon' => Security::sanitizeInput($icon),
            'display_order' => $display_order ?? $this->getNextServiceListOrder($doctor_id)
        ];
        
        $query = "INSERT INTO service_list (doctor_id, item_text, icon, display_order, created_at) 
                  VALUES (?, ?, ?, ?, NOW())";
        
        $stmt = $this->db->executeQuery(
            $query,
            'issi',
            array_values($data)
        );
        
        $item_id = $this->db->getLastInsertId();
        
        Logger::log('SERVICE_LIST_ITEM_ADDED', 'service_list', $item_id, null, $data);
        
        return $item_id;
    }
    
    /**
     * Delete service list item
     */
    public function deleteServiceListItem($id) {
        $stmt = $this->db->executeQuery("SELECT * FROM service_list WHERE id = ?", 'i', [$id]);
        $result = $stmt->get_result();
        $item = $result->fetch_assoc();
        
        if (!$item) {
            throw new Exception('Service list item not found');
        }
        
        $stmt = $this->db->executeQuery("DELETE FROM service_list WHERE id = ?", 'i', [$id]);
        
        Logger::log('SERVICE_LIST_ITEM_DELETED', 'service_list', $id, $item, null);
        
        return true;
    }
    
    // ========== UTILITY METHODS ==========
    
    /**
     * Get next display order for gallery
     */
    private function getNextGalleryOrder($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT MAX(display_order) as max_order FROM gallery_images WHERE doctor_id = ?",
            'i',
            [$doctor_id]
        );
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return ($row['max_order'] ?? 0) + 1;
    }
    
    /**
     * Get next display order for videos
     */
    private function getNextVideoOrder($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT MAX(display_order) as max_order FROM videos WHERE doctor_id = ?",
            'i',
            [$doctor_id]
        );
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return ($row['max_order'] ?? 0) + 1;
    }
    
    /**
     * Get next display order for documents
     */
    private function getNextDocumentOrder($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT MAX(display_order) as max_order FROM documents WHERE doctor_id = ?",
            'i',
            [$doctor_id]
        );
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return ($row['max_order'] ?? 0) + 1;
    }
    
    /**
     * Get next display order for service list
     */
    private function getNextServiceListOrder($doctor_id) {
        $stmt = $this->db->executeQuery(
            "SELECT MAX(display_order) as max_order FROM service_list WHERE doctor_id = ?",
            'i',
            [$doctor_id]
        );
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return ($row['max_order'] ?? 0) + 1;
    }
    
    /**
     * Get complete content for a doctor (for card display)
     */
    public function getDoctorContent($doctor_id) {
        return [
            'services' => $this->getServices($doctor_id),
            'service_list' => $this->getServiceList($doctor_id),
            'gallery' => $this->getGalleryImages($doctor_id),
            'videos' => $this->getVideos($doctor_id),
            'documents' => $this->getDocuments($doctor_id)
        ];
    }
}
?>
