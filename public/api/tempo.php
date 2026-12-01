<?php
// Proxy vers l'API Tempo de RTE : le secret reste sur le serveur.
require __DIR__ . '/tempo-lib.php';
header('Content-Type: application/json');

$cacheFile = sys_get_temp_dir() . '/elecnote-tempo.json';

// Cache 1 h : limite les appels à l'API RTE (quota)
if (is_file($cacheFile) && time() - filemtime($cacheFile) < 3600) {
    readfile($cacheFile);
    exit;
}

try {
    [$cfg] = tempo_config();
    $json = json_encode(fetch_tempo($cfg));
} catch (Exception $e) {
    http_response_code(502);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
file_put_contents($cacheFile, $json);
echo $json;
