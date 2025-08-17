<?php
class Encryption {
    private $key;
    private $method;

    public function __construct() {
        $this->key = $_ENV['ENCRYPTION_KEY'] ?? 'your-32-character-encryption-key-here-change-this';
        $this->method = $_ENV['ENCRYPTION_METHOD'] ?? 'AES-256-CBC';
    }

    public function encrypt($data) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->method));
        $encrypted = openssl_encrypt($data, $this->method, $this->key, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }

    public function decrypt($data) {
        $decoded = base64_decode($data);
        $parts = explode('::', $decoded, 2);
        
        if (count($parts) !== 2) {
            return $data; // Return original data if not encrypted format
        }
        
        list($encrypted_data, $iv) = $parts;
        return openssl_decrypt($encrypted_data, $this->method, $this->key, 0, $iv);
    }

    public function maskSecret($value, $visibleChars = 4) {
        if (strlen($value) <= $visibleChars) {
            return str_repeat('*', strlen($value));
        }
        
        $masked = str_repeat('*', strlen($value) - $visibleChars);
        return $masked . substr($value, -$visibleChars);
    }
}
?>
