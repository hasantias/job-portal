<?php
require_once __DIR__ . '/config/db.php';

function getJobs() {
    global $pdo;

    $query = 'SELECT j.*, r.company_name FROM jobs j JOIN recruiter_profiles r ON j.recruiter_id = r.user_id WHERE j.status = "open"';
    $filters = [];
    $sqlParts = [];

    if (!empty($_GET['q'])) {
        $query .= ' AND (j.title LIKE :q OR j.description LIKE :q OR j.requirements LIKE :q)';
        $filters[':q'] = '%' . $_GET['q'] . '%';
    }
    if (!empty($_GET['category'])) {
        $query .= ' AND j.category = :category';
        $filters[':category'] = $_GET['category'];
    }
    if (!empty($_GET['location'])) {
        $query .= ' AND j.location LIKE :location';
        $filters[':location'] = '%' . $_GET['location'] . '%';
    }

    $query .= ' ORDER BY j.created_at DESC';

    $stmt = $pdo->prepare($query);
    $stmt->execute($filters);

    echo json_encode($stmt->fetchAll());
}

function getJob($id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT j.*, r.company_name FROM jobs j JOIN recruiter_profiles r ON j.recruiter_id = r.user_id WHERE j.id = ?');
    $stmt->execute([$id]);
    $job = $stmt->fetch();
    if (!$job) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found']);
        return;
    }
    echo json_encode($job);
}

function createJob($data) {
    global $pdo;
    session_start();
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'recruiter') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }

    $required = ['title', 'description', 'location', 'category', 'requirements'];
    foreach ($required as $f) {
        if (empty($data[$f])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing field ' . $f]);
            return;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO jobs (recruiter_id, title, description, location, salary_range, category, requirements, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, "open", NOW())');
    $stmt->execute([
        $_SESSION['user']['id'],
        $data['title'],
        $data['description'],
        $data['location'],
        $data['salary_range'] ?? '',
        $data['category'],
        $data['requirements'],
    ]);

    echo json_encode(['success' => true, 'job_id' => $pdo->lastInsertId()]);
}

function updateJob($id, $data) {
    global $pdo;
    session_start();
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'recruiter') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }

    $stmt = $pdo->prepare('SELECT recruiter_id FROM jobs WHERE id = ?');
    $stmt->execute([$id]);
    $job = $stmt->fetch();
    if (!$job || $job['recruiter_id'] != $_SESSION['user']['id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }

    $fields = [];
    $values = [];
    foreach (['title', 'description', 'location', 'salary_range', 'category', 'requirements', 'status'] as $field) {
        if (isset($data[$field])) {
            $fields[] = "$field = ?";
            $values[] = $data[$field];
        }
    }
    if (empty($fields)) {
        echo json_encode(['success' => true]);
        return;
    }

    $values[] = $id;
    $stmt = $pdo->prepare('UPDATE jobs SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $stmt->execute($values);
    echo json_encode(['success' => true]);
}

function deleteJob($id) {
    global $pdo;
    session_start();
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'recruiter') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }

    $stmt = $pdo->prepare('SELECT recruiter_id FROM jobs WHERE id = ?');
    $stmt->execute([$id]);
    $job = $stmt->fetch();
    if (!$job || $job['recruiter_id'] != $_SESSION['user']['id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }

    $pdo->prepare('DELETE FROM jobs WHERE id = ?')->execute([$id]);
    echo json_encode(['success' => true]);
}

function getCategories() {
    global $pdo;
    $stmt = $pdo->query('SELECT category, COUNT(*) AS post_count FROM jobs WHERE status = "open" GROUP BY category ORDER BY post_count DESC');
    echo json_encode($stmt->fetchAll());
}
