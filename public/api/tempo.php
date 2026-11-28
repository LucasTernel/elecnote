<?php
// Proxy vers l'API Tempo de RTE : le secret reste sur le serveur.
// Identifiants dans un fichier HORS du dépôt et hors de public_html :
//   <?php return ['id' => '...', 'secret' => '...'];
header('Content-Type: application/json');

$configFile = getenv('RTE_CONFIG') ?: __DIR__ . '/../../rte-config.php';
$cacheFile = sys_get_temp_dir() . '/elecnote-tempo.json';

// Cache 1 h : limite les appels à l'API RTE (quota)
if (is_file($cacheFile) && time() - filemtime($cacheFile) < 3600) {
    readfile($cacheFile);
    exit;
}

function fail($msg) {
    http_response_code(502);
    echo json_encode(['error' => $msg]);
    exit;
}

function http($url, $headers, $post = false) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POST => $post,
        CURLOPT_TIMEOUT => 20,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return [$code, $body];
}

if (!is_file($configFile)) fail('Fichier de configuration RTE introuvable');
$cfg = require $configFile;

$api = 'https://digital.iservices.rte-france.com';
[$code, $body] = http("$api/token/oauth/", [
    'Authorization: Basic ' . base64_encode("{$cfg['id']}:{$cfg['secret']}"),
    'Content-Type: application/x-www-form-urlencoded',
], true);
if ($code !== 200) fail("Authentification RTE refusée ($code)");
$token = json_decode($body, true)['access_token'];

// Saison Tempo : 1er septembre → 31 août
$tz = new DateTimeZone('Europe/Paris');
$now = new DateTime('now', $tz);
$season = (int)$now->format('n') >= 9 ? (int)$now->format('Y') : (int)$now->format('Y') - 1;
$start = "$season-09-01T00:00:00+02:00";
$end = (new DateTime('today +2 days', $tz))->format('Y-m-d\TH:i:sP'); // inclut demain

$q = http_build_query(['start_date' => $start, 'end_date' => $end, 'fallback_status' => 'true']);
[$code, $body] = http("$api/open_api/tempo_like_supply_contract/v1/tempo_like_calendars?$q", [
    "Authorization: Bearer $token",
]);
if ($code !== 200) fail("API Tempo : $code $body");

$days = array_map(
    fn($v) => ['date' => substr($v['start_date'], 0, 10), 'color' => $v['value']],
    json_decode($body, true)['tempo_like_calendars']['values']
);
$json = json_encode(['season' => $season, 'days' => $days]);
file_put_contents($cacheFile, $json);
echo $json;
