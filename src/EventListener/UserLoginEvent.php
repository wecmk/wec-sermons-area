<?php

namespace App\EventListener;

use App\Services\Google\GoogleCredentials;
use App\Services\Google\YouTubeVideoMetadataService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class UserLoginEvent implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly GoogleCredentials $googleCredentials,
        private readonly YouTubeVideoMetadataService $youTubeVideoMetadataService
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        if ($event->getFirewallName() !== 'main') {
            return;
        }

        if ($this->security->isGranted('ROLE_API') || $this->security->isGranted('ROLE_ADMIN')) {
            if ($this->googleCredentials->isExpired(15 * 60)) {
                // Attempt silent refresh using stored refresh token before prompting interactive Google login
                if (!$this->youTubeVideoMetadataService->refreshAccessTokenIfNeeded(15 * 60)) {
                    $event->setResponse(new RedirectResponse('/connect/google'));
                }
            }
        }
    }
}
