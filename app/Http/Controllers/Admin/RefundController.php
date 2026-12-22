<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRefund;
use App\Services\Payment\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class RefundController extends Controller
{
    public function __construct(
        protected RefundService $refundService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Refund List
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $statusCounts = [
            'all' => PaymentRefund::count(),
            'pending' => PaymentRefund::where('status', 'pending')->count(),
            'processed' => PaymentRefund::where('status', 'processed')->count(),
            'failed' => PaymentRefund::where('status', 'failed')->count(),
            'cancelled' => PaymentRefund::where('status', 'cancelled')->count(),
        ];

        $refunds = PaymentRefund::query()
            ->with([
                'order.user',
                'payment',
            ])
            ->when(
                $request->filled('status')
                    && in_array(
                        $request->input('status'),
                        ['pending', 'processed', 'failed', 'cancelled'],
                        true
                    ),
                function ($query) use ($request) {
                    $query->where(
                        'status',
                        $request->input('status')
                    );
                }
            )
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('refund_number', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhere('provider_refund_id', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search) {
                            $orderQuery->where(
                                'order_number',
                                'like',
                                "%{$search}%"
                            );
                        });
                });
            })
            ->when($request->filled('provider'), function ($query) use ($request) {
                $query->where('provider', $request->input('provider'));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $providers = PaymentRefund::query()
            ->whereNotNull('provider')
            ->where('provider', '!=', '')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');

        return view('admin.refunds.index', compact(
            'refunds',
            'statusCounts',
            'providers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Refund Details
    |--------------------------------------------------------------------------
    */

    public function show(PaymentRefund $paymentRefund): View
    {
        $paymentRefund->load([
            'order.user',
            'order.items',
            'payment.refunds',
        ]);

        $provider = \App\Models\PaymentProvider::query()
            ->where('code', $paymentRefund->provider)
            ->first();

        $isManualProvider = $provider?->driver === 'manual_mfs';

        return view('admin.refunds.show', [
            'refund' => $paymentRefund,
            'isManualProvider' => $isManualProvider,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Confirm Manual Refund
    |--------------------------------------------------------------------------
    */


    public function confirm(Request $request, PaymentRefund $paymentRefund): RedirectResponse
    {
        $validated = $request->validate([
            'provider_refund_id' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'confirmed' => ['required', 'accepted'],
        ], [
            'confirmed.required' => 'You must confirm that the money has actually been returned.',
            'confirmed.accepted' => 'Please confirm that the refund money has actually been returned to the customer.',
        ]);

        try {
            $this->refundService->confirmManualRefund($paymentRefund, [
                'provider_refund_id' => $validated['provider_refund_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'confirmed' => true,
                'admin_user_id' => auth()->id(),
            ]);

            return redirect()
                ->route('admin.refunds.show', $paymentRefund->id)
                ->with('success', 'Refund successfully confirmed as processed.');
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            return back()
                ->withInput()
                ->withErrors(['refund' => $exception->getMessage()]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Reject Manual Refund
    |--------------------------------------------------------------------------
    */

    public function reject(
        Request $request,
        PaymentRefund $paymentRefund
    ): RedirectResponse {

        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:3',
                'max:2000',
            ],
        ]);

        try {
            $result = $this->refundService->rejectManualRefund(
                $paymentRefund,
                $validated['reason'],
                auth()->id()
            );

            return redirect()
                ->route('admin.refunds.show', $paymentRefund)
                ->with(
                    'success',
                    $result['message'] ?? 'Refund rejected successfully.'
                );
        } catch (InvalidArgumentException | RuntimeException $exception) {

            return back()
                ->withInput()
                ->withErrors([
                    'refund' => $exception->getMessage(),
                ]);
        }
    }
}
