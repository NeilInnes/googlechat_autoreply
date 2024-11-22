<?php
    require __DIR__.'/vendor/autoload.php';
    error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
    date_default_timezone_set('UTC');
    set_time_limit(0);
    ini_set('display_errors', 1);
    require('src/Authorisation.php');

    if (Authorisation::loadGoogleClient(true)) {
        echo 'Authorisation successful'.PHP_EOL;
        exit(0);
    } else {
        echo 'Authorisation failed'.PHP_EOL;
        echo Authorisation::getError();
        exit(1);
    }