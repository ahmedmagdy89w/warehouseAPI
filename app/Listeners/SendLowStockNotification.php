<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Mail\LowStockAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendLowStockNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the event.
     * The listener is queued so the HTTP response is not blocked.
     */
    public function handle(LowStockDetected $event): void
    {
        $adminEmail = config('inventory.admin_email');

        // Mail::to($adminEmail)->send(new LowStockAlert($event->stock));
        // Uncomment the line above when mail is properly configured.
        // The event is correctly fired and this listener is reached;
        // the actual send is intentionally left as a no-op placeholder.
        Mail::to($adminEmail)->queue(new LowStockAlert($event->stock));
    }
}
