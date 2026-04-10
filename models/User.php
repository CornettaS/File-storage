<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $email;
    public $password;
    public $role;
    public $created_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function register() {
        if ($this->createFTPUser()) {
            $query = "INSERT INTO " . $this->table_name . " 
                      SET username=:username, email=:email, password=:password, role='user'";
            
            $stmt = $this->conn->prepare($query);
            
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->email = htmlspecialchars(strip_tags($this->email));
            $this->password = password_hash($this->password, PASSWORD_DEFAULT);
            
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":email", $this->email);
            $stmt->bindParam(":password", $this->password);
            
            if($stmt->execute()) {
                return true;
            }
        }
        return false;
    }

    private function createFTPUser() {
        $ftp_home = "/home/" . $this->username . "/ftp";
        $commands = [
            "sudo useradd -m -d /home/{$this->username} -s /bin/bash {$this->username} 2>/dev/null",
            "echo '{$this->username}:{$this->password}' | sudo chpasswd",
            "sudo mkdir -p {$ftp_home}",
            "sudo chown nobody:nogroup {$ftp_home}",
            "sudo chmod a-w {$ftp_home}",
            "sudo mkdir -p {$ftp_home}/upload",
            "sudo chown -R {$this->username}:{$this->username} {$ftp_home}/upload",
            "sudo chmod -R 0755 {$ftp_home}/upload"
        ];
        
        foreach($commands as $command) {
            exec($command . " 2>&1", $output, $return_var);
            if($return_var !== 0 && strpos($command, 'useradd') === false) {
                error_log("FTP user creation failed: " . implode("\n", $output));
                return false;
            }
        }
        return true;
    }

    public function login($email, $password) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $row['password'])) {
                return $row;
            }
        }
        return false;
    }

    public function getAllUsers() {
        $query = "SELECT id, username, email, role, created_at FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
