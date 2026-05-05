<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt - {{ $sale->invoice_number }}</title>
    <style>
        /* Thermal Printer Styles - 80mm width */
        @page {
            size: 80mm auto;
            margin: 0;
        }
        
        body {
            font-family: 'Courier New', monospace;
            margin: 0;
            padding: 2mm;
            color: #000;
            background: #fff;
            font-size: 11px;
            width: 100%;
        }
        
        .receipt {
            width: 100%;
            max-width: 80mm;
            margin: 0 auto;
            padding: 2mm;
        }
        
        .header {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 1px dashed #000;
            padding-bottom: 8px;
        }
        
        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin: 0;
        }
        
        .company-subtitle {
            font-size: 10px;
            font-weight: bold;
            margin: 2px 0;
        }
        
        .company-details {
            font-size: 9px;
            margin: 2px 0;
            line-height: 1.2;
        }
        
        .invoice-title {
            font-size: 12px;
            font-weight: bold;
            margin: 8px 0;
            text-align: center;
        }
        
        .customer-details {
            margin-bottom: 10px;
            padding: 5px;
            background: #f9f9f9;
            font-size: 9px;
            border: 1px dotted #ccc;
        }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }
        
        .divider-dotted {
            border-top: 1px dotted #000;
            margin: 5px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 10px;
        }
        
        th {
            border-bottom: 1px dashed #000;
            padding: 5px 2px;
            text-align: left;
            font-weight: bold;
        }
        
        td {
            padding: 4px 2px;
            border-bottom: 1px dotted #ccc;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .totals {
            margin-top: 8px;
            text-align: right;
            font-size: 10px;
        }
        
        .total-line {
            padding: 3px 0;
        }
        
        .grand-total {
            font-size: 12px;
            font-weight: bold;
            border-top: 1px dashed #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        
        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 9px;
            border-top: 1px dashed #000;
            padding-top: 8px;
        }
        
        .payment-info {
            margin: 10px 0;
            padding: 8px;
            background: #f0f0f0;
            font-size: 9px;
        }
        
        .split-payment-details {
            margin-top: 5px;
            padding-top: 5px;
            border-top: 1px dotted #ccc;
        }
        
        .bank-details {
            font-size: 8px;
            margin-top: 3px;
            padding-left: 8px;
        }
        
        .payment-method-badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 2px;
            font-size: 8px;
            font-weight: bold;
        }
        
        .signature-line {
            margin-top: 10px;
            font-size: 9px;
        }
        
        .powered-by {
            font-size: 8px;
            margin-top: 8px;
            text-align: center;
        }
        
        /* Print-specific styles */
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Header -->
        <div class="header">
            <div class="company-name">{{ $company->name ?? 'RTL STORE' }}</div>
            <div class="company-subtitle">{{ $company->subtitle ?? 'AMINU AB GLOBAL CONCEPT LTD' }}</div>
            @if($company->address)
                <div class="company-details">{{ $company->address }}</div>
            @endif
            @if($company->phone)
                <div class="company-details">Tel: {{ $company->phone }}</div>
            @endif
            @if($company->email)
                <div class="company-details">{{ $company->email }}</div>
            @endif
            <div class="company-details">RC: {{ $company->rc_number ?? 'N/A' }}</div>
            <div class="company-details">VAT: {{ $company->vat_number ?? 'N/A' }}</div>
        </div>

        <!-- Invoice Info -->
        <div class="invoice-title">
            {{ $sale->invoice_number }}
        </div>

        <!-- Customer Details -->
        <div class="customer-details">
            <strong>Customer:</strong> {{ $sale->customer->name ?? 'Walk-in Customer' }}<br>
            @if($sale->customer && $sale->customer->phone)
                <strong>Phone:</strong> {{ $sale->customer->phone }}<br>
            @endif
            <strong>Date:</strong> {{ $sale->created_at->format('d/m/Y H:i') }}<br>
            @if($sale->user)
                <strong>Cashier:</strong> {{ $sale->user->name }}
            @endif
        </div>

        <div class="divider"></div>

        <!-- Items Table -->
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                <tr>
                    <td>{{ Str::limit($item->product_name, 20) }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->price, 2) }}</td>
                    <td class="text-right">{{ number_format($item->subtotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider-dotted"></div>

        <!-- Totals -->
        <div class="totals">
            <div class="total-line">Subtotal: {{ number_format($sale->subtotal, 2) }}</div>
            @if($sale->discount > 0)
                <div class="total-line">Discount: -{{ number_format($sale->discount, 2) }}</div>
            @endif
            <div class="grand-total">TOTAL: {{ number_format($sale->total, 2) }}</div>
        </div>

        <div class="divider"></div>

        <!-- Payment Information Section -->
        <div class="payment-info">
            @php
                $payments = $sale->payments;
                $isSplitPayment = $payments->count() > 1;
                $hasBankPayment = $payments->whereIn('method', ['bank', 'transfer'])->count() > 0;
                $hasCreditPayment = $payments->where('method', 'credit')->count() > 0;
            @endphp

            @if($isSplitPayment)
                <div style="font-weight: bold; margin-bottom: 5px;">
                    SPLIT PAYMENT:
                </div>
                @foreach($payments as $payment)
                    <div style="margin-bottom: 5px;">
                        <strong>{{ strtoupper($payment->method) }}:</strong> {{ number_format($payment->amount, 2) }}
                        @if(in_array($payment->method, ['bank', 'transfer']))
                            {{-- <div class="bank-details">
                                @if($payment->bank)
                                    {{ $payment->bank->name }}/{{ $payment->bank->account_number }}
                                @endif
                                @if($payment->reference)
                                    Ref: {{ substr($payment->reference, -8) }}
                                @endif
                            </div> --}}
                        @endif
                    </div>
                @endforeach
                <div class="divider-dotted"></div>
                <div><strong>Total Paid:</strong> {{ number_format($sale->amount_paid, 2) }}</div>
            @else
                @php
                    $singlePayment = $payments->first();
                @endphp
                <div>
                    <strong>Payment:</strong> {{ strtoupper($singlePayment->method) }}
                </div>
                <div><strong>Amount Paid:</strong> {{ number_format($sale->amount_paid, 2) }}</div>
                
                @if(in_array($singlePayment->method, ['bank', 'transfer']) && $singlePayment->bank)
                    <div class="bank-details">
                        <strong>Bank:</strong> {{ $singlePayment->bank->name }}<br>
                        <strong>A/C:</strong> {{ $singlePayment->bank->account_number }}<br>
                        @if($singlePayment->reference)
                            <strong>Ref:</strong> {{ $singlePayment->reference }}
                        @endif
                    </div>
                @endif
            @endif

            @if($sale->change_due > 0)
                <div class="divider-dotted"></div>
                <div><strong>Change:</strong> {{ number_format($sale->change_due, 2) }}</div>
            @endif
            
            @if($sale->balance_due > 0)
                <div class="divider-dotted"></div>
                <div><strong>Balance Due:</strong> {{ number_format($sale->balance_due, 2) }}</div>
                @if($hasCreditPayment)
                    <div style="font-size: 8px; color: #666;">Added to customer credit balance</div>
                @endif
            @endif
        </div>

        <div class="divider"></div>

        <!-- Notes -->
        @if($sale->notes)
            <div style="font-size: 9px; margin: 5px 0;">
                <strong>Notes:</strong> {{ $sale->notes }}
            </div>
            <div class="divider-dotted"></div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <div>Thank you for your business!</div>
            <div>Goods sold are not returnable</div>
            
            @if($hasBankPayment)
                <div style="font-size: 8px; margin-top: 5px;">
                    Bank transfers subject to confirmation
                </div>
            @endif
            
            @if($hasCreditPayment)
                <div style="font-size: 8px; margin-top: 5px;">
                    Credit sales must be settled within 30 days
                </div>
            @endif
            
            <div class="signature-line">
                <div style="float: left;">Manager: ___________</div>
                <div style="float: right;">Customer: ___________</div>
                <div style="clear: both;"></div>
            </div>
            
            <div class="powered-by">
                Powered by Rayhaan Tech Care Ltd<br>
                www.rayhaantechcare.com.ng
            </div>
        </div>
    </div>
    
    <script>
        // Auto-print functionality
        @if(isset($autoPrint) && $autoPrint)
            window.onload = function() {
                window.print();
                setTimeout(function() { window.close(); }, 1000);
            }
        @endif
    </script>
</body>
</html>