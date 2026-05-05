<?php

namespace App\Services;

//use App\Models\Sale;

class ReceiptService
{
  
/**
 * Generate thermal text receipt (for 58mm/80mm printers)
 */
/**
 * Generate thermal text receipt (for 58mm/80mm printers)
 */
public function generateThermalText($sale, $settings = [], $showPrices = true)
{
    $company = $sale->company;
    $items = $sale->items;
    $payments = $sale->payments;
    
    $receipt = [];
    $receipt[] = str_repeat('=', 32);
    $receipt[] = str_pad($company->name, 32, ' ', STR_PAD_BOTH);
    
    if ($company->address) {
        $receipt[] = wordwrap($company->address, 32);
    }
    
    $receipt[] = "Tel: " . ($company->phone ?? 'N/A');
    $receipt[] = str_repeat('=', 32);
    $receipt[] = "Invoice: {$sale->invoice_number}";
    $receipt[] = "Date: " . $sale->created_at->format('d/m/Y H:i');
    $receipt[] = "Cashier: " . ($sale->user->name ?? 'N/A');
    
    if ($sale->customer) {
        $receipt[] = "Customer: {$sale->customer->name}";
    }
    
    $receipt[] = str_repeat('-', 32);
    
    if ($showPrices) {
        // WITH PRICES
        $receipt[] = "Item                Qty   Price";
        $receipt[] = str_repeat('-', 32);
        
        foreach ($items as $item) {
            $name = substr($item->product_name, 0, 16);
            $line = str_pad($name, 16) 
                  . str_pad($item->quantity, 5, ' ', STR_PAD_LEFT)
                  . str_pad(number_format($item->price, 0), 7, ' ', STR_PAD_LEFT);
            $receipt[] = $line;
            $receipt[] = str_pad("Subtotal: " . number_format($item->subtotal, 0), 32, ' ', STR_PAD_LEFT);
        }
        
        $receipt[] = str_repeat('-', 32);
        $receipt[] = str_pad("Subtotal: ₦" . number_format($sale->subtotal, 0), 32, ' ', STR_PAD_LEFT);
        
        if ($sale->discount > 0) {
            $receipt[] = str_pad("Discount: -₦" . number_format($sale->discount, 0), 32, ' ', STR_PAD_LEFT);
        }
        
        $receipt[] = str_pad("TOTAL: ₦" . number_format($sale->total, 0), 32, ' ', STR_PAD_LEFT);
        $receipt[] = str_repeat('-', 32);
        
        foreach ($payments as $payment) {
            //change payment_method to method
            $receipt[] = str_pad(ucfirst($payment->method) . ": ₦" . number_format($payment->amount, 0), 32, ' ', STR_PAD_LEFT);
        }
        
        if ($sale->change_due > 0) {
            $receipt[] = str_pad("Change: ₦" . number_format($sale->change_due, 0), 32, ' ', STR_PAD_LEFT);
        }
        
        if ($sale->balance_due > 0) {
            $receipt[] = str_pad("BALANCE: ₦" . number_format($sale->balance_due, 0), 32, ' ', STR_PAD_LEFT);
            $receipt[] = "Due Date: " . ($sale->due_date ?? 'N/A');
        }
    } else {
        // WITHOUT PRICES - Only show items and quantities
        $receipt[] = "Item                Qty";
        $receipt[] = str_repeat('-', 32);
        
        foreach ($items as $item) {
            $name = substr($item->product_name, 0, 24);
            $line = str_pad($name, 24) 
                  . str_pad($item->quantity, 5, ' ', STR_PAD_LEFT);
            $receipt[] = $line;
        }
        
        $receipt[] = str_repeat('-', 32);
        $receipt[] = str_pad("Total Items: " . $sale->item_count, 32, ' ', STR_PAD_RIGHT);
        $receipt[] = str_repeat('-', 32);
        
        // Show payment methods without amounts --edite payment_method to method
        $methods = $payments->pluck('method')->unique()->implode(', ');
        if ($methods) {
            $receipt[] = str_pad("Payment: " . strtoupper($methods), 32, ' ', STR_PAD_BOTH);
        }
        
        // Show credit balance if any
        if ($sale->balance_due > 0) {
            $receipt[] = str_repeat('-', 32);
            $receipt[] = str_pad("Balance Due", 32, ' ', STR_PAD_BOTH);
        }
    }
    
    $receipt[] = str_repeat('=', 32);
    $receipt[] = str_pad("THANK YOU FOR SHOPPING!", 32, ' ', STR_PAD_BOTH);
    $receipt[] = str_pad("Visit Us Again", 32, ' ', STR_PAD_BOTH);
    $receipt[] = str_repeat('=', 32);
    $receipt[] = "";
    $receipt[] = "";
    
    return implode("\n", $receipt);
}

/**
 * Generate HTML receipt (for browser display)
 */
public function generateHtmlReceipt($sale, $settings = [], $showPrices = true)
{
    $company = $sale->company;
    $items = $sale->items;
    $payments = $sale->payments;
    
    return view('receipts.thermal', compact('sale', 'company', 'items', 'payments', 'settings', 'showPrices'))->render();
}

/**
 * Generate PDF receipt (for A4 printing)
 */
public function generatePdfReceipt($sale, $settings = [], $showPrices = true)
{
    $company = $sale->company;
    $items = $sale->items;
    $payments = $sale->payments;
    
    $pdf = app('dompdf.wrapper');
    $pdf->loadView('receipts.standard', compact('sale', 'company', 'items', 'payments', 'settings', 'showPrices'));
    
    return $pdf;
}

private function centerText($text, $width)
{
    $len = strlen($text);
    if ($len >= $width) {
        return substr($text, 0, $width);
    }
    $padding = str_repeat(" ", floor(($width - $len) / 2));
    return $padding . $text . $padding;
}

    /**
     * Generate HTML receipt (for browser display)
     */
    // public function generateHtmlReceipt($sale, $settings = [])
    // {
    //     $company = $sale->company;
    //     $items = $sale->items;
    //     $payments = $sale->payments;
        
    //     return view('receipts.thermal', compact('sale', 'company', 'items', 'payments', 'settings'))->render();
    // }

    /**
     * Generate PDF receipt (for A4 printing)
     */
    // public function generatePdfReceipt($sale, $settings = [])
    // {
    //     $company = $sale->company;
    //     $items = $sale->items;
    //     $payments = $sale->payments;
        
    //     $pdf = app('dompdf.wrapper');
    //     $pdf->loadView('receipts.standard', compact('sale', 'company', 'items', 'payments', 'settings'));
        
    //     return $pdf;
    // }

    /**
     * Email receipt to customer
     */
    public function emailReceipt($sale, $email)
    {
        $pdf = $this->generatePdfReceipt($sale);
        
        \Mail::send([], [], function ($message) use ($sale, $pdf, $email) {
            $message->to($email)
                ->subject("Receipt - {$sale->invoice_number}")
                ->attachData($pdf->output(), "receipt-{$sale->invoice_number}.pdf", [
                    'mime' => 'application/pdf',
                ])
                ->setBody("Thank you for your purchase. Please find your receipt attached.");
        });
    }
}