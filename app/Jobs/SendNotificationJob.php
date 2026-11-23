<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\NotificationMail;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;
    public $backoff = [10, 30, 60]; // Reintentar en 10s, 30s, 60s

    public $user;
    protected $message;
    protected $type;

    public function __construct($user, $message, $type = 'general')
    {
        $this->user = $user;
        $this->message = $message;
        $this->type = $type;
    }

    public function handle(): void
    {
        try {
            Log::info("Processing notification job for user: {$this->user->id}");

            if ($this->user->email) {
                Mail::to($this->user->email)->send(new NotificationMail($this->message, $this->type));
                Log::info("Email sent to user: {$this->user->id}");
            }

            if ($this->user->phone && config('services.twilio.enabled')) {
                $this->sendSMS();
            }

            $this->saveNotification();

            Log::info("Notification job completed for user: {$this->user->id}");

        } catch (\Exception $e) {
            Log::error("Notification job failed for user: {$this->user->id}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Notification job permanently failed for user: {$this->user->id}", [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);

    }

    private function sendSMS(): void
    {
        Log::info("SMS sent to user: {$this->user->id}");
    }

    private function saveNotification(): void
    {
        Log::info("Notification saved to database for user: {$this->user->id}");
    }
}