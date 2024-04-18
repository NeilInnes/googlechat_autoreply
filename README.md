# Google Chat AutoReply

## Installation

1. Install the composer requirements:
```shell
docker run --rm -it -v "$PWD:/app:Z" dockyard.visualsoft.io/vs-platform/php-cli-8.1:latest composer-install
```
2. Build the container:
```shell
docker-compose build
```

3. Run setup and authorise your account via Google:
```shell
docker run --rm -it -v "$PWD/storage:/app/storage:Z" googlechat_autoreply php run.php --setup
```

4. Edit the `AUTOREPLY_MESSAGE` environment variable in `docker-compose.yml` to a message of your choosing.

5. Start the service:
```shell
docker-compose up -d
```

## Scopes required

The following scopes are requested by this application for the following reasons:

| Scope                                                  | Required For                             |
|--------------------------------------------------------|------------------------------------------|
| https://www.googleapis.com/auth/userinfo.profile       | Required to get current user ID          |
| https://www.googleapis.com/auth/chat.spaces.readonly   | Required to get chat spaces              |
| https://www.googleapis.com/auth/chat.messages.readonly | Required to read chat messages           |
| https://www.googleapis.com/auth/chat.messages.create   | Required to send chat messages           |
| https://www.googleapis.com/auth/contacts.readonly      | Required to get display names of senders |