<?php
    require __DIR__.'/vendor/autoload.php';
    error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
    set_time_limit(0);
    ini_set('display_errors', 1);
    require('src/AutoReply.php');

    $class = new AutoReply(getenv('AUTOREPLY_MESSAGE'), getenv('AUTOREPLY_REPEAT_DELAY'));
    $options = getopt("",["setup::"]);
    if (!isset($options['setup'])) {
        $class->run();
        exit(1);
    } else {
        echo 'Setup complete!';
        exit(0);
    }
