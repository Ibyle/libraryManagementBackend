<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/php/logs/php_error_log');

try {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "elibrary";

    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'OPTIONS') {
        exit(0);
    }

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            // Fetch single material
            $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
            if ($id === false) {
                echo json_encode(['error' => 'Invalid material ID']);
                exit;
            }
            $stmt = $conn->prepare("SELECT id, title, description, facilitator, type, file_path, thumbnail_path AS thumbnail, created_at AS dateAdded 
                                   FROM materials WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $material = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($material) {
                echo json_encode($material);
            } else {
                echo json_encode(['error' => 'Material not found']);
            }
        } else {
            // Fetch all materials
            $stmt = $conn->prepare("SELECT id, title, description, facilitator, type, thumbnail_path AS thumbnail, created_at AS dateAdded 
                                   FROM materials");
            $stmt->execute();
            $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($materials);
        }
    } elseif ($method === 'POST') {
        error_log("POST request received: " . print_r($_POST, true));
        error_log("FILES: " . print_r($_FILES, true));

        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $facilitator = $_POST['facilitator'] ?? '';
        $type = $_POST['type'] ?? '';

        if (empty($title) || empty($description) || empty($facilitator) || empty($type)) {
            echo json_encode(['error' => 'Missing required fields']);
            exit;
        }

        $validTypes = ['PDF', 'Word', 'Video', 'Slides'];
        if (!in_array($type, $validTypes)) {
            echo json_encode(['error' => 'Invalid material type']);
            exit;
        }

        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = [
                'PDF' => ['application/pdf'],
                'Word' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                'Video' => ['video/mp4', 'video/quicktime'],
                'Slides' => ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            ];
            $fileType = $_FILES['file']['type'];
            if (!in_array($fileType, $allowedTypes[$type])) {
                echo json_encode(['error' => 'Invalid file type for ' . $type]);
                exit;
            }
            $maxSize = ($type === 'Video') ? 500 * 1024 * 1024 : 50 * 1024 * 1024;
            if ($_FILES['file']['size'] > $maxSize) {
                echo json_encode(['error' => 'File size exceeds limit']);
                exit;
            }
            $uploadDir = 'Uploads/materials/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = basename($_FILES['file']['name']);
            $filePath = $uploadDir . time() . '_' . $fileName;
            if (!move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
                echo json_encode(['error' => 'Failed to upload file']);
                exit;
            }
        } else {
            $uploadError = $_FILES['file']['error'] ?? 'No file provided';
            echo json_encode(['error' => 'File upload error: ' . $uploadError]);
            exit;
        }

        $thumbnailPath = null;
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $thumbnailType = $_FILES['thumbnail']['type'];
            if (!in_array($thumbnailType, $allowedImageTypes)) {
                echo json_encode(['error' => 'Invalid thumbnail type']);
                exit;
            }
            if ($_FILES['thumbnail']['size'] > 5 * 1024 * 1024) {
                echo json_encode(['error' => 'Thumbnail size exceeds 5MB']);
                exit;
            }
            $uploadDir = 'Uploads/thumbnails/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $thumbnailName = basename($_FILES['thumbnail']['name']);
            $thumbnailPath = $uploadDir . time() . '_' . $thumbnailName;
            if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumbnailPath)) {
                echo json_encode(['error' => 'Failed to upload thumbnail']);
                exit;
            }
        } elseif (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
            echo json_encode(['error' => 'Thumbnail upload error: ' . $_FILES['thumbnail']['error']]);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO materials (title, description, facilitator, type, file_path, thumbnail_path, created_at) 
                               VALUES (:title, :description, :facilitator, :type, :file_path, :thumbnail_path, NOW())");
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':facilitator', $facilitator);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':file_path', $filePath);
        $stmt->bindParam(':thumbnail_path', $thumbnailPath);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Material added successfully']);
        } else {
            echo json_encode(['error' => 'Failed to insert into database']);
        }
    } elseif ($method === 'PUT') {
        parse_str(file_get_contents("php://input"), $putData);
        error_log("PUT request received: " . print_r($putData, true));
        error_log("FILES: " . print_r($_FILES, true));

        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if ($id === false) {
            echo json_encode(['error' => 'Invalid material ID']);
            exit;
        }

        $title = $putData['title'] ?? '';
        $description = $putData['description'] ?? '';
        $facilitator = $putData['facilitator'] ?? '';
        $type = $putData['type'] ?? '';

        if (empty($title) || empty($description) || empty($facilitator) || empty($type)) {
            echo json_encode(['error' => 'Missing required fields']);
            exit;
        }

        $validTypes = ['PDF', 'Word', 'Video', 'Slides'];
        if (!in_array($type, $validTypes)) {
            echo json_encode(['error' => 'Invalid material type']);
            exit;
        }

        // Fetch existing material to preserve file paths if not updated
        $stmt = $conn->prepare("SELECT file_path, thumbnail_path FROM materials WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $material = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$material) {
            echo json_encode(['error' => 'Material not found']);
            exit;
        }

        $filePath = $material['file_path'];
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = [
                'PDF' => ['application/pdf'],
                'Word' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                'Video' => ['video/mp4', 'video/quicktime'],
                'Slides' => ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            ];
            $fileType = $_FILES['file']['type'];
            if (!in_array($fileType, $allowedTypes[$type])) {
                echo json_encode(['error' => 'Invalid file type for ' . $type]);
                exit;
            }
            $maxSize = ($type === 'Video') ? 500 * 1024 * 1024 : 50 * 1024 * 1024;
            if ($_FILES['file']['size'] > $maxSize) {
                echo json_encode(['error' => 'File size exceeds limit']);
                exit;
            }
            $uploadDir = 'Uploads/materials/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = basename($_FILES['file']['name']);
            $filePath = $uploadDir . time() . '_' . $fileName;
            if (!move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
                echo json_encode(['error' => 'Failed to upload file']);
                exit;
            }
            // Delete old file if it exists
            if (file_exists($material['file_path'])) {
                unlink($material['file_path']);
            }
        }

        $thumbnailPath = $material['thumbnail_path'];
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $thumbnailType = $_FILES['thumbnail']['type'];
            if (!in_array($thumbnailType, $allowedImageTypes)) {
                echo json_encode(['error' => 'Invalid thumbnail type']);
                exit;
            }
            if ($_FILES['thumbnail']['size'] > 5 * 1024 * 1024) {
                echo json_encode(['error' => 'Thumbnail size exceeds 5MB']);
                exit;
            }
            $uploadDir = 'Uploads/thumbnails/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $thumbnailName = basename($_FILES['thumbnail']['name']);
            $thumbnailPath = $uploadDir . time() . '_' . $thumbnailName;
            if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumbnailPath)) {
                echo json_encode(['error' => 'Failed to upload thumbnail']);
                exit;
            }
            // Delete old thumbnail if it exists
            if ($material['thumbnail_path'] && file_exists($material['thumbnail_path'])) {
                unlink($material['thumbnail_path']);
            }
        } elseif (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
            echo json_encode(['error' => 'Thumbnail upload error: ' . $_FILES['thumbnail']['error']]);
            exit;
        }

        $stmt = $conn->prepare("UPDATE materials SET title = :title, description = :description, 
                               facilitator = :facilitator, type = :type, file_path = :file_path, 
                               thumbnail_path = :thumbnail_path WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':facilitator', $facilitator);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':file_path', $filePath);
        $stmt->bindParam(':thumbnail_path', $thumbnailPath);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Material updated successfully']);
        } else {
            echo json_encode(['error' => 'Failed to update material']);
        }
    } elseif ($method === 'DELETE') {
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if ($id === false) {
            echo json_encode(['error' => 'Invalid material ID']);
            exit;
        }

        // Fetch material to delete files
        $stmt = $conn->prepare("SELECT file_path, thumbnail_path FROM materials WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $material = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$material) {
            echo json_encode(['error' => 'Material not found']);
            exit;
        }

        // Delete files
        if (file_exists($material['file_path'])) {
            unlink($material['file_path']);
        }
        if ($material['thumbnail_path'] && file_exists($material['thumbnail_path'])) {
            unlink($material['thumbnail_path']);
        }

        $stmt = $conn->prepare("DELETE FROM materials WHERE id = :id");
        $stmt->bindParam(':id', $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Material deleted successfully']);
        } else {
            echo json_encode(['error' => 'Failed to delete material']);
        }
    } else {
        echo json_encode(['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    error_log("Exception in adminMaterial.php: " . $e->getMessage());
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

$conn = null;
?>