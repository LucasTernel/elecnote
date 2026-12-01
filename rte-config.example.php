<?php
// Copier en rte-config.php (jamais commité).
// En prod : le placer à côté de public_html, pas dedans.
return [
    'id' => 'CLIENT_ID_RTE',
    'secret' => 'CLIENT_SECRET_RTE',
    // E-mail quotidien de la couleur du lendemain (api/notify.php, lancé par cron)
    'resend_key' => 're_xxxxxxxx', // clé API Resend (resend.com/api-keys)
    'mail_to' => ['vous@exemple.fr'],
    'mail_from' => 'elecnote@votre-domaine.fr', // adresse d'un domaine vérifié sur Resend (sinon : onboarding@resend.dev, vers votre propre e-mail seulement)
];
