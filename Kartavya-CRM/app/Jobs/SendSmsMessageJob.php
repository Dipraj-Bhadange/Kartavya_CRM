<?php

namespace App\Jobs;

use App\Models\CommunicationLog;
use App\Models\Message;
use App\Services\Communication\Contracts\SmsProviderInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendSmsMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [15, 60, 180];

    public function __construct(public readonly int $messageId) {}

    public function handle(SmsProviderInterface $provider): void
    {
        $message = Message::query()->withoutGlobalScope('bureau')->with('template')->find($this->messageId);
        if (! $message) {
            return;
        }

        $message->increment('attempts');

        $result = $provider->send($message->recipient, $message->body, [
            'provider_template_id' => $message->template?->provider_template_id,
        ]);

        $status = $result['status'];
        $update = [
            'provider' => $result['provider'],
            'provider_message_id' => $result['provider_message_id'],
            'status' => $status,
            'is_sandbox' => $result['is_sandbox'],
            'error_message' => $result['error'],
        ];

        if ($status === 'sent' || $status === 'accepted_sandbox') {
            $update['sent_at'] = now();
        } elseif ($status === 'failed') {
            $update['failed_at'] = now();
        }

        $message->update($update);

        CommunicationLog::query()->withoutGlobalScope('bureau')->create([
            'bureau_id' => $message->bureau_id,
            'message_id' => $message->id,
            'client_id' => $message->client_id,
            'channel' => 'sms',
            'provider' => $result['provider'],
            'event' => $status === 'failed' ? 'send_failed' : 'dispatch_accepted',
            'status' => $status,
            'provider_message_id' => $result['provider_message_id'],
            'recipient' => $message->recipient,
            'is_sandbox' => $result['is_sandbox'],
            'request_payload' => ['recipient' => $message->recipient],
            'response_payload' => $result['raw'],
            'error_message' => $result['error'],
            'logged_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $message = Message::query()->withoutGlobalScope('bureau')->find($this->messageId);
        if (! $message) {
            return;
        }

        $message->update([
            'status' => 'failed',
            'failed_at' => now(),
            'error_message' => $exception->getMessage(),
        ]);
    }
}
