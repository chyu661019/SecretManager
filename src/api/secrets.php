<?php
require_once '../config/database.php';
require_once '../models/Secret.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGetSecrets($db);
            break;
        case 'POST':
            handleCreateSecret($db);
            break;
        case 'PUT':
            handleUpdateSecret($db);
            break;
        case 'DELETE':
            handleDeleteSecret($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function handleGetSecrets($db) {
    // Check for duplicate name check
    if (isset($_GET['check_name'])) {
        checkDuplicateName($db, $_GET['check_name']);
        return;
    }
    
    if (isset($_GET['id'])) {
        getSingleSecret($db, $_GET['id']);
    } else {
        getAllSecrets($db);
    }
}

function checkDuplicateName($db, $name) {
    $query = "SELECT COUNT(*) as count FROM secrets WHERE secret_name = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$name]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'exists' => $result['count'] > 0
    ]);
}

function getAllSecrets($db) {
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(1, min(100, intval($_GET['limit']))) : 10;
    $offset = ($page - 1) * $limit;
    
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'updated_desc';
    
    // Build WHERE clause for search
    $whereClause = '';
    $params = [];
    
    if (!empty($search)) {
        $whereClause = 'WHERE (s.secret_name LIKE ? OR s.secret_description LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = [$searchTerm, $searchTerm];
    }
    
    // Build ORDER BY clause
    $orderClause = 'ORDER BY ';
    switch ($sort) {
        case 'name_asc':
            $orderClause .= 's.secret_name ASC';
            break;
        case 'name_desc':
            $orderClause .= 's.secret_name DESC';
            break;
        case 'created_asc':
            $orderClause .= 's.created_at ASC';
            break;
        case 'created_desc':
            $orderClause .= 's.created_at DESC';
            break;
        case 'updated_asc':
            $orderClause .= 's.updated_at ASC';
            break;
        case 'updated_desc':
        default:
            $orderClause .= 's.updated_at DESC';
            break;
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(DISTINCT s.id) as total 
                   FROM secrets s 
                   $whereClause";
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalRecords / $limit);
    
    // Get secrets with item count
    $query = "SELECT s.*, COUNT(si.id) as items_count 
              FROM secrets s 
              LEFT JOIN secret_items si ON s.id = si.secret_id 
              $whereClause 
              GROUP BY s.id 
              $orderClause 
              LIMIT ?, ?";
    
    $params[] = $offset;
    $params[] = $limit;
    
    $stmt = $db->prepare($query);
    
    // Bind parameters with correct types
    $paramIndex = 1;
    foreach ($params as $i => $param) {
        if ($i >= count($params) - 2) {
            // Last two parameters are LIMIT values, bind as integers
            $stmt->bindValue($paramIndex, (int)$param, PDO::PARAM_INT);
        } else {
            // Other parameters are strings
            $stmt->bindValue($paramIndex, $param, PDO::PARAM_STR);
        }
        $paramIndex++;
    }
    
    $stmt->execute();
    $secrets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Map database column names to expected field names
    $mappedSecrets = array_map(function($secret) {
        return [
            'id' => $secret['id'],
            'name' => $secret['secret_name'],
            'description' => $secret['secret_description'],
            'created_at' => $secret['created_at'],
            'updated_at' => $secret['updated_at'],
            'items_count' => $secret['items_count']
        ];
    }, $secrets);
    
    echo json_encode([
        'success' => true,
        'data' => $mappedSecrets,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'limit' => $limit
        ]
    ]);
}

function getSingleSecret($db, $id) {
    $secret = new Secret($db);
    $secret->id = $id;
    
    if ($secret->readOne()) {
        $secretData = [
            'id' => $secret->id,
            'name' => $secret->name,
            'description' => $secret->description,
            'created_at' => $secret->created_at,
            'updated_at' => $secret->updated_at,
            'items' => $secret->getSecretItems()
        ];
        
        echo json_encode([
            'success' => true,
            'data' => $secretData
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Secret not found'
        ]);
    }
}

function handleCreateSecret($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        return;
    }
    
    $name = $input['name'] ?? null;
    $description = $input['description'] ?? '';
    $items = $input['items'] ?? [];
    
    if (!$name) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret name is required']);
        return;
    }
    
    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'At least one secret item is required']);
        return;
    }
    
    // Check for duplicate name
    $checkQuery = "SELECT COUNT(*) as count FROM secrets WHERE secret_name = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$name]);
    if ($checkStmt->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret name already exists']);
        return;
    }
    
    $db->beginTransaction();
    
    try {
        $secret = new Secret($db);
        $secret->name = $name;
        $secret->description = $description;
        
        if ($secret->create()) {
            // Add secret items
            foreach ($items as $item) {
                $key = $item['key'] ?? null;
                $value = $item['value'] ?? null;
                $isPasswordProtected = $item['is_password_protected'] ?? false;
                
                if (!$key || !$value) {
                    throw new Exception('All secret items must have key and value');
                }
                
                $secret->addSecretItem($key, $value, $isPasswordProtected);
            }
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Secret created successfully',
                'id' => $secret->id
            ]);
        } else {
            throw new Exception('Failed to create secret');
        }
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleUpdateSecret($db) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret ID is required']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        return;
    }
    
    // Check if this is a rename operation
    if (isset($input['action']) && $input['action'] === 'rename') {
        handleRenameSecret($db, $id, $input['name']);
        return;
    }
    
    // Regular update operation
    $name = $input['name'] ?? null;
    $description = $input['description'] ?? '';
    $items = $input['items'] ?? [];
    
    if (!$name) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret name is required']);
        return;
    }
    
    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'At least one secret item is required']);
        return;
    }
    
    // Check for duplicate name (excluding current secret)
    $checkQuery = "SELECT COUNT(*) as count FROM secrets WHERE secret_name = ? AND id != ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$name, $id]);
    if ($checkStmt->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret name already exists']);
        return;
    }
    
    $db->beginTransaction();
    
    try {
        $secret = new Secret($db);
        $secret->id = $id;
        
        if (!$secret->readOne()) {
            throw new Exception('Secret not found');
        }
        
        $secret->name = $name;
        $secret->description = $description;
        
        if ($secret->update()) {
            // Delete existing items
            $secret->deleteSecretItems();
            
            // Add new items
            foreach ($items as $item) {
                $key = $item['key'] ?? null;
                $value = $item['value'] ?? null;
                $isPasswordProtected = $item['is_password_protected'] ?? false;
                
                if (!$key || !$value) {
                    throw new Exception('All secret items must have key and value');
                }
                
                $secret->addSecretItem($key, $value, $isPasswordProtected);
            }
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Secret updated successfully'
            ]);
        } else {
            throw new Exception('Failed to update secret');
        }
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleRenameSecret($db, $id, $newName) {
    if (!$newName) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'New name is required']);
        return;
    }
    
    // Check for duplicate name
    $checkQuery = "SELECT COUNT(*) as count FROM secrets WHERE secret_name = ? AND id != ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$newName, $id]);
    if ($checkStmt->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret name already exists']);
        return;
    }
    
    try {
        $secret = new Secret($db);
        $secret->id = $id;
        
        if (!$secret->readOne()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Secret not found']);
            return;
        }
        
        $secret->name = $newName;
        
        if ($secret->update()) {
            echo json_encode([
                'success' => true,
                'message' => 'Secret renamed successfully'
            ]);
        } else {
            throw new Exception('Failed to rename secret');
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteSecret($db) {
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Secret ID is required']);
        return;
    }
    
    try {
        $secret = new Secret($db);
        $secret->id = $id;
        
        if (!$secret->readOne()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Secret not found']);
            return;
        }
        
        $deletedName = $secret->name;
        
        if ($secret->delete()) {
            echo json_encode([
                'success' => true,
                'message' => 'Secret deleted successfully',
                'deleted_name' => $deletedName
            ]);
        } else {
            throw new Exception('Failed to delete secret');
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
