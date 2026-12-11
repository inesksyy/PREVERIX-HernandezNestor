<?php
declare(strict_types=1);
$baseDir = basename(__DIR__) === 'public' ? dirname(__DIR__) : __DIR__;
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: no-referrer');
require_once $baseDir . '/app/Repositories/PreverixRepository.php';
require_once $baseDir . '/app/Services/PreverixService.php';
require_once $baseDir . '/app/Services/ExtractorService.php';
require_once $baseDir . '/app/Services/EvidenceVerifier.php';
require_once $baseDir . '/app/Services/AuditService.php';
require_once $baseDir . '/app/Services/StrategistService.php';

$cfg = require $baseDir . '/config/database.php';
try {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};dbname={$cfg['database']};charset={$cfg['charset']}",
        $cfg['username'],
        $cfg['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $e) {
    http_response_code(503);
    echo '<!doctype html><meta charset="utf-8"><h1>PREVERIX no pudo conectarse a MySQL</h1><p>Importa <code>sql/preverix_schema.sql</code> y verifica <code>config/database.php</code>.</p>';
    exit;
}

$repo = new PreverixRepository($pdo);
$service = new PreverixService($repo);
$extractor = new ExtractorService($baseDir . '/prompts/extractor_v1.md');
$verifier = new EvidenceVerifier($repo);
$audit = new AuditService($repo);
$strategist = new StrategistService($repo);
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$extractionResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new InvalidArgumentException('La sesión del formulario venció. Recarga la página.');
        }

        $action = (string)($_POST['action'] ?? '');
        $postedExp = (int)($_POST['exp'] ?? 0);
        if ($action === 'expediente') {
            $id = $service->createExpediente($_POST);
            $_SESSION['flash'] = 'Expediente creado.';
            header('Location: ?exp=' . $id . '&p=1');
            exit;
        }
        if ($action === 'fuente') {
            $service->addSource($_POST);
            $_SESSION['flash'] = 'Fuente guardada.';
            header('Location: ?exp=' . $postedExp . '&p=3#fuentes');
            exit;
        }
        if ($action === 'directorio') {
            $service->addDirectoryItem($_POST);
            $_SESSION['flash'] = 'Elemento agregado al directorio.';
            header('Location: ?exp=' . $postedExp . '&p=2');
            exit;
        }
        if ($action === 'afirmacion') {
            $service->addClaim($_POST);
            $_SESSION['flash'] = 'Afirmación guardada.';
            $entity = rawurlencode((string)($_POST['entidad'] ?? 'cargo'));
            $entityId = (int)($_POST['id_entidad'] ?? 0);
            header('Location: ?exp=' . $postedExp . '&p=3&tipo=' . $entity . '&id=' . $entityId . '#evidencia');
            exit;
        }
        if ($action === 'extraer') {
            $sourceId = filter_var($_POST['fuente'] ?? null, FILTER_VALIDATE_INT);
            $sourceText = trim((string)($_POST['texto_fuente'] ?? ''));
            if (!$sourceId || $sourceText === '') throw new InvalidArgumentException('Selecciona una fuente y pega el texto completo.');
            $json = $extractor->extract($sourceText);
            $extractionResult = $verifier->verifyAndPersist((int)$postedExp, (int)$sourceId, $sourceText, $json);
            $_SESSION['flash'] = 'Extracción completada: ' . count($extractionResult['accepted']) . ' aceptadas y ' . count($extractionResult['discarded']) . ' descartadas.';
        }
        if ($action === 'importar_plan') {
            $decoded = json_decode(trim((string)($_POST['plan_json'] ?? '')), true);
            if (!is_array($decoded)) throw new InvalidArgumentException('El plan debe ser JSON válido.');
            $decoded = $strategist->validatePlan($decoded, (int)$postedExp);
            $_SESSION['proposal_plan'] = $decoded;
            $_SESSION['proposal_plan_json'] = json_encode($decoded, JSON_UNESCAPED_UNICODE);
            $_SESSION['flash'] = 'Plan validado. Revisa las citas y acepta el plan.';
        }
        if ($action === 'aceptar_plan') {
            $decoded = json_decode((string)($_SESSION['proposal_plan_json'] ?? ''), true);
            if (!is_array($decoded)) throw new InvalidArgumentException('No hay un plan validado que aceptar.');
            $decoded = $strategist->validatePlan($decoded, (int)$postedExp);
            $repo->replaceAcceptedPlan((int)$postedExp, $decoded['plan_r01']);
            $_SESSION['accepted_plan'] = $decoded;
            unset($_SESSION['proposal_plan_json']);
            $_SESSION['flash'] = 'Plan aceptado: acciones guardadas como pendientes.';
        }
        throw new InvalidArgumentException('Acción no reconocida.');
    } catch (Throwable $e) {
        $error = $e instanceof PDOException
            ? 'No se guardó el registro. Revisa los datos y vuelve a intentar.'
            : $e->getMessage();
    }
}

$expedientes = $repo->allExpedientes();
$queryExp = filter_input(INPUT_GET, 'exp', FILTER_VALIDATE_INT);
$postExp = filter_var($_POST['exp'] ?? null, FILTER_VALIDATE_INT);
$expId = (int)($queryExp ?: $postExp ?: ($expedientes[0]['id_expediente'] ?? 0));
$expediente = $expId ? $repo->expediente($expId) : null;
$sources = $repo->sources();
$items = $expediente ? $repo->items($expId) : [];
$claims = $expediente ? $repo->directory($expId) : [];
$auditResult = $expediente ? $audit->audit($expId) : ['celdas'=>[],'vacios'=>[]];
$acceptedPlan = is_array($_SESSION['accepted_plan'] ?? null) ? $_SESSION['accepted_plan'] : null;
$proposalPlan = is_array($_SESSION['proposal_plan'] ?? null) ? $_SESSION['proposal_plan'] : null;
$r01Actions = $expediente ? $repo->actions($expId) : [];
$informes = $repo->informes();
$requestedStep = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT);
$postedStep = filter_var($_POST['p'] ?? null, FILTER_VALIDATE_INT);
$currentStep = (int)($error !== '' ? ($postedStep ?: 1) : ($requestedStep ?: 1));
if (!in_array($currentStep, [1, 2, 3, 4, 5, 6, 7], true)) {
    $currentStep = 1;
}
$directoryFilters = [
    'q' => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
    'pais' => isset($_GET['pais']) && is_string($_GET['pais']) ? trim($_GET['pais']) : '',
    'sector' => isset($_GET['sector']) && is_string($_GET['sector']) ? trim($_GET['sector']) : '',
    'ruta' => isset($_GET['ruta']) && is_string($_GET['ruta']) ? trim($_GET['ruta']) : '',
];
if (mb_strlen($directoryFilters['q']) > 180) {
    $directoryFilters['q'] = mb_substr($directoryFilters['q'], 0, 180);
}
$directoryFilterParams = array_filter($directoryFilters, static fn(string $value): bool => $value !== '');
$directoryExpedientes = $currentStep === 2 ? $repo->searchExpedientes($directoryFilters) : [];
$directoryFilterOptions = ['pais' => [], 'sector' => [], 'ruta' => []];
foreach ($expedientes as $entry) {
    foreach (array_keys($directoryFilterOptions) as $field) {
        $value = trim((string)($entry[$field] ?? ''));
        if ($value !== '') {
            $directoryFilterOptions[$field][$value] = $value;
        }
    }
}
foreach ($directoryFilterOptions as &$options) {
    natcasesort($options);
}
unset($options);
$success = (string)($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

$selectedItemType = (string)($_GET['tipo'] ?? $_POST['entidad'] ?? 'cargo');
if (!in_array($selectedItemType, ['empresa', 'cargo'], true)) {
    $selectedItemType = 'cargo';
}
$queryItemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$postItemId = filter_var($_POST['id_entidad'] ?? null, FILTER_VALIDATE_INT);
$selectedItemId = (int)($queryItemId ?: $postItemId ?: 0);
$selectedItem = null;
foreach ($items as $item) {
    if ($item['entidad_relacionada'] === $selectedItemType && (int)$item['id_entidad'] === $selectedItemId) {
        $selectedItem = $item;
        break;
    }
}
if (!$selectedItem && $items) {
    $selectedItem = $items[0];
    $selectedItemType = $selectedItem['entidad_relacionada'];
    $selectedItemId = (int)$selectedItem['id_entidad'];
}

$itemClaims = [];
if ($selectedItem) {
    foreach ($claims as $claim) {
        if ($claim['entidad_relacionada'] !== $selectedItemType || (int)$claim['id_entidad'] !== $selectedItemId) {
            continue;
        }
        $claimId = (int)$claim['id_afirmacion'];
        if (!isset($itemClaims[$claimId])) {
            $itemClaims[$claimId] = [
                'contenido' => $claim['contenido'],
                'estado_evidencia' => $claim['estado_evidencia'],
                'estado_vigencia' => $claim['estado_vigencia'],
                'fecha_dato' => $claim['fecha_dato'],
                'fuentes' => [],
            ];
        }
        $itemClaims[$claimId]['fuentes'][] = $claim;
    }
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

$steps = [
    1 => 'Ficha',
    2 => 'Directorio',
    3 => 'Detalle con evidencia',
    4 => 'Registrar afirmación',
    5 => 'Extraer afirmaciones',
    6 => 'Auditor y mapa',
    7 => 'Plan R01 y reporte',
];
$researchMatrix = [
    [
        'family' => 'Compras de bienes',
        'levels' => [
            'Media',
            'Alta',
            'Alta',
        ],
    ],
    [
        'family' => 'Contratos',
        'levels' => [
            'Media',
            'Alta',
            'Alta',
        ],
    ],
    [
        'family' => 'Materiales y almacenes',
        'levels' => [
            'Media',
            'Media',
            'Alta',
        ],
    ],
];
$criticalResearchCells = [
    [
        'cell' => 'Compras · Profesional',
        'spanish' => '"Minera Las Bambas" comprador abastecimiento',
        'english' => '"Minera Las Bambas" procurement buyer',
    ],
    [
        'cell' => 'Contratos · Jefatura',
        'spanish' => '"Minera Las Bambas" jefatura contratos',
        'english' => '"Minera Las Bambas" contracts superintendent',
    ],
    [
        'cell' => 'Materiales · Profesional',
        'spanish' => '"Minera Las Bambas" especialista materiales almacenes',
        'english' => '"Minera Las Bambas" materials warehouse specialist',
    ],
];
?><!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PREVERIX · <?= h($steps[$currentStep]) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="?exp=<?= $expId ?>&p=1">
        <span class="mark">P</span>
        <span>PREVERIX<small>INTELIGENCIA COMERCIAL B2B</small></span>
    </a>
    <nav class="process-nav" aria-label="Procesos del expediente">
        <?php foreach ($steps as $number => $label): ?>
            <a class="process-tab<?= $currentStep === $number ? ' active' : '' ?>"
               href="?exp=<?= $expId ?>&p=<?= $number ?>"
               <?= $currentStep === $number ? 'aria-current="step"' : '' ?>>
                <span class="process-number">P<?= $number ?></span>
                <span class="process-label"><?= h($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</header>

<main class="container">
    <div class="intro">
        <div>
            <p class="eyebrow">MEJOR PREVER QUE CORREGIR</p>
            <h1><?= $expediente ? h($expediente['nombre']) : 'Expedientes comerciales' ?></h1>
            <p class="muted"><?= $expediente ? h($expediente['cliente_objetivo']) . ' · ' . h($expediente['pais']) : 'Crea una ficha para iniciar el proceso.' ?></p>
        </div>
        <?php if ($expediente): ?>
            <span class="phase">PROCESO <?= $currentStep ?> / 7</span>
        <?php endif; ?>
    </div>

    <?php if ($error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success" role="status"><?= h($success) ?></div><?php endif; ?>

    <?php if ($currentStep === 1): ?>
        <section class="process-heading">
            <p class="eyebrow">P1 · PROCESO 1 DE 5</p>
            <h2>Ficha de expediente</h2>
            <p class="muted">Define la organización objetivo, la oferta y la ruta comercial.</p>
        </section>

        <?php if ($expediente): ?>
            <section class="panel dossier">
                <div class="panel-head">
                    <div><p class="eyebrow">EXPEDIENTE ACTIVO</p><h2><?= h($expediente['cliente_objetivo']) ?></h2></div>
                    <span class="badge">RUTA <?= h($expediente['ruta']) ?></span>
                </div>
                <div class="facts">
                    <div><small>PAÍS / SECTOR</small><strong><?= h($expediente['pais']) ?> · <?= h($expediente['sector']) ?></strong></div>
                    <div><small>OFERTA</small><strong><?= h($expediente['oferta']) ?></strong></div>
                    <div><small>RELACIÓN COMERCIAL</small><strong><?= h($expediente['relacion_comercial']) ?></strong></div>
                    <div><small>ÁREAS DE INTERÉS</small><strong><?= h($expediente['areas_interes']) ?></strong></div>
                    <div class="wide"><small>OBJETIVO</small><strong><?= h($expediente['objetivo']) ?></strong></div>
                </div>
                <div class="process-actions"><a class="button" href="?exp=<?= $expId ?>&p=2">Continuar a P2 · Directorio</a></div>
            </section>

            <section class="panel research-matrix" aria-labelledby="research-matrix-title">
                <div class="panel-head">
                    <div><p class="eyebrow">PRIORIZACIÓN DEL CASO</p><h2 id="research-matrix-title">Matriz de investigación <span>(sección F del D0)</span></h2></div>
                </div>
                <div class="matrix-scroll">
                    <table class="matrix-table">
                        <thead>
                            <tr>
                                <th scope="col">Familia funcional</th>
                                <th scope="col">Gerencia</th>
                                <th scope="col">Jefatura / Superintendencia</th>
                                <th scope="col">Profesional</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($researchMatrix as $row): ?>
                                <tr>
                                    <th scope="row"><?= h($row['family']) ?></th>
                                    <?php foreach ($row['levels'] as $priority): ?>
                                        <td class="matrix-cell"><span class="matrix-priority">Aplica · <?= h($priority) ?></span></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="hint">Planificación del D0: las consultas aún no se ejecutan y se buscan cargos y funciones, no nombres.</p>
                <h3>Consultas propuestas para celdas críticas</h3>
                <div class="matrix-scroll">
                    <table class="matrix-table matrix-query-table">
                        <thead>
                            <tr>
                                <th scope="col">Celda crítica</th>
                                <th scope="col">Consulta en español</th>
                                <th scope="col">Consulta en inglés</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($criticalResearchCells as $cell): ?>
                                <tr>
                                    <th scope="row"><?= h($cell['cell']) ?></th>
                                    <td><code><?= h($cell['spanish']) ?></code></td>
                                    <td><code><?= h($cell['english']) ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <details class="panel create-panel" <?= $expediente ? '' : 'open' ?>>
            <summary><?= $expediente ? 'Crear otro expediente' : 'Crear expediente' ?></summary>
            <form method="post" class="form-grid">
                <?= csrf() ?>
                <input type="hidden" name="action" value="expediente">
                <input type="hidden" name="p" value="1">
                <label>Nombre del expediente<input required maxlength="140" name="nombre" value="PREVERIX · Las Bambas"></label>
                <label>Cliente objetivo<input required maxlength="180" name="cliente_objetivo" value="Minera Las Bambas"></label>
                <label>País<input required maxlength="100" name="pais" value="Perú"></label>
                <label>Sector<input required maxlength="120" name="sector" value="Minería"></label>
                <label class="wide">Oferta<textarea name="oferta" rows="2">Productos FRP/PRFV: rejillas, plataformas y tuberías</textarea></label>
                <label>Relación comercial<input name="relacion_comercial" value="Sin ventas previas"></label>
                <label>Ruta<select name="ruta"><option>R00 → R01</option><option>R00</option><option>R01</option></select></label>
                <label class="wide">Áreas de interés<textarea name="areas_interes" rows="2">Logística, compras, abastecimiento, contratos, materiales y almacenes</textarea></label>
                <label class="wide">Objetivo<input name="objetivo" value="Identificar cargos o canales pertinentes y avanzar hacia la primera RFQ oficial."></label>
                <div class="wide form-foot"><span class="hint">Nombre, cliente, país y sector son obligatorios.</span><button class="button">Guardar expediente</button></div>
            </form>
        </details>

        <?php if (count($expedientes) > 1): ?>
            <section class="section-head expediente-shortcut">
                <div><p class="eyebrow">CONTINUIDAD</p><h2>Directorio de expedientes</h2><p class="muted"><?= count($expedientes) ?> expedientes disponibles para consultar y filtrar.</p></div>
                <a class="button" href="?exp=<?= $expId ?>&p=2">Buscar expedientes →</a>
            </section>
        <?php endif; ?>

    <?php elseif (!$expediente): ?>
        <section class="panel"><p class="empty">Crea primero un expediente en P1 para continuar.</p><a class="button" href="?p=1">Ir a P1 · Ficha</a></section>

    <?php elseif ($currentStep === 2): ?>
        <section class="process-heading">
            <p class="eyebrow">P2 · PROCESO 2 DE 5</p>
            <h2>Directorio de expedientes</h2>
            <p class="muted">Busca y filtra expedientes, y consulta el detalle de cada ficha.</p>
        </section>
        <section class="panel expedition-search">
            <div class="panel-head"><h3>Buscar y filtrar</h3><span class="count"><?= count($directoryExpedientes) ?> resultados</span></div>
            <form method="get" class="expedition-filters">
                <input type="hidden" name="p" value="2">
                <input type="hidden" name="exp" value="<?= $expId ?>">
                <label>Buscar<input type="search" name="q" value="<?= h($directoryFilters['q']) ?>" placeholder="Nombre, cliente, sector o área"></label>
                <label>País<select name="pais"><option value="">Todos</option><?php foreach ($directoryFilterOptions['pais'] as $option): ?><option value="<?= h($option) ?>" <?= $directoryFilters['pais'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></label>
                <label>Sector<select name="sector"><option value="">Todos</option><?php foreach ($directoryFilterOptions['sector'] as $option): ?><option value="<?= h($option) ?>" <?= $directoryFilters['sector'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></label>
                <label>Ruta<select name="ruta"><option value="">Todas</option><?php foreach ($directoryFilterOptions['ruta'] as $option): ?><option value="<?= h($option) ?>" <?= $directoryFilters['ruta'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></label>
                <div class="filter-actions"><button class="button">Filtrar</button><a class="button secondary" href="?exp=<?= $expId ?>&p=2">Limpiar</a></div>
            </form>
        </section>

        <section class="panel expedition-results">
            <div class="panel-head"><h3>Expedientes disponibles</h3><span class="count"><?= count($directoryExpedientes) ?> expedientes</span></div>
            <?php if (!$directoryExpedientes): ?>
                <p class="empty">No se encontraron expedientes con esos filtros. Prueba otros criterios o limpia la búsqueda.</p>
            <?php else: ?>
                <div class="expedition-cards">
                    <?php foreach ($directoryExpedientes as $entry): ?>
                        <?php $isDemo = strncmp((string)$entry['nombre'], 'DEMO-', 5) === 0; ?>
                        <a class="expedition-card<?= (int)$entry['id_expediente'] === $expId ? ' selected' : '' ?>" href="?<?= h(http_build_query(array_merge(['exp' => (int)$entry['id_expediente'], 'p' => 2], $directoryFilterParams))) ?>">
                            <div class="expedition-card-top"><span class="badge"><?= h($entry['ruta']) ?></span><?php if ($isDemo): ?><span class="demo-label">DEMO</span><?php endif; ?></div>
                            <h4><?= h($entry['nombre']) ?></h4>
                            <p><?= h($entry['cliente_objetivo']) ?></p>
                            <div class="expedition-card-meta"><span><?= h($entry['pais']) ?></span><span><?= h($entry['sector']) ?></span><span>#<?= (int)$entry['id_expediente'] ?></span></div>
                            <small>Ver detalle →</small>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($expediente): ?>
            <?php $selectedIsDemo = strncmp((string)$expediente['nombre'], 'DEMO-', 5) === 0; ?>
            <section class="panel dossier expedition-detail">
                <div class="panel-head">
                    <div><p class="eyebrow">DETALLE DEL EXPEDIENTE · #<?= $expId ?></p><h2><?= h($expediente['nombre']) ?></h2></div>
                    <div class="detail-badges"><?php if ($selectedIsDemo): ?><span class="demo-label">DEMO · DATOS SIMULADOS</span><?php endif; ?><span class="badge">RUTA <?= h($expediente['ruta']) ?></span></div>
                </div>
                <div class="facts">
                    <div><small>CLIENTE OBJETIVO</small><strong><?= h($expediente['cliente_objetivo']) ?></strong></div>
                    <div><small>PAÍS / SECTOR</small><strong><?= h($expediente['pais']) ?> · <?= h($expediente['sector']) ?></strong></div>
                    <div><small>OFERTA</small><strong><?= h($expediente['oferta'] ?: 'No especificada') ?></strong></div>
                    <div><small>RELACIÓN COMERCIAL</small><strong><?= h($expediente['relacion_comercial'] ?: 'No especificada') ?></strong></div>
                    <div><small>ÁREAS DE INTERÉS</small><strong><?= h($expediente['areas_interes'] ?: 'No especificadas') ?></strong></div>
                    <div><small>OBJETIVO</small><strong><?= h($expediente['objetivo'] ?: 'No especificado') ?></strong></div>
                    <div class="wide"><small>FECHA DE CREACIÓN</small><strong><?= h($expediente['fecha_creacion']) ?></strong></div>
                </div>
                <?php if ($selectedIsDemo): ?><p class="hint">Este registro es ficticio y se incluye únicamente para probar la búsqueda, los filtros y la vista de detalle.</p><?php endif; ?>
                <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=1">Abrir ficha en P1</a></div>
            </section>
        <?php endif; ?>

        <section class="section-head"><div><p class="eyebrow">EXPEDIENTE SELECCIONADO</p><h2>Empresas y cargos vinculados</h2><p class="muted">Elementos del directorio asociados a <?= h($expediente['nombre']) ?>.</p></div></section>
        <div class="two-col">
            <section class="panel">
                <div class="panel-head"><h3>Elementos registrados</h3><span class="count"><?= count($items) ?> elementos</span></div>
                <?php if (!$items): ?>
                    <p class="empty">El directorio está vacío. Agrega una empresa o un cargo para continuar.</p>
                <?php else: ?>
                    <div class="directory">
                        <?php foreach ($items as $item): ?>
                            <a class="directory-item directory-link" href="?exp=<?= $expId ?>&p=3&tipo=<?= h($item['entidad_relacionada']) ?>&id=<?= (int)$item['id_entidad'] ?>">
                                <span class="icon"><?= $item['entidad_relacionada'] === 'empresa' ? 'ORG' : 'CAR' ?></span>
                                <span><strong><?= h($item['nombre']) ?></strong><small><?= $item['entidad_relacionada'] === 'empresa' ? 'Empresa' : 'Cargo' ?> · ID <?= (int)$item['id_entidad'] ?> · Ver detalle con evidencia →</small></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <section class="panel">
                <h3>Agregar empresa o cargo</h3>
                <form method="post" class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="directorio">
                    <input type="hidden" name="exp" value="<?= $expId ?>">
                    <input type="hidden" name="p" value="2">
                    <label>Tipo<select name="tipo" id="tipo"><option value="cargo">Cargo</option><option value="empresa">Empresa</option></select></label>
                    <label>Nombre original<input required name="nombre" placeholder="Ej. Especialista de contratos"></label>
                    <div id="company-fields" hidden>
                        <label>Nombre comercial<input name="nombre_comercial"></label>
                        <label>País<input name="pais" value="Perú"></label>
                        <label>Sitio web oficial<input name="sitio_web" placeholder="https://"></label>
                    </div>
                    <div id="role-fields"><label>Área funcional<input name="area" placeholder="Ej. Contratos"></label></div>
                    <label>Funciones / descripción<textarea name="detalle" rows="2"></textarea></label>
                    <button class="button">Guardar elemento</button>
                    <p class="hint">El nombre del cargo conserva exactamente el texto de la fuente.</p>
                </form>
            </section>
        </div>
        <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=1">← P1 · Ficha</a><a class="button" href="?exp=<?= $expId ?>&p=3">Continuar a P3 · Evidencia</a></div>

    <?php elseif ($currentStep === 3): ?>
        <section class="process-heading">
            <p class="eyebrow">P3 · PROCESO 3 DE 5</p>
            <h2>Detalle con evidencia<?= $selectedItem ? ' · ' . h(ucfirst($selectedItemType)) : '' ?></h2>
            <p class="muted">Revisa el elemento seleccionado, las afirmaciones asociadas y sus fuentes.</p>
        </section>
        <?php if (!$selectedItem): ?>
            <section class="panel"><p class="empty">Agrega primero una empresa o un cargo desde P2.</p><a class="button" href="?exp=<?= $expId ?>&p=2">Ir a P2 · Directorio</a></section>
        <?php else: ?>
            <section class="panel dossier">
                <div class="panel-head">
                    <div><p class="eyebrow"><?= $selectedItemType === 'empresa' ? 'EMPRESA' : 'CARGO' ?> · ID <?= $selectedItemId ?></p><h2><?= h($selectedItem['nombre']) ?></h2></div>
                    <span class="badge"><?= count($itemClaims) ?> afirmaciones</span>
                </div>
                <p class="muted">Elemento vinculado al expediente <?= h($expediente['nombre']) ?>.</p>
                <div class="process-actions"><a class="button" href="?exp=<?= $expId ?>&p=4&tipo=<?= h($selectedItemType) ?>&id=<?= $selectedItemId ?>">Registrar afirmación · P4</a></div>
            </section>

            <section class="panel claims" id="evidencia">
                <div class="panel-head"><div><p class="eyebrow">TRAZABILIDAD</p><h3>Evidencia asociada</h3></div></div>
                <?php if (!$itemClaims): ?>
                    <p class="empty">Todavía no hay afirmaciones asociadas a este elemento. Registra una en P4.</p>
                <?php else: ?>
                    <div class="claim-list">
                        <?php foreach ($itemClaims as $claim): ?>
                            <article class="claim">
                                <div class="claim-top"><span class="badge"><?= h(ucfirst($selectedItemType)) ?> · <?= h($selectedItem['nombre']) ?></span><span class="status"><?= h($claim['estado_evidencia']) ?></span></div>
                                <p><?= h($claim['contenido']) ?></p>
                                <div class="claim-meta"><span><?= h($claim['estado_vigencia']) ?></span><span>Dato: <?= h($claim['fecha_dato'] ?: 'Fecha desconocida') ?></span></div>
                                <?php foreach ($claim['fuentes'] as $source): ?>
                                    <div class="source-line">Fuente: <strong><?= h($source['fuente_titulo']) ?></strong> · Consultada <?= h($source['fecha_consulta']) ?>
                                        <?php if ($source['url']): ?> · <a href="<?= h($source['url']) ?>" target="_blank" rel="noopener noreferrer">Abrir ↗</a><?php endif; ?>
                                        <?php if ($source['fragmento_evidencia']): ?><small class="excerpt">“<?= h($source['fragmento_evidencia']) ?>”</small><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="two-col evidence-grid source-section" id="fuentes">
                <section class="panel">
                    <h3>Agregar fuente</h3>
                    <form method="post" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="action" value="fuente">
                        <input type="hidden" name="exp" value="<?= $expId ?>">
                        <input type="hidden" name="p" value="3">
                        <div class="inline">
                            <label>Código de fuente<input name="codigo_fuente" placeholder="DEMO-F-A"></label>
                            <label>Tipo de fuente<select name="tipo_fuente"><option>Fuente oficial del cliente</option><option>Declaración del profesional</option><option>Tercero</option></select></label>
                        </div>
                        <label>Título<input required name="titulo" placeholder="Nombre del documento o página"></label>
                        <label>URL o referencia<input name="url" placeholder="https://..."></label>
                        <label>Autor / entidad publicadora<input name="autor"></label>
                        <div class="inline">
                            <label>Fecha del dato<input type="date" name="fecha_publicacion"></label>
                            <label>Fecha de consulta<input required type="date" name="fecha_consulta" value="<?= date('Y-m-d') ?>"></label>
                        </div>
                        <label>Observaciones<textarea name="observaciones" rows="2"></textarea></label>
                        <button class="button secondary">Guardar fuente</button>
                    </form>
                </section>
                <section class="panel">
                    <div class="panel-head"><h3>Fuentes disponibles</h3><span class="count"><?= count($sources) ?></span></div>
                    <?php if (!$sources): ?>
                        <p class="empty">Todavía no hay fuentes registradas.</p>
                    <?php else: ?>
                        <div class="source-list">
                            <?php foreach ($sources as $source): ?>
                                <article class="source-card">
                                    <strong><?= h($source['titulo']) ?></strong>
                                    <small><?= h($source['autor'] ?: 'Autor no indicado') ?> · Consultada <?= h($source['fecha_consulta']) ?></small>
                                    <?php if ($source['url']): ?><a href="<?= h($source['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($source['url']) ?></a><?php endif; ?>
                                    <?php if ($source['observaciones']): ?><span class="hint"><?= h($source['observaciones']) ?></span><?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </section>
        <?php endif; ?>
        <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=2">← P2 · Directorio</a><a class="button" href="?exp=<?= $expId ?>&p=4&tipo=<?= h($selectedItemType) ?>&id=<?= $selectedItemId ?>">Continuar a P4 · Afirmación</a></div>

    <?php elseif ($currentStep === 4): ?>
        <section class="process-heading">
            <p class="eyebrow">P4 · PROCESO 4 DE 5</p>
            <h2>Registrar afirmación</h2>
            <p class="muted">Cada dato debe vincularse a una empresa o cargo y a una o más fuentes.</p>
        </section>
        <section class="panel claim-form-panel">
            <?php if (!$sources || !$items): ?>
                <p class="empty">Para registrar una afirmación, primero agrega un elemento en P2 y una fuente en P3.</p>
                <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=2">Ir a P2 · Directorio</a><a class="button" href="?exp=<?= $expId ?>&p=3">Ir a P3 · Fuentes</a></div>
            <?php else: ?>
                <form method="post" class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="afirmacion">
                    <input type="hidden" name="exp" value="<?= $expId ?>">
                    <input type="hidden" name="p" value="4">
                    <div class="inline">
                        <label>Entidad<select name="entidad" id="claim-entity">
                            <option value="cargo" <?= $selectedItemType === 'cargo' ? 'selected' : '' ?>>Cargo</option>
                            <option value="empresa" <?= $selectedItemType === 'empresa' ? 'selected' : '' ?>>Empresa</option>
                        </select></label>
                        <label>Registro<select name="id_entidad" id="claim-item">
                            <?php foreach ($items as $item): ?>
                                <option data-type="<?= h($item['entidad_relacionada']) ?>" value="<?= (int)$item['id_entidad'] ?>" <?= $selectedItem && $selectedItem['entidad_relacionada'] === $item['entidad_relacionada'] && (int)$selectedItem['id_entidad'] === (int)$item['id_entidad'] ? 'selected' : '' ?>>
                                    <?= h($item['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select></label>
                    </div>
                    <label>Afirmación<textarea required name="contenido" rows="3" placeholder="Describe un dato concreto que la fuente respalda"></textarea></label>
                    <div class="inline">
                        <label>Estado de evidencia<select name="estado_evidencia"><?php foreach (PreverixService::EVIDENCE as $value): ?><option><?= h($value) ?></option><?php endforeach; ?></select></label>
                        <label>Vigencia<select name="estado_vigencia"><?php foreach (PreverixService::VALIDITY as $value): ?><option><?= h($value) ?></option><?php endforeach; ?></select></label>
                    </div>
                    <label>Fecha del dato<input type="date" name="fecha_dato"><small class="hint">Déjala vacía si se desconoce.</small></label>
                    <label>Fuente(s)<select required multiple name="fuentes[]" size="5">
                        <?php foreach ($sources as $source): ?>
                            <option value="<?= (int)$source['id_fuente'] ?>"><?= h($source['titulo']) ?> · consultada <?= h($source['fecha_consulta']) ?></option>
                        <?php endforeach; ?>
                    </select><small class="hint">Usa Ctrl o Cmd para seleccionar más de una.</small></label>
                    <label>Fragmento que respalda el dato<textarea name="fragmento_evidencia" rows="3"></textarea></label>
                    <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=3">← P3 · Detalle con evidencia</a><button class="button">Guardar afirmación</button><a class="button" href="?exp=<?= $expId ?>&p=5">Continuar a P5 · Extraer con IA</a></div>
                </form>
            <?php endif; ?>
        </section>

    <?php elseif ($currentStep === 5): ?>
        <section class="process-heading">
            <p class="eyebrow">P5 · MOTOR DE IA · PROCESO 5 DE 5</p>
            <h2>Extraer afirmaciones</h2>
            <p class="muted">La IA propone JSON; el verificador decide literalidad, estados, vigencia y descartes.</p>
        </section>
        <section class="two-col">
            <section class="panel">
                <h3>Fuente y texto</h3>
                <form method="post" class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="extraer">
                    <input type="hidden" name="exp" value="<?= $expId ?>">
                    <input type="hidden" name="p" value="5">
                    <label>Fuente registrada<select required name="fuente"><option value="">Selecciona una fuente</option><?php foreach ($sources as $source): ?><option value="<?= (int)$source['id_fuente'] ?>"><?= h(($source['codigo_fuente'] ?: 'SIN-CÓDIGO') . ' · ' . $source['titulo'] . ' · ' . $source['tipo_fuente']) ?></option><?php endforeach; ?></select></label>
                    <label>Texto completo<textarea required name="texto_fuente" rows="12" placeholder="Pega aquí el texto literal de la fuente"></textarea></label>
                    <button class="button">Ejecutar extractor y verificador</button>
                </form>
            </section>
            <section class="panel">
                <h3>Resultado del procesamiento</h3>
                <?php if (!$extractionResult): ?>
                    <p class="empty">Aún no se ha procesado una fuente en esta sesión.</p>
                <?php else: ?>
                    <h4>Aceptadas (<?= count($extractionResult['accepted']) ?>)</h4>
                    <?php if (!$extractionResult['accepted']): ?>
                        <p class="empty">No hubo altas nuevas.</p>
                    <?php else: ?>
                        <div class="claim-list">
                            <?php foreach ($extractionResult['accepted'] as $item): ?>
                                <article class="claim"><div class="claim-top"><span class="badge"><?= h($item['entidad']) ?> #<?= (int)$item['entidad_id'] ?></span><span class="status"><?= h($item['estado']) ?></span></div><p><?= h($item['contenido']) ?></p><small><?= h($item['vigencia']) ?></small></article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <h4>Descartadas (<?= count($extractionResult['discarded']) ?>)</h4>
                    <?php if (!$extractionResult['discarded']): ?>
                        <p class="empty">No hubo descartes.</p>
                    <?php else: ?>
                        <div class="claim-list">
                            <?php foreach ($extractionResult['discarded'] as $item): ?>
                                <article class="claim"><div class="claim-top"><span class="badge"><?= h($item['rule']) ?></span></div><p><?= h($item['reason']) ?></p><small><?= h($item['proposal']['texto_literal'] ?? '') ?></small></article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($extractionResult['instructions']): ?>
                        <h4>Instrucciones detectadas</h4>
                        <?php foreach ($extractionResult['instructions'] as $instruction): ?><p class="hint"><?= h($instruction) ?></p><?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </section>
        <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=4">← P4 · Afirmación</a><a class="button" href="?exp=<?= $expId ?>&p=6">Continuar al auditor P6</a></div>
    <?php elseif ($currentStep === 6): ?>
        <section class="process-heading">
            <p class="eyebrow">P6 · AUDITOR DE VACÍOS</p>
            <h2>Mapa familia × nivel</h2>
            <p class="muted">El auditor compara nueve celdas con las afirmaciones vigentes. No usa IA para decidir el estado.</p>
        </section>
        <section class="panel">
            <?php if (!empty($auditResult['frase_cierre'])): ?>
                <div class="success"><?= h($auditResult['frase_cierre']) ?></div>
            <?php endif; ?>
            <div class="matrix-scroll">
                <table class="matrix-table">
                    <thead><tr><th>Familia</th><th>Gerencia</th><th>Jefatura / Superintendencia</th><th>Profesional</th></tr></thead>
                    <tbody>
                        <?php foreach (['Compras de bienes','Contratos','Materiales y almacenes'] as $family): ?>
                            <tr><th><?= h($family) ?></th>
                                <?php foreach (['Gerencia','Jefatura / Superintendencia','Profesional'] as $level): ?>
                                    <?php $cell = null; foreach ($auditResult['celdas'] as $candidate) if ($candidate['familia']===$family && $candidate['nivel']===$level) $cell=$candidate; ?>
                                    <td><strong><?= h($cell['estado'] ?? 'Sin evidencia') ?></strong><br><small><?= (int)($cell['cargos'] ?? 0) ?> cargos · <?= (int)($cell['afirmaciones'] ?? 0) ?> afirmaciones</small></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h3>Vacíos y tareas correctivas</h3><span class="count"><?= count($auditResult['vacios']) ?> vacíos</span></div>
            <?php if (!$auditResult['vacios']): ?>
                <p class="empty">No se detectaron vacíos en las fuentes registradas.</p>
            <?php else: ?>
                <?php foreach ($auditResult['vacios'] as $gap): ?>
                    <article class="claim"><div class="claim-top"><span class="badge"><?= h($gap['celda']) ?></span><span class="status"><?= h($gap['estado']) ?></span></div><p><?= h($gap['motivo']) ?></p><small>Tarea: <?= h($gap['tarea_correctiva']) ?></small></article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=5">← P5 · IA</a><a class="button" href="?exp=<?= $expId ?>&p=7">Continuar a P7 · Plan R01</a></div>

    <?php elseif ($currentStep === 7): ?>
        <section class="process-heading">
            <p class="eyebrow">P7 · AGENTE R01 Y REPORTE</p>
            <h2>Plan comercial</h2>
            <p class="muted">La IA propone; el código valida citas y guarda las acciones solo al aceptar el plan.</p>
        </section>
        <section class="two-col">
            <section class="panel">
                <h3>Importar plan R01</h3>
                <form method="post" class="stack">
                    <?= csrf() ?>
                    <input type="hidden" name="action" value="importar_plan">
                    <input type="hidden" name="exp" value="<?= $expId ?>">
                    <input type="hidden" name="p" value="7">
                    <label>JSON del agente<textarea name="plan_json" rows="18" placeholder='{"plan_r01":[],"vacios_que_limitan_el_plan":[],"advertencia":"El plan no garantiza una solicitud de cotización."}'></textarea></label>
                    <button class="button">Validar plan</button>
                </form>
                <?php if ($proposalPlan): ?>
                    <form method="post" class="stack">
                        <?= csrf() ?>
                        <input type="hidden" name="action" value="aceptar_plan">
                        <input type="hidden" name="exp" value="<?= $expId ?>">
                        <input type="hidden" name="p" value="7">
                        <button class="button">Aceptar plan y guardar acciones pendientes</button>
                    </form>
                <?php endif; ?>
            </section>
            <section class="panel">
                <h3>Plan y acciones</h3>
                <?php $planToShow = $proposalPlan ?: $acceptedPlan; ?>
                <?php if (!$planToShow): ?>
                    <p class="empty">No hay plan validado o aceptado.</p>
                <?php else: ?>
                    <?php foreach ($planToShow['plan_r01'] as $step): ?>
                        <article class="claim"><div class="claim-top"><span class="badge">Paso <?= (int)$step['paso'] ?></span><span class="status"><?= h($step['confianza']) ?></span></div><p><?= h($step['accion']) ?></p><small>Pertinencia: <?= h($step['pertinencia']) ?> · Canal/cargo: <?= h($step['cargo_o_canal']) ?> · Citas: <?= h(implode(', ', $step['afirmaciones_citadas'])) ?></small></article>
                    <?php endforeach; ?>
                    <p class="hint"><?= h($planToShow['advertencia']) ?></p>
                <?php endif; ?>
                <?php if ($r01Actions): ?>
                    <h4>Acciones guardadas</h4>
                    <?php foreach ($r01Actions as $action): ?><p><strong><?= h($action['estado']) ?>:</strong> <?= h($action['accion']) ?></p><?php endforeach; ?>
                <?php endif; ?>
            </section>
        </section>
        <section class="panel" id="reporte-r01">
            <h3>Reporte R01</h3>
            <p><strong><?= h($expediente['cliente_objetivo']) ?></strong> · <?= h($expediente['oferta']) ?></p>
            <p>Vacíos: <?= count($auditResult['vacios']) ?> · Plan: <?= $acceptedPlan ? count($acceptedPlan['plan_r01']) . ' pasos' : 'pendiente de aceptación' ?></p>
            <?php foreach ($informes as $informe): ?><article class="claim"><small>Informe <?= h($informe['fecha_creacion']) ?></small><p><?= h($informe['resumen']) ?></p></article><?php endforeach; ?>
            <div class="process-actions"><button type="button" class="button" onclick="window.print()">Imprimir / Guardar como PDF</button></div>
        </section>
        <div class="process-actions"><a class="button secondary" href="?exp=<?= $expId ?>&p=6">← P6 · Auditor</a></div>
    <?php endif; ?>
</main>
<footer>PREVERIX · Prototipo local para el reto · Sin búsqueda web automatizada ni contacto externo</footer>
<script src="assets/app.js"></script>
</body>
</html>
