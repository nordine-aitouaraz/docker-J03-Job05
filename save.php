<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    http_response_code(405);
    exit;
}

$input = file_get_contents('php://input');
$data  = json_decode($input, true);

if (!$data || !isset($data['winner'])) {
    echo json_encode(['error' => 'Invalid data']);
    http_response_code(400);
    exit;
}

$resultsFile = __DIR__ . '/results.json';

// Lire les résultats existants
$results = [];
if (file_exists($resultsFile)) {
    $content = file_get_contents($resultsFile);
    if ($content) {
        $results = json_decode($content, true) ?? [];
    }
}

// Ajouter le nouveau résultat
$results[] = [
    'id'     => count($results) + 1,
    'winner' => $data['winner'],
    'moves'  => isset($data['moves']) ? (int)$data['moves'] : 0,
    'date'   => date('Y-m-d H:i:s'),
];

// Sauvegarder dans results.json
$saved = file_put_contents($resultsFile, json_encode($results, JSON_PRETTY_PRINT));

if ($saved === false) {
    echo json_encode(['error' => 'Cannot write to results.json — check permissions']);
    http_response_code(500);
    exit;
}

echo json_encode(['success' => true, 'total' => count($results)]);
