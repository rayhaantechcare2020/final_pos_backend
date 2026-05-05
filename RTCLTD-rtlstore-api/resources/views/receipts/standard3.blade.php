<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, print-scale: 1.0">
    <title>GORA GLOBAL - Sales Receipt</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #e9eef3;
            font-family: 'Inter', 'Segoe UI', 'Roboto', 'Arial', sans-serif;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .receipt {
            max-width: 880px;
            width: 100%;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 28px;
            box-shadow: 0 20px 40px -14px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .receipt-inner {
            padding: 28px 32px 32px 32px;
        }

        .header {
            text-align: center;
            margin-bottom: 28px;
            border-bottom: 2px solid #f0b90b;
            padding-bottom: 20px;
        }

        .company-name {
            font-size: 36px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin: 0 0 4px 0;
            color: #0a1c2f;
        }

        .company-sub {
            font-size: 14px;
            font-weight: 600;
            color: #f0b90b;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .company-details {
            font-size: 12px;
            color: #4a5568;
            margin: 6px 0;
            line-height: 1.4;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            background: #f8fafd;
            padding: 12px 16px;
            margin: 5px 0 20px 0;
            border-radius: 40px;
            color: #0a1c2f;
            border: 1px solid #eef2f8;
            width: 100%;
        }

        .customer-details {
            background: #f9fafc;
            padding: 16px 20px;
            border-radius: 20px;
            margin-bottom: 24px;
            font-size: 13px;
            border: 1px solid #edf2f7;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .customer-left {
            line-height: 1.5;
        }

        .customer-right {
            text-align: right;
            color: #2d3748;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0 18px;
            font-size: 13.5px;
        }

        .items-table th {
            background: #0a1c2f;
            color: white;
            padding: 12px 12px;
            font-weight: 600;
            font-size: 13px;
        }

        .items-table td {
            padding: 12px 12px;
            border-bottom: 1px solid #eef2f6;
            color: #1e293b;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .text-right {
            text-align: right;
        }

        .price-hidden {
            color: #9ca3af;
            font-style: italic;
            font-weight: 500;
        }

        .totals {
            text-align: right;
            margin: 10px 0 20px;
            padding: 16px 20px;
            background: #fefcf5;
            border-radius: 20px;
            border: 1px solid #fef0cf;
        }

        .total-line {
            font-size: 14px;
            padding: 5px 0;
            color: #2c3e50;
        }

        .grand-total {
            font-size: 20px;
            font-weight: 800;
            border-top: 2px solid #f0b90b;
            padding-top: 10px;
            margin-top: 6px;
            color: #0a1c2f;
        }

        .payment-info {
            background: #ffffff;
            border-radius: 20px;
            margin: 18px 0 18px;
            padding: 18px 20px;
            border: 1px solid #e9edf2;
        }

        .payment-method-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 40px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: white;
        }

        .payment-cash { background: #2c7a4d; }
        .payment-bank { background: #1e5b9e; }
        .payment-transfer { background: #1e5b9e; }
        .payment-pos { background: #c56a1a; }
        .payment-credit { background: #6b3fa0; }
        .payment-split { background: #4a5568; }

        .bank-details {
            font-size: 11px;
            background: #f1f5f9;
            margin-top: 8px;
            padding: 10px 12px;
            border-radius: 14px;
            color: #1e293b;
            border-left: 3px solid #f0b90b;
        }

        .split-payment-item {
            margin-bottom: 14px;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 10px;
        }

        .footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px dashed #dce5ef;
            font-size: 12px;
            color: #4b5565;
        }

        .signature-line {
            display: flex;
            justify-content: space-between;
            margin: 24px 0 12px;
            font-size: 11px;
            color: #475569;
            border-top: 1px dashed #e2e8f0;
            padding-top: 20px;
        }

        .signature-item {
            width: 45%;
            font-weight: 500;
        }

        .powered-by {
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #ecf3fa;
        }

        .empty-row-msg td {
            text-align: center;
            padding: 32px;
            color: #94a3b8;
            font-style: italic;
        }

        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .receipt {
                box-shadow: none;
                border-radius: 0;
                margin: 0;
                max-width: 100%;
            }
            .receipt-inner {
                padding: 16px;
            }
            .payment-method-badge {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            .items-table th {
                background: #0a1c2f !important;
            }
        }
    </style>
</head>
<body>
<div class="receipt">
    <div class="receipt-inner">
        <!-- Header Section -->
        <div class="header">
            <h1 class="company-name">GORA GLOBAL</h1>
            <div class="company-sub">AMINU AB GLOBAL CONCEPT LTD</div>
            <div class="company-details">
                Suite 24, Silver Plaza, Wuse Zone 4, Abuja<br>
                Tel: +234 802 345 6789 | Email: support@goraglobal.com.ng
            </div>
        </div>

        <div class="invoice-title" id="invoiceNumberDisplay">
            RECEIPT: <span id="invoiceNumber">INV-0000</span>
        </div>

        <!-- Customer Details Section -->
        <div class="customer-details" id="customerDetailsBlock">
            <div class="customer-left">
                <strong>👤 Customer:</strong> <span id="customerName">Walk-in Customer</span><br>
                <strong>📞 Phone:</strong> <span id="customerPhone">—</span><br>
                <strong>📍 Location:</strong> <span id="customerLocation">—</span>
            </div>
            <div class="customer-right">
                <strong>📅 Date:</strong> <span id="saleDate">—</span><br>
                <strong>💳 Cashier:</strong> <span id="cashierName">—</span><br>
                <strong>🆔 TIN:</strong> <span id="tinNumber">—</span>
            </div>
        </div>

        <!-- ITEMS TABLE - dynamically populated from React -->
        <table class="items-table" id="itemsTable">
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Price (₦)</th>
                    <th class="text-right">Total (₦)</th>
                </tr>
            </thead>
            <tbody id="itemsTableBody">
                <!-- Empty by default – will be filled by your React component -->
                <tr class="empty-row-msg">
                    <td colspan="4">No items added yet</td>
                </tr>
            </tbody>
        </table>

        <!-- Totals Section -->
        <div class="totals" id="totalsBlock">
            <div class="total-line">Subtotal: <span id="subtotal">₦0.00</span></div>
            <div class="total-line" id="discountRow" style="display: none;">Discount: - <span id="discountAmount">₦0.00</span></div>
            <div class="grand-total">Total Due: <span id="totalDue">₦0.00</span></div>
        </div>

        <!-- Payment Information Section -->
        <div class="payment-info" id="paymentInfoBlock">
            <div style="font-weight: 700; margin-bottom: 12px; font-size: 14px;">💰 PAYMENT DETAILS</div>
            <div id="paymentMethodsContainer">
                <!-- Will be populated dynamically: split or single payment -->
                <div style="color:#718096; text-align:center;">Payment data will appear here</div>
            </div>
            <div style="margin-top: 14px; padding-top: 8px; border-top: 1px solid #e9edf2;">
                <div style="display: flex; justify-content: space-between; font-weight: 600;">
                    <span>Amount Paid:</span>
                    <span id="amountPaid">₦0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13px; margin-top: 6px;">
                    <span>Change Due:</span>
                    <span id="changeDue">₦0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 500; color: #2c7a4d;" id="balanceRow">
                    <span>Balance Due:</span>
                    <span id="balanceDue">₦0.00</span>
                </div>
            </div>
        </div>

        <!-- Extra bank confirmation note -->
        <div style="background: #fef9e6; border-radius: 18px; padding: 12px 16px; margin: 10px 0 5px; border-left: 4px solid #f0b90b;">
            <div style="font-size: 12px; font-weight: 600;">📌 Bank Transfer Confirmation:</div>
            <div style="font-size: 11px; color: #2c3e50;">Please send proof of transfer to finance@goraglobal.com.ng or WhatsApp +234 812 345 6789. All transfers verified within 2 hours.</div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p style="font-weight: 500;">✨ Thank you for trusting GORA GLOBAL ✨</p>
            <p>Goods sold are not returnable. Warranty on electronics as per manufacturer policy.</p>
            <p style="font-size: 10px; margin-top: 6px;">Bank transfers are subject to confirmation. Keep this receipt for after-sales support.</p>
        </div>

        <div class="signature-line">
            <span class="signature-item">Authorized Signature: ______________________</span>
            <span class="signature-item">Customer Signature: ______________________</span>
        </div>

        <div class="powered-by">
            Powered by <strong>Rayhaan Tech Care Ltd</strong> — www.rayhaantechcare.com.ng<br>
            GORA GLOBAL | Digital Receipt System
        </div>
    </div>
</div>

<!-- Example JavaScript to simulate dynamic population (for demonstration / integration guide).
     In your React app, you will replace this script with state/props binding -->
<script>
    // This script shows how the receipt can be populated dynamically.
    // In your React component, you will map your sale data to these DOM elements.
    // For clean integration, you can create a function like `updateReceipt(saleData)` 
    // and call it whenever your sale state changes.

    window.updateReceipt = function(saleData) {
        // saleData expected structure:
        // {
        //   invoiceNumber: string,
        //   customer: { name, phone, location },
        //   date: string,
        //   cashier: string,
        //   tin: string,
        //   items: Array<{ description, quantity, price, total }>,
        //   subtotal: number,
        //   discount: number,
        //   totalDue: number,
        //   payments: Array<{ method, amount, bankDetails?, reference? }>,
        //   amountPaid: number,
        //   changeDue: number,
        //   balanceDue: number
        // }
        
        if (!saleData) return;
        
        // Invoice & header
        document.getElementById('invoiceNumber').innerText = saleData.invoiceNumber || 'INV-0000';
        document.getElementById('customerName').innerText = saleData.customer?.name || 'Walk-in Customer';
        document.getElementById('customerPhone').innerText = saleData.customer?.phone || '—';
        document.getElementById('customerLocation').innerText = saleData.customer?.location || '—';
        document.getElementById('saleDate').innerText = saleData.date || new Date().toLocaleString();
        document.getElementById('cashierName').innerText = saleData.cashier || '—';
        document.getElementById('tinNumber').innerText = saleData.tin || '—';
        
        // Items table
        const tbody = document.getElementById('itemsTableBody');
        if (saleData.items && saleData.items.length > 0) {
            tbody.innerHTML = '';
            saleData.items.forEach(item => {
                const row = tbody.insertRow();
                row.insertCell(0).innerText = item.description;
                row.insertCell(1).innerText = item.quantity;
                row.insertCell(2).innerHTML = `₦${Number(item.price).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
                row.insertCell(3).innerHTML = `₦${Number(item.total).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
                row.cells[1].className = 'text-right';
                row.cells[2].className = 'text-right';
                row.cells[3].className = 'text-right';
            });
        } else {
            tbody.innerHTML = '<tr class="empty-row-msg"><td colspan="4">No items added</td></tr>';
        }
        
        // Totals
        document.getElementById('subtotal').innerHTML = `₦${Number(saleData.subtotal || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        const discount = saleData.discount || 0;
        const discountRow = document.getElementById('discountRow');
        if (discount > 0) {
            discountRow.style.display = 'flex';
            document.getElementById('discountAmount').innerHTML = `₦${discount.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        } else {
            discountRow.style.display = 'none';
        }
        document.getElementById('totalDue').innerHTML = `₦${Number(saleData.totalDue || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        
        // Payment details (split or single)
        const paymentContainer = document.getElementById('paymentMethodsContainer');
        if (saleData.payments && saleData.payments.length) {
            paymentContainer.innerHTML = '';
            const isSplit = saleData.payments.length > 1;
            saleData.payments.forEach(payment => {
                const paymentDiv = document.createElement('div');
                paymentDiv.className = 'split-payment-item';
                const badgeClass = `payment-${payment.method}`;
                let bankHtml = '';
                if (payment.method === 'bank' || payment.method === 'transfer') {
                    if (payment.bankDetails) {
                        bankHtml = `<div class="bank-details" style="margin-top:6px;">
                            <strong>🏦 Bank:</strong> ${payment.bankDetails.bankName || '—'}<br>
                            <strong>Account:</strong> ${payment.bankDetails.accountName || '—'} (${payment.bankDetails.accountNumber || '—'})<br>
                            <strong>Reference:</strong> ${payment.reference || '—'}
                        </div>`;
                    }
                }
                paymentDiv.innerHTML = `
                    <span class="payment-method-badge ${badgeClass}">${payment.method.toUpperCase()}</span>
                    <strong style="margin-left: 10px;">₦${Number(payment.amount).toLocaleString(undefined, {minimumFractionDigits: 2})}</strong>
                    ${bankHtml}
                `;
                paymentContainer.appendChild(paymentDiv);
            });
            if (isSplit) {
                const totalPaidDiv = document.createElement('div');
                totalPaidDiv.style.marginTop = '10px';
                totalPaidDiv.style.fontWeight = '600';
                totalPaidDiv.innerHTML = `<strong>Total Paid across methods:</strong> ₦${Number(saleData.amountPaid).toLocaleString()}`;
                paymentContainer.appendChild(totalPaidDiv);
            }
        } else {
            paymentContainer.innerHTML = '<div style="color:#718096;">No payment info available</div>';
        }
        
        document.getElementById('amountPaid').innerHTML = `₦${Number(saleData.amountPaid || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        document.getElementById('changeDue').innerHTML = `₦${Number(saleData.changeDue || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        document.getElementById('balanceDue').innerHTML = `₦${Number(saleData.balanceDue || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}`;
    };
    
    // Example for demo: if you want to test with sample data later, remove this or keep for dev.
    // In production, your React component will call updateReceipt with real sale object.
    console.log('Receipt renderer ready. Call window.updateReceipt(saleData) from React.');
</script>
</body>
</html>