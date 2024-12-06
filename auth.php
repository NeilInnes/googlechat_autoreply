<?php
    $loader = require __DIR__.'/vendor/autoload.php';
    $loader->add('GoogleChatAutoReply', 'src/');
    \GoogleChatAutoReply\Output::init();
    \GoogleChatAutoReply\Output::set_output_level(4);

    if (\GoogleChatAutoReply\Authorisation::loadGoogleClient(true)) {
        echo 'Authorisation successful'.PHP_EOL;
        exit(0);
    } else {
        echo 'Authorisation failed'.PHP_EOL;
        echo \GoogleChatAutoReply\Authorisation::getError();
        exit(1);
    }