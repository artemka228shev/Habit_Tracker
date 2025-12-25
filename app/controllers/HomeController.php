<?php

require_once __DIR__ . '/../core/Controller.php';

class HomeController extends Controller
{
    public function index()
    {
        $user = $this->getCurrentUser();
        $this->view('home/index', ['user' => $user]);
    }

    public function contactForm()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }

        $required = ['name', 'email', 'message'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $this->json(['success' => false, 'error' => "Field '$field' is required"]);
            }
        }

        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'error' => 'Invalid email address']);
        }

        $this->json(['success' => true, 'message' => 'Message sent successfully']);
    }

    public function subscription()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Недопустимый метод'], 405);
        }

        if (empty($_POST['email'])) {
            $this->json(['success' => false, 'error' => 'Email is required']);
        }

        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'error' => 'Invalid email address']);
        }

        $this->json(['success' => true, 'message' => 'Subscribed successfully']);
    }
}
?>