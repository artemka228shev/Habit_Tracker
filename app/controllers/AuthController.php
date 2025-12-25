<?php

require_once __DIR__ . '/../core/Controller.php';

class AuthController extends Controller
{
    public function showLoginPage()
    {
        if ($this->getCurrentUser()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth/login');
    }
        
    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/login');
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $_SESSION['error'] = 'Заполните все поля';
            $this->redirect('/login');
        }

        $user = User::getByUsername($username);
        if (!$user || !password_verify($password, $user->password_hash)) {
            $_SESSION['error'] = 'Неверное имя пользователя или пароль';
            $this->redirect('/login');
        }

        $this->setSession('uid', $user->id);
        $this->redirect('/dashboard');
    }

    public function showRegisterPage()
    {
        if ($this->getCurrentUser()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth/register');
    }
        
    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/register');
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
            $this->redirect('/register');
        }

        $user = User::create($username, $email, $password);
        if ($user) {
            $this->setSession('uid', $user->id);
            $this->redirect('/dashboard');
        } else {
            $_SESSION['errors'] = ['Ошибка при создании аккаунта'];
            $this->redirect('/register');
        }
    }

    public function logout()
    {
        session_destroy();
        $this->redirect('/');
    }
}
?>