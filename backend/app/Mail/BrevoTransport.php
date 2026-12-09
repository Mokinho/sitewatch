<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Brevo's HTTPS API instead of SMTP.
 *
 * Many hosts (Render's free tier included) block outbound SMTP ports,
 * but a normal HTTPS request on port 443 always gets through.
 */
class BrevoTransport extends AbstractTransport
{
    public function __construct(private readonly ?string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0];

        $payload = array_filter([
            'sender' => $this->address($from),
            'to' => array_map($this->address(...), $email->getTo()),
            'replyTo' => ($reply = $email->getReplyTo()[0] ?? null) ? $this->address($reply) : null,
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ]);

        $response = Http::withHeaders(['api-key' => (string) $this->apiKey])
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new \RuntimeException('Brevo rejected the email: '.$response->body());
        }
    }

    private function address(Address $address): array
    {
        return array_filter(['email' => $address->getAddress(), 'name' => $address->getName() ?: null]);
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
