<?php

    namespace GoogleChatAutoReply;

    use Exception;
    use Google\Service\Oauth2 as GoogleOauth2;
    use Google\Client as GoogleClient;
    use Google\Exception as GoogleException;

    class Authorisation {
        protected static string $tokenPath = 'storage/token.json';
        protected static string $credentialsPath = 'storage/credentials.json';
        protected static GoogleClient $googleClient;
        protected static string $error = 'No error message';
        protected static string $currentUserId = '';
        protected static string $currentUserEmail = '';

        public static function getUserId(): string {
            return static::$currentUserId;
        }

        public static function getUserEmail(): string {
            return static::$currentUserEmail;
        }

        public static function getError(): string {
            return static::$error;
        }

        public static function getGoogleClient(): GoogleClient {
            return static::$googleClient;
        }

        public static function loadGoogleClient($renew = false): bool {
            if (!file_exists(static::$tokenPath) && !is_writable(dirname(static::$tokenPath))) {
                static::$error = static::$tokenPath.' is not writable!'.PHP_EOL;
                return false;
            }

            if (!file_exists(static::$credentialsPath)) {
                static::$error = static::$credentialsPath.' does not exist!'.PHP_EOL;
                return false;
            }

            if (static::createGoogleClient()) {
                if ($renew || static::loadToken()) {
                    static::newToken();
                }

                if (static::checkToken()) {
                    return true;
                }
            }

            return false;
        }

        protected static function createGoogleClient(): bool
        {
            try {
                static::$googleClient = new GoogleClient();
                static::$googleClient->setApplicationName('Google Chat AutoReply');
                static::$googleClient->setAuthConfig(static::$credentialsPath);
                static::$googleClient->setAccessType('offline');
                static::$googleClient->setRedirectUri('http://localhost/');
    
                //Required to get current user Email
                static::$googleClient->addScope('email');
                //Required to get current user ID
                static::$googleClient->addScope('https://www.googleapis.com/auth/userinfo.profile');
                //Required to get chat spaces
                static::$googleClient->addScope('https://www.googleapis.com/auth/chat.spaces.readonly');
                //Required to read chat messages
                static::$googleClient->addScope('https://www.googleapis.com/auth/chat.messages.readonly');
                //Required to send chat messages
                static::$googleClient->addScope('https://www.googleapis.com/auth/chat.messages.create');
                //Required to get display names of senders
                static::$googleClient->addScope('https://www.googleapis.com/auth/contacts.readonly');
                //Required to get calendar settings
                static::$googleClient->addScope('https://www.googleapis.com/auth/calendar.settings.readonly');
                //Required to get calendar events
                static::$googleClient->addScope('https://www.googleapis.com/auth/calendar.events.readonly');
                static::$googleClient->addScope('https://www.googleapis.com/auth/calendar.readonly');
                
                return true;
            } catch (GoogleException $e) {
                static::$error = 'Error: '.$e->getMessage();
                return false;
            }
        }

        protected static function checkToken(): bool
        {
            try {
                $oauth_service = new GoogleOauth2(static::$googleClient);
                if (!empty($oauth_service->tokeninfo()->getUserId()) && !empty($oauth_service->tokeninfo()->getEmail())) {
                    static::$currentUserId = $oauth_service->tokeninfo()->getUserId();
                    static::$currentUserEmail = $oauth_service->tokeninfo()->getEmail();
                    return true;
                } else {
                    static::$error = 'Could not get current user ID!'.PHP_EOL;
                }
            } catch (Exception $e) {
                static::$error = 'Error: '.$e->getMessage();
            }

            return false;
        }

        protected static function loadToken(): bool
        {
            // Load previously authorised token from a file, if it exists.
            if (file_exists(static::$tokenPath)) {
                $accessToken = json_decode(file_get_contents(static::$tokenPath), true);
                static::$googleClient->setAccessToken($accessToken);
            }
            // If there is no previous token, or it's expired.
            if (static::$googleClient->isAccessTokenExpired()) {
                $refresh_token = static::$googleClient->getRefreshToken();
                if (!empty($refresh_token)) {
                    Output::info('Refreshing Token');
                    // Refresh the token if possible, else fetch a new one.
                    static::$googleClient->fetchAccessTokenWithRefreshToken($refresh_token);

                    if (!static::$googleClient->isAccessTokenExpired()) {
                        if (!static::saveToken()) {
                            static::$error = 'Could not save token';
                            return false;
                        }
                        return true;
                    }
                }
            }

            return false;
        }

        protected static function saveToken(): bool
        {
            // Save the token to a file.
            if (!file_exists(dirname(static::$tokenPath))) {
                if (!mkdir(dirname(static::$tokenPath), 0700, true)) {
                    return false;
                }
            }
            if (!file_put_contents(static::$tokenPath, json_encode(static::$googleClient->getAccessToken()))) {
                return false;
            }

            return true;
        }

        /**
         * Generates an authorised API client.
         *
         * @return bool If an authorised client has been acquired
         */
        protected static function newToken(): bool
        {
            // If there is no previous token, or it's expired.
            if (static::$googleClient->isAccessTokenExpired()) {
                // Request authorisation from the user.
                $authUrl = static::$googleClient->createAuthUrl();
                printf("Open the following link in your browser:\n%s\nEnter URL you were redirected to:\n", $authUrl);
                $redirectUrl = trim(fgets(STDIN));
                $query_string = parse_url($redirectUrl, PHP_URL_QUERY);
                parse_str($query_string, $result);
                if (!isset($result['code'])) {
                    static::$error = 'Could not get token from URL'.PHP_EOL;
                    return false;
                }
                $authCode = $result['code'];

                // Exchange authorisation code for an access token.
                $accessToken = static::$googleClient->fetchAccessTokenWithAuthCode($authCode);
                static::$googleClient->setAccessToken($accessToken);

                // Check to see if there was an error.
                if (array_key_exists('error', $accessToken)) {
                    static::$error = implode(', ', $accessToken);
                    return false;
                }

                if (!static::saveToken()) {
                    static::$error = 'Could not save token';
                    return false;
                }
            }

            return true;
        }
    }