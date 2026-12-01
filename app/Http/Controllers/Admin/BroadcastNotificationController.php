<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\BroadcastNotificationDataTable;
use App\Http\Controllers\Controller;
use App\Models\BroadcastNotification;
use App\Models\Pathway;
use App\Models\User;
use App\Support\NotificationBroadcaster;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Send marketing offers / announcements to many clients at once, now or at a scheduled time.
 */
class BroadcastNotificationController extends Controller
{
    protected $viewPrefix = 'admin.broadcast-notifications';
    protected $routePrefix = 'admin.broadcast-notifications';
    private $viewPermission;
    private $addPermission;
    private $editPermission;
    private $deletePermission;

    public function __construct()
    {
        $this->viewPermission   = hasPermission('view_broadcast_notification');
        $this->addPermission    = hasPermission('add_broadcast_notification');
        $this->editPermission   = hasPermission('edit_broadcast_notification');
        $this->deletePermission = hasPermission('delete_broadcast_notification');
        view()->share([
            'viewPrefix'      => $this->viewPrefix,
            'routePrefix'     => $this->routePrefix,
            'addPermission'   => $this->addPermission,
            'moduleFullName'  => 'Broadcast Notifications',
            'moduleShortName' => 'Broadcast Notification',
            'types'           => BroadcastNotification::TYPES,
            'audiences'       => BroadcastNotification::AUDIENCES,
            'actions'         => BroadcastNotification::ACTIONS,
        ]);
    }

    public function index(BroadcastNotificationDataTable $dataTable)
    {
        if (!$this->viewPermission) {
            abort(403, 'Unauthorized action.');
        }

        return $dataTable->render($this->viewPrefix . '.index');
    }

    public function create()
    {
        if (!$this->addPermission) {
            abort(403, 'Unauthorized action.');
        }

        return view($this->viewPrefix . '.create', $this->formData(new BroadcastNotification([
            'type'     => 'marketing',
            'audience' => 'all',
        ])));
    }

    public function store(Request $request)
    {
        if (!$this->addPermission) {
            abort(403, 'Unauthorized action.');
        }
        $data = $this->validated($request);
        $data['image'] = $request->hasFile('image') ? uploadFile($request->file('image'), 'broadcast-notifications') : null;
        $data['status'] = BroadcastNotification::STATUS_SCHEDULED;
        $data['created_by_uuid'] = auth()->user()->uuid;

        $broadcast = BroadcastNotification::create($data);

        activity_log(
            log: 'Broadcast Notification',
            event: 'broadcast_notification_created',
            subject: $broadcast,
            properties: ['title' => $broadcast->title, 'audience' => $broadcast->audience, 'scheduled_at' => (string) $broadcast->scheduled_at]
        );

        return $this->redirectAfterSave($broadcast, $request->input('send_mode') === 'now');
    }

    public function show(BroadcastNotification $broadcastNotification)
    {
        if (!$this->viewPermission) {
            abort(403, 'Unauthorized action.');
        }
        $b = $broadcastNotification;
        $readCount = AppNotification()->where('dedupe_key', 'broadcast:' . $b->uuid)->whereNotNull('read_at')->count();
        $pendingRecipients = $b->isEditable() ? NotificationBroadcaster::recipientsFor($b)->count() : null;

        return response()->json([
            'success' => true,
            'data'    => [
                'title'        => $b->title,
                'body'         => $b->body,
                'image'        => $b->image ? getFileUrl($b->image) : null,
                'type'         => BroadcastNotification::TYPES[$b->type] ?? $b->type,
                'audience'     => $this->audienceLabel($b),
                'action'       => $b->action ? (BroadcastNotification::ACTIONS[$b->action] ?? $b->action) : '-',
                'url'          => $b->url,
                'status'       => ucfirst($b->status),
                'scheduled_at' => $b->scheduled_at?->format('d-m-Y h:i A'),
                'sent_at'      => $b->sent_at?->format('d-m-Y h:i A'),
                'recipients'   => $b->isEditable() ? $pendingRecipients . ' (estimated)' : $b->recipients_count,
                'push_count'   => $b->push_count,
                'read_count'   => $readCount,
                'error'        => $b->error,
                'created_by'   => $b->creator?->name,
                'created_at'   => $b->created_at->format('d-m-Y h:i A'),
            ],
        ]);
    }

    public function edit(BroadcastNotification $broadcastNotification)
    {
        if (!$this->editPermission) {
            abort(403, 'Unauthorized action.');
        }
        if (!$broadcastNotification->isEditable()) {
            return redirect()->route($this->routePrefix . '.index')->with('error', 'This notification has already been sent and can no longer be edited.');
        }

        return view($this->viewPrefix . '.edit', $this->formData($broadcastNotification));
    }

    public function update(Request $request, BroadcastNotification $broadcastNotification)
    {
        if (!$this->editPermission) {
            abort(403, 'Unauthorized action.');
        }
        if (!$broadcastNotification->isEditable()) {
            return redirect()->route($this->routePrefix . '.index')->with('error', 'This notification has already been sent and can no longer be edited.');
        }
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image'] = uploadFile($request->file('image'), 'broadcast-notifications', $broadcastNotification->image);
        } elseif ($request->boolean('remove_image')) {
            deleteFiles([$broadcastNotification->image]);
            $data['image'] = null;
        }

        $broadcastNotification->update($data);

        activity_log(
            log: 'Broadcast Notification',
            event: 'broadcast_notification_updated',
            subject: $broadcastNotification,
            properties: ['title' => $broadcastNotification->title, 'scheduled_at' => (string) $broadcastNotification->scheduled_at]
        );

        return $this->redirectAfterSave($broadcastNotification, $request->input('send_mode') === 'now');
    }

    public function destroy(BroadcastNotification $broadcastNotification)
    {
        if (!$this->deletePermission) {
            return response()->json(['success' => false, 'message' => __('users.permission_denied')]);
        }
        if ($broadcastNotification->status === BroadcastNotification::STATUS_SENDING) {
            return response()->json(['success' => false, 'message' => 'This notification is being sent right now. Try again in a minute.']);
        }

        activity_log(
            log: 'Broadcast Notification',
            event: 'broadcast_notification_deleted',
            subject: $broadcastNotification,
            properties: ['title' => $broadcastNotification->title, 'status' => $broadcastNotification->status]
        );
        // Clients who already received it keep it in their app inbox; only the campaign record is removed.
        deleteFiles([$broadcastNotification->image]);
        $broadcastNotification->delete();

        return response()->json(['success' => true, 'message' => 'Notification deleted successfully.']);
    }

    /**
     * Send a scheduled notification right away.
     */
    public function sendNow(BroadcastNotification $broadcastNotification)
    {
        if (!$this->addPermission) {
            return response()->json(['success' => false, 'message' => __('users.permission_denied')]);
        }
        if (!$broadcastNotification->isEditable()) {
            return response()->json(['success' => false, 'message' => 'This notification has already been sent.']);
        }
        $broadcastNotification->update(['scheduled_at' => now()]);
        $this->dispatchSend($broadcastNotification);

        return response()->json(['success' => true, 'message' => 'Notification is being sent.']);
    }

    /**
     * Live recipient count for the form, so the coach sees how many clients will get it.
     */
    public function recipientsCount(Request $request)
    {
        if (!$this->addPermission && !$this->editPermission) {
            return response()->json(['success' => false, 'message' => __('users.permission_denied')]);
        }
        $type = in_array($request->type, array_keys(BroadcastNotification::TYPES), true) ? $request->type : 'marketing';
        $audience = in_array($request->audience, array_keys(BroadcastNotification::AUDIENCES), true) ? $request->audience : 'all';
        $query = NotificationBroadcaster::recipientsQuery($type, $audience, (array) $request->input('pathway_uuids', []), (array) $request->input('user_uuids', []));

        return response()->json([
            'success' => true,
            'count'   => (clone $query)->count(),
            'push'    => (clone $query)->where('push_notification', true)->whereHas('fcmTokens')->count(),
        ]);
    }

    /**
     * Select2 client search for the "Selected clients" audience.
     */
    public function searchClients(Request $request)
    {
        if (!$this->addPermission && !$this->editPermission) {
            return response()->json(['results' => []]);
        }
        $term = trim((string) $request->input('q'));
        $clients = User::customer()->active()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('mobile', 'like', "%{$term}%")))
            ->orderBy('name')
            ->limit(20)
            ->get(['uuid', 'name', 'last_name', 'email', 'mobile']);

        return response()->json([
            'results' => $clients->map(fn ($c) => ['id' => $c->uuid, 'text' => $this->clientLabel($c)])->values(),
        ]);
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'type'            => ['required', Rule::in(array_keys(BroadcastNotification::TYPES))],
            'title'           => 'required|string|max:100',
            'body'            => 'required|string|max:1000',
            'image'           => ['nullable', 'image', 'mimes:' . env('IMAGE_TYPES', 'jpg,jpeg,png,webp'), 'max:' . env('IMAGE_SIZE', 2048)],
            'action'          => ['nullable', Rule::in(array_keys(BroadcastNotification::ACTIONS))],
            'url'             => 'nullable|required_if:action,url|url|max:500',
            'audience'        => ['required', Rule::in(array_keys(BroadcastNotification::AUDIENCES))],
            'pathway_uuids'   => 'required_if:audience,pathway|array',
            'pathway_uuids.*' => 'exists:pathways,uuid',
            'user_uuids'      => 'required_if:audience,selected|array',
            'user_uuids.*'    => [Rule::exists('users', 'uuid')->where('user_type', 'customer')],
            'send_mode'       => 'required|in:now,schedule',
            'scheduled_at'    => 'nullable|required_if:send_mode,schedule|date|after:now',
        ], [
            'url.required_if'           => 'Enter the link to open when the action is "Open link".',
            'pathway_uuids.required_if' => 'Select at least one pathway.',
            'user_uuids.required_if'    => 'Select at least one client.',
            'scheduled_at.after'        => 'The schedule time must be in the future.',
        ]);

        return [
            'type'          => $request->type,
            'title'         => $request->title,
            'body'          => $request->body,
            'action'        => $request->action ?: null,
            'url'           => $request->url ?: null,
            'audience'      => $request->audience,
            'pathway_uuids' => $request->audience === 'pathway' ? array_values((array) $request->pathway_uuids) : null,
            'user_uuids'    => $request->audience === 'selected' ? array_values((array) $request->user_uuids) : null,
            'scheduled_at'  => $request->send_mode === 'schedule'
                ? Carbon::parse($request->scheduled_at, config('app.timezone'))
                : now(),
        ];
    }

    private function redirectAfterSave(BroadcastNotification $broadcast, bool $sendNow)
    {
        if ($sendNow) {
            $this->dispatchSend($broadcast);

            return redirect()->route($this->routePrefix . '.index')
                ->with('success', 'Notification is being sent to ' . NotificationBroadcaster::recipientsFor($broadcast)->count() . ' client(s).');
        }

        return redirect()->route($this->routePrefix . '.index')
            ->with('success', 'Notification scheduled for ' . $broadcast->scheduled_at->format('d-m-Y h:i A') . '.');
    }

    /**
     * Deliver after the response is sent, so the admin isn't kept waiting on FCM.
     * If this process dies first, the every-minute scheduler picks it up (status stays "scheduled").
     */
    private function dispatchSend(BroadcastNotification $broadcast): void
    {
        $id = $broadcast->id;
        dispatch(function () use ($id) {
            if ($broadcast = BroadcastNotification::find($id)) {
                NotificationBroadcaster::send($broadcast);
            }
        })->afterResponse();
    }

    private function formData(BroadcastNotification $broadcast): array
    {
        $selectedClients = User::customer()->whereIn('uuid', (array) $broadcast->user_uuids)
            ->get(['uuid', 'name', 'last_name', 'email', 'mobile'])
            ->mapWithKeys(fn ($c) => [$c->uuid => $this->clientLabel($c)]);

        return [
            'broadcast'       => $broadcast,
            'pathways'        => Pathway::orderBy('sort_order')->pluck('title', 'uuid'),
            'selectedClients' => $selectedClients,
        ];
    }

    private function audienceLabel(BroadcastNotification $b): string
    {
        $label = BroadcastNotification::AUDIENCES[$b->audience] ?? $b->audience;
        if ($b->audience === 'pathway') {
            $label .= ': ' . Pathway::whereIn('uuid', (array) $b->pathway_uuids)->pluck('title')->implode(', ');
        } elseif ($b->audience === 'selected') {
            $label .= ' (' . count((array) $b->user_uuids) . ')';
        }
        if ($b->type === 'marketing') {
            $label .= ' - marketing consent only';
        }

        return $label;
    }

    private function clientLabel(User $client): string
    {
        $name = trim($client->name . ' ' . $client->last_name) ?: 'Client';
        $contact = $client->email ?: $client->mobile;

        return $contact ? "{$name} ({$contact})" : $name;
    }
}
