# Google Chat Unavailability Detector and Auto-Responder

As we strive to achieve better work-life balance and improve communication within our teams, it's essential to
have tools that help us manage our availability and notify our colleagues when we're unavailable. This tool is
designed to detect when you're in a meeting, focused on tasks, out of office, taking your lunch breaks or outside your
working hours, and respond accordingly with pre-set messages that you can customise or disable as you see fit.

**Features**
 
* Integrates with your Google Calendar to detect unavailability
* Customisable response messages for each different type of unavailability
* Flexible working hours, lunch time, and working days of the week customization
* Customisable delay between repeat replies
* Easily identifiable by users that it messages are an automated reply

This project requires several API access scopes to your Google account, please read through the [reasons for each scope](#scopes-required)

To use this project you must first [create Google API access](#creating-google-api-access) and follow the [installation instructions](#installation).

**Requirements**

- Docker
- Docker-compose

## Creating Google API access

### Create a Google Cloud Project
- Open the [Google Cloud Console](https://console.cloud.google.com/)
- Create new project
- Give your project a name
- Wait for the project to be created
- Select the project before continuing

### Enable APIs

Go to [APIs and Services](https://console.cloud.google.com/apis/dashboard)

Select [Library](https://console.cloud.google.com/apis/library)
- Search for and enable:
  - `Google People API`
  - `Google Calendar API`
  - `Google Chat API`
    - On the `Configuration` tab, fill in the following:
      - App Status: `LIVE`
      - App name: `Google Chat AutoReply`
      - Avatar URL: `https://lh3.googleusercontent.com/Q-KeOz0WnofnSeLyqvgVQ7VbuMt6ih5JPYK-dSy99xbgCPUc6GgY_RwK8nSX501PchBksl4rzvwmgcbDdCvH=w92-h92`
      - Description: `AutoReply to Google Chat Messages`
      - De-select `Enable interactive features`
    - Click Save

### Create an OAuth Consent Screen

- Go to [OAuth consent screen](https://console.cloud.google.com/apis/credentials/consent)
- Choose `External` and continue
- Fill in the following:
  - App Name: `Google Chat AutoReply`
  - User support email: Enter your email address
  - Developer contact information: Enter your email address
- Click `Save and Continue`
- Click `Save and Continue`
- Click `Save and Continue`
- Click `Back to Dashboard`

### Create OAuth Credentials

- Go to [Credentials](https://console.cloud.google.com/apis/credentials)
- Click `Create Credentials`
- Choose `Oauth client ID`
- Choose `Desktop App`
- Click `Create`
- Download the JSON file and put it in the storage folder as `credentials.json`

## Installation

1. Install the composer requirements:
```shell
docker run --rm -it -v "$PWD:/app:Z" dockyard.visualsoft.io/vs-platform/php-cli-8.1:latest composer-install
```

2. Build the container:
```shell
docker-compose build
```

3. Allow the storage folder to be written to:
```shell
chmod -R ugo+rwx storage
```

4. Run setup and authorise your account via Google:
```shell
docker run --rm -it -v "$PWD/storage:/app/storage:Z" googlechat_autoreply php run.php --setup
```

5. Copy `default.env` to `user.env` and edit to suit your auto-reply preferences:
```shell
cp default.env user.env
```

6. Start the service:
```shell
docker-compose up -d
```

## Scopes required

The following scopes are requested by this application for the following reasons:

| Scope                                                      | Required For                             |
|------------------------------------------------------------|------------------------------------------|
| email                                                      | Required to get current user Email       |
| https://www.googleapis.com/auth/userinfo.profile           | Required to get current user ID          |
| https://www.googleapis.com/auth/chat.spaces.readonly       | Required to get chat spaces              |
| https://www.googleapis.com/auth/chat.messages.readonly     | Required to read chat messages           |
| https://www.googleapis.com/auth/chat.messages.create       | Required to send chat messages           |
| https://www.googleapis.com/auth/contacts.readonly          | Required to get display names of senders |
| https://www.googleapis.com/auth/calendar.settings.readonly | Required to get calendar settings        |
| https://www.googleapis.com/auth/calendar.events.readonly   | Required to get calendar events          |