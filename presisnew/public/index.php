<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/app/Controllers/AuthController.php';
require_once dirname(__DIR__) . '/app/Controllers/AccountController.php';
require_once dirname(__DIR__) . '/app/Controllers/DashboardController.php';
require_once dirname(__DIR__) . '/app/Controllers/ScheduleController.php';
require_once dirname(__DIR__) . '/app/Controllers/SchoolController.php';
require_once dirname(__DIR__) . '/app/Controllers/FeatureController.php';

$router = new Router();

$router->get('/login', static function () {
    (new AuthController())->login();
});
$router->post('/login', static function () {
    (new AuthController())->login();
});
$router->get('/register', static function () {
    (new AuthController())->register();
});
$router->post('/register', static function () {
    (new AuthController())->register();
});
$router->post('/logout', static function () {
    (new AuthController())->logout();
});
$router->get('/kelola-akun', static function () {
    (new AccountController())->manage();
});
$router->post('/kelola-akun', static function () {
    (new AccountController())->manage();
});
$router->get('/dashboard', static function () {
    (new DashboardController())->index();
});
$router->get('/jadwal', static function () {
    (new ScheduleController())->index();
});
$router->post('/jadwal', static function () {
    (new ScheduleController())->index();
});
$router->get('/sekolah', static function () {
    (new SchoolController())->qr();
});
$router->get('/absensi', static function () {
    (new FeatureController())->attendance();
});
$router->post('/absensi', static function () {
    (new FeatureController())->attendance();
});
$router->get('/kelola-data', static function () {
    (new FeatureController())->manageData();
});
$router->post('/kelola-data', static function () {
    (new FeatureController())->manageData();
});
$router->get('/rekap', static function () {
    (new FeatureController())->report();
});
$router->post('/rekap', static function () {
    (new FeatureController())->report();
});

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if ($base && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$router->dispatch($path, $_SERVER['REQUEST_METHOD']);
