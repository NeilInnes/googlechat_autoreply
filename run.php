<?php
    $loader = require __DIR__.'/vendor/autoload.php';
    $loader->add('GoogleChatAutoReply', 'src/');
    \GoogleChatAutoReply\Output::init();
    \GoogleChatAutoReply\Output::set_output_level(4);

    $work_hours = [];
    $work_hours[1] = [
        [ getenv('AUTOREPLY_WORK_START_MONDAY'), getenv('AUTOREPLY_LUNCH_START_MONDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_MONDAY'), getenv('AUTOREPLY_WORK_STOP_MONDAY') ]
    ];
    $work_hours[2] = [
        [ getenv('AUTOREPLY_WORK_START_TUESDAY'), getenv('AUTOREPLY_LUNCH_START_TUESDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_TUESDAY'), getenv('AUTOREPLY_WORK_STOP_TUESDAY') ],
    ];
    $work_hours[3] = [
        [ getenv('AUTOREPLY_WORK_START_WEDNESDAY'), getenv('AUTOREPLY_LUNCH_START_WEDNESDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_WEDNESDAY'), getenv('AUTOREPLY_WORK_STOP_WEDNESDAY') ],
    ];
    $work_hours[4] = [
        [ getenv('AUTOREPLY_WORK_START_THURSDAY'), getenv('AUTOREPLY_LUNCH_START_THURSDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_THURSDAY'), getenv('AUTOREPLY_WORK_STOP_THURSDAY') ],
    ];
    $work_hours[5] = [
        [ getenv('AUTOREPLY_WORK_START_FRIDAY'), getenv('AUTOREPLY_LUNCH_START_FRIDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_FRIDAY'), getenv('AUTOREPLY_WORK_STOP_FRIDAY') ],
    ];
    $work_hours[6] = [
        [ getenv('AUTOREPLY_WORK_START_SATURDAY'), getenv('AUTOREPLY_LUNCH_START_SATURDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_SATURDAY'), getenv('AUTOREPLY_WORK_STOP_SATURDAY') ],
    ];
    $work_hours[7] = [
        [ getenv('AUTOREPLY_WORK_START_SUNDAY'), getenv('AUTOREPLY_LUNCH_START_SUNDAY') ],
        [ getenv('AUTOREPLY_LUNCH_STOP_SUNDAY'), getenv('AUTOREPLY_WORK_STOP_SUNDAY') ],
    ];

    $messages = [];
    if (!empty(getenv('AUTOREPLY_MEETING_MESSAGE'))) {
        $messages['inMeeting'] = getenv('AUTOREPLY_MEETING_MESSAGE');
    }
    if (!empty(getenv('AUTOREPLY_FOCUSTIME_MESSAGE'))) {
        $messages['focusTime'] = getenv('AUTOREPLY_FOCUSTIME_MESSAGE');
    }
    if (!empty(getenv('AUTOREPLY_OUTOFOFFICE_MESSAGE'))) {
        $messages['outOfOffice'] = getenv('AUTOREPLY_OUTOFOFFICE_MESSAGE');
    }
    if (!empty(getenv('AUTOREPLY_BEFOREWORK_MESSAGE'))) {
        $messages['beforeWork'] = getenv('AUTOREPLY_BEFOREWORK_MESSAGE');
    }
    if (!empty(getenv('AUTOREPLY_AFTERWORK_MESSAGE'))) {
        $messages['afterWork'] = getenv('AUTOREPLY_AFTERWORK_MESSAGE');
    }
    if (!empty(getenv('AUTOREPLY_LUNCHTIME_MESSAGE'))) {
        $messages['lunchTime'] = getenv('AUTOREPLY_LUNCHTIME_MESSAGE');
    }

    $class = new \GoogleChatAutoReply\AutoReply($messages, getenv('AUTOREPLY_REPEAT_DELAY'), getenv('AUTOREPLY_REPLY_DELAY'), $work_hours);
    $class->run();
    exit(1);
