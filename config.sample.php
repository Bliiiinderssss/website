<?php
/* ============================================================
   MODÈLE de configuration — COPIE ce fichier en « config.php »
   puis remplis tes vraies valeurs OVH. Le vrai config.php n'est
   PAS publié sur GitHub (voir .gitignore) : il reste privé.
   ============================================================ */

define('DB_HOST', 'localhost');          // ex. OVH : gestimmoXXXX.mysql.db
define('DB_NAME', 'nom_de_la_base');
define('DB_USER', 'utilisateur');
define('DB_PASS', 'mot_de_passe');

define('SITE_URL',  'https://www.gestimmo-france.fr');
define('SITE_NAME', "GEST'IMMO");
define('SITE_TAGLINE', "L'investissement immobilier en plus simple");

define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'un_mot_de_passe_fort');

define('SESSION_NAME', 'gimmo_sess');
define('UPLOAD_DIR',  __DIR__ . '/uploads');
define('UPLOAD_URL',  '/uploads');
date_default_timezone_set('Europe/Paris');
