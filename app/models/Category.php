<?php

require_once __DIR__ . '/../config/database.php';

class Category {
    public $id;
    public $user_id;
    public $name;
    public $color;
    public $icon;
    public $created_at;
    
    public static function getByUserId($user_id): array {
        try {
            error_log("getByUserId called with user_id: " . $user_id);
            $pdo = Database::getConnection();
            error_log("Database connection successful");
            
            $stmt = $pdo->prepare("SELECT * FROM habit_categories WHERE user_id = ? ORDER BY name");
            $result = $stmt->execute([$user_id]);
            error_log("Query executed, result: " . ($result ? 'true' : 'false'));
            
            $categories = [];
            while ($data = $stmt->fetch()) {
                $categories[] = self::mapToObject($data);
            }
            error_log("Found " . count($categories) . " categories");
            return $categories;
        } catch (Exception $e) {
            error_log("Error in getByUserId: " . $e->getMessage());
            throw $e;
        }
    }
    
    public static function getById($id): ?Category {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM habit_categories WHERE id = ?");
        $stmt->execute([$id]);
        if ($data = $stmt->fetch()) {
            return self::mapToObject($data);
        }
        return null;
    }
    
    public static function create($user_id, $name, $color = '#6C757D'): ?Category {
        try {
            error_log("Category::create called with user_id: $user_id, name: '$name', color: '$color', icon: '$icon'");
            
            $pdo = Database::getConnection();
            error_log("Category::create: Database connection successful");
            
            $stmt = $pdo->prepare("INSERT INTO habit_categories (user_id, name, color) VALUES (?, ?, ?)");
            error_log("Category::create: Prepared INSERT statement");
            
            $params = [$user_id, $name, $color];
            error_log("Category::create: Parameters: " . print_r($params, true));
            
            $result = $stmt->execute($params);
            error_log("Category::create: Execute result: " . ($result ? 'true' : 'false'));
            
            if ($result) {
                $lastId = $pdo->lastInsertId();
                error_log("Category::create: Insert successful, lastInsertId: " . $lastId);
                
                $category = self::getById($lastId);
                error_log("Category::create: Retrieved category object: " . ($category ? 'success' : 'failed'));
                
                return $category;
            } else {
                error_log("Category::create: Insert failed");
                return null;
            }
        } catch (PDOException $e) {
            error_log("Category::create PDOException: " . $e->getMessage());
            error_log("Category::create PDOException details: " . print_r($e->errorInfo, true));
            return null;
        } catch (Exception $e) {
            error_log("Category::create Exception: " . $e->getMessage());
            return null;
        }
    }
    
    public static function update($id, $categoryData): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE habit_categories SET name = ?, color = ?, icon = ? WHERE id = ?");
        return $stmt->execute([$categoryData['name'], $categoryData['color'], $categoryData['icon'], $id]);
    }
    
    public static function delete($id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM habit_categories WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public static function getDefaultCategories($user_id): array {
        $defaultCategories = [
            ['name' => 'Здоровье', 'color' => '#28A745', 'icon' => '📌'],
            ['name' => 'Спорт', 'color' => '#007BFF', 'icon' => '📌'],
            ['name' => 'Учеба', 'color' => '#17A2B8', 'icon' => '📌'],
            ['name' => 'Работа', 'color' => '#6F42C1', 'icon' => '📌'],
            ['name' => 'Личное', 'color' => '#FD7E14', 'icon' => '📌'],
            ['name' => 'Другое', 'color' => '#6C757D', 'icon' => '📌']
        ];
        $categories = [];
        foreach ($defaultCategories as $cat) {
            $categories[] = self::create($user_id, $cat['name'], $cat['color'], $cat['icon']);
        }
        return array_filter($categories);
    }
    
    private static function mapToObject($data): Category {
        $category = new Category();
        $category->id = $data['id'];
        $category->user_id = $data['user_id'];
        $category->name = $data['name'];
        $category->color = $data['color'];
        $category->icon = $data['icon'];
        $category->created_at = $data['created_at'];
        return $category;
    }
}
?>