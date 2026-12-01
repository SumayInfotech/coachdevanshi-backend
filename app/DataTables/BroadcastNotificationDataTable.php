<?php

namespace App\DataTables;

use App\Models\BroadcastNotification;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Str;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class BroadcastNotificationDataTable extends DataTable
{
    protected $routePrefix = 'admin.broadcast-notifications';
    private $viewPermission;
    private $addPermission;
    private $editPermission;
    private $deletePermission;

    private const STATUS_BADGES = [
        'scheduled' => 'bg-info',
        'sending'   => 'bg-warning',
        'sent'      => 'bg-success',
        'failed'    => 'bg-danger',
    ];

    public function __construct()
    {
        $this->viewPermission   = hasPermission('view_broadcast_notification');
        $this->addPermission    = hasPermission('add_broadcast_notification');
        $this->editPermission   = hasPermission('edit_broadcast_notification');
        $this->deletePermission = hasPermission('delete_broadcast_notification');
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('title', fn ($row) => '<div class="fw-semibold">' . e($row->title) . '</div>'
                . '<small class="text-muted">' . e(Str::limit($row->body, 80)) . '</small>')
            ->editColumn('type', fn ($row) => '<span class="badge ' . ($row->type === 'marketing' ? 'bg-primary' : 'bg-secondary') . '">'
                . e(BroadcastNotification::TYPES[$row->type] ?? $row->type) . '</span>')
            ->editColumn('audience', fn ($row) => e(BroadcastNotification::AUDIENCES[$row->audience] ?? $row->audience))
            ->editColumn('status', fn ($row) => '<span class="badge ' . (self::STATUS_BADGES[$row->status] ?? 'bg-secondary') . '">'
                . e(ucfirst($row->status)) . '</span>')
            ->editColumn('scheduled_at', fn ($row) => $row->sent_at
                ? $row->sent_at->format('d-m-Y h:i A')
                : ($row->scheduled_at?->format('d-m-Y h:i A') ?? '-'))
            ->editColumn('recipients_count', fn ($row) => $row->status === 'sent' || $row->status === 'failed'
                ? $row->recipients_count . ' <small class="text-muted">(' . $row->push_count . ' push)</small>'
                : '<span class="text-muted">-</span>')
            ->addColumn('action', function ($row) {
                $actions = '<div class="btn-list d-flex gap-1 justify-content-center">';
                if ($this->addPermission && $row->isEditable()) {
                    $actions .= '<button type="button" class="btn btn-sm btn-success send-now-btn" data-url="' . route($this->routePrefix . '.send-now', $row->uuid) . '" title="Send now"><span class="fe fe-send"></span></button>';
                }
                if ($this->editPermission && $row->isEditable()) {
                    $actions .= '<a href="' . route($this->routePrefix . '.edit', $row->uuid) . '" class="btn btn-sm btn-primary" title="Edit"><span class="fe fe-edit"></span></a>';
                }
                if ($this->viewPermission) {
                    $actions .= '<button type="button" class="btn btn-sm btn-info view-btn" data-url="' . route($this->routePrefix . '.show', $row->uuid) . '" title="View"><span class="fe fe-eye"></span></button>';
                }
                if ($this->deletePermission && $row->status !== 'sending') {
                    $actions .= '<button type="button" class="btn btn-sm btn-danger delete-btn" data-uuid="' . $row->uuid . '" title="Delete"><span class="fe fe-trash-2"></span></button>';
                }

                return $actions . '</div>';
            })
            ->filterColumn('title', fn ($q, $keyword) => $q->where(fn ($w) => $w->where('title', 'like', "%{$keyword}%")->orWhere('body', 'like', "%{$keyword}%")))
            ->rawColumns(['title', 'type', 'status', 'recipients_count', 'action']);
    }

    public function query(BroadcastNotification $model): QueryBuilder
    {
        $query = $model->newQuery();
        foreach (['status', 'type', 'audience'] as $filter) {
            if (request()->filled($filter)) {
                $query->where($filter, request($filter));
            }
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('broadcast-notifications-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom("<'row mb-3'<'col-sm-12 col-md-6 d-flex align-items-center justify-content-start'l><'col-sm-12 col-md-6 d-flex align-items-center justify-content-end'f>>" .
                "<'row'<'col-sm-12'tr>>" .
                "<'row mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 d-flex justify-content-end'p>>")
            ->orderBy(0, 'desc')
            ->parameters([
                'pageLength' => (int) (setting('pagination_length') ?: 10),
                'lengthMenu' => datatable_length_menu(),
            ]);
    }

    public function getColumns(): array
    {
        return [
            Column::make('id')->title('')->visible(false)->searchable(false),
            Column::computed('DT_RowIndex')->title('#')->width(40)->addClass('text-center'),
            Column::make('title')->title('Notification'),
            Column::make('type')->title('Type')->searchable(false),
            Column::make('audience')->title('Audience')->searchable(false),
            Column::make('scheduled_at')->title('Scheduled / Sent')->searchable(false),
            Column::make('recipients_count')->title('Recipients')->addClass('text-center')->searchable(false),
            Column::make('status')->title('Status')->addClass('text-center')->searchable(false),
            Column::computed('action')->title('Actions')->exportable(false)->printable(false)->width(150)->addClass('text-center'),
        ];
    }
}
