<?php

return [
    // Перенаправляем корень на home.php
    ['GET', '/', function() {
        header('Location: /home.php');
        exit();
    }],
    
    // Главная страница
    ['GET', '/home.php', 'HomeController@index'],
    ['POST', '/contact', 'HomeController@contactForm'],
    ['POST', '/subscribe', 'HomeController@subscription'],
    
    // Аутентификация
    ['GET', '/login', 'AuthController@showLoginPage'],
    ['POST', '/login', 'AuthController@login'],
    ['GET', '/register', 'AuthController@showRegisterPage'],
    ['POST', '/register', 'AuthController@register'],
    ['GET', '/logout', 'AuthController@logout'],
    
    // Дашборд
    ['GET', '/dashboard', 'DashboardController@index'],
    
    // API маршруты для привычек
    ['GET', '/api/habits', 'ApiController@getHabits'],
    ['POST', '/api/habits', 'ApiController@createHabit'],
    ['PUT', '/api/habits/{id}', 'ApiController@updateHabit'],
    ['DELETE', '/api/habits/{id}', 'ApiController@deleteHabit'],
    ['POST', '/api/habits/{id}/complete', 'ApiController@completeHabit'],
    ['DELETE', '/api/habits/{id}/complete', 'ApiController@undoCompletion'],
    
    // API маршруты для выполнений
    ['GET', '/api/completions', 'ApiController@getCompletions'],
    
    // API маршруты для статистики
    ['GET', '/api/stats', 'ApiController@getStats'],
    
    // API маршруты для категорий
    ['GET', '/api/categories', 'ApiController@getCategories'],
    ['POST', '/api/categories', 'ApiController@createCategory'],
    ['PUT', '/api/categories/{id}', 'ApiController@updateCategory'],
    ['DELETE', '/api/categories/{id}', 'ApiController@deleteCategory'],
];
?>