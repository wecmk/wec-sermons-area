<?php

namespace App\Command;

use App\Services\Google\GoogleCredentials;
use App\Services\Google\YouTubeVideoMetadataService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:renewoauth2',
    description: 'Renews the Google OAuth2 access token using the stored refresh token.',
)]
class RenewOAuth2Command extends Command
{
    public function __construct(
        private readonly GoogleCredentials $googleCredentials,
        private readonly YouTubeVideoMetadataService $youTubeVideoMetadataService,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $bufferSeconds = 15 * 60;

        if (!$this->googleCredentials->isExpired($bufferSeconds)) {
            $minutesRemaining = round(($this->googleCredentials->getExpires() - time()) / 60, 1);
            $output->writeln(sprintf('Auth token still valid (expires in %.1f minutes).', $minutesRemaining));

            return Command::SUCCESS;
        }

        $output->writeln('Renewing Google OAuth2 access token...');
        if ($this->youTubeVideoMetadataService->refreshAccessTokenIfNeeded($bufferSeconds)) {
            $output->writeln('Google OAuth2 access token renewed successfully.');

            return Command::SUCCESS;
        }

        $output->writeln('<error>Failed to renew Google OAuth2 token. Check logs or re-authenticate via /connect/google.</error>');

        return Command::FAILURE;
    }
}
