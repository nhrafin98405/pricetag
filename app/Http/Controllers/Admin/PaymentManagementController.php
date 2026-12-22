<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Services\Payment\PaymentManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentManagementController extends Controller
{
    public function __construct(
        protected PaymentManagementService $paymentManagementService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Payment List
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $statuses = [
            'pending',
            'processing',
            'paid',
            'failed',
            'cancelled',
            'refunded',
        ];

        $statusCounts = [
            'all' => Payment::count(),
        ];

        foreach ($statuses as $status) {
            $statusCounts[$status] = Payment::where(
                'status',
                $status
            )->count();
        }

        $payments = Payment::query()
            ->with([
                'order.user',
            ])
            ->when(
                $request->filled('status')
                    && in_array(
                        $request->input('status'),
                        $statuses,
                        true
                    ),
                function ($query) use ($request) {
                    $query->where(
                        'status',
                        $request->input('status')
                    );
                }
            )
            ->when(
                $request->filled('provider'),
                function ($query) use ($request) {
                    $query->where(
                        'provider',
                        $request->input('provider')
                    );
                }
            )
            ->when(
                $request->filled('method'),
                function ($query) use ($request) {
                    $query->where(
                        'method',
                        $request->input('method')
                    );
                }
            )
            ->when(
                $request->filled('search'),
                function ($query) use ($request) {
                    $search = trim($request->input('search'));

                    $query->where(function ($subQuery) use ($search) {
                        $subQuery
                            ->where(
                                'payment_number',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhere(
                                'transaction_id',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhere(
                                'provider_transaction_id',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhereHas('order', function ($orderQuery) use ($search) {
                                $orderQuery
                                    ->where(
                                        'order_number',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhere(
                                        'customer_name',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhere(
                                        'customer_email',
                                        'like',
                                        "%{$search}%"
                                    )
                                    ->orWhereHas('user', function ($userQuery) use ($search) {
                                        $userQuery
                                            ->where(
                                                'name',
                                                'like',
                                                "%{$search}%"
                                            )
                                            ->orWhere(
                                                'email',
                                                'like',
                                                "%{$search}%"
                                            );
                                    });
                            });
                    });
                }
            )
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $providers = Payment::query()
            ->whereNotNull('provider')
            ->where('provider', '!=', '')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');

        $methods = Payment::query()
            ->whereNotNull('method')
            ->where('method', '!=', '')
            ->distinct()
            ->orderBy('method')
            ->pluck('method');

        return view('admin.payments.index', compact(
            'payments',
            'statusCounts',
            'providers',
            'methods'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Details
    |--------------------------------------------------------------------------
    */

    public function show(Payment $payment): View
    {
        $payment->load([
            'order.user',
            'order.items',
            'refunds',
        ]);

        $provider = PaymentProvider::query()
            ->where('code', $payment->provider)
            ->first();

        return view('admin.payments.show', [
            'payment' => $payment,
            'order' => $payment->order,
            'provider' => $provider,
            'isManualProvider' => $provider?->driver === 'manual_mfs',
            'isCodProvider' => (
                $provider?->code === 'cod'
                && $provider?->driver === 'cod'
            ),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Approve Manual MFS Payment
    |--------------------------------------------------------------------------
    */

    public function approve(
        Request $request,
        Payment $payment
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'confirmed' => [
                'required',
                'accepted',
            ],
        ], [
            'confirmed.required' => 'Payment approval confirmation is required.',
            'confirmed.accepted' => 'Please confirm that you verified the customer payment.',
        ]);

        $this->paymentManagementService->approveManualPayment(
            $payment,
            (int) $request->user()->id,
            [
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with(
                'success',
                'Manual payment successfully verified and approved.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Reject Manual MFS Payment
    |--------------------------------------------------------------------------
    */

    public function reject(
        Request $request,
        Payment $payment
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:3',
                'max:2000',
            ],
        ]);

        $this->paymentManagementService->rejectManualPayment(
            $payment,
            (int) $request->user()->id,
            $validated['reason']
        );

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with(
                'success',
                'Manual payment has been rejected.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Confirm Cash on Delivery Collection
    |--------------------------------------------------------------------------
    */

    public function confirmCod(
        Request $request,
        Payment $payment
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'confirmed' => [
                'required',
                'accepted',
            ],
        ], [
            'confirmed.required' => 'COD collection confirmation is required.',
            'confirmed.accepted' => 'Please confirm that the cash was actually collected.',
        ]);

        $this->paymentManagementService->confirmCodCollection(
            $payment,
            (int) $request->user()->id,
            [
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with(
                'success',
                'Cash on Delivery collection successfully confirmed.'
            );
    }
}
