<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanPaymentResource;
use App\Http\Resources\UserPlanResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PlanController extends Controller
{
    public function __construct(Request $request)
    {
        setApiLocale($request->lang);
    }

    /**
     * Active plan, past plans and the pending renewal request (if any).
     */
    public function show()
    {
        $user = auth()->user();

        $plans = UserPlan()->with('pathway')->withPaymentTotals()->where('user_uuid', $user->uuid)->latest('end_date')->get();
        // The plan running today; a renewal assigned to start later is shown in history as "upcoming"
        $active = $plans->where('status', 'Active')->sortBy('start_date')->first();
        $pendingRenewal = PlanRenewalRequest()->where('user_uuid', $user->uuid)->where('status', 'Pending')->latest()->first();

        return jsonResponse(true, $active ? __('api.plan_fetched') : __('api.no_active_plan'), [
            'active_plan'     => $active ? new UserPlanResource($active) : null,
            'history'         => UserPlanResource::collection($plans->reject(fn ($plan) => $active && $plan->is($active))->values()),
            'pending_renewal' => $pendingRenewal ? [
                'uuid'         => $pendingRenewal->uuid,
                'message'      => $pendingRenewal->message,
                'status'       => $pendingRenewal->status,
                'requested_at' => apiDateTime($pendingRenewal->created_at),
            ] : null,
        ]);
    }

    /**
     * Plan purchase history (newest first) with total, paid, balance and payment status per plan.
     * Optional ?status=Active|Expired|Cancelled.
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status'   => 'nullable|in:Active,Expired,Cancelled',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
        if ($validator->fails()) {
            return jsonResponse(false, $validator->errors()->first());
        }

        $plans = UserPlan()->with('pathway')->withPaymentTotals()
            ->where('user_uuid', auth()->user()->uuid)
            ->when($request->filled('status'), fn ($q) => match ($request->status) {
                'Active'  => $q->active(),
                'Expired' => $q->expired(),
                default   => $q->where('status', $request->status),
            })
            ->latest('start_date')->latest('id')
            ->paginate((int) $request->input('per_page', 10));

        return jsonResponse(true, __('api.plans_fetched'), paginatedResponse($plans, UserPlanResource::class, 'plans'));
    }

    /**
     * One plan with its payment summary and every payment recorded against it.
     */
    public function detail($uuid)
    {
        $plan = UserPlan()->with(['pathway', 'payments' => fn ($q) => $q->latest('payment_date')->latest('id')])
            ->where('user_uuid', auth()->user()->uuid)->where('uuid', $uuid)->first();
        if (!$plan) {
            return jsonResponse(false, __('api.plan_not_found'), null, 404);
        }

        return jsonResponse(true, __('api.plan_fetched'), ['plan' => new UserPlanResource($plan)]);
    }

    /**
     * Payment history (newest first). Optional ?plan_uuid= and ?status=Paid|Pending|Failed|Refunded.
     * With plan_uuid the response also carries that plan's summary.
     */
    public function payments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_uuid' => 'nullable|string',
            'status'    => 'nullable|in:' . implode(',', config('payments.statuses')),
            'per_page'  => 'nullable|integer|min:1|max:100',
        ]);
        if ($validator->fails()) {
            return jsonResponse(false, $validator->errors()->first());
        }

        $user = auth()->user();
        $plan = null;
        if ($request->filled('plan_uuid')) {
            $plan = UserPlan()->with('pathway')->withPaymentTotals()->where('user_uuid', $user->uuid)->where('uuid', $request->plan_uuid)->first();
            if (!$plan) {
                return jsonResponse(false, __('api.plan_not_found'), null, 404);
            }
        }

        $payments = PlanPayment()->with(['plan' => fn ($q) => $q->withPaymentTotals()])
            ->where('user_uuid', $user->uuid)
            ->when($plan, fn ($q) => $q->where('user_plan_uuid', $plan->uuid))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('payment_date')->latest('id')
            ->paginate((int) $request->input('per_page', 10));

        $data = paginatedResponse($payments, PlanPaymentResource::class, 'payments');
        $data['plan'] = $plan ? new UserPlanResource($plan) : null;

        return jsonResponse(true, $payments->total() ? __('api.payments_fetched') : __('api.no_payments'), $data);
    }

    /**
     * "Talk to Devanshi about renewing": records a renewal request and drops it into the coach chat.
     */
    public function requestRenewal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return jsonResponse(false, $validator->errors()->first());
        }

        $user = auth()->user();
        if (PlanRenewalRequest()->where('user_uuid', $user->uuid)->where('status', 'Pending')->exists()) {
            return jsonResponse(false, __('api.renewal_already_requested'));
        }

        $plan = UserPlan()->active()->where('user_uuid', $user->uuid)->latest('end_date')->first()
            ?? UserPlan()->where('user_uuid', $user->uuid)->latest('end_date')->first();

        $renewal = PlanRenewalRequest()->create([
            'user_uuid'      => $user->uuid,
            'user_plan_uuid' => $plan?->uuid,
            'message'        => $request->message,
            'status'         => 'Pending',
        ]);

        ChatMessage()->create([
            'user_uuid'   => $user->uuid,
            'sender_type' => 'client',
            'sender_uuid' => $user->uuid,
            'message'     => $request->message ?: __('api.renewal_chat_message'),
        ]);

        activity_log(log: 'API Plan', event: 'renewal_requested', subject: $renewal, explicitCauser: $user);

        return jsonResponse(true, __('api.renewal_requested'), [
            'uuid'         => $renewal->uuid,
            'status'       => $renewal->status,
            'requested_at' => apiDateTime($renewal->created_at),
        ]);
    }

    public function coachNotes(Request $request)
    {
        $notes = CoachNote()->with('coach')->where('user_uuid', auth()->user()->uuid)
            ->latest()->paginate((int) $request->input('per_page', 10));

        return jsonResponse(true, __('api.coach_notes_fetched'), [
            'notes' => collect($notes->items())->map(fn ($note) => [
                'uuid'       => $note->uuid,
                'note'       => $note->note,
                'coach_name' => $note->coach?->name,
                'created_at' => apiDateTime($note->created_at),
            ]),
            'meta'  => [
                'current_page' => $notes->currentPage(),
                'last_page'    => $notes->lastPage(),
                'per_page'     => $notes->perPage(),
                'total'        => $notes->total(),
            ],
        ]);
    }
}
