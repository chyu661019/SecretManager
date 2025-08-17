<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Load environment variables
if (file_exists('../.env')) {
    $lines = file('../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Secret.php';

$database = new Database();
$db = $database->getConnection();

$secret = new Secret($db);

$request_method = $_SERVER["REQUEST_METHOD"];

switch($request_method) {
    case 'POST':
        add_secret_item($secret);
        break;
    case 'PUT':
        update_secret_item($secret);
        break;
    case 'DELETE':
        delete_secret_item($secret);
        break;
    default:
        header("HTTP/1.0 405 Method Not Allowed");
        break;
}

function add_secret_item($secret) {
    $data = json_decode(file_get_contents("php://input"));

    if(!empty($data->secret_id) && !empty($data->key) && !empty($data->value)) {
        $secret->id = $data->secret_id;
        
        if($secret->addSecretItem(
            $data->key,
            $data->value,
            $data->is_password_protected ?? false
        )) {
            http_response_code(201);
            echo json_encode(array("message" => "Secret item was added."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to add secret item."));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "Unable to add secret item. Data is incomplete."));
    }
}

function update_secret_item($secret) {
    $data = json_decode(file_get_contents("php://input"));

    if(!empty($data->secret_id) && !empty($data->item_id) && !empty($data->key) && !empty($data->value)) {
        $secret->id = $data->secret_id;
        
        if($secret->updateSecretItem(
            $data->item_id,
            $data->key,
            $data->value,
            $data->is_password_protected ?? false
        )) {
            http_response_code(200);
            echo json_encode(array("message" => "Secret item was updated."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to update secret item."));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "Unable to update secret item. Data is incomplete."));
    }
}

function delete_secret_item($secret) {
    $data = json_decode(file_get_contents("php://input"));

    if(!empty($data->secret_id) && !empty($data->item_id)) {
        $secret->id = $data->secret_id;
        
        if($secret->deleteSecretItem($data->item_id)) {
            http_response_code(200);
            echo json_encode(array("message" => "Secret item was deleted."));
        } else {
            http_response_code(503);
            echo json_encode(array("message" => "Unable to delete secret item."));
        }
    } else {
        http_response_code(400);
        echo json_encode(array("message" => "Unable to delete secret item. Data is incomplete."));
    }
}
?>
