<?php

namespace App\Jobs;

use App\Mail\GenericCrmMail;
use App\Models\CommunicationLog;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [15, 60, 180];

    public function __construct(public readonly int $messageId) {}

    public function handle(): void
    {
        $message = Message::query()->withoutGlobalScope('bureau')->find($this->messageId);
        if (! $message) {
            return;
        }

        $message->increment('attempts');

        $isSandbox = config('mail.default') === 'log' || config('mail.default') === 'array' || (bool) config('kartavya.communication.sandbox');

        try {
            Mail::to($message->recipient)->send(
                new GenericCrmMail($message->subject ?: 'Notification from Kartavya Matrimony CRM', $message->body),
            );

            $status = $isSandbox ? 'accepted_sandbox' : 'sent';
            $message->update([
                'provider' => 'laravel_mail_'.config('mail.default'),
                'status' => $status,
                'is_sandbox' => $isSandbox,
                'sent_at' => now(),
                'error_message' => null,
            ]);

            CommunicationLog::query()->withoutGlobalScope('bureau')->create([
                'bureau_id' => $message->bureau_id,
                'message_id' => $message->id,
                'client_id' => $message->client_id,
                'channel' => 'email',
                'provider' => 'laravel_mail_'.config('mail.default'),
                'event' => 'dispatch_accepted',
                'status' => $status,
                'recipient' => $message->recipient,
                'is_sandbox' => $isSandbox,
                'response_payload' => ['mailer' => config('mail.default')],
                'logged_at' => now(),
            ]);
        } catch (Throwable $e) {
            $message->update([
                'status' => 'failed',
                'failed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            CommunicationLog::query()->withoutGlobalScope('bureau')->create([
                'bureau_id' => $message->bureau_id,
                'message_id' => $message->id,
                'client_id' => $message->client_id,
                'channel' => 'email',
                'provider' => 'laravel_mail_'.config('mail.default'),
                'event' => 'send_failed',
                'status' => 'failed',
                'recipient' => $message->recipient,
                'is_sandbox' => $isSandbox,
                'error_message' => $e->getMessage(),
                'logged_at' => now(),
            ]);

            throw $e;
        }
    }
}
