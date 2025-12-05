<?php
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['errors']);
unset($_SESSION['old']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Трекер привычек</title>
    <link rel="icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Регистрация</h2>
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="/register" class="auth-form">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Имя пользователя" 
                           value="<?php echo htmlspecialchars($old['username'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email" 
                           value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Пароль" required>
                </div>
                <div class="form-group">
                    <input type="password" name="confirm_password" placeholder="Подтвердите пароль" required>
                </div>
                <button type="submit" class="auth-btn">Зарегистрироваться</button>
            </form>
            <p class="auth-link">
                Уже есть аккаунт? <a href="/login">Войдите</a>
            </p>
        </div>
    </div>
</body>
</html>