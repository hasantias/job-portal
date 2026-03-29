<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/jobs.php';
require_once __DIR__ . '/applications.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/backend', '', $path); // if you serve via /backend
$path = trim($path, '/');
$parts = explode('/', $path);
$method = $_SERVER['REQUEST_METHOD'];

$body = json_decode(file_get_contents('php://input'), true);

if ($parts[0] === 'auth') {
    if ($method === 'POST' && isset($parts[1]) && $parts[1] === 'register') {
        registerUser($body);
        return;
    }
    if ($method === 'POST' && isset($parts[1]) && $parts[1] === 'login') {
        loginUser($body);
        return;
    }
    if ($method === 'POST' && isset($parts[1]) && $parts[1] === 'logout') {
        logoutUser();
        return;
    }
}

if ($parts[0] === 'jobs') {
    if ($method === 'GET' && count($parts) === 1) {
        getJobs();
        return;
    }
    if ($method === 'GET' && count($parts) === 2 && $parts[1] === 'categories') {
        getCategories();
        return;
    }
    if ($method === 'GET' && count($parts) === 2) {
        getJob($parts[1]);
        return;
    }
    if ($method === 'POST' && count($parts) === 1) {
        createJob($body);
        return;
    }
    if ($method === 'PUT' && count($parts) === 2) {
        updateJob($parts[1], $body);
        return;
    }
    if ($method === 'DELETE' && count($parts) === 2) {
        deleteJob($parts[1]);
        return;
    }
}

if ($parts[0] === 'applications') {
    if ($method === 'POST' && isset($parts[1]) && $parts[1] === 'apply' && isset($parts[2])) {
        applyJob($parts[2], $body);
        return;
    }
    if ($method === 'GET' && isset($parts[1]) && $parts[1] === 'job' && isset($parts[2])) {
        listApplicationsForJob($parts[2]);
        return;
    }
}

http_response_code(404);
echo json_encode(['error' => 'Route not found']);
