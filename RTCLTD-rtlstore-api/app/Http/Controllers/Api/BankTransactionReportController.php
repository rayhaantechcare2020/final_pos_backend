<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\BankTransaction;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BankTransactionReportController extends Controller
{
    /**
     * GET /api/bank-transactions/report
     * GET /api/reports/bank-transactions
     */
    public function getBankTransactionReport(Request $request)
    {
        // Your existing implementation
        try {
            $companyId = $request->user()->company_id;
            
            $query = Payment::where('company_id', $companyId)
                ->whereIn('payment_method', ['bank', 'transfer'])
                ->with(['customer', 'bank', 'sale'])
                ->orderBy('payment_date', 'desc');
            
            // Apply filters
            if ($request->bank_id) {
                $query->where('bank_id', $request->bank_id);
            }
            
            if ($request->date_from) {
                $query->whereDate('payment_date', '>=', $request->date_from);
            }
            
            if ($request->date_to) {
                $query->whereDate('payment_date', '<=', $request->date_to);
            }
            
            if ($request->transaction_reference) {
                $query->where('reference', 'like', '%' . $request->transaction_reference . '%');
            }
            
            // Also include credit payments from bank_transactions table
            $creditPaymentsQuery = BankTransaction::where('company_id', $companyId)
                ->where('payment_type', 'credit_payment')
                ->with(['customer', 'bank']);
            
            // Apply same filters to credit payments
            if ($request->date_from) {
                $creditPaymentsQuery->whereDate('transaction_date', '>=', $request->date_from);
            }
            
            if ($request->date_to) {
                $creditPaymentsQuery->whereDate('transaction_date', '<=', $request->date_to);
            }
            
            if ($request->bank_id) {
                $creditPaymentsQuery->where('bank_id', $request->bank_id);
            }
            
            if ($request->transaction_reference) {
                $creditPaymentsQuery->where('transaction_reference', 'like', '%' . $request->transaction_reference . '%');
            }
            
            $payments = $query->get();
            $creditPayments = $creditPaymentsQuery->get();
            
            // Transform and combine results
            $transactions = collect();
            
            foreach ($payments as $payment) {
                $transactions->push([
                    'id' => $payment->id,
                    'created_at' => $payment->payment_date ?? $payment->created_at,
                    'invoice_number' => $payment->sale?->invoice_number ?? 'N/A',
                    'customer_name' => $payment->customer?->name ?? 'N/A',
                    'bank' => $payment->bank,
                    'transaction_reference' => $payment->reference,
                    'amount' => $payment->amount,
                    'payment_type' => $payment->sale_id ? 'Sale Payment' : 'Credit Payment',
                ]);
            }
            
            foreach ($creditPayments as $creditPayment) {
                $transactions->push([
                    'id' => $creditPayment->id,
                    'created_at' => $creditPayment->transaction_date,
                    'invoice_number' => 'CREDIT PAYMENT',
                    'customer_name' => $creditPayment->customer?->name ?? 'Unknown Customer',
                    'bank' => $creditPayment->bank,
                    'transaction_reference' => $creditPayment->transaction_reference,
                    'amount' => $creditPayment->amount,
                    'payment_type' => 'Credit Payment (Bank Transfer)',
                ]);
            }
            
            // Sort by date
            $sortedTransactions = $transactions->sortByDesc('created_at')->values();
            
            // Apply pagination
            $perPage = $request->per_page ?? 20;
            $currentPage = $request->page ?? 1;
            $offset = ($currentPage - 1) * $perPage;
            $paginatedTransactions = $sortedTransactions->slice($offset, $perPage)->values();

            //newcode 
            $transactions = $payments->getCollection()->map(function ($payment) {
        return [
            'id' => $payment->id,
            'created_at' => $payment->payment_date ?? $payment->created_at,
            'invoice_number' => $payment->sale?->invoice_number ?? 'CREDIT PAYMENT',
            'customer_name' => $payment->customer?->name ?? $this->getCustomerNameFromReference($payment->reference),
            'customer' => $payment->customer ? [
                'id' => $payment->customer->id,
                'name' => $payment->customer->name,
                'email' => $payment->customer->email,
                'phone' => $payment->customer->phone
            ] : null,
            'bank' => $payment->bank ? [
                'id' => $payment->bank->id,
                'name' => $payment->bank->name
            ] : null,
            'transaction_reference' => $payment->reference,
            'amount' => $payment->amount,
            'payment_type' => $payment->sale_id ? 'Sale Payment' : 'Credit Payment',
            'notes' => $payment->notes,
            'status' => $payment->status
        ];
    });


            //endofnewcode
            
            // Calculate summary
            $summary = [
                'total_transactions' => $sortedTransactions->count(),
                'total_amount' => $sortedTransactions->sum('amount'),
                'average_transaction' => $sortedTransactions->count() > 0 ? $sortedTransactions->avg('amount') : 0,
                'unique_customers' => $sortedTransactions->unique('customer_name')->count(),
                'total_banks_used' => $sortedTransactions->unique(function($item) {
                    return $item['bank']?->id ?? $item['bank']->id ?? null;
                })->count(),
            ];
            
            // Bank breakdown
            $bankBreakdown = $sortedTransactions->groupBy(function($item) {
                return $item['bank']?->id ?? 'unknown';
            })->map(function($group, $bankId) {
                $bank = $group->first()['bank'];
                return [
                    'bank_name' => $bank?->name ?? 'Unknown Bank',
                    'count' => $group->count(),
                    'total' => $group->sum('amount'),
                ];
            })->values();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $paginatedTransactions,
                    'current_page' => $currentPage,
                    'last_page' => ceil($sortedTransactions->count() / $perPage),
                    'per_page' => $perPage,
                    'total' => $sortedTransactions->count()
                ],
                'transactions' => $paginatedTransactions,
                'summary' => $summary,
                'bank_breakdown' => $bankBreakdown
            ]);
            
        } catch (\Exception $e) {
            Log::error('Bank transaction report error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch bank transactions',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * GET /api/bank-transactions/export
     */
    public function exportBankTransactionReport(Request $request)
    {
        try {
            $companyId = $request->user()->company_id;
            $format = $request->format ?? 'csv';
            
            // Fetch all transactions without pagination for export
            $transactions = $this->getAllTransactionsForExport($companyId, $request);
            
            if ($format === 'csv') {
                $fileName = 'bank_transactions_' . date('Y-m-d_His') . '.csv';
                
                $callback = function() use ($transactions) {
                    $handle = fopen('php://output', 'w');
                    
                    // Add headers
                    fputcsv($handle, [
                        'Date', 'Type', 'Invoice Number', 'Customer Name', 
                        'Bank', 'Transaction Reference', 'Amount (₦)'
                    ]);
                    
                    // Add data
                    foreach ($transactions as $transaction) {
                        fputcsv($handle, [
                            $transaction['created_at'],
                            $transaction['payment_type'],
                            $transaction['invoice_number'],
                            $transaction['customer_name'],
                            $transaction['bank']?->name ?? 'N/A',
                            $transaction['transaction_reference'],
                            $transaction['amount']
                        ]);
                    }
                    
                    fclose($handle);
                };
                
                return response()->stream($callback, 200, [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                ]);
            }
            
            // For PDF export (using Barryvdh\DomPDF or similar)
            if ($format === 'pdf') {
                $pdf = PDF::loadView('exports.bank_transactions', ['transactions' => $transactions]);
                return $pdf->download('bank_transactions_' . date('Y-m-d_His') . '.pdf');
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Unsupported export format'
            ], 400);
            
        } catch (\Exception $e) {
            Log::error('Export error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to export report'
            ], 500);
        }
    }

    private function getCustomerNameFromReference($reference)
{
    // Try to extract customer name from reference
    // Example: "John Doe - INV-001" or "CUST-123 Payment"
    if (preg_match('/^([A-Za-z\s]+)\s*-/', $reference, $matches)) {
        return trim($matches[1]);
    }
    
    return 'Bank Transfer Customer';
}
    
    /**
     * GET /api/bank-transactions/{id}
     */
    public function show(Request $request, $id)
    {
        try {
            $companyId = $request->user()->company_id;
            
            // Try to find in payments table first
            $payment = Payment::where('company_id', $companyId)
                ->where('id', $id)
                ->with(['customer', 'bank', 'sale'])
                ->first();
                
            if ($payment) {
                return response()->json([
                    'success' => true,
                    'transaction' => [
                        'id' => $payment->id,
                        'type' => 'payment',
                        'created_at' => $payment->payment_date ?? $payment->created_at,
                        'invoice_number' => $payment->sale?->invoice_number ?? 'N/A',
                        'customer_name' => $payment->customer?->name ?? 'N/A',
                        'bank' => $payment->bank,
                        'transaction_reference' => $payment->reference,
                        'amount' => $payment->amount,
                        'payment_type' => $payment->sale_id ? 'Sale Payment' : 'Credit Payment',
                    ]
                ]);
            }
            
            // Try to find in bank_transactions table
            $bankTransaction = BankTransaction::where('company_id', $companyId)
                ->where('id', $id)
                ->with(['customer', 'bank'])
                ->first();
                
            if ($bankTransaction) {
                return response()->json([
                    'success' => true,
                    'transaction' => [
                        'id' => $bankTransaction->id,
                        'type' => 'bank_transaction',
                        'created_at' => $bankTransaction->transaction_date,
                        'invoice_number' => 'CREDIT PAYMENT',
                        'customer_name' => $bankTransaction->customer?->name ?? 'Unknown Customer',
                        'bank' => $bankTransaction->bank,
                        'transaction_reference' => $bankTransaction->transaction_reference,
                        'amount' => $bankTransaction->amount,
                        'payment_type' => 'Credit Payment',
                        'description' => $bankTransaction->description,
                        'raw_data' => $bankTransaction->raw_data,
                    ]
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found'
            ], 404);
            
        } catch (\Exception $e) {
            Log::error('Show transaction error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch transaction details'
            ], 500);
        }
    }
    
    /**
     * Helper method to get all transactions for export
     */
    private function getAllTransactionsForExport($companyId, $request)
    {
        // Similar logic to getBankTransactionReport but without pagination
        $payments = Payment::where('company_id', $companyId)
            ->whereIn('payment_method', ['bank', 'transfer'])
            ->with(['customer', 'bank', 'sale'])
            ->when($request->date_from, function($q, $date) {
                return $q->whereDate('payment_date', '>=', $date);
            })
            ->when($request->date_to, function($q, $date) {
                return $q->whereDate('payment_date', '<=', $date);
            })
            ->get();
            
        $creditPayments = BankTransaction::where('company_id', $companyId)
            ->where('payment_type', 'credit_payment')
            ->with(['customer', 'bank'])
            ->when($request->date_from, function($q, $date) {
                return $q->whereDate('transaction_date', '>=', $date);
            })
            ->when($request->date_to, function($q, $date) {
                return $q->whereDate('transaction_date', '<=', $date);
            })
            ->get();
            
        $transactions = collect();
        
        foreach ($payments as $payment) {
            $transactions->push([
                'created_at' => $payment->payment_date ?? $payment->created_at,
                'payment_type' => $payment->sale_id ? 'Sale Payment' : 'Credit Payment',
                'invoice_number' => $payment->sale?->invoice_number ?? 'N/A',
                'customer_name' => $payment->customer?->name ?? 'N/A',
                'bank' => $payment->bank,
                'transaction_reference' => $payment->reference,
                'amount' => $payment->amount,
            ]);
        }
        
        foreach ($creditPayments as $creditPayment) {
            $transactions->push([
                'created_at' => $creditPayment->transaction_date,
                'payment_type' => 'Credit Payment',
                'invoice_number' => 'CREDIT PAYMENT',
                'customer_name' => $creditPayment->customer?->name ?? 'Unknown Customer',
                'bank' => $creditPayment->bank,
                'transaction_reference' => $creditPayment->transaction_reference,
                'amount' => $creditPayment->amount,
            ]);
        }
        
        return $transactions->sortByDesc('created_at')->values();
    }
}