<?php
session_start();
require_once __DIR__ . '/../models/File.php';

class FileController {
    private $fileModel;
    
    public function __construct() {
        $this->checkAuth();
        $this->fileModel = new File();
        if (!isset($_SESSION['ftp_password'])) {
            header("Location: /login");
            exit();
        }
        $login_result = $this->fileModel->loginFTP($_SESSION['username'], $_SESSION['ftp_password']);
        if (!$login_result) {
            echo "FTP login failed. Please check your credentials.";
            exit();
        }
    }
    
    private function checkAuth() {
        if(!isset($_SESSION['user_id'])) {
            header("Location: /login");
            exit();
        }
    }
    
    public function index() {
        $current_path = $_GET['path'] ?? '/upload';
        $files = $this->fileModel->getFileList($current_path);
        include __DIR__ . '/../views/files/index.php';
    }
    
    public function getFiles() {
        $current_path = $_GET['path'] ?? '/upload';
        $files = $this->fileModel->getFileList($current_path);
        header('Content-Type: application/json');
        echo json_encode($files);
        exit();
    }
    
    public function upload() {
        if($_SERVER["REQUEST_METHOD"] == "POST") {
            if(isset($_FILES['file'])) {
                $upload_dir = '/tmp/';
                $tmp_file = $upload_dir . basename($_FILES['file']['name']);
                
                if(move_uploaded_file($_FILES['file']['tmp_name'], $tmp_file)) {
                    $remote_path = $_POST['path'] ?? '/upload';
                    $remote_file = $remote_path . '/' . $_FILES['file']['name'];
                    
                    if($this->fileModel->uploadFile($tmp_file, $remote_file)) {
                        echo json_encode(['success' => true]);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Upload failed']);
                    }
                    
                    unlink($tmp_file);
                }
            }
        }
        exit();
    }
    
    public function delete() {
        if($_SERVER["REQUEST_METHOD"] == "POST") {
            $file_path = $_POST['file_path'];
            if($this->fileModel->deleteFile($file_path)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false]);
            }
        }
        exit();
    }
    
    public function createDirectory() {
        if($_SERVER["REQUEST_METHOD"] == "POST") {
            $dir_name = $_POST['dir_name'];
            $current_path = $_POST['current_path'];
            $new_dir = $current_path . '/' . $dir_name;
            
            if($this->fileModel->createDirectory($new_dir)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false]);
            }
        }
        exit();
    }
}
?>
