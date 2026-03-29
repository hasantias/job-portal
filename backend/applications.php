<?php
require_once __DIR__ . '/config/db.php';

function applyJob($jobId, $data) {
    global $pdo;
    session_start();
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'candidate') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }

    $candidateId = $_SESSION['user']['id'];

    $stmt = $pdo->prepare('SELECT id FROM jobs WHERE id = ? AND status = "open"');
    $stmt->execute([$jobId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Job not found or closed']);
        return;
    }

    $stmt = $pdo->prepare('SELECT id FROM applications WHERE job_id = ? AND candidate_id = ?');
    $stmt->execute([$jobId, $candidateId]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Already applied']);
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO applications (job_id, candidate_id, cover_letter, skills_match_score, applied_at, status) VALUES (?, ?, ?, ?, NOW(), "pending")');

    $skillsText = $data['skills'] ?? '';
    $jobReq = $data['job_requirements'] ?? '';
    $score = calculateMatch($skillsText, $jobReq);

    $stmt->execute([$jobId, $candidateId, $data['cover_letter'] ?? '', $score]);
    echo json_encode(['success' => true, 'application_id' => $pdo->lastInsertId(), 'skills_match_score' => $score]);
}

function calculateMatch($candidateSkills, $requirements) {
    if (empty($candidateSkills) || empty($requirements)) {
        return 0;
    }

    $candidate = array_map('trim', explode(',', strtolower($candidateSkills)));
    $req = array_map('trim', explode(',', strtolower($requirements)));
    $candidate = array_filter($candidate);
    $req = array_filter($req);

    if (count($req) === 0) {
        return 0;
    }

    $match = count(array_intersect($candidate, $req));
    return round($match / count($req), 2);
}

function listApplicationsForJob($jobId) {
    global $pdo;
    session_start();
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'recruiter') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }

    $stmt = $pdo->prepare('SELECT recruiter_id FROM jobs WHERE id = ?');
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();
    if (!$job || $job['recruiter_id'] != $_SESSION['user']['id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }

    $stmt = $pdo->prepare('SELECT a.*, u.name AS candidate_name, u.email AS candidate_email, cp.academic_info, cp.professional_info, cp.skills FROM applications a JOIN users u ON a.candidate_id = u.id LEFT JOIN candidate_profiles cp ON cp.user_id = u.id WHERE job_id = ? ORDER BY applied_at DESC');

    $stmt->execute([$jobId]);
    echo json_encode($stmt->fetchAll());
}
