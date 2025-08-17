<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/encryption.php';

class Secret {
    private $conn;
    private $table_name = "secrets";
    private $items_table = "secret_items";
    private $encryption;

    public $id;
    public $name;
    public $description;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
        $this->encryption = new Encryption();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET secret_name=:secret_name, secret_description=:secret_description";

        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));

        $stmt->bindParam(":secret_name", $this->name);
        $stmt->bindParam(":secret_description", $this->description);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    public function read() {
        $query = "SELECT id, secret_name, secret_description, created_at, updated_at 
                  FROM " . $this->table_name . " 
                  ORDER BY updated_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function readOne() {
        $query = "SELECT id, secret_name, secret_description, created_at, updated_at 
                  FROM " . $this->table_name . " 
                  WHERE id = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->name = $row['secret_name'];
            $this->description = $row['secret_description'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET secret_name = :secret_name, secret_description = :secret_description 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(':secret_name', $this->name);
        $stmt->bindParam(':secret_description', $this->description);
        $stmt->bindParam(':id', $this->id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function addSecretItem($key, $value, $isPasswordProtected = false) {
        $query = "INSERT INTO " . $this->items_table . " 
                  SET secret_id=:secret_id, item_key=:item_key, item_value=:item_value, is_password_protected=:is_password_protected";

        $stmt = $this->conn->prepare($query);

        $key = htmlspecialchars(strip_tags($key));
        
        // Encrypt value if password protected
        if($isPasswordProtected) {
            $value = $this->encryption->encrypt($value);
        }

        $stmt->bindParam(":secret_id", $this->id);
        $stmt->bindParam(":item_key", $key);
        $stmt->bindParam(":item_value", $value);
        $stmt->bindParam(":is_password_protected", $isPasswordProtected, PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    public function getSecretItems() {
        $query = "SELECT id, item_key, item_value, is_password_protected, created_at, updated_at 
                  FROM " . $this->items_table . " 
                  WHERE secret_id = ? 
                  ORDER BY created_at ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $items = [];
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $item = [
                'id' => $row['id'],
                'key' => $row['item_key'],
                'is_password_protected' => (bool)$row['is_password_protected'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
            
            if($row['is_password_protected']) {
                // For display, show masked version
                $decrypted = $this->encryption->decrypt($row['item_value']);
                $item['display_value'] = $this->encryption->maskSecret($decrypted);
                $item['actual_value'] = $decrypted; // For copying/editing
            } else {
                $item['display_value'] = $row['item_value'];
                $item['actual_value'] = $row['item_value'];
            }
            
            $items[] = $item;
        }

        return $items;
    }

    public function deleteSecretItems() {
        $query = "DELETE FROM " . $this->items_table . " WHERE secret_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        return $stmt->execute();
    }

    public function updateSecretItem($itemId, $key, $value, $isPasswordProtected = false) {
        $query = "UPDATE " . $this->items_table . " 
                  SET item_key=:item_key, item_value=:item_value, is_password_protected=:is_password_protected 
                  WHERE id=:id AND secret_id=:secret_id";

        $stmt = $this->conn->prepare($query);

        $key = htmlspecialchars(strip_tags($key));
        
        // Encrypt value if password protected
        if($isPasswordProtected) {
            $value = $this->encryption->encrypt($value);
        }

        $stmt->bindParam(":id", $itemId);
        $stmt->bindParam(":secret_id", $this->id);
        $stmt->bindParam(":item_key", $key);
        $stmt->bindParam(":item_value", $value);
        $stmt->bindParam(":is_password_protected", $isPasswordProtected, PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    public function deleteSecretItem($itemId) {
        $query = "DELETE FROM " . $this->items_table . " WHERE id = ? AND secret_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $itemId);
        $stmt->bindParam(2, $this->id);

        return $stmt->execute();
    }
}
?>
