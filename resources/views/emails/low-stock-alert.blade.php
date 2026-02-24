<x-mail::message>
# ⚠ Low Stock Alert

The following item has reached or fallen below the **low-stock threshold of {{ $threshold }} units**.

<x-mail::table>
| Field | Value |
|:------|:------|
| Item | {{ $item?->name ?? 'N/A' }} |
| SKU | {{ $item?->sku ?? 'N/A' }} |
| Warehouse | {{ $warehouse?->name ?? 'N/A' }} |
| Location | {{ $warehouse?->location ?? 'N/A' }} |
| Current Quantity | **{{ $stock->quantity }}** |
| Threshold | {{ $threshold }} |
</x-mail::table>

Please replenish stock as soon as possible.

Thanks,<br>
{{ config('app.name') }} Inventory System
</x-mail::message>
