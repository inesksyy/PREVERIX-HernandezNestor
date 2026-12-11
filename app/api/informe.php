<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/Repositories/PreverixRepository.php';

try {
    $body = json_decode(file_get_contents('php://input'), true);
    $summary = trim((string)($body['resumen'] ?? ''));
    if ($summary === '' || mb_strlen($summary) > 1000) throw new InvalidArgumentException('El resumen debe tener entre 1 y 1000 caracteres.');
    $expedienteId = filter_var($body['expediente_id'] ?? null, FILTER_VALIDATE_INT);

    $cfg = require dirname(__DIR__, 2) . '/config/database.php';
    $pdo = new PDO(
        "mysql:host={$cfg['host']};dbname={$cfg['database']};charset={$cfg['charset']}",
        $cfg['username'],$cfg['password'],
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
    );
    $repo = new PreverixRepository($pdo);
    $id = $repo->addInforme($expedienteId ? (int)$expedienteId : null, $summary);
    echo json_encode(['ok'=>true,'id'=>$id], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
