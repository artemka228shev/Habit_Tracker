<?php

require_once __DIR__ . '/../config/database.php';

class User {
    public $id;
    public $username;
    public $email;
    public $password_hash;
    public $created_at;
    
    public static function getById($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        if ($data = $stmt->fetch()) {
            return self::mapToObject($data);
        }
        return null;
    }
    
    public static function getByUsername($username) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($data = $stmt->fetch()) {
            return self::mapToObject($data);
        }
        return null;
    }
    
    public static function getByEmail($email) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($data = $stmt->fetch()) {
            return self::mapToObject($data);
        }
        return null;
    }
    
    public static function emailExists($email): bool {
        return self::getByEmail($email) !== null;
    }
    
    public static function usernameExists($username): bool {
        return self::getByUsername($username) !== null;
    }
    
    public static function authenticate($username, $password) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($data = $stmt->fetch()) {
            if (password_verify($password, $data['password_hash'])) {
                return self::mapToObject($data);
            }
        }
        return null;
    }
    
    public static function create($username, $email, $password) {
        $pdo = Database::getConnection();
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $email, $password_hash])) {
                return self::getById($pdo->lastInsertId());
            }
        } catch (PDOException $e) {
            error_log("Ошибка создания пользователя: " . $e->getMessage());
            return null;
        }
        return null;
    }
    
    private static function mapToObject($data) {
        $user = new User();
        $user->id = $data['id'];
        $user->username = $data['username'];
        $user->email = $data['email'];
        $user->password_hash = $data['password_hash'];
        $user->created_at = $data['created_at'];
        return $user;
    }
}
?>