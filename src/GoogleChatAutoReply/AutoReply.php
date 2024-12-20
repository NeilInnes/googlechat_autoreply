<?php

    namespace GoogleChatAutoReply;

    use Google\Service\Calendar;
    use Google\Service\HangoutsChat;
    use Google\Service\HangoutsChat\Space;
    use Google\Service\HangoutsChat\Message;
    use Google\Service\PeopleService;
    use Google\Service\PeopleService\Person;

    class AutoReply {
        protected string $autoReplyText = '';
        protected array $autoReplyMessages = [];
        protected bool $ignoreBots = true;
        protected int $sleepTime = 30;

        protected string $statusPath = 'storage/status.srz';

        protected int $authFailures = 0;
        protected int $lastRunTime = 0;
        protected int $startRunTime = 0;
        protected array $sentReplies = [];
        protected int $repeatDelay = 1800;
        protected int $replyDelay = 300;
        protected array $workHours = [];
        protected array $busyTimes = [];
        protected int $busyTimesLastRefresh = 0;
        protected int $busyTimesRefreshTime = 300;

        protected PeopleService $peopleService;
        protected HangoutsChat $chatService;
        protected Calendar $calendarService;

        public function __construct($autoReplyMessages, $repeatDelay, $replyDelay, $work_hours) {
            $this->autoReplyMessages = $autoReplyMessages;
            $this->repeatDelay = (int)trim($repeatDelay);
            $this->replyDelay = (int)trim($replyDelay);
            $this->workHours = $work_hours;

            //Timezone must be UTC to match Google Chat timestamps
            date_default_timezone_set('UTC');

            if (php_sapi_name() != 'cli') {
                Output::fatal('This application must be run on the command line!');
                exit(1);
            }

            if (!file_exists($this->statusPath) && !is_writable(dirname($this->statusPath))) {
                Output::fatal($this->statusPath.' is not writable!');
                exit(1);
            }

            if (empty($this->autoReplyMessages)) {
                Output::fatal('AutoReply messages are not set!');
                exit(1);
            }

            if (!Authorisation::loadGoogleClient()) {
                Output::fatal('Authorisation failed');
                Output::error(Authorisation::getError());
                exit(1);
            }
        }

        public function run(): void
        {
            // 1 hour runtime
            set_time_limit(3600);
            $stop_time = (time()+3600);

            $this->loadStatus();

            $loopCount = 0;
            while(true) {

                try {
                    if (Authorisation::loadGoogleClient()) {
                        $this->authFailures = 0;

                        /*

                        $this->calendarService = new Google\Service\Calendar(Authorisation::getGoogleClient());

                        $postBodyItem = new \Google\Service\Calendar\FreeBusyRequestItem;
                        $postBodyItem->setId('primary');

                        $postBody = new \Google\Service\Calendar\FreeBusyRequest;
                        $postBody->setTimeMin(date("c", strtotime('2024-11-14 06:35:00')));
                        $postBody->setTimeMax(date("c", strtotime('2024-11-14 06:35:00')+600));
                        $postBody->setTimeZone("Europe/London");
                        $postBody->setItems([$postBodyItem]);

                        $freeBusyCalendars = $this->calendarService->freebusy->query($postBody)->getCalendars();

                        print_r($freeBusyCalendars['primary']);

                        print_r($freeBusyCalendars['primary']->getBusy());
                        exit;
                        */

                        /*
                        print_r($this->calendarService->settings->listSettings());
                        print_r($this->calendarService->settings->get('timezone')->getValue());
                        print_r($this->calendarService->settings->get('locale')->getValue());
                        exit;
                        */

                        $autoreply_enabled = false;
                        $autoreply_type = 'default';
                        $autoreply_until = 0;

                        $this->getBusyTimes();

                        foreach ($this->busyTimes as $busyTime) {
                            if ($busyTime['start'] <= time() && $busyTime['end'] > time()) {
                                Output::debug('Busy Time! '.date('c', $busyTime['start']).' - '.date('c', $busyTime['end']).' : '.$busyTime['type']);

                                if (!empty($this->autoReplyMessages[$busyTime['type']])) {
                                    $autoreply_until = $busyTime['end'];
                                    $autoreply_type = $busyTime['type'];
                                    $autoreply_enabled = true;

                                    //TODO what about events going over to the next day?
                                    $this->autoReplyText = str_replace('###UNTIL_TIME###', date('H:i', $autoreply_until), $this->autoReplyMessages[$autoreply_type]);
                                    Output::debug('Message: '.$this->autoReplyText);
                                    break;
                                }
                            }
                        }

                        if ($autoreply_enabled) {
                            Output::info('Auto-reply enabled! Type: '.$autoreply_type);
                        } else {
                            Output::info('No Auto-reply');
                        }

                        $this->startRunTime = time();
                        if ($autoreply_enabled) {
                            $loopCount++;

                            $this->peopleService = new PeopleService(Authorisation::getGoogleClient());
                            $this->chatService = new HangoutsChat(Authorisation::getGoogleClient());
                            Output::debug('Replying to messages since '.date('Y-m-d\TH:i:s-00:00', $this->lastRunTime));

                            if ($this->checkSpaces()) {
                                if ($loopCount > 20) {
                                    $this->pruneStatus();
                                    $loopCount = 0;
                                }
                            }
                        }
                        $this->saveStatus();
                    } else {
                        Output::warn('Authorisation failed');
                        Output::warn(Authorisation::getError());
                        $this->authFailures++;
                        if ($this->authFailures > 60) {
                            Output::fatal('Too many authorisation failures - exiting');
                            exit(1);
                        }
                    }
                } catch (\Exception $e) {
                    Output::error(print_r($e, true));
                    //exit(1);
                }

                if (time() >= ($stop_time-$this->sleepTime)) {
                    Output::fatal('Hit max runtime - restarting');
                    exit(0);
                }

                sleep($this->sleepTime);
            }
        }

        protected function getBusyTimes(): bool
        {
            if ($this->busyTimesLastRefresh < (time()-$this->busyTimesRefreshTime)) {

                $currentBusyTimes = $this->busyTimes;

                if ($this->getWorkingHours() && $this->getCalendarEvents()) {
                    usort($this->busyTimes, function($a, $b) {
                        if($a['start'] > $b['start']) {
                            return 1;
                        }
                        elseif($a['start'] < $b['start']) {
                            return -1;
                        }
                        else {
                            return 0;
                        }
                    });
                    $this->busyTimesLastRefresh = floor(time()/300)*300;
                    Output::debug('Refreshed busyTimes');
                    return true;
                }

                $this->busyTimes = $currentBusyTimes;
                return false;
            }

            return true;
        }

        protected function getCalendarEvents(): bool
        {
            try {
                $this->calendarService = new Calendar(Authorisation::getGoogleClient());

                // Get the next 10 events on the user's calendar.
                $optParams = array(
                    'maxResults' => 10,
                    'orderBy' => 'startTime',
                    'singleEvents' => true,
                    'timeMin' => date('c'),
                    'timeMax' => date('c', strtotime('tomorrow')),
                    'timeZone' => 'UTC',
                    'eventTypes' => [
                        'default', // Regular events
                        'focusTime', // Focus time events.
                        'fromGmail', // Events from Gmail.
                        'outOfOffice', // Out of office events
                    ],
                );
                $results = $this->calendarService->events->listEvents('primary', $optParams);
                $calendar_events = $results->getItems();

                foreach ($calendar_events as $calendar_event) {
                    $attending = false;

                    if (!empty($calendar_event->getAttendees())) {
                        foreach ($calendar_event->getAttendees() as $attendee) {
                            if ($attendee->getEmail() == Authorisation::getUserEmail()) {
                                if ($attendee->getResponseStatus() == 'accepted' || $attendee->getResponseStatus() == 'tentative') {
                                    $attending = true;
                                }
                            }
                        }
                    } else {
                        $attending = true;
                    }

                    if ($attending || $calendar_event->getCreator()->getEmail() == Authorisation::getUserEmail()) {
                        $start = $calendar_event->getStart()->getDateTime();
                        if (empty($start)) {
                            $start = $calendar_event->getStart()->getDate().'T00:00:00Z';
                        }
                        $end = $calendar_event->getEnd()->getDateTime();
                        if (empty($end)) {
                            $end = $calendar_event->getEnd()->getDate().'T00:00:00Z';
                        }

                        $this->busyTimes[] = [
                            'start' => strtotime($start),
                            'end' => strtotime($end),
                            'type' => ($calendar_event->getEventType()=='default' || $calendar_event->getEventType()=='fromGmail'?'inMeeting':$calendar_event->getEventType()),
                        ];
                    }
                }
            } catch (\Exception $e) {
                print_r($e);
                return false;
            }

            return true;
        }

        protected function getWorkingHours(): bool
        {
            for($x = 0; $x <= 2; $x++) {
                $time = strtotime('today + '.$x.' day');
                foreach($this->workHours as $dayOfWeek => $workHours) {
                    if (date('N', $time) == $dayOfWeek) {
                        $this->processWorkHours($workHours, date('Y-m-d', $time));
                    }
                }
            }

            return true;
        }

        protected function processWorkHours($workHours, $date): bool
        {
            if (!empty($workHours[0][0]) && !empty($workHours[1][1])) {
                $this->busyTimes[strtotime($date.'T00:00:00Z')] = [
                    'start' => strtotime($date.'T00:00:00Z'),
                    'end' => strtotime($date.'T'.$workHours[0][0].':00Z'),
                    'type' => 'beforeWork',
                ];
                ;
                if (!empty($workHours[0][1]) && !empty($workHours[1][0])) {
                    $this->busyTimes[strtotime($date.'T'.$workHours[0][1].':00Z')] = [
                        'start' => strtotime($date.'T'.$workHours[0][1].':00Z'),
                        'end' =>  strtotime($date.'T'.$workHours[1][0].':00Z'),
                        'type' => 'lunchTime',
                    ];
                }
                $this->busyTimes[strtotime($date.'T'.$workHours[1][1].':00Z')] = [
                    'start' => strtotime($date.'T'.$workHours[1][1].':00Z'),
                    'end' => strtotime(date('Y-m-d', strtotime($date.' + 1 day')).'T00:00:00Z'),
                    'type' => 'afterWork',
                ];
            } else {
                $this->busyTimes[strtotime($date.'T00:00:00Z')] = [
                    'start' => strtotime($date.'T00:00:00Z'),
                    'end' => strtotime(date('Y-m-d', strtotime($date.' + 1 day')).'T00:00:00Z'),
                    'type' => 'outOfOffice',
                ];
            }

            return true;
        }

        protected function loadStatus(): void
        {
            if (file_exists($this->statusPath)) {
                $status = @unserialize(file_get_contents($this->statusPath));
                $this->lastRunTime = $status['last_run'];
                if ($this->lastRunTime < time()-600) {
                    $this->lastRunTime = time()-600;
                }
                if (isset($status['space_replies']) && is_array($status['space_replies'])) {
                    $this->sentReplies = $status['space_replies'];
                }
            } else {
                $this->lastRunTime = time();
                $this->sentReplies = [];
            }
        }

        protected function saveStatus(): void
        {
            $this->lastRunTime = $this->startRunTime;
            $status = [
                'last_run' => $this->lastRunTime,
                'space_replies' => $this->sentReplies
            ];
            file_put_contents($this->statusPath, serialize($status));
        }

        protected function pruneStatus(): void
        {
            foreach($this->sentReplies as $key => $sent_at)
            {
                if ($sent_at < time()-($this->repeatDelay+60)) {
                    unset($this->sentReplies[$key]);
                }
            }
        }

        protected function checkSpaces(): bool
        {
            try {
                $spaces = $this->chatService->spaces->listSpaces(
                    [
                        'pageSize' => 25,
                        'filter' => 'spaceType = "GROUP_CHAT" OR spaceType = "DIRECT_MESSAGE"'
                    ]
                );
                foreach ($spaces as $space) {
                    if (!$this->processSpace($space)) {
                        return false;
                    }
                }

                return true;
            } catch (\Exception $e) {
                print_r($e);
                //exit(1);
            }

            return false;
        }

        protected function processSpace(Space $space): bool
        {
            //Ignore bot only spaces
            if ($space->singleUserBotDm == 1 && $this->ignoreBots) {
                return true;
            }

            try {
                Output::verbose('Processing space '.$space->name);

                $messages = $this->chatService->spaces_messages->listSpacesMessages(
                    $space->name,
                    [
                        'orderBy' => 'createTime DESC',
                        'pageSize' => 10,
                        'showDeleted' => false,
                        'filter' => 'createTime > "'.date('Y-m-d\TH:i:s-00:00', ($this->lastRunTime-$this->replyDelay)).'"'
                    ]
                )->getMessages();

                //No messages, this is OK
                if (empty($messages)) {
                    return true;
                }

                $messageCount = 0;
                foreach ($messages as $message) {
                    $messageCount++;

                    //Once we hit a reply from the user, ignore all further messages
                    if ($message->getSender()->getName() == 'users/'.Authorisation::getUserId()) {
                        break;
                    }

                    //Ignore any replies from this user
                    if ($message->getSender()->getName() == 'users/'.Authorisation::getUserId()) {
                        continue;
                    }

                    //Ignore any bot messages
                    if ($message->getSender()->getType() != 'HUMAN' && $this->ignoreBots) {
                        continue;
                    }

                    //Ignore any messages that haven't hit the reply delay yet
                    if (strtotime($message->getCreateTime()) > (time()-$this->replyDelay)) {
                        Output::debug(' - ignoring; not hit reply delay');
                        continue;
                    }

                    if (!$this->processMessage($space, $message)) {
                        return false;
                    }
                }

                return true;
            } catch (\Exception $e) {
                print_r($e);
            }

            return false;
        }

        protected function processMessage(Space $space, Message $message): bool
        {
            try {
                //Attempt to get senders display name
                $display_name = $this->getDisplayName($message->getSender()->getName());

                Output::debug('MESSAGE FROM: '.($display_name ?: 'Unknown'));
                Output::verbose($message->getText());

                if ($space->getSpaceType() == 'GROUP_CHAT') {
                    $mentioned = false;
                    foreach ($message->getAnnotations() as $annotation) {
                        if ($annotation->getType() == 'USER_MENTION') {
                            Output::debug(' - mention; '.$annotation->getUserMention()->getUser()->getName());
                            if ($annotation->getUserMention()->getUser()->getName() == 'users/'.Authorisation::getUserId()) {
                                $mentioned = true;
                            }
                        }
                    }
                    if (!$mentioned) {
                        Output::debug(' - ignoring; group chat without mention');
                        return true;
                    }
                }

                $space_thread_key = $message->getSpace()->getName().'_'.$message->getThread()->getThreadKey();
                if ($this->checkRecentlySent($space_thread_key)) {
                    Output::debug(' - ignoring; recently auto-replied');
                    return true;
                };

                if ($this->sendReply($message, $display_name)) {
                    Output::debug(' - auto-replied');
                    $this->storeRecentlySent($space_thread_key);
                }

                return true;
            } catch (\Exception $e) {
                print_r($e);
            }

            return false;
        }

        protected function getDisplayName(string $sender_id): string
        {
            try {
                $sender = $this->peopleService->people->get(
                    str_replace('users/', 'people/', $sender_id),
                    [
                        'personFields' => 'names'
                    ]
                );

                if ($sender instanceof Person) {
                    $names = $sender->getNames();
                    if (!empty($names)) {
                        foreach($names as $name) {
                            return $name->getDisplayName();
                        }
                    }
                }
            } catch (\Exception $e) {
                print_r($e);
            }

            return false;
        }

        protected function sendReply(Message $message, string $display_name): bool
        {
            try {
                $reply_message = new Message();
                $reply_message->setText(
                    str_replace('###USER###',($display_name ?: ''),$this->autoReplyText)
                );
                $reply_message->setThread($message->getThread());
                $replyMessage = $this->chatService->spaces_messages->create(
                    $message->getSpace()->getName(),
                    $reply_message,
                    ['messageReplyOption' => 'REPLY_MESSAGE_OR_FAIL']
                );

                if ($replyMessage instanceof Message) {
                    return true;
                }
            } catch (\Exception $e) {
                print_r($e);
            }

            return false;
        }

        protected function checkRecentlySent($space_thread_key)
        {
            if (isset($this->sentReplies[$space_thread_key]) && $this->sentReplies[$space_thread_key] > time()-$this->repeatDelay) {
                //Only send a new auto-reply until we are over the repeat delay
                return true;
            }

            return false;
        }

        protected function storeRecentlySent($space_thread_key)
        {
            $this->sentReplies[$space_thread_key] = time();
        }
    }
