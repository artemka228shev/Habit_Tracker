<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/objects/User.php';
require_once __DIR__ . '/objects/Habit.php';
require_once __DIR__ . '/objects/Completion.php';
require_once __DIR__ . '/objects/Category.php';
function getCurrentUser()
{
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['uid'])) {
        return null;
    }
    return User::getById($_SESSION['uid']);
}
function requireAuth()
{
    $user = getCurrentUser();
    error_log("requireAuth: user=" . ($user ? $user->username : 'null'));
    if (!$user) {
        error_log("requireAuth: пользователь не аутентифицирован, перенаправление на /login");
        header('Location: /login');
        exit();
    }
    error_log("requireAuth: аутентификация успешна для пользователя ID=" . $user->id);
    return $user;
}
function handleHome()
{
    $user = getCurrentUser();
    require_once __DIR__ . '/../home.php';
}
function handleLoginPage()
{
    if (getCurrentUser()) {
        header('Location: /dashboard');
        exit();
    }
    require_once __DIR__ . '/../login.php';
}
function handleLogin()
{
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /login');
        exit();
    }
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Заполните все поля';
        header('Location: /login');
        exit();
    }
    $user = User::getByUsername($username);
    if (!$user || !password_verify($password, $user->password_hash)) {
        $_SESSION['error'] = 'Неверное имя пользователя или пароль';
        header('Location: /login');
        exit();
    }
    $_SESSION['uid'] = $user->id;
    header('Location: /dashboard');
    exit();
}
function handleRegisterPage()
{
    if (getCurrentUser()) {
        header('Location: /dashboard');
        exit();
    }
    require_once __DIR__ . '/../register.php';
}
function handleRegister()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /register');
        exit();
    }
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $errors = [];
    if (empty($username)) {
        $errors[] = 'Имя пользователя обязательно';
    }
    if (empty($email)) {
        $errors[] = 'Email обязателен';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Неверный формат email';
    }
    if (empty($password)) {
        $errors[] = 'Пароль обязателен';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Пароли не совпадают';
    }
    if (User::usernameExists($username)) {
        $errors[] = 'Пользователь с таким именем уже существует';
    }
    if (User::emailExists($email)) {
        $errors[] = 'Пользователь с таким email уже существует';
    }
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = [
            'username' => $username,
            'email' => $email
        ];
        header('Location: /register');
        exit();
    }
    $user = User::create($username, $email, $password);
    if ($user) {
        $_SESSION['uid'] = $user->id;
        header('Location: /dashboard');
        exit();
    } else {
        $_SESSION['errors'] = ['Ошибка при создании аккаунта'];
        header('Location: /register');
        exit();
    }
}
function handleLogout()
{
    session_destroy();
    header('Location: /');
    exit();
}
function handleDashboard()
{
    $user = requireAuth();
    require_once __DIR__ . '/../dashboard.php';
}
function handleApiGetHabits()
{
    header('Content-Type: application/json');
    requireAuth();
    $userId = $_SESSION['uid'];
    $habits = Habit::getByUserId($userId);
    echo json_encode(['success' => true, 'data' => $habits]);
}
function handleApiCreateHabit()
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? '');
    $category = $input['category'] ?? 'other';
    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Название привычки обязательно']);
        exit();
    }
    $habit = Habit::create($userId, $name, $category);
    if ($habit) {
        echo json_encode(['success' => true, 'data' => ['id' => $habit->id]]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при создании привычки']);
    }
}
function handleApiUpdateHabit($id)
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $habit = Habit::getById($id);
    if (!$habit || $habit->user_id != $userId) {
        echo json_encode(['success' => false, 'error' => 'Нет прав доступа к этой привычке']);
        exit();
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? '');
    $category = $input['category'] ?? 'other';
    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Название привычки обязательно']);
        exit();
    }
    $habitData = [
        'name' => $name,
        'category' => $category
    ];
    $success = Habit::update($id, $habitData);
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при обновлении привычки']);
    }
}
function handleApiDeleteHabit($id)
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $habit = Habit::getById($id);
    if (!$habit || $habit->user_id != $userId) {
        echo json_encode(['success' => false, 'error' => 'Нет прав доступа к этой привычке']);
        exit();
    }
    $success = Habit::delete($id);
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при удалении привычки']);
    }
}
function handleApiCompleteHabit($id)
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $habit = Habit::getById($id);
    if (!$habit || $habit->user_id != $userId) {
        echo json_encode(['success' => false, 'error' => 'Нет прав доступа к этой привычке']);
        exit();
    }
    $date = date('Y-m-d');
    error_log("handleApiCompleteHabit: id=$id, date=$date, userId=$userId");
    $result = Completion::addCompletion($id, $date);
    error_log("handleApiCompleteHabit: addCompletion result=" . json_encode($result));
    echo json_encode($result);
}
function handleApiUndoCompletion($id)
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $habit = Habit::getById($id);
    if (!$habit || $habit->user_id != $userId) {
        echo json_encode(['success' => false, 'error' => 'Нет прав доступа к этой привычке']);
        exit();
    }
    
    // ИЗМЕНЕНО: Отменяем последнее выполнение, а не только сегодняшнее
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
    
    error_log("handleApiUndoCompletion: поиск последнего выполнения для habit_id=$id");
    error_log("handleApiUndoCompletion: результат поиска: " . ($lastCompletion ? json_encode($lastCompletion) : 'ничего не найдено'));
    
    if (!$lastCompletion) {
        echo json_encode(['success' => false, 'error' => 'Нет выполнений для отмены']);
        exit();
    }
    
    $date = $lastCompletion['completion_date'];
    $currentDate = date('Y-m-d');
    error_log("handleApiUndoCompletion: отменяем habit_id=$id, date=$date, userId=$userId, habit_name=" . $habit->name);
    error_log("handleApiUndoCompletion: текущая дата=$currentDate, дата выполнения=$date, совпадают: " . ($date === $currentDate ? 'да' : 'нет'));
    
    $success = Completion::removeCompletion($id, $date);
    error_log("handleApiUndoCompletion: removeCompletion result=" . ($success ? 'true' : 'false'));
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => "Выполнение за $date отменено"]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при отмене выполнения']);
    }
}
function handleApiGetCompletions()
{
    header('Content-Type: application/json');
    requireAuth();
    $userId = $_SESSION['uid'];
    error_log("handleApiGetCompletions: userId=$userId");
    
    $completions = Completion::getCompletionsByUserId($userId);
    error_log("handleApiGetCompletions: completions=" . json_encode($completions));
    echo json_encode(['success' => true, 'data' => $completions]);
}
function handleApiGetStats()
{
    header('Content-Type: application/json');
    requireAuth();
    $userId = $_SESSION['uid'];
    $pdo = Database::getConnection();
    
    // Общее количество привычек пользователя
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM habits WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalHabits = $stmt->fetch()['count'];
    
    $today = date('Y-m-d');
    
    // Количество выполненных привычек сегодня - ИСПРАВЛЕНО
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT hc.habit_id) as count 
        FROM habit_completions hc 
        JOIN habits h ON hc.habit_id = h.id 
        WHERE h.user_id = ? AND hc.completion_date = ?
    ");
    $stmt->execute([$userId, $today]);
    $completedToday = $stmt->fetch()['count'];
    
    // Общее количество выполнений всех привычек пользователя
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM habit_completions hc
        JOIN habits h ON hc.habit_id = h.id
        WHERE h.user_id = ?
    ");
    $stmt->execute([$userId]);
    $totalCompletions = $stmt->fetch()['count'];
    
    $currentStreak = calculateCurrentStreak($userId);
    $longestStreak = calculateLongestStreak($userId);
    $weekChartData = getWeekCompletionData($userId);
    $habitsProgressData = getHabitsProgressData($userId);
    
    // Отладочная информация
    error_log("DEBUG: handleApiGetStats - userId: $userId, totalHabits: $totalHabits, completedToday: $completedToday, totalCompletions: $totalCompletions, today: $today");
    
    $stats = [
        'totalHabits' => (int)$totalHabits,
        'completedToday' => (int)$completedToday,
        'totalCompletions' => (int)$totalCompletions,
        'currentStreak' => (int)$currentStreak,
        'longestStreak' => (int)$longestStreak,
        'weekChart' => $weekChartData,
        'habitsProgress' => $habitsProgressData,
        'debug' => [
            'userId' => $userId,
            'today' => $today,
            'totalHabits' => $totalHabits,
            'completedToday' => $completedToday,
            'totalCompletions' => $totalCompletions
        ]
    ];
    
    echo json_encode(['success' => true, 'data' => $stats]);
}
function handleApiGetCategories()
{
    header('Content-Type: application/json');
    requireAuth();
    $userId = $_SESSION['uid'];
    $categories = Category::getByUserId($userId);
    if (empty($categories)) {
        $categories = Category::getDefaultCategories($userId);
    }
    echo json_encode(['success' => true, 'data' => $categories]);
}
function handleApiCreateCategory()
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? '');
    $color = $input['color'] ?? '#6C757D';
    $icon = $input['icon'] ?? '📌';
    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Название категории обязательно']);
        exit();
    }
    $category = Category::create($userId, $name, $color, $icon);
    if ($category) {
        echo json_encode(['success' => true, 'data' => ['id' => $category->id]]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при создании категории']);
    }
}
function handleApiUpdateCategory($id)
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $category = Category::getById($id);
    if (!$category || $category->user_id != $userId) {
        echo json_encode(['success' => false, 'error' => 'Нет прав доступа к этой категории']);
        exit();
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $name = trim($input['name'] ?? '');
    $color = $input['color'] ?? '#6C757D';
    $icon = $input['icon'] ?? '📌';
    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Название категории обязательно']);
        exit();
    }
    $categoryData = [
        'name' => $name,
        'color' => $color,
        'icon' => $icon
    ];
    $success = Category::update($id, $categoryData);
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при обновлении категории']);
    }
}
function handleApiDeleteCategory($id)
{
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        echo json_encode(['success' => false, 'error' => 'Недопустимый метод']);
        exit();
    }
    requireAuth();
    $userId = $_SESSION['uid'];
    $category = Category::getById($id);
    if (!$category || $category->user_id != $userId) {
        echo json_encode(['success' => false, 'error' => 'Нет прав доступа к этой категории']);
        exit();
    }
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM habits WHERE user_id = ? AND category = ?");
    $stmt->execute([$userId, $category->name]);
    $count = $stmt->fetch()['count'];
    if ($count > 0) {
        echo json_encode(['success' => false, 'error' => 'Нельзя удалить категорию, которая используется в привычках']);
        exit();
    }
    $success = Category::delete($id);
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка при удалении категории']);
    }
}
function handleContactForm()
{
    header('Content-Type: application/json');
    $required = ['name', 'email', 'message'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'error' => "Field '$field' is required"]);
            exit();
        }
    }
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid email address']);
        exit();
    }
    echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
}
function handleSubscription()
{
    header('Content-Type: application/json');
    if (empty($_POST['email'])) {
        echo json_encode(['success' => false, 'error' => 'Email is required']);
        exit();
    }
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid email address']);
        exit();
    }
    echo json_encode(['success' => true, 'message' => 'Subscribed successfully']);
}
function calculateCurrentStreak($userId)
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
        
        // Проверяем, выполнены ли ВСЕ привычки в этот день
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
function calculateLongestStreak($userId)
{
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id FROM habits WHERE user_id = ?");
    $stmt->execute([$userId]);
    $habitIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($habitIds)) {
        return 0;
    }
    
    // Получаем все уникальные даты выполнения привычек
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
        // Проверяем, выполнены ли ВСЕ привычки в этот день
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
function getWeekCompletionData($userId)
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
function getHabitsProgressData($userId)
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
        
        // ИСПРАВЛЕНО: Более точный расчет эффективности
        // Эффективность = (выполнено дней / дней с момента создания) * 100
        $completionRate = $daysSinceCreation > 0 ? min(100, round(($totalCompletions / $daysSinceCreation) * 100)) : 0;
        
        $currentStreak = calculateHabitStreak($habit['id']);
        $progressData[] = [
            'id' => $habit['id'],
            'name' => $habit['name'],
            'completionRate' => $completionRate,
            'totalCompletions' => $totalCompletions,
            'currentStreak' => $currentStreak,
            'daysSinceCreation' => $daysSinceCreation,
            'debug' => [
                'totalCompletions' => $totalCompletions,
                'daysSinceCreation' => $daysSinceCreation,
                'calculatedRate' => $completionRate
            ]
        ];
    }
    return $progressData;
}
function calculateHabitStreak($habitId)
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
?>