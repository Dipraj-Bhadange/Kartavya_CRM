<?php

namespace App\Services\Communication;

use App\Exceptions\ApiException;
use App\Jobs\SendEmailMessageJob;
use App\Jobs\SendSmsMessageJob;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Client;
use App\Models\CommunicationLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use Illuminate\Support\Facades\DB;

class CommunicationService
{
    public function __construct(
        private readonly SubscriptionLimitService $limits,
    ) {}

    /**
     * Queue an outbound message over WhatsApp, SMS, or Email.
     *
     * @param  array<string, mixed>  $data
     */
    public function send(array $data, User $actor): Message
    {
        $bureauId = (int) $actor->bureau_id;
        $channel = (string) $data['channel'];

        $this->limits->assertCanSendCommunication($bureauId, $channel);

        $client = null;
        if (! empty($data['client_id'])) {
            $client = Client::query()->where('bureau_id', $bureauId)->find((int) $data['client_id']);
            if (! $client) {
                throw ApiException::unprocessable('Client does not belong to this bureau.', [
                    'client_id' => ['Invalid client for this bureau.'],
                ]);
            }
        }

        $template = null;
        $body = (string) ($data['body'] ?? '');
        $subject = $data['subject'] ?? null;
        $variables = is_array($data['template_variables'] ?? null) ? $data['template_variables'] : [];

        if (! empty($data['message_template_id'])) {
            $template = MessageTemplate::query()
                ->where('bureau_id', $bureauId)
                ->where('channel', $channel)
                ->find((int) $data['message_template_id']);

            if (! $template) {
                throw ApiException::unprocessable('Message template not found for this channel and bureau.', [
                    'message_template_id' => ['Invalid template.'],
                ]);
            }

            if ($body === '') {
                $body = $template->render($variables);
            }
            if ($subject === null && $template->subject) {
                $subject = $template->subject;
            }
        }

        if (trim($body) === '') {
            throw ApiException::unprocessable('Message body cannot be empty.', [
                'body' => ['Provide a message body or a valid template.'],
            ]);
        }

        $recipient = (string) ($data['recipient'] ?? ($channel === 'email' ? $client?->email : $client?->mobile) ?? '');
        if ($recipient === '') {
            throw ApiException::unprocessable('Recipient address or phone number is required.', [
                'recipient' => ['Recipient is required.'],
            ]);
        }

        $message = DB::transaction(function () use ($bureauId, $actor, $client, $template, $channel, $recipient, $subject, $body, $variables): Message {
            $conversation = Conversation::query()->firstOrCreate(
                [
                    'bureau_id' => $bureauId,
                    'channel' => $channel,
                    'participant_contact' => $recipient,
                ],
                [
                    'client_id' => $client?->id,
                    'assigned_to' => $actor->id,
                    'subject' => $subject,
                    'status' => 'open',
                    'last_message_at' => now(),
                ],
            );

            $conversation->update(['last_message_at' => now()]);

            return Message::query()->create([
                'bureau_id' => $bureauId,
                'conversation_id' => $conversation->id,
                'client_id' => $client?->id,
                'sender_id' => $actor->id,
                'message_template_id' => $template?->id,
                'channel' => $channel,
                'direction' => 'outbound',
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'template_variables' => $variables,
                'status' => 'queued',
                'is_sandbox' => (bool) config('kartavya.communication.sandbox', true),
            ]);
        });

        $this->dispatchJob($message);

        return $message->fresh(['client:id,full_name,client_code', 'template:id,name,slug', 'sender:id,name']);
    }

    public function sendSystemSms(int $bureauId, string $recipient, string $body): Message
    {
        $message = Message::query()->withoutGlobalScope('bureau')->create([
            'bureau_id' => $bureauId,
            'channel' => 'sms',
            'direction' => 'outbound',
            'recipient' => $recipient,
            'body' => $body,
            'status' => 'queued',
            'is_sandbox' => (bool) config('kartavya.communication.sandbox', true),
        ]);

        $this->dispatchJob($message);

        return $message;
    }

    public function applyDeliveryStatusUpdate(
        string $channel,
        string $providerMessageId,
        string $providerStatus,
        array $rawPayload = [],
        ?string $errorMessage = null,
    ): ?Message {
        $message = Message::query()->withoutGlobalScope('bureau')
            ->where('channel', $channel)
            ->where('provider_message_id', $providerMessageId)
            ->first();

        if (! $message) {
            return null;
        }

        $mappedStatus = match (strtolower($providerStatus)) {
            'sent' => 'sent',
            'delivered' => 'delivered',
            'read' => 'read',
            'failed', 'undelivered' => 'failed',
            default => $message->status,
        };

        $update = ['status' => $mappedStatus];
        if ($mappedStatus === 'delivered' && ! $message->delivered_at) {
            $update['delivered_at'] = now();
        } elseif ($mappedStatus === 'read' && ! $message->read_at) {
            $update['delivered_at'] = $message->delivered_at ?? now();
            $update['read_at'] = now();
        } elseif ($mappedStatus === 'failed') {
            $update['failed_at'] = now();
            $update['error_message'] = $errorMessage;
        }

        $message->update($update);

        CommunicationLog::query()->withoutGlobalScope('bureau')->create([
            'bureau_id' => $message->bureau_id,
            'message_id' => $message->id,
            'client_id' => $message->client_id,
            'channel' => $channel,
            'provider' => $message->provider ?: $channel,
            'event' => 'webhook_status_'.$mappedStatus,
            'status' => $mappedStatus,
            'provider_message_id' => $providerMessageId,
            'recipient' => $message->recipient,
            'is_sandbox' => $message->is_sandbox,
            'response_payload' => $rawPayload,
            'error_message' => $errorMessage,
            'logged_at' => now(),
        ]);

        return $message;
    }

    private function dispatchJob(Message $message): void
    {
        $queue = (string) config('kartavya.communication.queue', 'default');

        match ($message->channel) {
            'whatsapp' => SendWhatsAppMessageJob::dispatch($message->id)->onQueue($queue),
            'sms' => SendSmsMessageJob::dispatch($message->id)->onQueue($queue),
            'email' => SendEmailMessageJob::dispatch($message->id)->onQueue($queue),
            default => null,
        };
    }
}
