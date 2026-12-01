<?php
// Appel à l'API Tempo de RTE (partagé par tempo.php et notify.php). Ne produit aucune sortie.
// Identifiants : fichier rte-config.php HORS du dépôt (voir rte-config.example.php).

function tempo_config() {
    $file = getenv('RTE_CONFIG') ?: __DIR__ . '/../../rte-config.php';
    if (!is_file($file)) throw new Exception('Fichier de configuration RTE introuvable');
    return [require $file, dirname(realpath($file))];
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

function fetch_tempo($cfg) {
    $api = 'https://digital.iservices.rte-france.com';
    [$code, $body] = http("$api/token/oauth/", [
        'Authorization: Basic ' . base64_encode("{$cfg['id']}:{$cfg['secret']}"),
        'Content-Type: application/x-www-form-urlencoded',
    ], true);
    if ($code !== 200) throw new Exception("Authentification RTE refusée ($code)");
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
    if ($code !== 200) throw new Exception("API Tempo : $code $body");

    $days = array_map(
        fn($v) => ['date' => substr($v['start_date'], 0, 10), 'color' => $v['value']],
        json_decode($body, true)['tempo_like_calendars']['values']
    );
    return ['season' => $season, 'days' => $days];
}
