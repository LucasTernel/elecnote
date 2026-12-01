<?php
// E-mail dès que RTE publie la couleur de demain. À lancer par une tâche cron (CLI uniquement),
// toutes les 15 min entre 10h30 et 13h : un seul e-mail par jour grâce au fichier d'état.
//   */15 10-12 * * * php /home/<user>/domains/<domaine>/public_html/api/notify.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/tempo-lib.php';

date_default_timezone_set('Europe/Paris');
try {
    [$cfg, $dir] = tempo_config();
    if (empty($cfg['mail_to']) || empty($cfg['resend_key'])) throw new Exception("'mail_to' ou 'resend_key' manquant dans rte-config.php");
    $to = implode(', ', (array)$cfg['mail_to']); // ['a@x.fr', 'b@y.fr'] ou 'a@x.fr'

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
          . "https://elecnote.lucasternel.com\n\nPar Lucas TERNEL\n";

    // E-mail HTML (tables + styles en ligne : seul format fiable dans Gmail/Outlook)
    $site = 'https://elecnote.lucasternel.com';
    $theme = [
        'BLUE'  => ['bg' => '#2563eb', 'fg' => '#ffffff', 'sub' => '#dbe7ff', 'border' => '#2563eb'],
        'WHITE' => ['bg' => '#f8fafc', 'fg' => '#0f1a2a', 'sub' => '#5d6b7e', 'border' => '#cbd5e1'],
        'RED'   => ['bg' => '#e11d48', 'fg' => '#ffffff', 'sub' => '#ffe0e7', 'border' => '#e11d48'],
    ][$color];
    $cell = function ($k, $name, $c) use ($left, $quota, $used) {
        $pct = round($used[$k] / $quota[$k] * 100);
        return "<td width=\"33%\" style=\"padding:0 4px\"><table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background:#f3f6fa;border-radius:14px\"><tr><td align=\"center\" style=\"padding:16px 6px\">"
            . "<div style=\"font-size:13px;font-weight:600;color:$c\">$name</div>"
            . "<div style=\"font-size:32px;font-weight:700;color:#0f1a2a;line-height:1.2\">{$left($k)}</div>"
            . "<div style=\"font-size:12px;color:#5d6b7e\">restants sur {$quota[$k]}</div>"
            . "<div style=\"margin:10px 14px 0;height:6px;background:#e3e8ef;border-radius:3px\"><div style=\"width:{$pct}%;height:6px;background:$c;border-radius:3px\"></div></div>"
            . "</td></tr></table></td>";
    };
    $whenUp = mb_strtoupper(mb_substr($when, 0, 1)) . mb_substr($when, 1);
    $html = <<<HTML
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f3f6fa;font-family:'Poppins',-apple-system,'Segoe UI',Roboto,Arial,sans-serif">
<div style="display:none;max-height:0;overflow:hidden">Demain : jour $label. Il reste {$left($color)} jours $label cette saison.</div>
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6fa"><tr><td align="center" style="padding:24px 12px">
 <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:24px;overflow:hidden">
  <tr><td align="center" style="padding:28px 24px 8px"><a href="$site"><img src="$site/elecnote-logo.png" width="150" alt="ElecNote" style="display:block;border:0"></a></td></tr>
  <tr><td style="padding:8px 24px 0">
   <table width="100%" cellpadding="0" cellspacing="0" style="background:{$theme['bg']};border:1px solid {$theme['border']};border-radius:20px"><tr><td align="center" style="padding:28px 16px">
    <div style="font-size:12px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:{$theme['sub']}">Demain</div>
    <div style="font-size:15px;color:{$theme['sub']};margin-top:2px">$whenUp</div>
    <div style="font-size:34px;font-weight:700;color:{$theme['fg']};margin-top:8px;line-height:1.2">Jour $label $icon</div>
   </td></tr></table>
  </td></tr>
  <tr><td style="padding:24px 24px 4px;font-size:15px;font-weight:600;color:#0f1a2a">Jours restants cette saison</td></tr>
  <tr><td style="padding:8px 20px 0"><table width="100%" cellpadding="0" cellspacing="0"><tr>
   {$cell('BLUE', 'Bleu', '#2563eb')}{$cell('WHITE', 'Blanc', '#94a3b8')}{$cell('RED', 'Rouge', '#e11d48')}
  </tr></table></td></tr>
  <tr><td align="center" style="padding:28px 24px 8px"><a href="$site" style="display:inline-block;background:#1c80c1;color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:12px 28px;border-radius:999px">Voir le détail de la saison</a></td></tr>
  <tr><td align="center" style="padding:24px 24px 28px;font-size:13px;color:#5d6b7e;border-top:1px solid #e3e8ef;margin-top:24px"><img src="$site/lucas-mail.png" width="32" height="32" alt="" style="display:inline-block;vertical-align:middle;border:0;border-radius:8px;margin-right:10px"><span style="vertical-align:middle">Par <strong style="color:#1c80c1">Lucas</strong> <strong style="color:#fab311">TERNEL</strong></span></td></tr>
 </table>
</td></tr></table>
</body></html>
HTML;

    // Resend : https://resend.com/docs/api-reference/emails/send-email
    // Sans domaine vérifié, seul onboarding@resend.dev est accepté (et uniquement vers l'e-mail du compte Resend).
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer {$cfg['resend_key']}", 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'from' => 'ElecNote <' . ($cfg['mail_from'] ?? 'onboarding@resend.dev') . '>',
            'to' => (array)$cfg['mail_to'],
            'subject' => $subject,
            'html' => $html,
            'text' => $body,
        ]),
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($code !== 200) throw new Exception("Resend : $code $res");
    file_put_contents($stateFile, $tomorrow);
    echo "E-mail envoyé ($label) à $to\n";
} catch (Exception $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
