<?php
session_start();
require_once __DIR__ . '/../models/User.php';

class AdminController {
    private $userModel;
    
    public function __construct() {
        $this->checkAdmin();
        $this->userModel = new User();
    }
    
    private function checkAdmin() {
        if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: /login");
            exit();
        }
    }
    
    public function index() {
        $users = $this->userModel->getAllUsers();
        include __DIR__ . '/../views/admin/users.php';
    }
}
?>
