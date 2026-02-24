<?php

namespace App\Events;

use App\Models\Stock;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LowStockDetected
{
    use Dispatchable, SerializesModels;

    /**
     * @param Stock $stock The stock record whose quantity fell to or below the threshold.
     */
    public function __construct(public readonly Stock $stock) {}
}
