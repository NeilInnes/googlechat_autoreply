<?php

    use Google\Service\HangoutsChat\Message;
    use Google\Service\PeopleService\Person;

    class AutoReply {
        protected string $autoReplyText = '';
        protected bool $ignoreBots = true;
        protected int $sleepTime = 30;

        protected string $tokenPath = 'storage/token.json';
        protected string $credentialsPath = 'storage/credentials.json';
        protected string $statusPath = 'storage/status.srz';

        protected int $lastRunTime = 0;
        protected int $startRunTime = 0;
        protected array $sentReplies = [];
        protected int $repeatDelay = 1800;
        protected string $currentUserId = '';

        protected Google\Client $googleClient;
        protected Google\Service\PeopleService $peopleService;
        protected Google\Service\HangoutsChat $chatService;

        public function __construct($autoReplyText, $repeatDelay) {
            $this->autoReplyText = trim($autoReplyText);
            $this->repeatDelay = trim($repeatDelay);

            //Timezone must be UTC to match Google Chat timestamps
            date_default_timezone_set('UTC');

            if (php_sapi_name() != 'cli') {
                echo 'This application must be run on the command line!'.PHP_EOL;
                exit(1);
            }

            if (!file_exists($this->tokenPath) && !is_writable(dirname($this->tokenPath))) {
                echo $this->tokenPath.' is not writable!'.PHP_EOL;
                exit(1);
            }
            if (!file_exists($this->statusPath) && !is_writable(dirname($this->statusPath))) {
                echo $this->statusPath.' is not writable!'.PHP_EOL;
                exit(1);
            }
            if (!file_exists($this->credentialsPath)) {
                echo $this->credentialsPath.' does not exist!'.PHP_EOL;
                exit(1);
            }

            if ($this->getGoogleClient()) {
                try {
                    $oauth_service = new Google\Service\Oauth2($this->googleClient);
                    if (!empty($oauth_service->tokeninfo()->userId)) {
                        $this->currentUserId = $oauth_service->tokeninfo()->userId;
                    } else {
                        echo 'Could not get current user ID!'.PHP_EOL;
                        exit(1);
                    }
                } catch (Exception $e) {
                    print_r($e);
                    //exit(1);
                }
            }
        }

        public function run(): void
        {
            if (empty($this->autoReplyText)) {
                echo 'AutoReply message is not set!'.PHP_EOL;
                exit(1);
            }

            $this->loadStatus();

            $loopCount = 0;
            while(true) {
                try {
                    $loopCount++;
                    if ($this->getGoogleClient()) {
                        $this->peopleService = new Google\Service\PeopleService($this->googleClient);
                        $this->chatService = new Google\Service\HangoutsChat($this->googleClient);
                        echo 'Replying to messages since '.date('Y-m-d\TH:i:s-00:00', $this->lastRunTime).PHP_EOL;
                        $this->startRunTime = time();

                        if ($this->checkSpaces()) {
                            if ($loopCount > 20) {
                                $this->pruneStatus();
                                $loopCount = 0;
                            }
                        }
                        $this->saveStatus();
                    }
                } catch (Exception $e) {
                    print_r($e);
                    //exit(1);
                }

                sleep($this->sleepTime);
            }
        }

        /**
         * Generates an authorized API client.
         *
         * @return bool If an authorized client has been acquired
         */
        protected function getGoogleClient(): bool
        {
            $this->googleClient = new Google\Client();
            $this->googleClient->setApplicationName('Google Chat AutoReply');
            $this->googleClient->setAuthConfig($this->credentialsPath);
            $this->googleClient->setAccessType('offline');
            $this->googleClient->setRedirectUri('http://localhost/');

            //Required to get current user ID
            $this->googleClient->addScope('https://www.googleapis.com/auth/userinfo.profile');
            //Required to get chat spaces
            $this->googleClient->addScope('https://www.googleapis.com/auth/chat.spaces.readonly');
            //Required to read chat messages
            $this->googleClient->addScope('https://www.googleapis.com/auth/chat.messages.readonly');
            //Required to send chat messages
            $this->googleClient->addScope('https://www.googleapis.com/auth/chat.messages.create');
            //Required to get display names of senders
            $this->googleClient->addScope('https://www.googleapis.com/auth/contacts.readonly');

            // Load previously authorized token from a file, if it exists.
            if (file_exists($this->tokenPath)) {
                $accessToken = json_decode(file_get_contents($this->tokenPath), true);
                $this->googleClient->setAccessToken($accessToken);
            }

            // If there is no previous token, or it's expired.
            if ($this->googleClient->isAccessTokenExpired()) {
                // Refresh the token if possible, else fetch a new one.
                if ($this->googleClient->getRefreshToken()) {
                    $this->googleClient->fetchAccessTokenWithRefreshToken($this->googleClient->getRefreshToken());
                } else {
                    // Request authorization from the user.
                    $authUrl = $this->googleClient->createAuthUrl();
                    printf("Open the following link in your browser:\n%s\n", $authUrl);
                    print 'Enter URL you were redirected to: ';
                    $redirectUrl = trim(fgets(STDIN));
                    $query_string = parse_url($redirectUrl, PHP_URL_QUERY);
                    parse_str($query_string, $result);
                    if (!isset($result['code'])) {
                        return false;
                    }
                    $authCode = $result['code'];

                    // Exchange authorization code for an access token.
                    $accessToken = $this->googleClient->fetchAccessTokenWithAuthCode($authCode);
                    $this->googleClient->setAccessToken($accessToken);

                    // Check to see if there was an error.
                    if (array_key_exists('error', $accessToken)) {
                        echo implode(', ', $accessToken);
                        return false;
                    }
                }
                // Save the token to a file.
                if (!file_exists(dirname($this->tokenPath))) {
                    mkdir(dirname($this->tokenPath), 0700, true);
                }
                file_put_contents($this->tokenPath, json_encode($this->googleClient->getAccessToken()));
            }
            return true;
        }

        protected function loadStatus(): void
        {
            if (file_exists($this->statusPath)) {
                $status = @unserialize(file_get_contents($this->statusPath));
                $this->lastRunTime = $status['last_run'];
            } else {
                $this->lastRunTime = time();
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
            } catch (Exception $e) {
                print_r($e);
                //exit(1);
            }

            return false;
        }

        protected function processSpace($space): bool
        {
            //Ignore bot only spaces
            if ($space->singleUserBotDm == 1 && $this->ignoreBots) {
                return true;
            }

            try {
                $messages = $this->chatService->spaces_messages->listSpacesMessages(
                    $space->name,
                    [
                        'orderBy' => 'create_time DESC',
                        'pageSize' => 1,
                        'showDeleted' => false,
                        'filter' => 'create_time > "'.date('Y-m-d\TH:i:s-00:00', $this->lastRunTime).'"'
                    ]
                )->getMessages();

                //No messages, this is OK
                if (empty($messages)) {
                    return true;
                }

                foreach ($messages as $message) {
                    if (!$this->processMessage($message)) {
                        return false;
                    }
                }

                return true;
            } catch (Exception $e) {
                print_r($e);
            }

            return false;
        }

        protected function processMessage(Message $message): bool
        {
            try {
                //Ignore bot messages
                if ($message->getSender()->getType() != 'HUMAN' && $this->ignoreBots) {
                    return true;
                }

                //Ignore replies from this user
                if ($message->getSender()->getName() == 'users/'.$this->currentUserId) {
                    return true;
                }

                //Attempt to get senders display name
                $display_name = $this->getDisplayName($message->getSender()->getName());

                echo 'MESSAGE FROM: '.($display_name ?: 'Unknown').' '.$message->getText().PHP_EOL;

                $space_thread_key = $message->getSpace()->getName().'_'.$message->getThread()->getThreadKey();
                if ($this->checkRecentlySent($space_thread_key)) {
                    echo ' - ignoring; recently auto-replied'.PHP_EOL;
                    return true;
                };

                if ($this->sendReply($message, $display_name)) {
                    echo ' - auto-replied'.PHP_EOL;
                    $this->storeRecentlySent($space_thread_key);
                }

                return true;
            } catch (Exception $e) {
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
            } catch (Exception $e) {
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
            } catch (Exception $e) {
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