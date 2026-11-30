<?php

namespace App\Controller;

use App\Repository\EventRepository;
use App\Services\Google\GoogleCredentials;
use App\Services\Google\YouTubeVideoMetadataService;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Client\Provider\GoogleClient;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\GoogleUser;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use League\OAuth2\Client\Token\AccessToken;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(new Expression("is_granted('ROLE_ADMIN') or is_granted('ROLE_API')"))]
class GoogleController extends AbstractController
{
    /**
     * Link to this controller to start the "connect" process.
     */
    #[Route(path: '/connect/google', name: 'connect_google_start')]
    public function connect(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry
            ->getClient('google_main') // key used in config/packages/knpu_oauth2_client.yaml
            ->redirect(
                ['https://www.googleapis.com/auth/youtube'],
                ['prompt' => 'consent', 'access_type' => 'offline']
            );
    }

    /**
     * After going to Google, you're redirected back here
     * because this is the "redirect_route" configured in config/packages/knpu_oauth2_client.yaml.
     *
     * @throws IdentityProviderException
     */
    #[Route(path: '/connect/google/check', name: 'connect_google_check')]
    public function connectCheck(
        LoggerInterface $logger,
        ClientRegistry $clientRegistry,
        GoogleCredentials $googleCredentials,
        ?string $oauthGoogleAllowedSub = null,
        ?string $oauthGoogleAllowedEmail = null
    ): RedirectResponse {
        /** @var GoogleClient $client */
        $client = $clientRegistry->getClient('google_main');

        try {
            $json = json_encode($client->getAccessToken(), JSON_THROW_ON_ERROR);
            $obj = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

            $accessToken = $obj['access_token'];
            $refreshToken = $obj['refresh_token'] ?? null;
            $expires = (int) $obj['expires'];

            $accessTokenObj = new AccessToken($obj);
            $user = $client->fetchUserFromToken($accessTokenObj);

            $this->assertAllowedGoogleAccount($user, $oauthGoogleAllowedSub, $oauthGoogleAllowedEmail, $logger);

            $googleCredentials->setAccessToken($accessToken, false);
            if ($refreshToken !== null && $refreshToken !== '') {
                $googleCredentials->setRefreshToken($refreshToken, false);
            }
            $googleCredentials->setExpires($expires, false);
            $googleCredentials->persist();
        } catch (IdentityProviderException $e) {
            $logger->error($e->getMessage(), ['exception' => $e]);
            throw $e;
        }

        return $this->redirectToRoute('sermons_home');
    }

    private function assertAllowedGoogleAccount(
        ResourceOwnerInterface $user,
        ?string $oauthGoogleAllowedSub,
        ?string $oauthGoogleAllowedEmail,
        LoggerInterface $logger
    ): void {
        $allowedSub = trim((string) $oauthGoogleAllowedSub);
        $allowedEmail = trim((string) $oauthGoogleAllowedEmail);

        $userId = trim((string) $user->getId());
        $userEmail = $user instanceof GoogleUser ? trim((string) $user->getEmail()) : '';
        $emailVerified = $user instanceof GoogleUser && $user->getEmailVerified() === true;

        if ($allowedSub === '' && $allowedEmail === '') {
            $logger->error('Google OAuth account validation failed: neither OAUTH_GOOGLE_ALLOWED_SUB nor OAUTH_GOOGLE_ALLOWED_EMAIL is configured.', [
                'google_sub' => $userId,
                'google_email' => $userEmail,
            ]);

            throw new \RuntimeException(
                'Google OAuth allowed account is not configured (set OAUTH_GOOGLE_ALLOWED_SUB or OAUTH_GOOGLE_ALLOWED_EMAIL).'
            );
        }

        $subMatches = $allowedSub !== '' && $userId !== '' && hash_equals($allowedSub, $userId);
        $emailMatches = $allowedEmail !== ''
            && $userEmail !== ''
            && $emailVerified
            && hash_equals(strtolower($allowedEmail), strtolower($userEmail));

        if (!$subMatches && !$emailMatches) {
            $logger->warning('Google OAuth account did not match configured allowed sub/email.', [
                'google_sub' => $userId,
                'google_email' => $userEmail,
                'email_verified' => $emailVerified,
            ]);

            throw new \RuntimeException(
                sprintf(
                    "Google Account User not expected (got sub '%s', email '%s')",
                    $userId,
                    $userEmail
                )
            );
        }
    }

    #[Route(path: '/youtube/{id}', name: 'youtube', methods: ['POST'])]
    public function youTube(
        Request $request,
        YouTubeVideoMetadataService $youTubeVideoMetadataService,
        EventRepository $eventRepository,
        int $id
    ): Response {
        $csrfToken = $request->request->get('_token') ?? $request->headers->get('X-CSRF-Token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('youtube_update_' . $id, $csrfToken)) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $event = $eventRepository->findOneBy(['shortId' => $id]);
        if ($event === null) {
            throw $this->createNotFoundException('shortId not found');
        }

        $video = $youTubeVideoMetadataService->updateVideo($event);
        if ($video === null) {
            throw $this->createNotFoundException('YouTube video not found for event');
        }

        return new Response($video->getSnippet()->getTitle(), Response::HTTP_OK);
    }
}
