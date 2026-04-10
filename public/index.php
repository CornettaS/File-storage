<?php
// Автозагрузка классов
spl_autoload_register(function ($class_name) {
    $paths = [
        __DIR__ . '/../controllers/',
        __DIR__ . '/../models/'
    ];
    foreach ($paths as $path) {
        $file = $path . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Простой роутинг
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Убираем базовый путь если есть
$base_path = '';
if ($path !== '/') {
    $path = rtrim($path, '/');
}

switch($path) {
    case '/':
    case '/login':
        $controller = new AuthController();
        $controller->login();
        break;
    case '/register':
        $controller = new AuthController();
        $controller->register();
        break;
    case '/logout':
        $controller = new AuthController();
        $controller->logout();
        break;
    case '/files':
        $controller = new FileController();
        $controller->index();
        break;
    case '/get-files':
        $controller = new FileController();
        $controller->getFiles();
        break;
    case '/upload':
        $controller = new FileController();
        $controller->upload();
        break;
    case '/delete':
        $controller = new FileController();
        $controller->delete();
        break;
    case '/create-directory':
        $controller = new FileController();
        $controller->createDirectory();
        break;
    case '/admin':
        $controller = new AdminController();
        $controller->index();
        break;
    default:
        // Проверка на статические файлы
        $static_file = __DIR__ . $path;
        if (file_exists($static_file) && !is_dir($static_file)) {
            $mime_types = [
                'css' => 'text/css',
                'js' => 'application/javascript',
                'jpg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif'
            ];
            $ext = pathinfo($static_file, PATHINFO_EXTENSION);
            if (isset($mime_types[$ext])) {
                header("Content-Type: {$mime_types[$ext]}");
                readfile($static_file);
                exit();
            }
        }
        header("HTTP/1.0 404 Not Found");
        echo "404 Not Found";
}
?>
