<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;



class PaymentController extends Controller
{
    /**
     * Get all payments for a specific customer
     */
    public function customerPayments(Request $request, $customerId)
    {
        try {
            $companyId = $request->user()->company_id;
            
            // Verify customer belongs to company
            $customer = Customer::where('company_id', $companyId)
                ->findOrFail($customerId);

            $payments = Payment::where('company_id', $companyId)
                ->where('customer_id', $customerId)
                ->with(['user', 'sale'])
                ->with('user')
                ->orderBy('payment_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $payments
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch payments',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all payments (with optional filters)
     */
    public function index(Request $request)
{
    try {
        $companyId = $request->user()->company_id;
        
        $payments = Payment::where('company_id', $companyId)
            ->with(['customer', 'user', 'sale.customer']) // Load sale.customer too!
            ->when($request->customer_id, function($query, $id) {
                return $query->where('customer_id', $id);
            })
            ->when($request->from, function($query, $date) {
                return $query->whereDate('payment_date', '>=', $date);
            })
            ->when($request->to, function($query, $date) {
                return $query->whereDate('payment_date', '<=', $date);
            })
            ->when($request->method, function($query, $method) {
                return $query->where('payment_method', $method);
            })
            ->orderBy('payment_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        // Transform the data to ensure customer info is available
        $payments->getCollection()->transform(function ($payment) {
            // If customer is not directly loaded, try to get from sale
            if (!$payment->customer && $payment->sale && $payment->sale->customer) {
                $payment->customer = $payment->sale->customer;
            }
            return $payment;
        });

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch payments',
            'error' => $e->getMessage()
        ], 500);
    }
}


 public function store(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'amount' => 'required|numeric|min:0.01',
                'method' => 'required|in:cash,transfer,bank,pos,cheque,credit,split',
                'reference' => 'nullable|string|max:255',
                'date' => 'required|date',
                'sale_id' => 'nullable|exists:sales,id',
                'notes' => 'nullable|string',
                'bank_id' => 'required_if:method,transfer|required_if:method,bank|nullable|exists:banks,id',
                
                // Split payment validation
                'is_split_payment' => 'sometimes|boolean',
                'split_components' => 'required_if:is_split_payment,true|array|min:2',
                'split_components.*.method' => 'required|in:cash,transfer,bank,pos,cheque,credit',
                'split_components.*.amount' => 'required|numeric|min:0.01',
                'split_components.*.bank_id' => 'nullable|exists:banks,id',
                'split_components.*.reference' => 'nullable|string|max:255',
            ]);
            
            // Start transaction
            DB::beginTransaction();
            
            // Handle split payment
            if ($request->is_split_payment && isset($validated['split_components'])) {
                $payment = $this->handleSplitPayment($request, $validated);
            } else {
                // Regular single payment
                $payment = $this->handleSinglePayment($request, $validated);
            }
            
            // Update customer balance
            $customer = Customer::find($validated['customer_id']);
            $customer->decrement('current_balance', $validated['amount']);
            
            // If linked to a sale, update sale payment status
            if ($validated['sale_id']) {
                $this->updateSalePaymentStatus($validated['sale_id']);
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => $request->is_split_payment ? 'Split payment recorded successfully' : 'Payment recorded successfully',
                'data' => $payment->load(['customer', 'bank', 'sale'])
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment creation error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to record payment: ' . $e->getMessage()
            ], 500);
        }
    }
    
   
    /**
     * Get split payment details
     */
    public function getSplitPaymentDetails($groupId)
    {
        try {
            $masterPayment = Payment::where('split_group_id', $groupId)
                ->where('is_split_payment', true)
                ->whereNotNull('split_components')
                ->first();
                
            if (!$masterPayment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Split payment not found'
                ], 404);
            }
            
            $splitParts = Payment::where('split_group_id', $groupId)
                ->where('is_split_payment', true)
                ->whereNull('split_components')
                ->get();
                
            return response()->json([
                'success' => true,
                'data' => [
                    'master' => $masterPayment,
                    'parts' => $splitParts,
                    'total_amount' => $masterPayment->amount,
                    'parts_count' => $splitParts->count()
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get split payment error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get split payment details'
            ], 500);
        }
    }
    
    /**
     * Update sale payment status
     */
    private function updateSalePaymentStatus($saleId)
    {
        $sale = Sale::find($saleId);
        if ($sale) {
            // Sum both regular and split payments (individual parts)
            $totalPaid = Payment::where('sale_id', $saleId)
                ->where('status', 'completed')
                ->where(function($query) {
                    $query->where('is_split_payment', false)
                          ->orWhereNull('split_components'); // Only count individual split parts, not master
                })
                ->sum('amount');
                
            if ($totalPaid >= $sale->total) {
                $sale->update(['payment_status' => 'paid']);
            } elseif ($totalPaid > 0) {
                $sale->update(['payment_status' => 'partial']);
            }
        }
    }
    
    /**
     * Handle single payment
     */
    private function handleSinglePayment($request, $validated)
    {
        $method = $validated['method'];
        if ($method === 'bank') {
            $method = 'transfer';
        }
        
        return Payment::create([
            'company_id' => $request->user()->company_id,
            'user_id' => $request->user()->id,
            'customer_id' => $validated['customer_id'],
            'amount' => $validated['amount'],
            'is_split_payment' => false,  // Changed from is_split
            'method' => $method,
            'payment_method' => $method,
            'bank_id' => $validated['bank_id'] ?? null,
            'sale_id' => $validated['sale_id'],
            'reference' => $validated['reference'],
            'payment_date' => $validated['date'],
            'notes' => $validated['notes'],
            'status' => 'completed'
        ]);
    }
    
        //  * Get a single payment
    //  */
    public function show(Request $request, $id)
    {
        try {
            $payment = Payment::where('company_id', $request->user()->company_id)
                ->with(['customer', 'user'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $payment
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found'
            ], 404);
        }
    }

    /**
     * Update a payment
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'sometimes|required|numeric|min:0.01',
            'method' => 'sometimes|required|in:cash,transfer,pos,cheque',
            'reference' => 'nullable|string|max:255',
            'date' => 'sometimes|required|date',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $payment = Payment::where('company_id', $request->user()->company_id)
                ->with('customer')
                ->findOrFail($id);

            $oldAmount = $payment->amount;
            
            // Update payment
            $payment->fill($request->only([
                'amount', 'payment_method', 'reference', 'payment_date', 'notes'
            ]));
            
            // Handle status if needed
            if ($request->has('status')) {
                $payment->status = $request->status;
            }
            
            $payment->save();

            // Adjust customer balance if amount changed
            if ($request->has('amount') && $request->amount != $oldAmount) {
                $customer = $payment->customer;
                $customer->current_balance += $oldAmount; // Add back old amount
                $customer->current_balance -= $request->amount; // Subtract new amount
                $customer->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment updated successfully',
                'data' => $payment->load(['customer', 'user'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update payment',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    /**
     * Delete a payment
     */
    public function destroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $payment = Payment::where('company_id', $request->user()->company_id)
                ->with('customer')
                ->findOrFail($id);

            // Restore customer balance
            $customer = $payment->customer;
            $customer->current_balance += $payment->amount;
            $customer->save();

            // Delete payment
            $payment->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete payment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payment summary for a date range
     */
    public function summary(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $companyId = $request->user()->company_id;

            $payments = Payment::where('company_id', $companyId)
                ->whereBetween('payment_date', [$request->from, $request->to])
                ->get();

            $summary = [
                'period' => [
                    'from' => $request->from,
                    'to' => $request->to
                ],
                'total_payments' => $payments->count(),
                'total_amount' => $payments->sum('amount'),
                'by_method' => $payments->groupBy('payment_method')
                    ->map(function($group) {
                        return [
                            'count' => $group->count(),
                            'amount' => $group->sum('amount')
                        ];
                    }),
                'by_customer' => $payments->groupBy('customer_id')
                    ->map(function($group) {
                        $customer = $group->first()->customer;
                        return [
                            'customer_name' => $customer->name ?? 'Unknown',
                            'count' => $group->count(),
                            'amount' => $group->sum('amount')
                        ];
                    })->sortByDesc('amount')->take(10)
            ];

            return response()->json([
                'success' => true,
                'data' => $summary
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate payment summary',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get outstanding payments (customers with balance)
     */
    public function outstanding(Request $request)
    {
        try {
            $companyId = $request->user()->company_id;

            $customers = Customer::where('company_id', $companyId)
                ->where('current_balance', '>', 0)
                ->orderBy('current_balance', 'desc')
                ->get(['id', 'name', 'email', 'phone', 'current_balance', 'credit_limit']);

            $totalOutstanding = $customers->sum('current_balance');

            return response()->json([
                'success' => true,
                'data' => [
                    'total_outstanding' => $totalOutstanding,
                    'customers' => $customers
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch outstanding payments',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    
   /**
 * Get payment methods statistics
 */
public function methodsStats(Request $request)
{
    try {
        $companyId = $request->user()->company_id;
        
        // Check if companyId exists
        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'User not associated with a company'
            ], 400);
        }
        
        // Get stats grouped by payment_method
        $stats = Payment::where('company_id', $companyId)
            ->select('payment_method', 
                DB::raw('count(*) as count'), 
                DB::raw('COALESCE(sum(amount), 0) as total'))
            ->groupBy('payment_method')
            ->get();

        // Format the response
        $formattedStats = $stats->map(function($stat) {
            return [
                'payment_method' => $stat->payment_method ?? 'unknown',
                'count' => (int) $stat->count,
                'total' => (float) $stat->total
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formattedStats
        ]);

    } catch (\Exception $e) {
        \Log::error('Payment methods stats error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch payment stats: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Reverse a payment (for corrections)
     */
    public function reverse(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $payment = Payment::where('company_id', $request->user()->company_id)
                ->with('customer')
                ->findOrFail($id);

            if ($payment->status === 'reversed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment already reversed'
                ], 422);
            }

            // Reverse customer balance
            $customer = $payment->customer;
            $customer->current_balance += $payment->amount;
            $customer->save();

            // Update payment status
            $payment->status = 'reversed';
            $payment->notes = ($payment->notes ? $payment->notes . "\n" : '') 
                . "Reversed: " . $request->reason . " on " . now()->toDateTimeString();
            $payment->save();

            // Create a reversal record (optional)
            // You could create a negative payment or log entry

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment reversed successfully',
                'data' => $payment
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to reverse payment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process bulk payments
     */
    public function bulkStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payments' => 'required|array|min:1',
            'payments.*.customer_id' => 'required|exists:customers,id',
            'payments.*.amount' => 'required|numeric|min:0.01',
            'payments.*.method' => 'required|in:cash,transfer,pos,cheque',
            'payments.*.date' => 'required|date',
            'payments.*.reference' => 'nullable|string',
            'payments.*.notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $companyId = $request->user()->company_id;
            $createdPayments = [];

            foreach ($request->payments as $paymentData) {
                // Verify customer belongs to company
                $customer = Customer::where('company_id', $companyId)
                    ->findOrFail($paymentData['customer_id']);

                $payment = Payment::create([
                    'company_id' => $companyId,
                    'user_id' => $request->user()->id,
                    'customer_id' => $paymentData['customer_id'],
                    'amount' => $paymentData['amount'],
                    'payment_method' => $paymentData['method'],
                    'reference' => $paymentData['reference'] ?? null,
                    'payment_date' => $paymentData['date'],
                    'notes' => $paymentData['notes'] ?? null,
                    'status' => 'completed'
                ]);

                // Update customer balance
                $customer->current_balance -= $paymentData['amount'];
                $customer->save();

                $createdPayments[] = $payment;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($createdPayments) . ' payments recorded successfully',
                'data' => $createdPayments
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process bulk payments',
                'error' => $e->getMessage()
            ], 500);
        }
    }


public function writeOffBalance(Request $request)
{
    try {
        $request->validate([
            
            'customer_id' => 'required|exists:customers,id',
            'sale_id' => 'nullable|exists:sales,id',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|in:bad_debt,discount,refund,error,other',
            'notes' => 'nullable|string'
        ]);

        DB::beginTransaction();
        $companyId = $request->user()->company_id;
        $customer = Customer::findOrFail($request->customer_id);
        
        // Check if amount exceeds customer balance
        if ($request->amount > $customer->current_balance) {
            return response()->json([
                'message' => 'Write-off amount cannot exceed current balance'
            ], 422);
        }

        // Create payment record for write-off
        $payment = Payment::create([
            'company_id' => $companyId,
            'customer_id' => $request->customer_id,
            'sale_id' => $request->sale_id,
            'amount' => $request->amount,
            'payment_method' => 'writeoff',
            'reference' => 'WRITEOFF_' . strtoupper(uniqid()),
            'payment_date' => now(),
            'notes' => "Write-off reason: {$request->reason}\n" . ($request->notes ?? ''),
            'status' => 'writeoff',
            'is_write_off' => true,
            'payment_status' => 'completed'
        ]);

        // Update customer balance
        $customer->current_balance -= $request->amount;
        $customer->save();

        // If linked to a specific sale, update that sale
        if ($request->sale_id) {
            $sale = Sale::find($request->sale_id);
            if ($sale) {
                $sale->balance_due -= $request->amount;
                $sale->amount_paid += $request->amount;
                if ($sale->balance_due <= 0) {
                    $sale->payment_status = 'paid';
                }
                $sale->save();
            }
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Balance written off successfully',
            'data' => $payment
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Write-off error: ' . $e->getMessage());
        return response()->json([
            'message' => 'Failed to write off balance: ' . $e->getMessage()
        ], 500);
    }
}
}