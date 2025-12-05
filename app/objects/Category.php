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
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM habit_categories WHERE user_id = ? ORDER BY name");
        $stmt->execute([$user_id]);
        $categories = [];
        while ($data = $stmt->fetch()) {
            $categories[] = self::mapToObject($data);
        }
        return $categories;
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
    public static function create($user_id, $name, $color = '#6C757D', $icon = '📌'): ?Category {
        $pdo = Database::getConnection();
        try {
            $stmt = $pdo->prepare("INSERT INTO habit_categories (user_id, name, color, icon) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $name, $color, $icon])) {
                return self::getById($pdo->lastInsertId());
            }
        } catch (PDOException $e) {
            error_log("Ошибка создания категории: " . $e->getMessage());
            return null;
        }
        return null;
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