<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockAlertNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Product $product,
        public ?PurchaseOrder $purchaseOrder = null,
        public float $dailyBurnRate = 0.0,
        public ?float $daysInventoryRemaining = null,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $dirText = $this->daysInventoryRemaining !== null
            ? number_format($this->daysInventoryRemaining, 1).' hari'
            : 'Tidak terbatas (Burn rate 0)';

        $mail = (new MailMessage)
            ->subject("[ALERT STOK KRITIS] {$this->product->sku} - {$this->product->name}")
            ->greeting('Peringatan Stok Minimum Tercapai!')
            ->line("Produk **{$this->product->name}** (`{$this->product->sku}`) telah mencapai atau berada di bawah batas aman (Safety Stock).")
            ->line("Stok Saat Ini: **{$this->product->current_stock} {$this->product->unit}** (Min Safety Stock: {$this->product->min_safety_stock} {$this->product->unit})")
            ->line('Burn Rate Harian: **'.number_format($this->dailyBurnRate, 2)." {$this->product->unit}/hari**")
            ->line("Prediksi Sisa Hari (DIR): **{$dirText}**");

        if ($this->purchaseOrder !== null) {
            $mail->line("Draf Purchase Order **{$this->purchaseOrder->po_number}** telah diterbitkan otomatis dengan status `draft` dan menunggu otorisasi Supervisor/Manager.");
        }

        return $mail->action('Buka Dashboard AutoInventory', url('/'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'product_id' => $this->product->id,
            'sku' => $this->product->sku,
            'product_name' => $this->product->name,
            'current_stock' => $this->product->current_stock,
            'min_safety_stock' => $this->product->min_safety_stock,
            'reorder_quantity' => $this->product->reorder_quantity,
            'supplier_name' => $this->product->supplier?->name,
            'po_id' => $this->purchaseOrder?->id,
            'po_number' => $this->purchaseOrder?->po_number,
            'daily_burn_rate' => round($this->dailyBurnRate, 2),
            'days_inventory_remaining' => $this->daysInventoryRemaining !== null ? round($this->daysInventoryRemaining, 1) : null,
            'message' => "Stok {$this->product->name} ({$this->product->sku}) kritis: tersisa {$this->product->current_stock} {$this->product->unit} (batas minimum {$this->product->min_safety_stock})."
                .($this->purchaseOrder ? " Draf PO {$this->purchaseOrder->po_number} diterbitkan otomatis." : ''),
        ];
    }
}
