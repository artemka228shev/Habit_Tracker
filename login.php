<?php
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Трекер привычек</title>
    <link rel="icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Вход в систему</h2>
            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" action="/login" class="auth-form">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Имя пользователя" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Пароль" required>
                </div>
                <button type="submit" class="auth-btn">Войти</button>
            </form>
            <p class="auth-link">
                Нет аккаунта? <a href="/register">Зарегистрируйтесь</a>
            </p>
        </div>
    </div>
</body>
</html>