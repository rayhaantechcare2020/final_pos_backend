<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt - {{ $sale->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            background: #fff;
        }
        
        .receipt {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #ddd;
            padding: 20px;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        
        .company-name {
            font-size: 36px;
            font-weight: bold;
            margin: 0 0 5px 0;
            color: #1a1a1a;
        }
        
        .company-sub {
            font-size: 14px;
            font-weight:400;
            color: #555;
            margin-top: 3px;
        }
        
        .company-details {
            font-size: 13px;
            color: #666;
            margin: 5px 0;
            line-height: 1.4;
        }
        
        .invoice-title {
            font-size: 16px;
            font-weight: bold;
            margin: 15px 0;
            text-align: center;
            background: #f5f5f5;
            padding: 8px;
        }
        
        .customer-details {
            margin-bottom: 20px;
            padding: 12px;
            background: #f9f9f9;
            border-radius: 4px;
            font-size: 13px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 13px;
        }
        
        th {
            background: #333;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: 600;
        }
        
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .text-right {
            text-align: right;
        }
        
        .totals {
            margin-top: 15px;
            text-align: right;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        
        .total-line {
            font-size: 14px;
            padding: 3px 0;
        }
        
        .grand-total {
            font-size: 18px;
            font-weight: bold;
            border-top: 2px solid #333;
            padding-top: 8px;
            margin-top: 5px;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #666;
            border-top: 1px dashed #ddd;
            padding-top: 20px;
        }
        
        .payment-info {
            margin: 15px 0;
            padding: 12px;
            background: #f5f5f5;
            border-radius: 4px;
            font-size: 13px;
        }
        
        .split-payment-details {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #ccc;
        }
        
        .bank-details {
            font-size: 11px;
            color: #555;
            margin-top: 5px;
            padding-left: 15px;
            border-left: 3px solid #2196F3;
        }
        
        .payment-method-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            color: white;
        }
        
        .payment-cash { background: #4CAF50; }
        .payment-bank { background: #2196F3; }
        .payment-transfer { background: #2196F3; }
        .payment-pos { background: #FF9800; }
        .payment-credit { background: #9C27B0; }
        .payment-split { background: #607D8B; }
        
        .price-hidden {
            color: #999;
            font-style: italic;
        }
        
        .signature-line {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #ccc;
            font-size: 11px;
        }
        
        .signature-item {
            display: inline-block;
            width: 45%;
            text-align: center;
        }
        
        .powered-by {
            text-align: right;
            font-size: 9px;
            margin-top: 15px;
            padding-top: 8px;
            border-top: 1px solid #eee;
            color: #888;
        }
        
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            .receipt {
                box-shadow: none;
                border: none;
                padding: 10px;
            }
            .payment-method-badge {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1 class="company-name">{{ strtoupper($company->name) }}</h1>
            <div class="company-sub"><strong>AMINU AB GLOBAL CONCEPT LIMITED</strong></div>
            <hr style="border: 1px solid #333; margin: 10px 120;">    
            @if($company->address)
                <div class="company-details"><strong>Head Office:</strong> {{ $company->address }}</div>
            @endif
             
              <div class="company-details"><strong>Branch Office:</strong> GIDAN GARBA BICHI RESIDENT, BICHI LG, KANO STATE.</div>
            @if($company->phone)
                <div class="company-details"><strong>Tel:</strong> {{ $company->phone }}, 08101668147, 09070707049, 07037833446, 08132284661.</div>
            @endif
            @if($company->email)
                <div class="company-details"><strong>Email:</strong> {{ $company->email }}</div>
            @endif
        </div>

        <div class="invoice-title">
            RECEIPT: {{ $sale->invoice_number }}
        </div>

        <div class="customer-details">
            <strong>Customer:</strong> {{ $sale->customer->name ?? 'Walk-in Customer' }}<br>
            @if($sale->customer && $sale->customer->phone)
                <strong>Phone:</strong> {{ $sale->customer->phone }}<br>
            @endif
            <strong>Date:</strong> {{ $sale->created_at->format('d/m/Y H:i') }}
            @if($sale->user)
                <br><strong>Cashier:</strong> {{ $sale->user->name }}
            @endif
        </div>

        <!-- Items Table -->
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">
                        @if($showPrices) Price @else &nbsp; @endif
                    </th>
                    <th class="text-right">
                        @if($showPrices) Total @else &nbsp; @endif
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">
                        @if($showPrices)
                           N{{ number_format($item->price, 2) }}
                        @else
                            <span class="price-hidden">****</span>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($showPrices)
                           N{{ number_format($item->subtotal, 2) }}
                        @else
                            <span class="price-hidden">****</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals Section -->
        <div class="totals">
            @if($showPrices)
                <div class="total-line">Subtotal:N{{ number_format($sale->subtotal, 2) }}</div>
                @if($sale->discount > 0)
                    <div class="total-line">Discount: -N{{ number_format($sale->discount, 2) }}</div>
                @endif
                <div class="grand-total">Total:N{{ number_format($sale->total, 2) }}</div>
            @else
                <div class="total-line">Subtotal: <span class="price-hidden">****</span></div>
                @if($sale->discount > 0)
                    <div class="total-line">Discount: <span class="price-hidden">****</span></div>
                @endif
                <div class="grand-total">Total: <span class="price-hidden">****</span></div>
            @endif
        </div>

        <!-- Payment Information Section -->
        <div class="payment-info">
            @php
                $payments = $sale->payments;
                $isSplitPayment = $payments->count() > 1;
                //changed payment_method to method
                $paymentMethods = $payments->pluck('method')->unique();
                $hasBankPayment = $payments->whereIn('method', ['bank', 'transfer'])->count() > 0;
            @endphp

            @if($isSplitPayment)
                <div style="font-weight: bold; margin-bottom: 10px;">
                    Split Payment Details:
                </div>
                @foreach($payments as $payment)
                    <div style="margin-bottom: 10px;">
                        <strong>
                            <span class="payment-method-badge payment-{{ $payment->method }}">
                                {{ ucfirst($payment->method) }}
                            </span>
                        </strong>
                        @if($showPrices)
                            :N{{ number_format($payment->amount, 2) }}
                        @else
                            : <span class="price-hidden">****</span>
                        @endif
                        
                        @if(in_array($payment->method, ['bank', 'transfer']))
                            <div class="bank-details">
                                @if($payment->bank)
                                    Bank: {{ $payment->bank->name }}<br>
                                    Account: {{ $payment->bank->account_name }} ({{ $payment->bank->account_number }})<br>
                                @endif
                                @if($payment->reference)
                                    Ref: {{ $payment->reference }}
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="split-payment-details">
                    <strong>Total Paid:</strong> 
                    @if($showPrices)
                       N{{ number_format($sale->amount_paid, 2) }}
                    @else
                        <span class="price-hidden">****</span>
                    @endif
                </div>
            @else
                @php
                    $singlePayment = $payments->first();
                @endphp
                <div style="margin-bottom: 5px;">
                    <strong>Payment Method:</strong>
                    <span class="payment-method-badge payment-{{ $singlePayment->method }}">
                        {{ ucfirst($singlePayment->method) }}
                    </span>
                </div>
                
                @if(in_array($singlePayment->method, ['bank', 'transfer']))
                    @if($singlePayment->bank)
                        <div class="bank-details" style="margin-top: 8px;">
                            <strong>Bank Details:</strong><br>
                            Bank: {{ $singlePayment->bank->name }}<br>
                            Account Name: {{ $singlePayment->bank->account_name }}<br>
                            Account Number: {{ $singlePayment->bank->account_number }}<br>
                            @if($singlePayment->reference)
                                Reference: {{ $singlePayment->reference }}
                            @endif
                        </div>
                    @endif
                @endif
            @endif

            <div style="margin-top: 10px; padding-top: 5px;">
                <strong>Amount Paid:</strong> 
                @if($showPrices)
                   N{{ number_format($sale->amount_paid, 2) }}
                @else
                    <span class="price-hidden">****</span>
                @endif
                <br>
                @if($sale->change_due > 0)
                    <strong>Change Due:</strong> 
                    @if($showPrices)
                       N{{ number_format($sale->change_due, 2) }}
                    @else
                        <span class="price-hidden">****</span>
                    @endif
                    <br>
                @endif
                @if($sale->balance_due > 0)
                    <strong>Balance Due:</strong> 
                    @if($showPrices)
                       N{{ number_format($sale->balance_due, 2) }}
                    @else
                        <span class="price-hidden">****</span>
                    @endif
                @endif
            </div>
        </div>

        <div class="footer">
            <p>Thank you for your business!</p>
            <p>Goods sold are not returnable</p>
            @if($hasBankPayment)
                <p style="font-size: 9px; margin-top: 8px;">
                    Bank transfers are subject to confirmation. Please keep this receipt as proof of payment.
                </p>
            @endif
        </div>
        
        <div class="signature-line">
            <span style="text-align:left;" class="signature-item">Manager Signature: ______________________</span>
            <span style="text-align:right;" class="signature-item">Authorised Signature: ______________________</span>
        </div>

        <div style="text-align:center;" class="company-details"><strong>BICHI GLOBAL CONCEPT</strong></div>
        <div class="powered-by">
            Powered by <strong>Rayhaan Tech Care Ltd</strong><br>  
            www.rayhaantechcare.com.ng
        </div>
    </div>
</body>
</html>