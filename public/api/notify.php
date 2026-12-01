<?php
// E-mail dès que RTE publie la couleur de demain. À lancer par une tâche cron (CLI uniquement),
// toutes les 15 min entre 10h30 et 13h : un seul e-mail par jour grâce au fichier d'état.
//   */15 10-12 * * * php /home/<user>/domains/<domaine>/public_html/api/notify.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/tempo-lib.php';

date_default_timezone_set('Europe/Paris');
try {
    [$cfg, $dir] = tempo_config();
    $to = $cfg['mail_to'] ?? null; // ['a@x.fr', 'b@y.fr'] ou 'a@x.fr'
    if (!$to) throw new Exception("'mail_to' manquant dans rte-config.php");
    $to = implode(', ', (array)$to);

    $tomorrow = date('Y-m-d', strtotime('tomorrow'));
    $stateFile = "$dir/elecnote-notified.txt";
    if (@file_get_contents($stateFile) === $tomorrow) exit; // déjà envoyé

    $data = fetch_tempo($cfg);
    $byDate = array_column($data['days'], 'color', 'date');
    $color = $byDate[$tomorrow] ?? null;
    if (!in_array($color, ['BLUE', 'WHITE', 'RED'], true)) exit; // pas encore publié : on réessaiera

    // Jours déjà faits (demain compris) pour les quotas
    $used = ['BLUE' => 0, 'WHITE' => 0, 'RED' => 0];
    foreach ($data['days'] as $d) if ($d['date'] <= $tomorrow && isset($used[$d['color']])) $used[$d['color']]++;
    $s = $data['season'];
    $total = (strtotime(($s + 1) . '-09-01') - strtotime("$s-09-01")) / 86400;
    $quota = ['BLUE' => $total - 65, 'WHITE' => 43, 'RED' => 22];

    $label = ['BLUE' => 'BLEU', 'WHITE' => 'BLANC', 'RED' => 'ROUGE'][$color];
    $icon = ['BLUE' => '🔵', 'WHITE' => '⚪', 'RED' => '🔴'][$color];
    $when = (new IntlDateFormatter('fr_FR', IntlDateFormatter::FULL, IntlDateFormatter::NONE, 'Europe/Paris', null, 'EEEE d MMMM'))->format(strtotime($tomorrow));
    $left = fn($k) => $quota[$k] - $used[$k];

    $subject = "$icon Demain ($when) : jour Tempo $label";
    $body = "Demain, $when, sera un jour $label $icon.\n\n"
          . "Jours restants cette saison :\n"
          . "  Bleu  : {$left('BLUE')} / {$quota['BLUE']}\n"
          . "  Blanc : {$left('WHITE')} / {$quota['WHITE']}\n"
          . "  Rouge : {$left('RED')} / {$quota['RED']}\n\n"
          . "https://elecnote.lucasternel.com\n";
    $from = $cfg['mail_from'] ?? 'noreply@' . ($_SERVER['HOSTNAME'] ?? 'localhost');
    $ok = mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body,
        "From: ElecNote <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit");
    if (!$ok) throw new Exception("Échec de l'envoi de l'e-mail");
    file_put_contents($stateFile, $tomorrow);
    echo "E-mail envoyé ($label) à $to\n";
} catch (Exception $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
