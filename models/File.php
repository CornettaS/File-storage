<?php
class File {
    private $ftp_connection;
    private $ftp_host = "localhost";
    private $ftp_port = 21;
    
    public function __construct() {
        $this->connectFTP();
    }
    
    private function connectFTP() {
        $this->ftp_connection = ftp_connect($this->ftp_host, $this->ftp_port);
        if (!$this->ftp_connection) {
            throw new Exception("Could not connect to FTP server");
        }
    }
    
    public function loginFTP($username, $password) {
        if (!@ftp_login($this->ftp_connection, $username, $password)) {
            return false;
        }
        ftp_pasv($this->ftp_connection, true);
        return true;
    }
    
    public function getFileList($path = "/upload") {
        $files = ftp_nlist($this->ftp_connection, $path);
        if (!$files) return [];
        
        $fileList = [];
        foreach($files as $file) {
            if ($file == '.' || $file == '..') continue;
            $fileInfo = [];
            $fileInfo['name'] = basename($file);
            $fileInfo['size'] = ftp_size($this->ftp_connection, $file);
            $fileInfo['modified'] = ftp_mdtm($this->ftp_connection, $file);
            $fileInfo['is_dir'] = $this->isDirectory($file);
            $fileList[] = $fileInfo;
        }
        return $fileList;
    }
    
    private function isDirectory($path) {
        $current = ftp_pwd($this->ftp_connection);
        if (@ftp_chdir($this->ftp_connection, $path)) {
            ftp_chdir($this->ftp_connection, $current);
            return true;
        }
        return false;
    }
    
    public function uploadFile($local_file, $remote_file) {
        return ftp_put($this->ftp_connection, $remote_file, $local_file, FTP_BINARY);
    }
    
    public function downloadFile($remote_file, $local_file) {
        return ftp_get($this->ftp_connection, $local_file, $remote_file, FTP_BINARY);
    }
    
    public function deleteFile($file_path) {
        if($this->isDirectory($file_path)) {
            return $this->deleteDirectory($file_path);
        }
        return ftp_delete($this->ftp_connection, $file_path);
    }
    
    private function deleteDirectory($path) {
        $files = ftp_nlist($this->ftp_connection, $path);
        if ($files) {
            foreach($files as $file) {
                if($this->isDirectory($file)) {
                    $this->deleteDirectory($file);
                } else {
                    ftp_delete($this->ftp_connection, $file);
                }
            }
        }
        return ftp_rmdir($this->ftp_connection, $path);
    }
    
    public function createDirectory($path) {
        return @ftp_mkdir($this->ftp_connection, $path);
    }
    
    public function __destruct() {
        if($this->ftp_connection) {
            ftp_close($this->ftp_connection);
        }
    }
}
?>
