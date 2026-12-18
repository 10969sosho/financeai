<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\AiProviderFailedException;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Proses pesan chat secara async via queue (ARCHITECTURE §6 — queue-ready).
 * dipisah dari ChatService agar endpoint POST /chat return cepat.
 */
final class ProcessChatMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Retry 3x jika provider gagal sementara. */
    public int $tries = 3;

    /** Backoff: 10s, 30s, 60s antar retry. */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $assistantMessageId,
        public readonly int $sessionId,
        public readonly int $userId,
    ) {}

    /**
     * Eksekusi: update status → prompt agent → update message → log activity.
     */
    public function handle(ChatService $chat): void
    {
        /** @var Message|null $assistantMessage */
        $assistantMessage = Message::query()->find($this->assistantMessageId);
        if (! $assistantMessage) {
            return;
        }

        /** @var User|null $user */
        $user = User::query()->find($this->userId);
        if (! $user) {
            return;
        }

        // 1. Update status → processing.
        $assistantMessage->update(['status' => 'processing']);

        // 2. Prompt agent via ChatService::process().
        try {
            $chat->process(
                $user,
                $this->sessionId,
                $assistantMessage,
            );
        } catch (AiProviderFailedException) {
            $assistantMessage->update([
                'status' => 'failed',
                'content' => 'Layanan AI sedang tidak tersedia. Coba lagi sebentar.',
            ]);

            return;
        }

    }

    /**
     * Handle provider gagal total setelah semua retry.
     */
    public function failed(\Throwable $exception): void
    {
        /** @var Message|null $assistantMessage */
        $assistantMessage = Message::query()->find($this->assistantMessageId);
        if ($assistantMessage) {
            $assistantMessage->update([
                'status' => 'failed',
                'content' => 'Terjadi kesalahan pemrosesan. Silakan coba lagi.',
            ]);
        }
    }
}
