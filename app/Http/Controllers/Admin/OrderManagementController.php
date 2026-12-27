<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\OrderLifecycleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class OrderManagementController extends Controller
{
    public function __construct(
        protected OrderLifecycleService $orderLifecycleService
    ) {}

    /**
     * Display orders with search, filters and pagination.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],

            'status' => [
                'nullable',
                'in:pending,confirmed,processing,completed,cancelled',
            ],

            'payment_status' => [
                'nullable',
                'in:pending,processing,paid,failed,partially_refunded,refunded,cancelled',
            ],

            'fulfillment_status' => [
                'nullable',
                'in:unfulfilled,partially_fulfilled,fulfilled',
            ],

            'date_from' => ['nullable', 'date'],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
        ]);

        $query = Order::query()
            ->with('user')
            ->withCount('items');

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('coupon_code', 'like', "%{$search}%")
                    ->orWhereHas(
                        'payments',
                        function (Builder $paymentQuery) use ($search) {
                            $paymentQuery
                                ->where('payment_number', 'like', "%{$search}%")
                                ->orWhere('transaction_id', 'like', "%{$search}%")
                                ->orWhere('provider_transaction_id', 'like', "%{$search}%");
                        }
                    );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Filters
        |--------------------------------------------------------------------------
        */

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (! empty($filters['fulfillment_status'])) {
            $query->where('fulfillment_status', $filters['fulfillment_status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        /*
        |--------------------------------------------------------------------------
        | Summary Counts
        |--------------------------------------------------------------------------
        */

        $statusCounts = [
            'all' => Order::count(),

            'pending' => Order::where(
                'status',
                Order::STATUS_PENDING
            )->count(),

            'confirmed' => Order::where(
                'status',
                Order::STATUS_CONFIRMED
            )->count(),

            'processing' => Order::where(
                'status',
                Order::STATUS_PROCESSING
            )->count(),

            'completed' => Order::where(
                'status',
                Order::STATUS_COMPLETED
            )->count(),

            'cancelled' => Order::where(
                'status',
                Order::STATUS_CANCELLED
            )->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Orders
        |--------------------------------------------------------------------------
        */

        $orders = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact(
            'orders',
            'statusCounts',
            'filters'
        ));
    }

    /**
     * Display order details.
     */
    public function show(Order $order): View
    {
        $order->load([
            'user',
            'items.inventoryReservations',
            'payments',
            'refunds.payment',
            'couponUsages.coupon',
        ]);

        return view('admin.orders.show', [
            'order' => $order,
            'allowedNextStatuses' => $order->allowedNextStatuses(),
            'canCancel' => $order->can_be_cancelled,
            'canComplete' => $order->can_be_completed,
        ]);
    }

    /**
     * Display a printable order invoice.
     */
    public function invoice(Order $order): View
    {
        $order->load([
            'user',
            'items',
            'payments',
            'refunds.payment',
            'couponUsages.coupon',
        ]);

        return view('admin.orders.invoice', [
            'order' => $order,
            'invoiceNumber' => 'INV-' . $order->order_number,
            'businessName' => config('app.name', 'PriceTag'),
            'businessUrl' => config('app.url'),
        ]);
    }

    /**
     * Confirm a pending order.
     */
    public function confirm(Order $order): RedirectResponse
    {
        try {
            $this->orderLifecycleService->confirm($order);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('success', 'Order confirmed successfully.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Start processing a confirmed order.
     */
    public function startProcessing(Order $order): RedirectResponse
    {
        try {
            $this->orderLifecycleService->startProcessing($order);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('success', 'Order processing started successfully.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Complete a paid order.
     */
    public function complete(Order $order): RedirectResponse
    {
        try {
            $this->orderLifecycleService->complete(
                $order,
                auth()->id()
            );

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('success', 'Order completed successfully.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Cancel an eligible order.
     */
    public function cancel(Order $order): RedirectResponse
    {
        try {
            $this->orderLifecycleService->cancel($order);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('success', 'Order cancelled successfully.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
