<?php

namespace App\Http\Controllers\Apps;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Stock;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ReportController extends Controller implements HasMiddleware
{
    /**
     * Define controller middleware.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:reports-access', only: [
                'index',
                'filter',
                'download',
            ]),
        ];
    }

    /**
     * Validate report filters.
     */
    private function validateFilters(array $data): array
    {
        $productRules = ($data['product'] ?? null) === 'all'
            ? ['required', 'in:all']
            : ['required', 'integer', 'exists:products,id'];

        return Validator::make($data, [
            'product' => $productRules,
            'from_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'to_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:from_date',
                'before_or_equal:today',
            ],
        ])->validate();
    }

    /**
     * Get report date range.
     */
    private function getDateRange(): array
    {
        // Get the earliest stock date
        $firstStock = Stock::oldest()->first();

        // Minimum and maximum report dates
        $min_date = $firstStock?->created_at?->format('Y-m-d')
            ?? Carbon::today()->format('Y-m-d');

        $max_date = Carbon::today()->format('Y-m-d');

        return [
            'min_date' => $min_date,
            'max_date' => $max_date,
        ];
    }

    /**
     * Get products with stock movements.
     *
     * @return Collection<int, Product>
     */
    private function getProductWithStocks(
        string $from_date,
        string $to_date,
        string $product
    ): Collection {
        // Initialize product query
        $query = Product::with([
            'stocks' => function ($query) use ($from_date, $to_date) {
                $query
                    ->whereDate('created_at', '>=', $from_date)
                    ->whereDate('created_at', '<=', $to_date)
                    ->orderBy('created_at')
                    ->orderBy('id');
            },

            'stock' => function ($query) use ($to_date) {
                $query
                    ->selectRaw("
                        product_id,
                        MAX(created_at) AS created_at,
                        SUM(
                            CASE
                                WHEN type = 'in' THEN quantity
                                WHEN type = 'out' THEN -quantity
                                ELSE 0
                            END
                        ) AS stock
                    ")
                    ->whereDate('created_at', '<=', $to_date)
                    ->groupBy('product_id');
            },
        ]);

        // Filter by selected product
        if ($product !== 'all') {
            $query->where('id', $product);
        }

        // Get report data
        return $query
            ->orderBy('name')
            ->get();
    }

    /**
     * Get opening stock before the report period.
     */
    private function getFirstStock(
        string $from_date,
        string $product
    ): array {
        // Calculate stock before the selected start date
        $query = Stock::query()
            ->selectRaw("
                product_id,
                MAX(created_at) AS created_at,
                SUM(
                    CASE
                        WHEN type = 'in' THEN quantity
                        WHEN type = 'out' THEN -quantity
                        ELSE 0
                    END
                ) AS stock
            ")
            ->whereDate('created_at', '<', $from_date)
            ->groupBy('product_id');

        // Filter by selected product
        if ($product !== 'all') {
            $query->where('product_id', $product);
        }

        // Get opening stock data
        $stocks = $query->get();

        // Initialize opening stock
        $first_stock = [];

        foreach ($stocks as $stock) {
            $first_stock[$stock->product_id] = [
                'stok' => $stock->stock,
                'date' => $stock->created_at->format('Y-m-d'),
            ];
        }

        return $first_stock;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        // Get report date range
        $dateRange = $this->getDateRange();

        $min_date = $dateRange['min_date'];
        $max_date = $dateRange['max_date'];

        // Get request dates
        $from_date = is_string($request->input('from_date')) ? $request->input('from_date') : null;
        $to_date = is_string($request->input('to_date')) ? $request->input('to_date') : null;

        // Get all products data
        $products = Product::select('id', 'name')
            ->orderBy('name')
            ->get();

        // Render view
        return view('pages.apps.reports.index', compact(
            'min_date',
            'max_date',
            'products',
            'from_date',
            'to_date',
        ));
    }

    /**
     * Display filtered report data.
     */
    public function filter(Request $request): View
    {
        // Validate request
        $validated = $this->validateFilters(
            $request->only('product', 'from_date', 'to_date')
        );

        // Get validated request data
        $from_date = $validated['from_date'];
        $to_date = $validated['to_date'];
        $product = (string) $validated['product'];

        // Get report date range
        $dateRange = $this->getDateRange();

        $min_date = $dateRange['min_date'];
        $max_date = $dateRange['max_date'];

        // Get all products data
        $products = Product::select('id', 'name')
            ->orderBy('name')
            ->get();

        // Get products with stock movements
        $reports = $this->getProductWithStocks(
            $from_date,
            $to_date,
            $product
        );

        // Get opening stock
        $first_stock = $this->getFirstStock(
            $from_date,
            $product
        );

        // Render view
        return view('pages.apps.reports.index', compact(
            'reports',
            'products',
            'min_date',
            'max_date',
            'from_date',
            'to_date',
            'first_stock',
            'product',
        ));
    }

    /**
     * Export report to PDF.
     */
    public function download(
        string $type,
        string $from_date,
        string $to_date
    ): Response {
        // Validate route parameters
        $validated = $this->validateFilters([
            'product' => $type,
            'from_date' => $from_date,
            'to_date' => $to_date,
        ]);

        // Get validated report filters
        $product = (string) $validated['product'];
        $from_date = $validated['from_date'];
        $to_date = $validated['to_date'];

        // Get products with stock movements
        $reports = $this->getProductWithStocks(
            $from_date,
            $to_date,
            $product
        );

        // Get opening stock
        $first_stock = $this->getFirstStock(
            $from_date,
            $product
        );

        // Load PDF view
        $pdf = Pdf::loadView(
            'pages.apps.reports.download',
            compact(
                'from_date',
                'to_date',
                'reports',
                'first_stock',
            )
        )->setPaper('a4', 'landscape');

        // Generate PDF filename
        $filename = 'Laporan - '
            . Carbon::parse($from_date)->format('d M Y')
            . ' - '
            . Carbon::parse($to_date)->format('d M Y')
            . '.pdf';

        // Download PDF
        return $pdf->download($filename);
    }
}
