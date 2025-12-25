<?php

require_once __DIR__ . '/../config/database.php';

class Habit {
    public $id;
    public $user_id;
    public $name;
    public $category;
    public $target_days;
    public $created_at;
    public $total_completions = 0;
    
    public static function getByUserId($user_id): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT h.*, COUNT(hc.id) as total_completions 
            FROM habits h 
            LEFT JOIN habit_completions hc ON h.id = hc.habit_id 
            WHERE h.user_id = ? 
            GROUP BY h.id 
            ORDER BY h.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $habits = [];
        while ($data = $stmt->fetch()) {
            $habits[] = self::mapToObject($data);
        }
        return $habits;
    }
    
    public static function getById($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT h.*, COUNT(hc.id) as total_completions 
            FROM habits h 
            LEFT JOIN habit_completions hc ON h.id = hc.habit_id 
            WHERE h.id = ? 
            GROUP BY h.id
        ");
        $stmt->execute([$id]);
        if ($data = $stmt->fetch()) {
            return self::mapToObject($data);
        }
        return null;
    }
    
    public static function create($user_id, $name, $category, $target_days = 7): ?Habit {
        $pdo = Database::getConnection();
        error_log("Habit::create - попытка создания: user_id=$user_id, name=$name, category=$category, target_days=$target_days");
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'habits'");
            $tableExists = $stmt->rowCount() > 0;
            error_log("Habit::create - таблица habits существует: " . ($tableExists ? 'да' : 'нет'));
            if (!$tableExists) {
                error_log("Habit::create - таблица habits не существует, создаем её");
                $createTableSQL = "
                    CREATE TABLE IF NOT EXISTS habits (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        name VARCHAR(255) NOT NULL,
                        category VARCHAR(100) DEFAULT 'other',
                        target_days INT DEFAULT 7,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                ";
                $pdo->exec($createTableSQL);
                error_log("Habit::create - таблица habits создана");
            }
        } catch (Exception $e) {
            error_log("Habit::create - ошибка проверки таблицы: " . $e->getMessage());
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO habits (user_id, name, category, target_days) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $name, $category, $target_days])) {
                $newId = $pdo->lastInsertId();
                error_log("Habit::create - успешно создана привычка с ID: $newId");
                return self::getById($newId);
            } else {
                error_log("Habit::create - ошибка выполнения запроса");
                error_log("Habit::create - error info: " . json_encode($stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            error_log("Ошибка создания привычки: " . $e->getMessage());
            error_log("SQL STATE: " . $e->getCode());
            error_log("Trace: " . $e->getTraceAsString());
        }
        error_log("Habit::create - возвращаем null");
        return null;
    }
    
    public static function update($id, $habitData): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE habits SET name = ?, category = ? WHERE id = ?");
        return $stmt->execute([$habitData['name'], $habitData['category'], $id]);
    }
    
    public static function delete($id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM habits WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    private static function mapToObject($data) {
        $habit = new Habit();
        $habit->id = $data['id'];
        $habit->user_id = $data['user_id'];
        $habit->name = $data['name'];
        $habit->category = $data['category'];
        $habit->target_days = $data['target_days'];
        $habit->created_at = $data['created_at'];
        $habit->total_completions = $data['total_completions'] ?? 0;
        return $habit;
    }
}
?>