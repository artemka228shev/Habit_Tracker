<?php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Трекер привычек - Личный кабинет</title>
    <link rel="icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/Habit Tracker.png">
    <link rel="stylesheet" href="assets/css/main.css">
    <!-- Font Awesome иконки -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="background-effects"></div>
    <div class="container">
        <header class="header">
        <div class="header-top">
            <div class="nav-links">
                <a href="/"><h1>Трекер привычек</h1></a>
            </div>
            <div class="user-menu">
                <span class="user-greeting">Привет, <?php echo htmlspecialchars($user->username); ?>!</span>
                <a href="/logout" class="logout-btn">Выйти</a>
            </div>
        </div>
        <div class="header-center">
            <p class="header-subtitle">Отслеживайте свои ежедневные ритуалы</p>
        </div>
        <div class="stats-overview">
            <div class="stat-item">
                <span class="stat-number" id="totalHabits">0</span>
                <span class="stat-label">Всего привычек</span>
            </div>
            <div class="stat-item">
                <span class="stat-number" id="completedToday">0</span>
                <span class="stat-label">Выполнено сегодня</span>
            </div>
            <div class="stat-item">
                <span class="stat-number" id="totalCompletions">0</span>
                <span class="stat-label">Всего выполнений</span>
            </div>
        </div>
    </header>
            <main class="main">
                <div class="controls">
                    <form class="habit-form" id="habitForm">
                        <input type="text" class="habit-input" id="habitInput" placeholder="Название привычки" required>
                        <select class="habit-category" id="habitCategory">
                        </select>
                        <button type="submit" class="add-btn">Добавить</button>
                    </form>
                    <div class="filter-controls">
                        <button class="filter-btn active" data-filter="all">Все</button>
                        <button class="filter-btn" data-filter="today">На сегодня</button>
                    </div>
                </div>
                <div class="habits-list" id="habitsList">
                </div>
                <div class="progress-section">
                    <div class="streak-tracker">
                        <h3>Текущая серия</h3>
                        <div class="streak-display">
                            <div class="streak-item">
                                <span class="streak-count" id="currentStreak">0</span>
                                <span class="streak-label">дней подряд</span>
                            </div>
                            <div class="streak-item">
                                <span class="streak-count" id="longestStreak">0</span>
                                <span class="streak-label">рекорд</span>
                            </div>
                        </div>
                    </div>
                    <div class="calendar-container">
                        <div class="calendar">
                            <div class="calendar-header">
                                <button class="calendar-nav" id="prevMonth">←</button>
                                <span class="current-month" id="currentMonth"></span>
                                <button class="calendar-nav" id="nextMonth">→</button>
                            </div>
                            <div class="calendar-legend">
                                <div class="legend-item">
                                    <div class="legend-color perfect"></div>
                                    <span>Все привычки</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color good"></div>
                                    <span>Больше половины</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color partial"></div>
                                    <span>Меньше половины</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-color none"></div>
                                    <span>Нет выполненных</span>
                                </div>
                            </div>
                            <div class="week-days">
                                <div class="week-day">Пн</div>
                                <div class="week-day">Вт</div>
                                <div class="week-day">Ср</div>
                                <div class="week-day">Чт</div>
                                <div class="week-day">Пт</div>
                                <div class="week-day">Сб</div>
                                <div class="week-day">Вс</div>
                            </div>
                            <div class="calendar-days" id="calendarGrid">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="analytics">
                    <h3>Статистика</h3>
                    <div class="charts">
                        <div class="chart-container">
                            <h4>Выполнение по дням недели</h4>
                            <div class="week-chart" id="weekChart"></div>
                        </div>
                        <div class="chart-container">
                            <h4>Прогресс по привычкам</h4>
                            <div class="habits-progress" id="habitsProgress"></div>
                        </div>
                    </div>
                </div>
            </main>
            <footer class="footer">
                <p>© 2025 Трекер привычек. Все данные хранятся на сервере.</p>
            </footer>
        </div>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>