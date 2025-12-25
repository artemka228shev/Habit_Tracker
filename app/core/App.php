<?php

require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/Controller.php';

class App
{
    public static function init()
    {
        // Запуск сессий
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        // Подключение всех необходимых файлов
        self::loadDependencies();
        
        // Инициализация роутера
        $router = new Router();
        $router->loadRoutes(__DIR__ . '/routes.php');
        
        // Диспетчеризация запроса
        $router->dispatch();
    }

    private static function loadDependencies()
    {
        // Подключаем конфигурацию базы данных
        require_once __DIR__ . '/../config/database.php';
        
        // Подключаем модели
        require_once __DIR__ . '/../models/User.php';
        require_once __DIR__ . '/../models/Habit.php';
        require_once __DIR__ . '/../models/Completion.php';
        require_once __DIR__ . '/../models/Category.php';
        
        // Подключаем контроллеры
        require_once __DIR__ . '/../controllers/HomeController.php';
        require_once __DIR__ . '/../controllers/AuthController.php';
        require_once __DIR__ . '/../controllers/DashboardController.php';
        require_once __DIR__ . '/../controllers/ApiController.php';
    }
}
?>