<?php

declare(strict_types=1);

namespace OroTraining\Bundle\TelegramOrderNotificationBundle\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TelegramNotifier
{
    private const API_URL = 'https://api.telegram.org/bot%s/sendMessage';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly ?string $botToken,
        private readonly ?string $chatId,
    ) {
    }

    public function sendMessage(string $text): void
    {
        if (empty($this->botToken) || empty($this->chatId)) {
            $this->logger->warning('TelegramNotifier: TELEGRAM_BOT_TOKEN or TELEGRAM_CHAT_ID is not configured.');

            return;
        }

        try {
            $this->httpClient->request('POST', sprintf(self::API_URL, $this->botToken), [
                'json' => [
                    'chat_id'    => $this->chatId,
                    'text'       => $text,
                    'parse_mode' => 'HTML',
                ],
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('TelegramNotifier: Failed to send message.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
