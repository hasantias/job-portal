<?php
require_once __DIR__ . '/config/db.php';

function registerUser($data) {
    global $pdo;

    if (empty($data['name']) || empty($data['email']) || empty($data['password']) || empty($data['role'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing fields']);
        return;
    }

    $name = trim($data['name']);
    $email = trim($data['email']);
    $role = in_array($data['role'], ['candidate', 'recruiter']) ? $data['role'] : 'candidate';
    $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Email exists already']);
        return;
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $passwordHash, $role]);
    $userId = $pdo->lastInsertId();

    if ($role === 'candidate') {
        $stmt = $pdo->prepare('INSERT INTO candidate_profiles (user_id, academic_info, professional_info, skills) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $userId,
            $data['academic_info'] ?? '',
            $data['professional_info'] ?? '',
            $data['skills'] ?? ''
        ]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO recruiter_profiles (user_id, company_name, company_description, website) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $userId,
            $data['company_name'] ?? '',
            $data['company_description'] ?? '',
            $data['website'] ?? ''
        ]);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'user_id' => $userId]);
}

function loginUser($data) {
    global $pdo;

    if (empty($data['email']) || empty($data['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing email or password']);
        return;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([trim($data['email'])]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($data['password'], $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        return;
    }

    session_start();
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    echo json_encode(['success' => true, 'user' => $_SESSION['user']]);
}

function logoutUser() {
    session_start();
    session_unset();
    session_destroy();
    echo json_encode(['success' => true]);
}
