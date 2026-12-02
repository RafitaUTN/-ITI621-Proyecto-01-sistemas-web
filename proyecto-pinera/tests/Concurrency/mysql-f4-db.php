<?php

if (getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_DATABASE') !== 'iti621_api_review') {
    throw new RuntimeException('Use únicamente la base MySQL exclusiva iti621_api_review.');
}
$pdo = new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT').';dbname=iti621_api_review;charset=utf8mb4', getenv('DB_USERNAME'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($argv[1] === 'hold') {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id FROM fincas WHERE id = ? FOR UPDATE');
    $stmt->execute([(int) $argv[2]]);
    if (! $stmt->fetch()) {
        throw new RuntimeException('La finca creada por HTTP no existe en MySQL');
    }
    echo "LOCKED\n";
    flush();
    fgets(STDIN);
    $pdo->commit();
} else {
    $q = $pdo->prepare('SELECT s.area_sembrada, COALESCE(SUM(u.superficie_sembrada),0) AS asignada, COUNT(u.id) AS unidades FROM secciones s LEFT JOIN unidades_productivas u ON u.seccion_id=s.id WHERE s.id=? GROUP BY s.id,s.area_sembrada');
    $q->execute([(int) $argv[2]]);
    $areas = $q->fetch(PDO::FETCH_ASSOC);
    $q = $pdo->prepare('SELECT id, etapa_productiva_id, fecha_inicio, fecha_fin, estado FROM historial_etapas WHERE unidad_productiva_id=? ORDER BY fecha_inicio,id');
    $q->execute([(int) $argv[3]]);
    echo json_encode(['database' => $pdo->query('SELECT DATABASE()')->fetchColumn(), 'connection_id' => $pdo->query('SELECT CONNECTION_ID()')->fetchColumn(), 'areas' => $areas, 'historial' => $q->fetchAll(PDO::FETCH_ASSOC)]);
}
