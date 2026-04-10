<?php
session_start();
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function login() {
        if($_SERVER["REQUEST_METHOD"] == "POST") {
            $email = $_POST["email"];
            $password = $_POST["password"];
            
            $user = $this->userModel->login($email, $password);
            
            if($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['ftp_password'] = $password;
                
                header("Location: /files");
                exit();
            } else {
                $error = "Неверный email или пароль";
                include __DIR__ . '/../views/auth/login.php';
            }
        } else {
            include __DIR__ . '/../views/auth/login.php';
        }
    }
    
    public function register() {
        if($_SERVER["REQUEST_METHOD"] == "POST") {
            $this->userModel->username = $_POST["username"];
            $this->userModel->email = $_POST["email"];
            $this->userModel->password = $_POST["password"];
            
            if($this->userModel->register()) {
                header("Location: /login?success=registered");
                exit();
            } else {
                $error = "Ошибка регистрации. Возможно, пользователь уже существует.";
                include __DIR__ . '/../views/auth/register.php';
            }
        } else {
            include __DIR__ . '/../views/auth/register.php';
        }
    }
    
    public function logout() {
        session_destroy();
        header("Location: /login");
        exit();
    }
}
?>
