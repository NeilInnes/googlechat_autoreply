<?php

    use GoogleChatAutoReply\Output;
    use GoogleChatAutoReply\Authorisation;
    
    $loader = require __DIR__.'/vendor/autoload.php';
    $loader->add('GoogleChatAutoReply', 'src/');
    Output::init();
    Output::set_output_level(4);

    if (Authorisation::loadGoogleClient(true)) {
        echo 'Authorisation successful'.PHP_EOL;
        exit(0);
    } else {
        echo 'Authorisation failed'.PHP_EOL;
        echo Authorisation::getError();
        exit(1);
    }