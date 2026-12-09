<?php
// config/mail.example.php -- MODELE a copier en config/mail.php (jamais commite, voir .gitignore)
// SMTP reel : hotes courants smtp.gmail.com (587/TLS), smtp.office365.com (587/TLS),
// smtp.mail.yahoo.com (587/TLS), smtp.hostinger.com (587/TLS)...
return [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'encryption' => 'tls', // 'tls' (port 587) ou 'ssl' (port 465)
    'username'   => 'votre-adresse@gmail.com',          // <-- expediteur (compte qui envoie)
    'password'   => 'MOT_DE_PASSE_APPLICATION',          // <-- mot de passe d'application, PAS le mot de passe du compte
    'from_email' => 'votre-adresse@gmail.com',
    'from_name'  => 'MyHome Meubles & Décoration',
    'timeout'    => 10,
];
