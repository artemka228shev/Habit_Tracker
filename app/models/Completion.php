<?php

require_once __DIR__ . '/../config/database.php';

class Completion {
    public static function getCompletionsByUserId($user_id): array {
        $pdo = Database::getConnection();
        error_log("getCompletionsByUserId: user_id=$user_id");
        
        // СНАЧАЛА ПОЛУЧАЕМ ВСЕ ПРИВЫЧКИ ПОЛЬЗОВАТЕЛЯ
        $habitStmt = $pdo->prepare("SELECT id FROM habits WHERE user_id = ?");
        $habitStmt->execute([$user_id]);
        $userHabits = $habitStmt->fetchAll(PDO::FETCH_COLUMN);
        
        error_log("getCompletionsByUserId: пользователь имеет " . count($userHabits) . " привычек");
        
        $completions = [];
        
        // ЕСЛИ У ПОЛЬЗОВАТЕЛЯ ЕСТЬ ПРИВЫЧКИ, ПОЛУЧАЕМ ИХ ВЫПОЛНЕНИЯ
        if (!empty($userHabits)) {
            $placeholders = str_repeat('?,', count($userHabits) - 1) . '?';
            $stmt = $pdo->prepare("
                SELECT h.id as habit_id, hc.completion_date 
                FROM habits h 
                INNER JOIN habit_completions hc ON h.id = hc.habit_id 
                WHERE h.user_id = ? AND hc.completion_date IS NOT NULL
                ORDER BY hc.completion_date
            ");
            $stmt->execute([$user_id]);
            
            $rowCount = 0;
            while ($row = $stmt->fetch()) {
                $rowCount++;
                $habit_id = $row['habit_id'];
                if (!isset($completions[$habit_id])) {
                    $completions[$habit_id] = [];
                }
                $completions[$habit_id][] = $row['completion_date'];
            }
            error_log("getCompletionsByUserId: найдено $rowCount записей о выполнении");
        } else {
            error_log("getCompletionsByUserId: у пользователя нет привычек");
        }
        
        error_log("getCompletionsByUserId: финальный результат=" . json_encode($completions));
        return $completions;
    }
    
    public static function addCompletion($habit_id, $date): array {
        $pdo = Database::getConnection();
        try {
            error_log("addCompletion: habit_id=$habit_id, date=$date");
            $checkStmt = $pdo->prepare("SELECT id FROM habit_completions WHERE habit_id = ? AND completion_date = ?");
            $checkStmt->execute([$habit_id, $date]);
            if ($checkStmt->fetch()) {
                error_log("addCompletion: запись уже существует");
                return ['success' => false, 'error' => 'Привычка уже выполнена сегодня'];
            }
            $stmt = $pdo->prepare("INSERT INTO habit_completions (habit_id, completion_date) VALUES (?, ?)");
            $result = $stmt->execute([$habit_id, $date]);
            error_log("addCompletion: SQL result=" . ($result ? 'true' : 'false'));
            if ($result) {
                return ['success' => true];
            } else {
                return ['success' => false, 'error' => 'Ошибка выполнения SQL запроса'];
            }
        } catch (PDOException $e) {
            error_log("addCompletion: PDOException: " . $e->getMessage());
            return ['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()];
        }
    }
    
    public static function removeCompletion($habit_id, $date): bool {
        $pdo = Database::getConnection();
        
        // Сначала проверяем ownership
        if (!self::checkOwnership($habit_id, $_SESSION['uid'])) {
            error_log("removeCompletion: нет прав доступа для habit_id=$habit_id");
            return false;
        }
        
        error_log("removeCompletion: удаляем habit_id=$habit_id, date=$date");
        
        // Проверяем, существует ли запись перед удалением
        $checkStmt = $pdo->prepare("SELECT id FROM habit_completions WHERE habit_id = ? AND completion_date = ?");
        $checkStmt->execute([$habit_id, $date]);
        $existingRecord = $checkStmt->fetch();
        error_log("removeCompletion: проверяем запись - найдена: " . ($existingRecord ? 'да' : 'нет'));
        if ($existingRecord) {
            error_log("removeCompletion: существующая запись ID=" . $existingRecord['id']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM habit_completions WHERE habit_id = ? AND completion_date = ?");
        $result = $stmt->execute([$habit_id, $date]);
        $rowsAffected = $stmt->rowCount();
        
        error_log("removeCompletion: SQL result=" . ($result ? 'true' : 'false') . ", deleted rows=" . $rowsAffected);
        
        // Дополнительная проверка - убедимся что запись действительно удалена
        $verifyStmt = $pdo->prepare("SELECT id FROM habit_completions WHERE habit_id = ? AND completion_date = ?");
        $verifyStmt->execute([$habit_id, $date]);
        $stillExists = $verifyStmt->fetch();
        error_log("removeCompletion: проверка после удаления - запись все еще существует: " . ($stillExists ? 'да' : 'нет'));
        
        return $result && $rowsAffected > 0;
    }
    
    public static function checkOwnership($habit_id, $user_id): bool {
        $pdo = Database::getConnection();
        error_log("checkOwnership: habit_id=$habit_id, user_id=$user_id");
        $stmt = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
        $stmt->execute([$habit_id, $user_id]);
        $hasAccess = $stmt->rowCount() > 0;
        error_log("checkOwnership: result=" . ($hasAccess ? 'true' : 'false'));
        return $hasAccess;
    }
}
?>