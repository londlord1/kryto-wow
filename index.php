<?php
/**
 * Front Controller — точка входа приложения (InfinityFree: htdocs/index.php)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

// Расширенный автозагрузчик: core + models + controllers
spl_autoload_register(function ($class) {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $path = __DIR__ . '/../app/' . $dir . '/' . $class . '.php';
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

require_once __DIR__ . '/../app/helpers/functions.php';

// Сессия для «недавно просмотренных»
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.save_path', sys_get_temp_dir());
    session_start();
}

ErrorHandler::init();

$router = new Router();

// Свои маршруты (dispatch() добавит '/' и '/api/(.+)' в конец,
// так что мои маршруты имеют приоритет)
$router->add('GET',  '/parcel/list',        'Parcel', 'actionList');
$router->add('GET',  '/parcel/create',      'Parcel', 'actionCreate');
$router->add('POST', '/parcel/create',      'Parcel', 'actionCreate');
$router->add('GET',  '/parcel/edit/(\d+)',  'Parcel', 'actionEdit');
$router->add('POST', '/parcel/edit/(\d+)',  'Parcel', 'actionEdit');

$router->dispatch($_SERVER['REQUEST_URI']);
