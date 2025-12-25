<?php

require_once __DIR__ . '/../core/Controller.php';

class ApiController extends Controller
{
    public function getHabits()
    {
        $user = $this->requireAuth();
        $habits = Habit::getByUserId($user->id);
        $this->json(['success' => true, 'data' => $habits]);
    }

    public function createHabit()
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $category = $input['category'] ?? 'other';
        
        if (empty($name)) {
            $this->json(['success' => false, 'error' => 'Название привычки обязательно']);
        }
        
        $habit = Habit::create($user->id, $name, $category);
        if ($habit) {
            $this->json(['success' => true, 'data' => ['id' => $habit->id]]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка при создании привычки'], 500);
        }
    }

    public function updateHabit($id)
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $habit = Habit::getById($id);
        if (!$habit || $habit->user_id != $user->id) {
            $this->json(['success' => false, 'error' => 'Нет прав доступа к этой привычке'], 403);
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $category = $input['category'] ?? 'other';
        
        if (empty($name)) {
            $this->json(['success' => false, 'error' => 'Название привычки обязательно']);
        }
        
        $habitData = [
            'name' => $name,
            'category' => $category
        ];
        
        $success = Habit::update($id, $habitData);
        if ($success) {
            $this->json(['success' => true]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка при обновлении привычки'], 500);
        }
    }

    public function deleteHabit($id)
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $habit = Habit::getById($id);
        if (!$habit || $habit->user_id != $user->id) {
            $this->json(['success' => false, 'error' => 'Нет прав доступа к этой привычке'], 403);
        }
        
        $success = Habit::delete($id);
        if ($success) {
            $this->json(['success' => true]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка при удалении привычки'], 500);
        }
    }

    public function completeHabit($id)
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $habit = Habit::getById($id);
        if (!$habit || $habit->user_id != $user->id) {
            $this->json(['success' => false, 'error' => 'Нет прав доступа к этой привычке'], 403);
        }
        
        $date = date('Y-m-d');
        $result = Completion::addCompletion($id, $date);
        $this->json($result);
    }

    public function undoCompletion($id)
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $habit = Habit::getById($id);
        if (!$habit || $habit->user_id != $user->id) {
            $this->json(['success' => false, 'error' => 'Нет прав доступа к этой привычке'], 403);
        }
        
        // Отменяем последнее выполнение
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT completion_date 
            FROM habit_completions 
            WHERE habit_id = ?
            ORDER BY completion_date DESC
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $lastCompletion = $stmt->fetch();
        
        if (!$lastCompletion) {
            $this->json(['success' => false, 'error' => 'Нет выполнений для отмены']);
        }
        
        $date = $lastCompletion['completion_date'];
        $success = Completion::removeCompletion($id, $date);
        
        if ($success) {
            $this->json(['success' => true, 'message' => "Выполнение за $date отменено"]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка при отмене выполнения'], 500);
        }
    }

    public function getCompletions()
    {
        $user = $this->requireAuth();
        $completions = Completion::getCompletionsByUserId($user->id);
        $this->json(['success' => true, 'data' => $completions]);
    }

    public function getStats()
    {
        $user = $this->requireAuth();
        $pdo = Database::getConnection();
        
        // Общее количество привычек пользователя
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM habits WHERE user_id = ?");
        $stmt->execute([$user->id]);
        $totalHabits = $stmt->fetch()['count'];
        
        $today = date('Y-m-d');
        
        // Количество выполненных привычек сегодня
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT hc.habit_id) as count 
            FROM habit_completions hc 
            JOIN habits h ON hc.habit_id = h.id 
            WHERE h.user_id = ? AND hc.completion_date = ?
        ");
        $stmt->execute([$user->id, $today]);
        $completedToday = $stmt->fetch()['count'];
        
        // Общее количество выполнений всех привычек пользователя
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM habit_completions hc
            JOIN habits h ON hc.habit_id = h.id
            WHERE h.user_id = ?
        ");
        $stmt->execute([$user->id]);
        $totalCompletions = $stmt->fetch()['count'];
        
        $currentStreak = $this->calculateCurrentStreak($user->id);
        $longestStreak = $this->calculateLongestStreak($user->id);
        $weekChartData = $this->getWeekCompletionData($user->id);
        $habitsProgressData = $this->getHabitsProgressData($user->id);
        
        $stats = [
            'totalHabits' => (int)$totalHabits,
            'completedToday' => (int)$completedToday,
            'totalCompletions' => (int)$totalCompletions,
            'currentStreak' => (int)$currentStreak,
            'longestStreak' => (int)$longestStreak,
            'weekChart' => $weekChartData,
            'habitsProgress' => $habitsProgressData,
        ];
        
        $this->json(['success' => true, 'data' => $stats]);
    }

    public function getCategories()
    {
        try {
            $user = $this->requireAuth();
            error_log("getCategories: User authenticated with ID: " . $user->id);
            
            $categories = Category::getByUserId($user->id);
            error_log("getCategories: Retrieved " . count($categories) . " categories");
            
            if (empty($categories)) {
                error_log("getCategories: No categories found, creating defaults");
                $categories = Category::getDefaultCategories($user->id);
                error_log("getCategories: Created " . count($categories) . " default categories");
            }
            
            $this->json(['success' => true, 'data' => $categories]);
        } catch (Exception $e) {
            error_log("Error in getCategories: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            $this->json(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    public function createCategory()
    {
        try {
            error_log("=== createCategory() START ===");
            error_log("Request method: " . $_SERVER['REQUEST_METHOD']);
            error_log("Request URI: " . $_SERVER['REQUEST_URI']);
            
            $user = $this->requireAuth();
            error_log("createCategory: User authenticated with ID: " . $user->id);
            error_log("User object: " . print_r($user, true));
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                error_log("createCategory: Wrong method - " . $_SERVER['REQUEST_METHOD']);
                $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
            }
            
            $rawInput = file_get_contents('php://input');
            error_log("createCategory: Raw input: " . $rawInput);
            
            $input = json_decode($rawInput, true);
            error_log("createCategory: JSON decoded input: " . print_r($input, true));
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("createCategory: JSON decode error: " . json_last_error_msg());
                $this->json(['success' => false, 'error' => 'Ошибка формата данных'], 400);
            }
            
            $name = trim($input['name'] ?? '');
            $color = $input['color'] ?? '#6C757D';
            
            error_log("createCategory: Processed data - name: '$name', color: '$color'");
            error_log("createCategory: Name length: " . strlen($name));
            error_log("createCategory: Name empty check: " . (empty($name) ? 'empty' : 'not empty'));
            
            if (empty($name)) {
                error_log("createCategory: Empty name validation failed");
                $this->json(['success' => false, 'error' => 'Название категории обязательно']);
            }
            
            error_log("createCategory: About to call Category::create()");
            $category = Category::create($user->id, $name, $color);
            error_log("createCategory: Category creation result: " . ($category ? 'success' : 'failed'));
            
            if ($category) {
                error_log("createCategory: Success! Category ID: " . $category->id);
                $this->json(['success' => true, 'data' => ['id' => $category->id]]);
            } else {
                error_log("createCategory: Failed to create category");
                $this->json(['success' => false, 'error' => 'Ошибка при создании категории'], 500);
            }
        } catch (Exception $e) {
            error_log("=== createCategory() EXCEPTION ===");
            error_log("Error in createCategory: " . $e->getMessage());
            error_log("Error code: " . $e->getCode());
            error_log("Error file: " . $e->getFile() . ":" . $e->getLine());
            error_log("Stack trace: " . $e->getTraceAsString());
            $this->json(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    public function updateCategory($id)
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $category = Category::getById($id);
        if (!$category || $category->user_id != $user->id) {
            $this->json(['success' => false, 'error' => 'Нет прав доступа к этой категории'], 403);
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $color = $input['color'] ?? '#6C757D';
        $icon = $input['icon'] ?? '📌';
        
        if (empty($name)) {
            $this->json(['success' => false, 'error' => 'Название категории обязательно']);
        }
        
        $categoryData = [
            'name' => $name,
            'color' => $color,
            'icon' => $icon
        ];
        
        $success = Category::update($id, $categoryData);
        if ($success) {
            $this->json(['success' => true]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка при обновлении категории'], 500);
        }
    }

    public function deleteCategory($id)
    {
        $user = $this->requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }
        
        $category = Category::getById($id);
        if (!$category || $category->user_id != $user->id) {
            $this->json(['success' => false, 'error' => 'Нет прав доступа к этой категории'], 403);
        }
        
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM habits WHERE user_id = ? AND category = ?");
        $stmt->execute([$user->id, $category->name]);
        $count = $stmt->fetch()['count'];
        
        if ($count > 0) {
            $this->json(['success' => false, 'error' => 'Нельзя удалить категорию, которая используется в привычках']);
        }
        
        $success = Category::delete($id);
        if ($success) {
            $this->json(['success' => true]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка при удалении категории'], 500);
        }
    }

    // Вспомогательные методы для статистики
    private function calculateCurrentStreak($userId)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM habits WHERE user_id = ?");
        $stmt->execute([$userId]);
        $habitIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($habitIds)) {
            return 0;
        }
        
        $streak = 0;
        $currentDate = new DateTime();
        $placeholders = str_repeat('?,', count($habitIds) - 1) . '?';
        
        while (true) {
            $dateStr = $currentDate->format('Y-m-d');
            
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT hc.habit_id) as count 
                FROM habit_completions hc
                WHERE hc.habit_id IN ($placeholders) AND hc.completion_date = ?
            ");
            $params = array_merge($habitIds, [$dateStr]);
            $stmt->execute($params);
            $completedCount = $stmt->fetch()['count'];
            
            if ($completedCount == count($habitIds) && count($habitIds) > 0) {
                $streak++;
                $currentDate->modify('-1 day');
            } else {
                break;
            }
        }
        
        return $streak;
    }

    private function calculateLongestStreak($userId)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM habits WHERE user_id = ?");
        $stmt->execute([$userId]);
        $habitIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($habitIds)) {
            return 0;
        }
        
        $placeholders = str_repeat('?,', count($habitIds) - 1) . '?';
        $stmt = $pdo->prepare("
            SELECT DISTINCT completion_date 
            FROM habit_completions 
            WHERE habit_id IN ($placeholders)
            ORDER BY completion_date ASC
        ");
        $stmt->execute($habitIds);
        $completionDates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($completionDates)) {
            return 0;
        }
        
        $longestStreak = 0;
        $currentStreak = 0;
        
        foreach ($completionDates as $dateStr) {
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT hc.habit_id) as count 
                FROM habit_completions hc
                WHERE hc.habit_id IN ($placeholders) AND hc.completion_date = ?
            ");
            $params = array_merge($habitIds, [$dateStr]);
            $stmt->execute($params);
            $completedCount = $stmt->fetch()['count'];
            
            if ($completedCount == count($habitIds) && count($habitIds) > 0) {
                $currentStreak++;
                $longestStreak = max($longestStreak, $currentStreak);
            } else {
                $currentStreak = 0;
            }
        }
        
        return $longestStreak;
    }

    private function getWeekCompletionData($userId)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT 
                DAYOFWEEK(hc.completion_date) as day_of_week,
                COUNT(*) as completions
            FROM habit_completions hc
            JOIN habits h ON hc.habit_id = h.id
            WHERE h.user_id = ? 
            AND hc.completion_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY DAYOFWEEK(hc.completion_date)
            ORDER BY day_of_week
        ");
        $stmt->execute([$userId]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $weekData = [
            'sunday' => 0,
            'monday' => 0,
            'tuesday' => 0,
            'wednesday' => 0,
            'thursday' => 0,
            'friday' => 0,
            'saturday' => 0
        ];
        
        $dayNames = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($data as $row) {
            $dayIndex = ($row['day_of_week'] + 6) % 7;
            $weekData[$dayNames[$dayIndex]] = (int)$row['completions'];
        }
        
        return $weekData;
    }

    private function getHabitsProgressData($userId)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT 
                h.id,
                h.name,
                h.created_at,
                COUNT(hc.id) as total_completions,
                DATEDIFF(CURDATE(), h.created_at) + 1 as days_since_creation
            FROM habits h
            LEFT JOIN habit_completions hc ON h.id = hc.habit_id
            WHERE h.user_id = ?
            GROUP BY h.id, h.name, h.created_at
            ORDER BY h.name
        ");
        $stmt->execute([$userId]);
        $habits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $progressData = [];
        foreach ($habits as $habit) {
            $daysSinceCreation = max(1, (int)$habit['days_since_creation']);
            $totalCompletions = (int)$habit['total_completions'];
            
            $completionRate = $daysSinceCreation > 0 ? min(100, round(($totalCompletions / $daysSinceCreation) * 100)) : 0;
            $currentStreak = $this->calculateHabitStreak($habit['id']);
            
            $progressData[] = [
                'id' => $habit['id'],
                'name' => $habit['name'],
                'completionRate' => $completionRate,
                'totalCompletions' => $totalCompletions,
                'currentStreak' => $currentStreak,
                'daysSinceCreation' => $daysSinceCreation,
            ];
        }
        
        return $progressData;
    }

    private function calculateHabitStreak($habitId)
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT completion_date 
            FROM habit_completions 
            WHERE habit_id = ?
            ORDER BY completion_date DESC
        ");
        $stmt->execute([$habitId]);
        $completionDates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($completionDates)) {
            return 0;
        }
        
        $streak = 0;
        $currentDate = new DateTime();
        foreach ($completionDates as $dateStr) {
            $habitDate = new DateTime($dateStr);
            $expectedDate = new DateTime($currentDate->format('Y-m-d'));
            if ($habitDate->format('Y-m-d') === $expectedDate->format('Y-m-d')) {
                $streak++;
                $currentDate->modify('-1 day');
            } else {
                break;
            }
        }
        
        return $streak;
    }
}
?>