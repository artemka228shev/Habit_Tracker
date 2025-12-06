<?php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HabitTracker - Отслеживайте свои привычки</title>
    <link rel="icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="stylesheet" href="assets/css/reset.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <!-- Font Awesome иконки -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="home-page">
    <div class="home-particles" id="particles"></div>
    <nav class="home-nav">
        <div class="home-nav-container">
            <div class="home-nav-logo">HabitTracker</div>
            <div class="home-nav-menu">
                <a href="#features" class="home-nav-link">Возможности</a>
                <a href="#about" class="home-nav-link">О проекте</a>
                <?php if ($user): ?>
                    <a href="/dashboard" class="home-nav-btn primary">Личный кабинет</a>
                    <a href="/logout" class="home-nav-btn secondary">Выйти</a>
                <?php else: ?>
                    <a href="/login" class="home-nav-btn primary">Войти</a>
                    <a href="/register" class="home-nav-btn secondary">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <section class="home-hero">
        <div class="home-hero-container">
            <div class="home-hero-content">
                <h1 class="home-hero-title">
                    Создайте лучшую<br>
                    <span class="home-hero-gradient">версию себя</span>
                </h1>
                <p class="home-hero-description">
                    HabitTracker поможет вам выработать полезные привычки, отслеживать прогресс
                    и достигать поставленных целей. Начните свой путь к самосовершенствованию сегодня.
                </p>
                <div class="home-hero-buttons">
                    <?php if ($user): ?>
                        <a href="/dashboard" class="home-btn primary">Перейти к трекеру</a>
                        <a href="#features" class="home-btn secondary">Узнать больше</a>
                    <?php else: ?>
                        <a href="/register" class="home-btn primary">Начать бесплатно</a>
                        <a href="/login" class="home-btn secondary">Уже есть аккаунт</a>
                    <?php endif; ?>
                </div>
                <div class="home-hero-stats">
                    <div class="home-stat">
                        <div class="home-stat-number">21</div>
                        <div class="home-stat-label">день для привычки</div>
                    </div>
                    <div class="home-stat">
                        <div class="home-stat-number">94%</div>
                        <div class="home-stat-label">успешных целей</div>
                    </div>
                    <div class="home-stat">
                        <div class="home-stat-number">10k+</div>
                        <div class="home-stat-label">пользователей</div>
                    </div>
                </div>
            </div>
            <div class="home-hero-visual">
                <div class="home-phone-mockup">
                    <div class="home-phone-screen">
                        <div class="home-app-header">
                            <div class="home-app-stats">
                                <span><i class="fas fa-fire"></i> 7 дней</span>
                                <span><i class="fas fa-check"></i> 12/15</span>
                            </div>
                        </div>
                        <div class="home-habits-list">
                            <div class="home-habit-item completed">
                                <span>Утренняя зарядка</span>
                                <div class="home-habit-check"><i class="fas fa-check"></i></div>
                            </div>
                            <div class="home-habit-item completed">
                                <span>Чтение 30 мин</span>
                                <div class="home-habit-check"><i class="fas fa-check"></i></div>
                            </div>
                            <div class="home-habit-item">
                                <span>Медитация</span>
                                <div class="home-habit-check"><i class="far fa-circle"></i></div>
                            </div>
                            <div class="home-habit-item">
                                <span>Прогулка</span>
                                <div class="home-habit-check"><i class="far fa-circle"></i></div>
                            </div>
                        </div>
                        <div class="home-calendar-preview">
                            <div class="home-calendar-week">
                                <div class="home-calendar-day completed">ПН</div>
                                <div class="home-calendar-day completed">ВТ</div>
                                <div class="home-calendar-day completed">СР</div>
                                <div class="home-calendar-day current">ЧТ</div>
                                <div class="home-calendar-day">ПТ</div>
                                <div class="home-calendar-day">СБ</div>
                                <div class="home-calendar-day">ВС</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section id="features" class="home-section">
        <div class="home-container">
            <h2 class="home-section-title">Возможности трекера</h2>
            <div class="home-features-grid">
                <div class="home-feature-card">
                    <div class="home-feature-icon"><i class="fas fa-chart-bar"></i></div>
                    <h3>Детальная статистика</h3>
                    <p>Отслеживайте прогресс по дням, неделям и месяцам. Анализируйте свои успехи и находите точки роста.</p>
                </div>
                <div class="home-feature-card">
                    <div class="home-feature-icon"><i class="fas fa-calendar"></i></div>
                    <h3>Умный календарь</h3>
                    <p>Визуализируйте свои достижения с помощью цветного календаря. Видите всю историю выполнения привычек.</p>
                </div>
                <div class="home-feature-card">
                    <div class="home-feature-icon"><i class="fas fa-fire"></i></div>
                    <h3>Система серий</h3>
                    <p>Не прерывайте цепочку! Система серий мотивирует сохранять последовательность в выполнении привычек.</p>
                </div>
                <div class="home-feature-card">
                    <div class="home-feature-icon"><i class="fas fa-bullseye"></i></div>
                    <h3>Категории целей</h3>
                    <p>Организуйте привычки по категориям: здоровье, спорт, учеба, работа и другие.</p>
                </div>
                <div class="home-feature-card">
                    <div class="home-feature-icon"><i class="fas fa-mobile-alt"></i></div>
                    <h3>Полная синхронизация</h3>
                    <p>Доступ к вашим данным с любого устройства. Все безопасно хранится в облаке.</p>
                </div>
                <div class="home-feature-card">
                    <div class="home-feature-icon"><i class="fas fa-trophy"></i></div>
                    <h3>Мотивация</h3>
                    <p>Уведомления, достижения и визуальный прогресс помогут не сбиться с пути.</p>
                </div>
            </div>
        </div>
    </section>
    <section class="home-section">
        <div class="home-container">
            <h2 class="home-section-title">Как это работает</h2>
            <div class="home-steps">
                <div class="home-step">
                    <div class="home-step-number">1</div>
                    <h3>Создайте привычку</h3>
                    <p>Добавьте привычку, которую хотите выработать, и установите цель</p>
                </div>
                <div class="home-step">
                    <div class="home-step-number">2</div>
                    <h3>Отмечайте выполнение</h3>
                    <p>Каждый день отмечайте выполненные привычки одним кликом</p>
                </div>
                <div class="home-step">
                    <div class="home-step-number">3</div>
                    <h3>Следите за прогрессом</h3>
                    <p>Анализируйте статистику и наблюдайте за своим ростом</p>
                </div>
                <div class="home-step">
                    <div class="home-step-number">4</div>
                    <h3>Достигайте целей</h3>
                    <p>Формируйте устойчивые привычки и становитесь лучше каждый день</p>
                </div>
            </div>
        </div>
    </section>
    <section id="about" class="home-section">
        <div class="home-container">
            <div class="home-about-content">
                <div class="home-about-text">
                    <h2 class="home-section-title">О проекте HabitTracker</h2>
                    <p>
                        HabitTracker - это современное веб-приложение, созданное для помощи людям
                        в формировании полезных привычек и достижении личных целей.
                    </p>
                    <p>
                        Мы верим, что маленькие, но регулярные действия приводят к большим изменениям.
                        Наша миссия - сделать процесс самосовершенствования простым, приятным и эффективным.
                    </p>
                    <div class="home-about-features">
                        <div class="home-about-feature">
                            <span class="home-check">✓</span>
                            <span>Бесплатно навсегда</span>
                        </div>
                        <div class="home-about-feature">
                            <span class="home-check">✓</span>
                            <span>Конфиденциальность данных</span>
                        </div>
                        <div class="home-about-feature">
                            <span class="home-check">✓</span>
                            <span>Поддержка 24/7</span>
                        </div>
                    </div>
                </div>
                <div class="home-about-visual">
                    <div class="home-floating-cards">
                        <div class="home-floating-card home-card-1">
                            <div class="home-card-content">
                                <h4>Успех</h4>
                                <p>94% пользователей достигают своих целей</p>
                            </div>
                        </div>
                        <div class="home-floating-card home-card-2">
                            <div class="home-card-content">
                                <h4>Рост</h4>
                                <p>+47% к продуктивности в среднем</p>
                            </div>
                        </div>
                        <div class="home-floating-card home-card-3">
                            <div class="home-card-content">
                                <h4>Сообщество</h4>
                                <p>10,000+ довольных пользователей</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <footer class="home-footer">
        <div class="home-container">
            <div class="home-footer-content">
                <div class="home-footer-section">
                    <h3>HabitTracker</h3>
                    <p>Помогаем становиться лучше каждый день с 2025 года</p>
                </div>
                <div class="home-footer-section">
                    <h4>Навигация</h4>
                    <a href="/">Главная</a>
                    <a href="#features">Возможности</a>
                    <a href="#about">О проекте</a>
                </div>
                <div class="home-footer-section">
                    <h4>Аккаунт</h4>
                    <?php if ($user): ?>
                        <a href="/dashboard">Личный кабинет</a>
                        <a href="/logout">Выйти</a>
                    <?php else: ?>
                        <a href="/login">Войти</a>
                        <a href="/register">Регистрация</a>
                    <?php endif; ?>
                </div>
                <div class="home-footer-section">
                    <h4>Поддержка</h4>
                    <a href="#">Помощь</a>
                    <a href="#">Контакты</a>
                    <a href="#">Политика конфиденциальности</a>
                </div>
            </div>
            <div class="home-footer-bottom">
                <p>&copy; 2025 HabitTracker. Все права защищены.</p>
            </div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="assets/js/home.js"></script>
</body>
</html>