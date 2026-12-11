<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/Repositories/PreverixRepository.php';
require_once dirname(__DIR__) . '/Services/AuditService.php';

try {
    $cfg = require dirname(__DIR__, 2) . '/config/database.php';
    $pdo = new PDO(
        "mysql:host={$cfg['host']};dbname={$cfg['database']};charset={$cfg['charset']}",
        $cfg['username'],$cfg['password'],
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
    );
    $repo = new PreverixRepository($pdo);
    $expedienteId = filter_input(INPUT_GET,'exp',FILTER_VALIDATE_INT);
    $expedienteId = $expedienteId ? (int)$expedienteId : (int)$pdo->query('SELECT id_expediente FROM expediente ORDER BY fecha_creacion DESC LIMIT 1')->fetchColumn();
    if (!$expedienteId) throw new RuntimeException('No hay expediente.');
    echo json_encode((new AuditService($repo))->audit($expedienteId), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
