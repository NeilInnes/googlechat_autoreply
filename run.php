<?php

    use GoogleChatAutoReply\Output;
    use GoogleChatAutoReply\AutoReply;

    $loader = require __DIR__.'/vendor/autoload.php';
    $loader->add('GoogleChatAutoReply', 'src/');
    Output::init();
    Output::set_output_level(4);

    $envString = static fn(string $key): string => trim((string)getenv($key));

    $work_hours = array_map(static fn(string $dayName): array => [
        [
            $envString("AUTOREPLY_WORK_START_$dayName"),
            $envString("AUTOREPLY_LUNCH_START_$dayName"),
        ],
        [
            $envString("AUTOREPLY_LUNCH_STOP_$dayName"),
            $envString("AUTOREPLY_WORK_STOP_$dayName"),
        ],
    ], [
        1 => 'MONDAY',
        2 => 'TUESDAY',
        3 => 'WEDNESDAY',
        4 => 'THURSDAY',
        5 => 'FRIDAY',
        6 => 'SATURDAY',
        7 => 'SUNDAY',
    ]);

    $messages = array_filter([
        'inMeeting' => $envString('AUTOREPLY_MEETING_MESSAGE'),
        'focusTime' => $envString('AUTOREPLY_FOCUSTIME_MESSAGE'),
        'outOfOffice' => $envString('AUTOREPLY_OUTOFOFFICE_MESSAGE'),
        'beforeWork' => $envString('AUTOREPLY_BEFOREWORK_MESSAGE'),
        'afterWork' => $envString('AUTOREPLY_AFTERWORK_MESSAGE'),
        'lunchTime' => $envString('AUTOREPLY_LUNCHTIME_MESSAGE')
    ]);

    $repeatDelay = is_numeric(getenv('AUTOREPLY_REPEAT_DELAY')) ? (int)getenv('AUTOREPLY_REPEAT_DELAY') : 7200;
    $replyDelay  = is_numeric(getenv('AUTOREPLY_REPLY_DELAY')) ? (int)getenv('AUTOREPLY_REPLY_DELAY') : 300;
    $shortDateFormat = $envString('AUTOREPLY_SHORT_DATE_FORMAT') ?: 'l';
    $longDateFormat = $envString('AUTOREPLY_LONG_DATE_FORMAT') ?: 'l jS F';
    $timeFormat = $envString('AUTOREPLY_TIME_FORMAT') ?: 'g:ia';

    $class = new AutoReply($messages, $work_hours, $repeatDelay, $replyDelay, $shortDateFormat, $longDateFormat, $timeFormat);
    $class->run();