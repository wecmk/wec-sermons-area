<?php

namespace App\Services\Google;

use App\Entity\Event;
use Google\Service\YouTube;
use Google\Service\YouTube\LiveBroadcast;
use Google_Client;
use Google_Service_YouTube;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\RouterInterface;

class YouTubeVideoMetadataService
{
    public ?string $_redirectURI = null;
    private ?Google_Service_YouTube $google_Service_YouTube = null;
    private readonly Google_Client $client;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly RouterInterface $router,
        private readonly GoogleCredentials $googleCredentials,
        private readonly string $OAUTH_GOOGLE_CLIENT_ID,
        private readonly string $OAUTH_GOOGLE_CLIENT_SECRET,
        ?Google_Client $client = null
    ) {
        if ($client !== null) {
            $this->client = $client;
        } else {
            $config = [
                'client_id' => $this->OAUTH_GOOGLE_CLIENT_ID,
                'client_secret' => $this->OAUTH_GOOGLE_CLIENT_SECRET,
                'access_type' => 'offline',
                'api_format_v2' => true,
            ];
            $this->client = new Google_Client($config);
            $this->client->setLogger($this->logger);
        }
    }

    /**
     * Ensures a valid OAuth2 access token is available, refreshing silently via the stored refresh token if needed.
     *
     * @return bool true if a valid access token is ready; false if interactive re-authentication is required
     */
    public function refreshAccessTokenIfNeeded(int $bufferSeconds = 300): bool
    {
        $accessToken = $this->googleCredentials->getAccessToken();
        if ($accessToken !== null && $accessToken !== '' && !$this->googleCredentials->isExpired($bufferSeconds)) {
            return true;
        }

        if (!$this->googleCredentials->hasRefreshToken()) {
            $this->logger->warning('Google OAuth2 access token expired and no refresh token is stored.');

            return false;
        }

        $refreshToken = (string) $this->googleCredentials->getRefreshToken();
        $this->logger->info('Refreshing Google OAuth2 access token using stored refresh token.');

        $tokenResponse = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);

        if (!is_array($tokenResponse) || isset($tokenResponse['error']) || empty($tokenResponse['access_token'])) {
            $errorDetail = is_array($tokenResponse)
                ? (string) ($tokenResponse['error_description'] ?? $tokenResponse['error'] ?? 'Unknown OAuth2 refresh error')
                : 'Invalid OAuth2 refresh response';
            $this->logger->error('Failed to refresh Google OAuth2 token: ' . $errorDetail);

            return false;
        }

        $expiresIn = (int) ($tokenResponse['expires_in'] ?? 3600);
        $expiresAt = time() + $expiresIn;

        $this->googleCredentials->setAccessToken((string) $tokenResponse['access_token'], false);
        if (!empty($tokenResponse['refresh_token'])) {
            $this->googleCredentials->setRefreshToken((string) $tokenResponse['refresh_token'], false);
        }
        $this->googleCredentials->setExpires($expiresAt, false);
        $this->googleCredentials->persist();

        return true;
    }

    public function googleServiceYouTube(): Google_Service_YouTube
    {
        if ($this->google_Service_YouTube !== null && !$this->googleCredentials->isExpired(60)) {
            return $this->google_Service_YouTube;
        }

        $this->refreshAccessTokenIfNeeded(60);

        $now = time();
        $expiresIn = max(0, $this->googleCredentials->getExpires() - $now);
        $accessKeys = [
            'access_token' => (string) $this->googleCredentials->getAccessToken(),
            'expires_in' => $expiresIn,
            'created' => $now,
        ];
        if ($this->googleCredentials->hasRefreshToken()) {
            $accessKeys['refresh_token'] = $this->googleCredentials->getRefreshToken();
        }

        $this->client->setAccessToken($accessKeys);
        if ($this->_redirectURI !== null) {
            $this->client->setRedirectUri($this->_redirectURI);
        }
        $this->client->setAccessType('offline');

        return $this->google_Service_YouTube = new Google_Service_YouTube($this->client);
    }

    public function extractVideoId(?string $youTubeLink): ?string
    {
        if ($youTubeLink === null || trim($youTubeLink) === '') {
            return null;
        }

        $link = trim($youTubeLink);

        if (str_contains($link, '/live/')) {
            $parts = explode('/live/', $link, 2);
            $id = explode('?', $parts[1], 2)[0];
            $id = trim($id, '/');

            return $id !== '' ? $id : null;
        }

        if (str_contains($link, 'youtube.com')) {
            $query = parse_url($link, PHP_URL_QUERY);
            if (is_string($query)) {
                parse_str($query, $params);
                if (!empty($params['v']) && is_string($params['v'])) {
                    return $params['v'];
                }
            }

            return null;
        }

        if (str_contains($link, 'youtu.be')) {
            $path = parse_url($link, PHP_URL_PATH);
            if (is_string($path)) {
                $id = trim($path, '/');

                return $id !== '' ? $id : null;
            }
        }

        return null;
    }

    public function updateVideo(Event $event)
    {
        $videoId = $this->extractVideoId($event->getYouTubeLink());
        if ($videoId === null) {
            return null;
        }

        $youtube = $this->googleServiceYouTube();

        $this->logger->debug('Updating YouTube video: ' . $videoId);

        $listResponse = $youtube->videos->listVideos(
            'snippet,status',
            ['id' => $videoId]
        );
        $this->logger->debug('Searched for videos. Count of videos: ' . $listResponse->count());

        $video = null;

        if ($listResponse->count() > 0) {
            $video = $listResponse->getItems()[0];
            $videoTitle = $event->getTitle() === '' ? $event->getDate()->format('l d F Y') : $event->getTitle();
            $videoApm = '';
            $searchText = (date('D') === 'Sun') ? 'Today' : 'Next Sunday';
            $searchDate = (int) strtotime($searchText);
            $isTodayOrNextSunday = $searchDate <= (int) $event->getDate()->format('U');

            if ($isTodayOrNextSunday) {
                if ($event->getApm() === 'AM') {
                    $videoApm = ' - 10:30 AM service';
                } elseif ($event->getApm() === 'PM') {
                    $videoApm = ' - 6:30 PM service';
                }
            } elseif ($event->getReading() !== '') {
                $videoApm = ' | ' . $event->getReading();
            }

            $videoSpeaker = $event->getSpeaker() ?? '';

            $video->getSnippet()->setTitle($videoTitle . $videoApm . ' | ' . $videoSpeaker);
            if ((int) $event->getDate()->format('U') > (int) strtotime('10 April 2021')) {
                if (!$isTodayOrNextSunday) {
                    // Videos once we started singing (23rd May 2021) to be unlisted
                    if ($event->getDate()->getTimestamp() > 1621724400) {
                        $video->getStatus()->setPrivacyStatus('unlisted');
                    } else {
                        $video->getStatus()->setPrivacyStatus('public');
                    }
                }
                $youtube->videos->update('snippet,status', $video);
            }
        } else {
            $this->logger->debug('No videos loaded for id: ' . $videoId);
        }

        return $video;
    }

    public function createLiveBroadcast(Event $event): ?string
    {
        $videoId = $this->extractVideoId($event->getYouTubeLink());
        if ($videoId === null) {
            return null;
        }

        $youtube = $this->googleServiceYouTube();

        $listResponse = $youtube->videos->listVideos(
            'snippet,status',
            ['id' => $videoId]
        );
        $this->logger->debug('Searched for videos. Count of videos: ' . $listResponse->count());

        $liveBroadcast = new LiveBroadcast();
        $liveBroadcastSnippet = new YouTube\LiveBroadcastSnippet();
        $startDateTime = new \DateTime('2021-10-03 23:21:46');
        $liveBroadcastSnippet->setScheduledStartTime($startDateTime->format(\DateTimeInterface::ATOM));
        $liveBroadcastSnippet->setTitle($event->getDate()->format('l j M Y ') . ' | ');
        $liveBroadcast->setSnippet($liveBroadcastSnippet);

        $contentDetails = new YouTube\LiveBroadcastContentDetails();
        $contentDetails->setEnableDvr(true);
        $contentDetails->setEnableAutoStart(false);
        $contentDetails->setEnableAutoStop(false);
        $liveBroadcast->setContentDetails($contentDetails);

        $status = new YouTube\LiveBroadcastStatus();
        $status->setPrivacyStatus('unlisted');
        $liveBroadcast->setStatus($status);

        $result = $youtube->liveBroadcasts->insert('snippet,contentDetails,status', $liveBroadcast);

        return $result->getId();
    }
}
