<?php

namespace App\Mail;

use App\Models\Stock;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LowStockAlert extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Stock $stock) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Inventory] Low Stock Alert: ' . $this->stock->inventoryItem?->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.low-stock-alert',
            with: [
                'stock'     => $this->stock,
                'item'      => $this->stock->inventoryItem,
                'warehouse' => $this->stock->warehouse,
                'threshold' => config('inventory.low_stock_threshold'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
