<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ReceiptSetting;
use App\Models\RestaurantTax;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class GenerateOrderPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [5, 10, 15]; // Retry after 5, 10, 15 seconds

    protected $orderId;
    protected $kotId;

    /**
     * Create a new job instance.
     */
    public function __construct($orderId, $kotId = null)
    {
        $this->orderId = $orderId;
        $this->kotId = $kotId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            if ($this->kotId) {
                $this->generateKotPdf();
            } else {
                $this->generateOrderPdf();
            }
        } catch (\Exception $e) {
            \Log::error('PDF Generation failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function generateOrderPdf()
    {
        $payment = Payment::where('order_id', $this->orderId)->first();
        $restaurant = restaurant();
        $taxDetails = RestaurantTax::where('restaurant_id', $restaurant->id)->get();
        $order = Order::with(['orderItems.menuItem', 'orderItems.modifierOptions', 'customer', 'table'])->find($this->orderId);
        $receiptSettings = $restaurant->receiptSetting;
        $taxMode = $restaurant->tax_mode ?? 'order';
        $totalTaxAmount = 0;
        
        if ($taxMode === 'item') {
            $totalTaxAmount = $order->total_tax_amount ?? 0;
        }

        $filename = 'order_' . $this->orderId . '.pdf';
        $pdf = Pdf::loadView('order.print', compact('order', 'receiptSettings', 'taxDetails', 'payment', 'taxMode', 'totalTaxAmount'));
        
        // Store PDF in storage instead of generating on the fly
        $path = 'orders/' . $filename;
        Storage::disk('public')->put($path, $pdf->output());
        
        // Cache the PDF path for quick access
        cache()->put("order_pdf_{$this->orderId}", $path, 3600); // Cache for 1 hour
    }

    private function generateKotPdf()
    {
        $kot = Kot::with(['order.orderItems.menuItem', 'order.table'])->find($this->kotId);
        
        if (!$kot) {
            throw new \Exception("KOT not found: {$this->kotId}");
        }

        $filename = 'kot_' . $this->kotId . '.pdf';
        $pdf = Pdf::loadView('kot.print', compact('kot'));
        
        // Store PDF in storage
        $path = 'kots/' . $filename;
        Storage::disk('public')->put($path, $pdf->output());
        
        // Cache the PDF path
        cache()->put("kot_pdf_{$this->kotId}", $path, 3600);
    }
}
