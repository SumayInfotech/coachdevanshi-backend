<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\ClientDataTable;
use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\CoachNote;
use App\Models\PlanPayment;
use App\Models\PlanRenewalRequest;
use App\Models\User;
use App\Models\UserPlan;
use App\Support\FormSchema;
use App\Support\Journey;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Coach view of app clients: onboarding answers, pathway protocol, trackers, plan, notes and chat.
 */
class ClientController extends Controller
{
    protected $viewPrefix  = 'admin.clients';
    protected $routePrefix = 'admin.clients';

    private $viewPermission;
    private $editPermission;
    private $chatPermission;
    private $viewPaymentPermission;
    private $editAmountPermission;

    public function __construct()
    {
        $this->viewPermission = hasPermission('view_client');
        $this->editPermission = hasPermission('edit_client');
        $this->chatPermission = hasPermission('chat_client');
        $this->viewPaymentPermission = hasPermission('view_payment');
        $this->editAmountPermission = hasPermission('edit_plan_amount');

        view()->share([
            'viewPrefix'     => $this->viewPrefix,
            'routePrefix'    => $this->routePrefix,
            'editPermission' => $this->editPermission,
            'chatPermission' => $this->chatPermission,
            'viewPaymentPermission'   => $this->viewPaymentPermission,
            'addPaymentPermission'    => $this->viewPaymentPermission && hasPermission('add_payment'),
            'editPaymentPermission'   => $this->viewPaymentPermission && hasPermission('edit_payment'),
            'deletePaymentPermission' => $this->viewPaymentPermission && hasPermission('delete_payment'),
            'editAmountPermission'    => $this->editAmountPermission,
            'viewAmountPermission'    => canViewPlanAmount(),
        ]);
    }

    public function index(ClientDataTable $dataTable)
    {
        if (!$this->viewPermission) {
            abort(403, 'Unauthorized action.');
        }

        return $dataTable->render($this->viewPrefix . '.index', [
            'pathways' => Pathway()->orderBy('sort_order')->pluck('title', 'uuid'),
        ]);
    }

    /**
     * CSV of the clients matching the list filters (pathway, onboarding, attention, status, plan_status, search).
     * Currency and plan amount need view_payment or edit_plan_amount; paid and balance need view_payment.
     */
    public function export(Request $request)
    {
        if (!$this->viewPermission) {
            abort(403, 'Unauthorized action.');
        }

        $filters = $request->only('status', 'pathway_uuid', 'onboarding', 'attention', 'plan_status', 'search') + ['export' => true];
        $query = ClientDataTable::applyFilters(
            User::customer()->with(['pathway', 'activePlan', 'latestPlan', 'state'])->withCount([
                'onboardingChapters as completed_chapters' => fn ($q) => $q->where('status', 'completed'),
                'renewalRequests as pending_renewals'      => fn ($q) => $q->where('status', 'Pending'),
                'chatMessages as unread_messages'          => fn ($q) => $q->where('sender_type', 'client')->whereNull('read_at'),
            ]),
            $filters
        )->orderByDesc('created_at');

        $withPayments = $this->viewPaymentPermission;
        $withAmount = canViewPlanAmount();
        $totalChapters = count(config('onboarding.chapters'));
        $count = (clone $query)->count();

        activity_log(log: 'Client', event: 'exported', properties: ['filters' => array_filter($request->only('status', 'pathway_uuid', 'onboarding', 'attention', 'plan_status', 'search')), 'rows' => $count]);

        $headings = ['First name', 'Last name', 'Email', 'Phone code', 'Mobile', 'Account status', 'Pathway', 'Onboarding',
            'Plan', 'Plan status', 'Plan start', 'Plan end', 'Days left'];
        if ($withAmount) {
            array_push($headings, 'Currency', 'Plan amount');
        }
        if ($withPayments) {
            array_push($headings, 'Paid', 'Balance due');
        }
        array_push($headings, 'Renewal requested', 'Unread messages', 'City', 'State', 'Country', 'Time zone', 'Joined');

        return response()->streamDownload(function () use ($query, $headings, $withAmount, $withPayments, $totalChapters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names and ₹ correctly
            fputcsv($out, $headings);

            $query->lazy(500)->each(function ($client) use ($out, $withAmount, $withPayments, $totalChapters) {
                $plan = $client->activePlan ?? $client->latestPlan;
                if ($plan && $withPayments) {
                    $plan->loadSum(['payments as paid_total' => fn ($q) => $q->where('status', 'Paid')], 'amount');
                }

                $row = [
                    $client->name,
                    $client->last_name,
                    $client->email,
                    $client->phone_code,
                    $client->mobile,
                    $client->status,
                    $client->pathway->title ?? '',
                    $client->is_onboarding_completed ? 'Completed' : $client->completed_chapters . ' / ' . $totalChapters,
                    $plan->title ?? '',
                    ClientDataTable::planStatusLabel($plan?->status),
                    $plan?->start_date->toDateString() ?? '',
                    $plan?->end_date->toDateString() ?? '',
                    $plan && $plan->status === 'Active' ? $plan->days_left : '',
                ];
                if ($withAmount) {
                    array_push($row, $plan->currency ?? '', $plan?->total_amount ?? '');
                }
                if ($withPayments) {
                    array_push($row,
                        $plan ? number_format($plan->amount_paid, 2, '.', '') : '',
                        $plan && !is_null($plan->balance_due) ? number_format($plan->balance_due, 2, '.', '') : ''
                    );
                }
                array_push($row,
                    $client->pending_renewals ? 'Yes' : 'No',
                    (int) $client->unread_messages,
                    $client->city_name,
                    $client->state?->name,
                    $client->country_name,
                    $client->timezone,
                    $client->created_at->toDateString()
                );

                fputcsv($out, array_map(fn ($value) => self::csvSafe($value), $row));
            });

            fclose($out);
        }, 'clients-' . now()->format('Y-m-d-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stops spreadsheet formula injection from client-entered text (=, +, -, @ at the start).
     */
    private static function csvSafe($value)
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && !is_numeric($value)) {
            return "'" . $value;
        }

        return $value;
    }

    public function show($uuid)
    {
        if (!$this->viewPermission) {
            abort(403, 'Unauthorized action.');
        }

        $client = User::customer()->with(['pathway', 'consent'])->where('uuid', $uuid)->firstOrFail();

        $saved = UserOnboardingChapter()->where('user_uuid', $client->uuid)->get()->keyBy('chapter');
        $chapters = [];
        foreach (config('onboarding.chapters') as $number => $definition) {
            $record = $saved[$number] ?? null;
            $chapters[] = [
                'number'       => $number,
                'title'        => $definition['title'],
                'status'       => $record?->status ?? 'pending',
                'completed_at' => $record?->completed_at,
                'rows'         => $record ? FormSchema::present(
                    FormSchema::forGender($definition['fields'], $client->gender),
                    FormSchema::visibleAnswers($definition['fields'], $record->answers, $client->gender)
                ) : [],
            ];
        }

        $protocols = UserPathwayProtocol()->with('pathway')->where('user_uuid', $client->uuid)->latest('updated_at')->get()
            ->reject(fn ($protocol) => $protocol->pathway && !$protocol->pathway->isAvailableFor($client->gender))
            ->map(function ($protocol) use ($client) {
                $definition = $protocol->pathway?->protocol_key ? config('protocols.' . $protocol->pathway->protocol_key) : null;

                return [
                    'pathway'      => $protocol->pathway?->title ?? 'Removed pathway',
                    'title'        => $definition['title'] ?? 'Protocol',
                    'status'       => $protocol->status,
                    'submitted_at' => $protocol->submitted_at,
                    'rows'         => $definition ? FormSchema::present(
                        FormSchema::forGender($definition['fields'], $client->gender),
                        FormSchema::visibleAnswers($definition['fields'], $protocol->answers, $client->gender)
                    ) : [],
                ];
            });

        activity_log(log: 'Client', event: 'viewed', subject: $client);

        return view($this->viewPrefix . '.show', [
            'client'        => $client,
            'chapters'      => $chapters,
            'protocols'     => $protocols,
            'plans'         => UserPlan::with('pathway')->withPaymentTotals()->where('user_uuid', $client->uuid)->latest('end_date')->get(),
            'payments'      => $this->viewPaymentPermission
                ? PlanPayment::with(['plan', 'createdBy'])->where('user_uuid', $client->uuid)->latest('payment_date')->latest('id')->get()
                : collect(),
            'renewals'      => PlanRenewalRequest::where('user_uuid', $client->uuid)->latest()->get(),
            'notes'         => CoachNote::with('coach')->where('user_uuid', $client->uuid)->latest()->get(),
            'dailyCheckins' => DailyCheckin()->where('user_uuid', $client->uuid)->latest('record_date')->limit(60)->get(),
            'weeklyCheckins'=> WeeklyCheckin()->where('user_uuid', $client->uuid)->latest('record_date')->limit(52)->get(),
            'photos'        => ProgressPhoto()->where('user_uuid', $client->uuid)->latest('record_date')->get(),
            'foodDiary'     => FoodDiaryEntry()->where('user_uuid', $client->uuid)->orderBy('day_number')->get(),
            'bloodReports'  => BloodReport()->with('files')->where('user_uuid', $client->uuid)->latest('report_date')->get(),
            'dailyNotes'    => DailyNote()->where('user_uuid', $client->uuid)->latest('note_date')->limit(30)->get(),
            'activity'      => ActivitySync()->where('user_uuid', $client->uuid)->latest('activity_date')->limit(14)->get(),
            'weekly'        => Journey::weeklyStatus($client),
            'baseline'      => Journey::baselineStatus($client),
            'weight'        => Journey::weightOverview($client),
            'pathways'      => Pathway()->active()->orderBy('sort_order')->get(),
            'unreadChat'    => ChatMessage::unread()->where('user_uuid', $client->uuid)->where('sender_type', 'client')->count(),
        ]);
    }

    /**
     * Assign a plan (new or renewal). Pending renewal requests are closed as Renewed.
     */
    public function storePlan(Request $request, $uuid)
    {
        $this->authorizeEdit();
        $client = User::customer()->where('uuid', $uuid)->firstOrFail();

        $request->validate([
            'title'           => ['required', 'string', 'max:255'],
            'pathway_uuid'    => ['nullable', Rule::exists('pathways', 'uuid')],
            'duration_months' => ['required_without:end_date', 'nullable', 'integer', 'between:1,24'],
            'start_date'      => ['required', 'date'],
            'end_date'        => ['nullable', 'date', 'after:start_date'],
            'notes'           => ['nullable', 'string', 'max:2000'],
        ] + $this->amountRules('nullable'));

        $start = Carbon::parse($request->start_date);
        $end = $request->end_date ? Carbon::parse($request->end_date) : $start->copy()->addMonths((int) $request->duration_months)->subDay();

        $plan = UserPlan::create([
            'user_uuid'       => $client->uuid,
            'pathway_uuid'    => $request->pathway_uuid ?: $client->pathway_uuid,
            'title'           => $request->title,
            'duration_months' => $request->duration_months ?: null,
            'start_date'      => $start->toDateString(),
            'end_date'        => $end->toDateString(),
            'total_amount'    => $this->editAmountPermission && $request->filled('total_amount') ? $request->total_amount : null,
            'currency'        => ($this->editAmountPermission ? $request->currency : null) ?: config('payments.default_currency'),
            'status'          => 'Active',
            'notes'           => $request->notes,
            'created_by_uuid' => auth()->user()->uuid,
        ]);

        PlanRenewalRequest::where('user_uuid', $client->uuid)->whereIn('status', ['Pending', 'Contacted'])->update(['status' => 'Renewed']);

        $lang = $client->language ?: 'en';
        notifyUser($client, 'plan_assigned',
            __('api.notification_plan_assigned_title', [], $lang),
            __('api.notification_plan_assigned_body', ['plan' => $plan->title, 'date' => $end->format('d M Y')], $lang),
            ['action' => 'plan', 'data' => ['plan_uuid' => $plan->uuid]]
        );

        activity_log(log: 'Client', event: 'plan_assigned', subject: $plan, properties: ['client' => $client->uuid, 'end_date' => $plan->end_date->toDateString(), 'total_amount' => $plan->total_amount, 'currency' => $plan->currency]);

        return redirect()->to(route($this->routePrefix . '.show', $client->uuid) . '#tab-plan')->with('success', 'Plan assigned successfully.');
    }

    public function updatePlan(Request $request, $planUuid)
    {
        $this->authorizeEdit();
        $plan = UserPlan::where('uuid', $planUuid)->firstOrFail();

        $request->validate([
            'title'           => ['sometimes', 'required', 'string', 'max:255'],
            'pathway_uuid'    => ['nullable', Rule::exists('pathways', 'uuid')],
            'duration_months' => ['nullable', 'integer', 'between:1,24'],
            'start_date'      => ['sometimes', 'required', 'date'],
            'end_date'        => ['sometimes', 'required', 'date', 'after_or_equal:' . ($request->start_date ?: $plan->start_date->toDateString())],
            'status'          => ['sometimes', 'required', 'in:Active,Expired,Cancelled'],
            'notes'           => ['nullable', 'string', 'max:2000'],
        ] + $this->amountRules('sometimes', 'required'));

        $old = $plan->only('title', 'pathway_uuid', 'start_date', 'end_date', 'status', 'total_amount', 'currency', 'notes');
        $data = $request->only('title', 'start_date', 'end_date', 'status');
        // Without edit_plan_amount the stored price and currency are never touched.
        if ($this->editAmountPermission) {
            $data += $request->only('currency');
            if ($request->has('total_amount')) {
                $data['total_amount'] = $request->filled('total_amount') ? $request->total_amount : null;
            }
        }
        if ($request->has('pathway_uuid')) {
            $data['pathway_uuid'] = $request->pathway_uuid ?: $plan->pathway_uuid;
        }
        if ($request->has('notes')) {
            $data['notes'] = $request->notes;
        }
        if ($request->has('duration_months')) {
            $data['duration_months'] = $request->duration_months ?: null;
        }
        $plan->update($data);

        activity_log(log: 'Client', event: 'plan_updated', subject: $plan, properties: ['old' => $old, 'new' => $data]);

        return redirect()->to(route($this->routePrefix . '.show', $plan->user_uuid) . '#tab-plan')->with('success', 'Plan updated successfully.');
    }

    public function updateRenewal(Request $request, $renewalUuid)
    {
        $this->authorizeEdit();
        $renewal = PlanRenewalRequest::where('uuid', $renewalUuid)->firstOrFail();

        $request->validate([
            'status'     => ['required', 'in:Pending,Contacted,Renewed,Closed'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $renewal->update($request->only('status', 'admin_note'));

        activity_log(log: 'Client', event: 'renewal_updated', subject: $renewal, properties: $request->only('status'));

        return redirect()->to(route($this->routePrefix . '.show', $renewal->user_uuid) . '#tab-plan')->with('success', 'Renewal request updated.');
    }

    /**
     * Coach note shown on the client's home screen.
     */
    public function storeNote(Request $request, $uuid)
    {
        $this->authorizeEdit();
        $client = User::customer()->where('uuid', $uuid)->firstOrFail();

        $request->validate(['note' => ['required', 'string', 'max:3000']]);

        $note = CoachNote::create([
            'user_uuid'  => $client->uuid,
            'coach_uuid' => auth()->user()->uuid,
            'note'       => $request->note,
        ]);

        notifyUser($client, 'coach_note',
            __('api.notification_coach_note_title', [], $client->language ?: 'en'),
            \Illuminate\Support\Str::limit($note->note, 120),
            ['action' => 'home', 'data' => ['note_uuid' => $note->uuid]]
        );

        activity_log(log: 'Client', event: 'coach_note_added', subject: $note, properties: ['client' => $client->uuid]);

        return redirect()->to(route($this->routePrefix . '.show', $client->uuid) . '#tab-plan')->with('success', 'Note added successfully.');
    }

    public function destroyNote($noteUuid)
    {
        if (!$this->editPermission) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }

        $note = CoachNote::where('uuid', $noteUuid)->first();
        if (!$note) {
            return response()->json(['success' => false, 'message' => 'Note not found.']);
        }

        activity_log(log: 'Client', event: 'coach_note_deleted', subject: $note);
        $note->delete();

        return response()->json(['success' => true, 'message' => 'Note deleted successfully.']);
    }

    /**
     * Chat thread as JSON (oldest first). ?after_id= returns only newer messages. Marks client messages as read.
     */
    public function chatMessages(Request $request, $uuid)
    {
        if (!$this->chatPermission) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }
        $client = User::customer()->where('uuid', $uuid)->firstOrFail();

        $messages = ChatMessage::with('sender')->where('user_uuid', $client->uuid)
            ->when($request->filled('after_id'), fn ($q) => $q->where('id', '>', (int) $request->after_id))
            ->orderByDesc('id')->limit(200)->get()->reverse()->values();

        ChatMessage::unread()->where('user_uuid', $client->uuid)->where('sender_type', 'client')->update(['read_at' => now()]);

        return response()->json([
            'success'      => true,
            'unread_total' => ChatMessage::unread()->where('sender_type', 'client')->count(),
            'data'         => $messages->map(fn ($message) => [
                'id'          => $message->id,
                'sender_type' => $message->sender_type,
                'sender_name' => $message->sender_type === 'client' ? $client->name : ($message->sender?->name ?? 'System'),
                'message'     => e($message->message),
                'attachments' => fileUrls($message->attachments),
                'created_at'  => $message->created_at->format('d M Y, h:i A'),
            ]),
        ]);
    }

    public function sendChat(Request $request, $uuid)
    {
        if (!$this->chatPermission) {
            return response()->json(['success' => false, 'message' => 'Permission denied.']);
        }
        $client = User::customer()->where('uuid', $uuid)->firstOrFail();

        $request->validate([
            'message'       => ['nullable', 'string', 'max:5000'],
            'attachments'   => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:' . config('tracking.photo_mimes'), 'max:' . config('tracking.photo_max_kb')],
        ]);
        if (!$request->filled('message') && !$request->hasFile('attachments')) {
            return response()->json(['success' => false, 'message' => 'Please enter a message or attach a photo.']);
        }

        $message = ChatMessage::create([
            'user_uuid'   => $client->uuid,
            'sender_type' => 'coach',
            'sender_uuid' => auth()->user()->uuid,
            'message'     => $request->message,
            'attachments' => $request->hasFile('attachments') ? uploadFiles($request->file('attachments'), 'chat') : null,
        ]);

        notifyUser($client, 'chat_message',
            __('api.notification_coach_message_title', [], $client->language ?: 'en'),
            $message->message ? \Illuminate\Support\Str::limit($message->message, 120) : 'Photo',
            ['action' => 'chat', 'store' => false, 'data' => ['message_uuid' => $message->uuid]]
        );

        return response()->json(['success' => true, 'message' => 'Message sent.']);
    }

    /**
     * Price fields are only validated (and saved) with edit_plan_amount; otherwise they are ignored.
     */
    private function amountRules(string ...$currencyPresence): array
    {
        if (!$this->editAmountPermission) {
            return [];
        }

        return [
            'total_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'currency'     => [...$currencyPresence, Rule::in(array_keys(config('payments.currencies')))],
        ];
    }

    protected function authorizeEdit(): void
    {
        if (!$this->editPermission) {
            abort(403, 'Unauthorized action.');
        }
    }
}
