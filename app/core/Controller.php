<?php

abstract class Controller
{
    protected $data = [];

    protected function view($view, $data = [])
    {
        // Объединяем данные контроллера и переданные данные
        $viewData = array_merge($this->data, $data);
        
        // Извлекаем переменные для использования в view
        extract($viewData);
        
        // Подключаем view файл
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            throw new Exception("View file not found: $viewFile");
        }
    }

    protected function json($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    protected function redirect($url)
    {
        header("Location: $url");
        exit();
    }

    protected function getCurrentUser()
    {
        if (!isset($_SESSION['uid'])) {
            return null;
        }
        return User::getById($_SESSION['uid']);
    }

    protected function requireAuth()
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            $this->redirect('/login');
        }
        return $user;
    }

    protected function getSession($key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    protected function setSession($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    protected function clearSession($key)
    {
        unset($_SESSION[$key]);
    }
}
?>