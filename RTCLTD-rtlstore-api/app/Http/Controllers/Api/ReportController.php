<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
//use App\Models\Vendor;
//use App\Models\PurchaseOrder;
//use App\Models\DirectReceive;
use App\Models\Bank;
use App\Models\Payment;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /**
     * Daily sales summary
     */
       public function dailySales(Request $request)
{
    try {
        $companyId = $request->user()->company_id;
        $date = $request->date ?? now()->format('Y-m-d');
        
        $sales = Sale::where('company_id', $companyId)
            ->whereDate('sale_date', $date)
            ->with(['items', 'payments', 'customer', 'user'])
            ->get();
        
        $summary = [
            'date' => $date,
            'total_transactions' => $sales->count(),
            'total_revenue' => $sales->sum('total'),
            'total_profit' => $sales->sum(function($sale) {
                return $sale->items->sum(function($item) {
                    return ($item->price - $item->cost) * $item->quantity;
                });
            }),
            'total_items_sold' => $sales->sum('item_count'),
            'average_sale' => $sales->avg('total'),
            'by_payment_method' => [
                'cash' => $sales->filter(function($sale) {
                    return $sale->payments->first()?->payment_method === 'cash';
                })->sum('total'),
                'transfer' => $sales->filter(function($sale) {
                    return $sale->payments->first()?->payment_method === 'transfer';
                })->sum('total'),
                'pos' => $sales->filter(function($sale) {
                    return $sale->payments->first()?->payment_method === 'pos';
                })->sum('total'),
                'credit' => $sales->filter(function($sale) {
                    return $sale->payments->first()?->payment_method === 'credit';
                })->sum('total'),
            ]
        ];
        
        $transactions = $sales->map(function($sale) {
            return [
                'time' => $sale->created_at->format('H:i'),
                'invoice' => $sale->invoice_number,
                'cashier' => $sale->user->name,
                'customer' => $sale->customer->name ?? 'Walk-in',
                'items' => $sale->item_count,
                'total' => $sale->total,
                'payment' => $sale->payments->first()?->payment_method ?? 'cash'
            ];
        });
        
        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'transactions' => $transactions
            ]
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch daily sales',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Sales by date range
     */
    public function salesRange(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
            'group_by' => 'nullable|in:day,week,month'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $companyId = $request->user()->company_id;
        $from = $request->from;
        $to = $request->to;
        $groupBy = $request->group_by ?? 'day';

        $query = Sale::forCompany($companyId)
            ->whereBetween('sale_date', [$from, $to])
            ->with('payments');

        // Group by format
        $groupFormat = match($groupBy) {
            'day' => '%Y-%m-%d',
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            default => '%Y-%m-%d'
        };

        $sales = $query->get();
        
        $grouped = $sales->groupBy(function($sale) use ($groupBy) {
            return match($groupBy) {
                'day' => $sale->sale_date->format('Y-m-d'),
                'week' => $sale->sale_date->format('Y-W'),
                'month' => $sale->sale_date->format('Y-m'),
            };
        })->map(function($group, $key) {
            return [
                'period' => $key,
                'count' => $group->count(),
                'revenue' => $group->sum('total'),
                'profit' => $group->sum('profit'),
                'items_sold' => $group->sum('item_count')
            ];
        })->values();

        $summary = [
            'from' => $from,
            'to' => $to,
            'total_sales' => $sales->count(),
            'total_revenue' => $sales->sum('total'),
            'total_profit' => $sales->sum('profit'),
            'average_per_day' => $sales->average('total'),
            'average_sale' => $sales->average('total'),
            'best_day' => $sales->sortByDesc('total')->first()?->sale_date,
            'payment_methods' => $sales->flatMap->payments->groupBy('payment_method')
                ->map->sum('amount')
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'breakdown' => $grouped
            ]
        ]);
    }

    /**
     * Top selling products
     */
    public function topProducts(Request $request)
    {
        $companyId = $request->user()->company_id;
        $limit = $request->limit ?? 10;
        $from = $request->from ?? now()->subDays(30);
        $to = $request->to ?? now();

        $topProducts = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.company_id', $companyId)
            ->whereBetween('sales.sale_date', [$from, $to])
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total) as total_revenue'),
                DB::raw('SUM(sale_items.quantity * (sale_items.price - sale_items.cost)) as total_profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_quantity', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $topProducts
        ]);
    }

    /**
     * Inventory summary
     */
    public function inventorySummary(Request $request)
    {
        $companyId = $request->user()->company_id;

        $summary = [
            'total_products' => Product::forCompany($companyId)->count(),
            'total_value' => Product::forCompany($companyId)
                ->get()
                ->sum(function($product) {
                    return $product->stock_quantity * $product->cost;
                }),
            'low_stock' => Product::forCompany($companyId)
                ->lowStock()
                ->get(['name', 'stock_quantity', 'low_stock_threshold']),
            'out_of_stock' => Product::forCompany($companyId)
                ->outOfStock()
                ->count(),
            'categories' => DB::table('products')
                ->join('categories', 'products.category_id', '=', 'categories.id')
                ->where('products.company_id', $companyId)
                ->select(
                    'categories.id',
                    'categories.name',
                    DB::raw('COUNT(products.id) as product_count'),
                    DB::raw('SUM(products.stock_quantity * products.cost) as category_value')
                )
                ->groupBy('categories.id', 'categories.name')
                ->get()
        ];

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Customer summary
     */
    public function customerSummary(Request $request)
    {
        $companyId = $request->user()->company_id;

        $customers = Customer::forCompany($companyId)
            ->with(['sales' => function($query) {
                $query->orderBy('created_at', 'desc');
            }])
            ->get()
            ->map(function($customer) {
                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'total_purchases' => $customer->sales->count(),
                    'total_spent' => $customer->sales->sum('total'),
                    'balance' => $customer->current_balance,
                    'last_purchase' => $customer->sales->first()?->created_at,
                    'credit_limit' => $customer->credit_limit
                ];
            })
            ->sortByDesc('total_spent')
            ->values();

        $summary = [
            'total_customers' => $customers->count(),
            'total_receivables' => $customers->sum('balance'),
            'average_spent' => $customers->avg('total_spent'),
            'top_customer' => $customers->first()
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'customers' => $customers
            ]
        ]);
    }

    /**
     * Profit & Loss report
     */
  /**
 * Get profit & loss report
 */
public function profitLoss(Request $request)
{
    // Add validation to make from and to required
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
        $from = $request->from;
        $to = $request->to;

        // Log the request for debugging
        \Log::info('Profit Loss Request:', [
            'from' => $from,
            'to' => $to,
            'company_id' => $companyId
        ]);

        // Get all sales in period
        $sales = Sale::where('company_id', $companyId)
            ->whereBetween('sale_date', [$from, $to])
            ->where('status', 'completed')
            ->with('items')
            ->get();

        // Log how many sales found
        \Log::info('Sales found: ' . $sales->count());

        // Revenue calculations
        $totalRevenue = $sales->sum('total');
        
        // Cost of Goods Sold
        $cogs = $sales->sum(function($sale) {
            return $sale->items->sum(function($item) {
                return $item->cost * $item->quantity;
            });
        });

        // Gross profit
        $grossProfit = $sales->sum(function($sale) {
            return $sale->items->sum(function($item) {
                return ($item->price - $item->cost) * $item->quantity;
            });
        });

        // Gross margin percentage
        $grossMargin = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 2) : 0;

        // Revenue by category
        $revenueByCategory = SaleItem::select(
                'categories.id',
                'categories.name',
                DB::raw('SUM(sale_items.subtotal) as revenue')
            )
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales.company_id', $companyId)
            ->whereBetween('sales.sale_date', [$from, $to])
            ->where('sales.status', 'completed')
            ->groupBy('categories.id', 'categories.name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $from,
                    'to' => $to
                ],
                'summary' => [
                    'revenue' => $totalRevenue,
                    'cogs' => $cogs,
                    'gross_profit' => $grossProfit,
                    'gross_margin' => $grossMargin,
                    
                ],
                'revenue_breakdown' => $revenueByCategory
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Profit & Loss error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch profit & loss',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function getBankTransactionReport(Request $request)
{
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
        
        $payments = $query->paginate($request->per_page ?? 20);
        
        // Transform the data
        $transactions = $payments->getCollection()->map(function ($payment) {
            return [
                'id' => $payment->id,
                'created_at' => $payment->payment_date ?? $payment->created_at,
                'invoice_number' => $payment->sale?->invoice_number ?? 'CREDIT PAYMENT',
                'customer_name' => $payment->customer?->name ?? 'N/A',
                'bank' => $payment->bank,
                'transaction_reference' => $payment->reference,
                'amount' => $payment->amount,
                'payment_type' => $payment->sale_id ? 'Sale Payment' : 'Credit Payment',
            ];
        });
        
        // Calculate summary (include all payments, not just those with sale_id)
        $summary = [
            'total_transactions' => $payments->total(),
            'total_amount' => Payment::where('company_id', $companyId)
                ->whereIn('payment_method', ['bank', 'transfer'])
                ->when($request->date_from, function($q, $date) {
                    return $q->whereDate('payment_date', '>=', $date);
                })
                ->when($request->date_to, function($q, $date) {
                    return $q->whereDate('payment_date', '<=', $date);
                })
                ->sum('amount'),
            'average_transaction' => $payments->total() > 0 ? 
                Payment::where('company_id', $companyId)
                    ->whereIn('payment_method', ['bank', 'transfer'])
                    ->when($request->date_from, function($q, $date) {
                        return $q->whereDate('payment_date', '>=', $date);
                    })
                    ->when($request->date_to, function($q, $date) {
                        return $q->whereDate('payment_date', '<=', $date);
                    })
                    ->avg('amount') : 0,
            'unique_customers' => Payment::where('company_id', $companyId)
                ->whereIn('payment_method', ['bank', 'transfer'])
                ->when($request->date_from, function($q, $date) {
                    return $q->whereDate('payment_date', '>=', $date);
                })
                ->when($request->date_to, function($q, $date) {
                    return $q->whereDate('payment_date', '<=', $date);
                })
                ->distinct('customer_id')
                ->count('customer_id'),
            'total_banks_used' => Payment::where('company_id', $companyId)
                ->whereIn('payment_method', ['bank', 'transfer'])
                ->whereNotNull('bank_id')
                ->when($request->date_from, function($q, $date) {
                    return $q->whereDate('payment_date', '>=', $date);
                })
                ->when($request->date_to, function($q, $date) {
                    return $q->whereDate('payment_date', '<=', $date);
                })
                ->distinct('bank_id')
                ->count('bank_id'),
        ];
        
        // Bank breakdown
        $bankBreakdown = Payment::where('company_id', $companyId)
            ->whereIn('payment_method', ['bank', 'transfer'])
            ->whereNotNull('bank_id')
            ->when($request->date_from, function($q, $date) {
                return $q->whereDate('payment_date', '>=', $date);
            })
            ->when($request->date_to, function($q, $date) {
                return $q->whereDate('payment_date', '<=', $date);
            })
            ->select('bank_id', DB::raw('count(*) as count'), DB::raw('sum(amount) as total'))
            ->groupBy('bank_id')
            ->with('bank')
            ->get()
            ->map(function($item) {
                return [
                    'bank_name' => $item->bank?->name ?? 'Unknown Bank',
                    'count' => $item->count,
                    'total' => $item->total
                ];
            });
        
        return response()->json([
            'success' => true,
            'data' => $payments,
            'transactions' => $transactions,
            'summary' => $summary,
            'bank_breakdown' => $bankBreakdown
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Bank transaction report error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch bank transactions',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Get single sale transaction details with bank info
     */
    public function getSaleTransaction(Request $request, $id)
    {
        $companyId = $request->user()->company_id;

        $sale = Sale::forCompany($companyId)
            ->with(['customer', 'user', 'bank', 'items.product', 'payments'])
            ->whereNotNull('bank_id')
            ->findOrFail($id);

        // Get bank account details
        $bankDetails = null;
        if ($sale->bank) {
            $bankDetails = [
                'bank_name' => $sale->bank->name,
                'account_name' => $sale->bank->account_name,
                'account_number' => $sale->bank->account_number,
                'branch' => $sale->bank->branch,
                'bank_code' => $sale->bank->bank_code
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'sale' => $sale,
                'bank_details' => $bankDetails,
                'transaction' => [
                    'reference' => $sale->transaction_reference,
                    'date' => $sale->created_at,
                    'amount' => $sale->total,
                    'payment_method' => $sale->payment_method,
                    'deposit_slip' => $sale->deposit_slip_path ?? null
                ],
                'customer' => [
                    'name' => $sale->customer_name ?? $sale->customer->name ?? 'Walk-in Customer',
                    'phone' => $sale->customer_phone ?? $sale->customer->phone ?? null,
                    'email' => $sale->customer->email ?? null
                ]
            ]
        ]);
    }

    /**
     * Export bank transaction report
     */
    public function exportBankReport(Request $request)
    {
        $request->validate([
            'bank_id' => 'nullable|exists:banks,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'format' => 'required|in:pdf,excel,csv'
        ]);

        $companyId = $request->user()->company_id;

        $query = Sale::forCompany($companyId)
            ->with(['customer', 'user', 'bank', 'items.product'])
            ->whereNotNull('bank_id');

        if ($request->bank_id) {
            $query->where('bank_id', $request->bank_id);
        }
        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $sales = $query->orderBy('created_at', 'desc')->get();

        if ($request->format === 'csv') {
            return $this->exportToCSV($sales);
        } elseif ($request->format === 'excel') {
            return $this->exportToExcel($sales);
        } else {
            return $this->exportToPDF($sales);
        }
    }

    private function exportToCSV($sales)
    {
        $filename = 'bank_transactions_' . date('Y-m-d') . '.csv';
        $handle = fopen('php://temp', 'w+');

        // Headers
        fputcsv($handle, [
            'Date', 'Invoice No', 'Customer', 'Bank', 'Account Name', 
            'Account Number', 'Transaction Ref', 'Amount', 'Items', 
            'Cashier', 'Status'
        ]);

        // Data
        foreach ($sales as $sale) {
            fputcsv($handle, [
                $sale->created_at->format('Y-m-d H:i'),
                $sale->invoice_number,
                $sale->customer_name ?? $sale->customer->name ?? 'Walk-in',
                $sale->bank->name ?? 'N/A',
                $sale->bank->account_name ?? 'N/A',
                $sale->bank->account_number ?? 'N/A',
                $sale->transaction_reference,
                number_format($sale->total, 2),
                $sale->items->count(),
                $sale->user->name,
                $sale->status
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    private function exportToExcel($sales)
    {
        // You'll need to install maatwebsite/excel package
        // For now, return CSV
        return $this->exportToCSV($sales);
    }

    private function exportToPDF($sales)
    {
        // You'll need to install barryvdh/laravel-dompdf
        // For now, return JSON
        return response()->json([
            'success' => true,
            'data' => $sales,
            'message' => 'PDF export coming soon'
        ]);
    }

    //Daily sales per item showing sales date, item name, quantity sold, total revenue
    public function dailySalesPerItemOptimized(Request $request)
    {
        try {
            $companyId = $request->user()->company_id;
            $fromDate = $request->from ?? now()->subDays(30)->format('Y-m-d');
            $toDate = $request->to ?? now()->format('Y-m-d');
            
            // Validate dates
            $request->validate([
                'from' => 'nullable|date',
                'to' => 'nullable|date|after_or_equal:from',
            ]);
            
            // Use raw SQL query for better performance
            $results = DB::table('sales')
                ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                ->join('products', 'sale_items.product_id', '=', 'products.id')
                ->where('sales.company_id', $companyId)
                ->whereBetween('sales.sale_date', [$fromDate, $toDate])
                ->select(
                    DB::raw('DATE(sales.sale_date) as date'),
                    'products.name as item_name',
                    DB::raw('SUM(sale_items.quantity) as quantity'),
                    DB::raw('SUM(sale_items.subtotal) as revenue'),
                    DB::raw('AVG(sale_items.price) as avg_unit_price'),
                    DB::raw('COUNT(DISTINCT sales.id) as transactions_count')
                )
                ->groupBy('date', 'products.name')
                ->orderBy('date', 'desc')
                ->orderBy('products.name', 'asc')
                ->get();
            
            // Calculate totals
            $totalItemsSold = $results->sum('quantity');
            $totalRevenue = $results->sum('revenue');
            $uniqueItems = $results->pluck('item_name')->unique()->count();
            $totalTransactions = DB::table('sales')
                ->where('company_id', $companyId)
                ->whereBetween('sale_date', [$fromDate, $toDate])
                ->count();
            
            $formattedData = $results->map(function($item) {
                return [
                    'date' => $item->date,
                    'item_name' => $item->item_name,
                    'quantity' => (int) $item->quantity,
                    'revenue' => round((float) $item->revenue, 2),
                    'amount' => round((float) $item->revenue, 2),
                    'unit_price' => round((float) $item->avg_unit_price, 2),
                    'transactions_count' => (int) $item->transactions_count
                ];
            });
            
            $summary = [
                'total_items_sold' => $totalItemsSold,
                'total_revenue' => round($totalRevenue, 2),
                'total_transactions' => $totalTransactions,
                'unique_items' => $uniqueItems,
                'date_range' => [
                    'from' => $fromDate,
                    'to' => $toDate
                ]
            ];
            
            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => $summary,
                    'dailySalesByItem' => $formattedData
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error in dailySalesPerItemOptimized: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch sales data',
                'error' => $e->getMessage()
            ], 500);
        }
    }


        

        



}