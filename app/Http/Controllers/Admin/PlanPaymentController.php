<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlanPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Payments the coach records against a client's plan (shown on the client page, "Payments" tab).
 * Plans are paid outside the app, so every payment is entered manually.
 * Every action needs view_client and view_payment on top of its own add / edit / delete permission.
 */
class PlanPaymentController extends Controller
{
    protected $routePrefix = 'admin.clients';

    private $addPermission;

    private $editPermission;

    private $deletePermission;

    public function __construct()
    {
        $canView = hasPermission('view_client') && hasPermission('view_payment');

        $this->addPermission = $canView && hasPermission('add_payment');
        $this->editPermission = $canView && hasPermission('edit_payment');
        $this->deletePermission = $canView && hasPermission('delete_payment');
    }

    public function store(Request $request, $uuid)
    {
        if (! $this->addPermission) {
            abort(403, 'Unauthorized action.');
        }
        $client = User::customer()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate($this->rules($client->uuid));

        $payment = PlanPayment::create($data + [
            'user_uuid' => $client->uuid,
            'created_by_uuid' => auth()->user()->uuid,
        ]);

        activity_log(log: 'Client Payment', event: 'payment_added', subject: $payment, properties: [
            'client' => $client->uuid, 'plan' => $payment->user_plan_uuid, 'amount' => $payment->amount, 'status' => $payment->status,
        ]);

        return $this->backToPayments($client->uuid)->with('success', __('payments.created_success'));
    }

    public function update(Request $request, $paymentUuid)
    {
        if (! $this->editPermission) {
            abort(403, 'Unauthorized action.');
        }
        $payment = PlanPayment::where('uuid', $paymentUuid)->firstOrFail();

        $data = $request->validate($this->rules($payment->user_uuid));

        $old = $payment->only(array_keys($data));
        $payment->update($data);

        activity_log(log: 'Client Payment', event: 'payment_updated', subject: $payment, properties: ['old' => $old, 'new' => $data]);

        return $this->backToPayments($payment->user_uuid)->with('success', __('payments.updated_success'));
    }

    public function destroy($paymentUuid)
    {
        if (! $this->deletePermission) {
            return response()->json(['success' => false, 'message' => __('payments.permission_denied')]);
        }

        $payment = PlanPayment::where('uuid', $paymentUuid)->first();
        if (! $payment) {
            return response()->json(['success' => false, 'message' => __('payments.not_found')]);
        }

        activity_log(log: 'Client Payment', event: 'payment_deleted', subject: $payment, properties: $payment->only('user_uuid', 'user_plan_uuid', 'amount', 'status'));
        $payment->delete();

        return response()->json(['success' => true, 'message' => __('payments.deleted_success')]);
    }

    /**
     * The plan must belong to the same client.
     */
    private function rules(string $clientUuid): array
    {
        return [
            'user_plan_uuid' => ['required', Rule::exists('user_plans', 'uuid')->where('user_uuid', $clientUuid)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'payment_date' => ['required', 'date', 'before_or_equal:'.now()->addYear()->toDateString()],
            'payment_method' => ['required', Rule::in(array_keys(config('payments.methods')))],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(config('payments.statuses'))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function backToPayments(string $clientUuid)
    {
        return redirect()->to(route($this->routePrefix.'.show', $clientUuid).'#tab-payments');
    }
}
