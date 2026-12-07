<?php

use Illuminate\Contracts\Console\Kernel;

// Copiar únicamente a public/ de una instalación de pruebas aislada; retirar al terminar.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = $app->make('db')->connection();
header('Content-Type: application/json');
echo json_encode(['driver' => $db->getDriverName(), 'database' => $db->getPdo()->query('SELECT DATABASE()')->fetchColumn(), 'connection_id' => $db->getPdo()->query('SELECT CONNECTION_ID()')->fetchColumn()]);
