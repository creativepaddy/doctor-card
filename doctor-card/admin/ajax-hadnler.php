<?php
/**
 * AJAX Handler for Additional Admin Features
 * This file handles quick edit operations without page reload
 */

require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';
$db = getDB();

try {
    switch ($action) {
        case 'quick_edit_doctor':
            $stmt = $db->prepare("UPDATE doctors SET name = ?, phone = ?, email = ?, designation = ? WHERE id = ?");
            $result = $stmt->execute([
                $_POST['name'],
                $_POST['phone'],
                $_POST['email'],
                $_POST['designation'],
                $_POST['id']
            ]);
            echo json_encode(['success' => $result]);
            break;
            
        case 'toggle_active':
            $stmt = $db->prepare("UPDATE doctors SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            
            $stmt = $db->prepare("SELECT is_active FROM doctors WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $status = $stmt->fetchColumn();
            
            echo json_encode(['success' => true, 'is_active' => $status]);
            break;
            
        case 'duplicate_doctor':
            // Fetch existing doctor
            $stmt = $db->prepare("SELECT * FROM doctors WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($doctor) {
                unset($doctor['id']);
                $doctor['name'] = $doctor['name'] . ' (Copy)';
                $doctor['url_slug'] = generateSlug($doctor['name']);
                $doctor['views'] = 0;
                
                $columns = array_keys($doctor);
                $values = array_values($doctor);
                
                $sql = "INSERT INTO doctors (" . implode(', ', $columns) . ") VALUES (" . implode(', ', array_fill(0, count($columns), '?')) . ")";
                $stmt = $db->prepare($sql);
                $stmt->execute($values);
                
                $newId = $db->lastInsertId();
                
                // Duplicate services
                $stmt = $db->prepare("SELECT * FROM services WHERE doctor_id = ?");
                $stmt->execute([$_POST['id']]);
                $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($services as $service) {
                    unset($service['id']);
                    $service['doctor_id'] = $newId;
                    
                    $cols = array_keys($service);
                    $vals = array_values($service);
                    $sql = "INSERT INTO services (" . implode(', ', $cols) . ") VALUES (" . implode(', ', array_fill(0, count($cols), '?')) . ")";
                    $stmt = $db->prepare($sql);
                    $stmt->execute($vals);
                }
                
                echo json_encode(['success' => true, 'new_id' => $newId]);
            } else {
                echo json_encode(['success' => false]);
            }
            break;
            
        case 'get_doctor_data':
            $stmt = $db->prepare("SELECT * FROM doctors WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $doctor]);
            break;
            
        case 'bulk_delete':
            $ids = json_decode($_POST['ids'], true);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare("DELETE FROM doctors WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            echo json_encode(['success' => true, 'deleted' => $stmt->rowCount()]);
            break;
            
        case 'reset_views':
            $stmt = $db->prepare("UPDATE doctors SET views = 0 WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            echo json_encode(['success' => true]);
            break;
            
        case 'export_doctor':
            $stmt = $db->prepare("SELECT * FROM doctors WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Include all related data
            $stmt = $db->prepare("SELECT * FROM services WHERE doctor_id = ?");
            $stmt->execute([$_POST['id']]);
            $doctor['services'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $db->prepare("SELECT * FROM gallery_images WHERE doctor_id = ?");
            $stmt->execute([$_POST['id']]);
            $doctor['gallery'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $db->prepare("SELECT * FROM videos WHERE doctor_id = ?");
            $stmt->execute([$_POST['id']]);
            $doctor['videos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $doctor]);
            break;
            
        case 'search_doctors':
            $search = '%' . $_POST['query'] . '%';
            $stmt = $db->prepare("SELECT * FROM doctors WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY name");
            $stmt->execute([$search, $search, $search]);
            $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'doctors' => $doctors]);
            break;
            
        case 'add_service_item':
            $stmt = $db->prepare("INSERT INTO service_list (doctor_id, item_text, display_order) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['doctor_id'], $_POST['item_text'], $_POST['order'] ?? 0]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            break;
            
        case 'update_theme_color':
            $stmt = $db->prepare("UPDATE doctors SET theme_color = ? WHERE id = ?");
            $stmt->execute([$_POST['color'], $_POST['id']]);
            echo json_encode(['success' => true]);
            break;
            
        case 'generate_qr':
            // This would integrate with a QR code library
            $profileUrl = SITE_URL . 'profile.php?id=' . $_POST['slug'];
            // In production, you'd use a QR library here
            echo json_encode(['success' => true, 'url' => $profileUrl]);
            break;
            
        default:
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>