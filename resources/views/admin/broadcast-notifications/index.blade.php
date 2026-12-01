@extends('admin.layouts.master')

@section('title', 'Notifications')

@section('content')
<div class="main-container container-fluid">

    <div class="page-header">
        <h1 class="page-title">Notifications</h1>
        <div class="breadcrumb-style3">
            <ol class="breadcrumb1">
                <li class="breadcrumb-item1 active"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item1 active" aria-current="page">Notifications</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
                    <h5 class="card-title mb-0">Broadcast Notifications</h5>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-info" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                            <i class="fa fa-sliders me-1"></i> Filters
                        </button>
                        @if($addPermission)
                            <a class="btn btn-success" href="{{ route($routePrefix . '.create') }}">
                                <i class="fa fa-paper-plane me-1"></i> <span class="d-sm-inline-block">New Notification</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="collapse" id="filterCollapse">
                    <div class="card-body border-bottom bg-light">
                        <form id="filters" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label font-weight-semibold">Type</label>
                                <select name="type" id="type" class="form-control select2">
                                    <option value="">All Types</option>
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label font-weight-semibold">Audience</label>
                                <select name="audience" id="audience" class="form-control select2">
                                    <option value="">All Audiences</option>
                                    @foreach($audiences as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label font-weight-semibold">Status</label>
                                <select name="status" id="status" class="form-control select2">
                                    <option value="">All Statuses</option>
                                    <option value="scheduled">Scheduled</option>
                                    <option value="sending">Sending</option>
                                    <option value="sent">Sent</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end gap-2">
                                <button type="button" id="searchBtn" class="btn btn-primary flex-fill"><i class="fa fa-filter me-1"></i> Apply</button>
                                <button type="button" id="resetBtn" class="btn btn-danger flex-fill"><i class="fa fa-refresh me-1"></i> Reset</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card-body table-responsive">
                    {{ $dataTable->table(['class' => 'table broadcast-notifications-table table-bordered align-middle']) }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="viewBroadcastModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Notification Details</h5>
                <button aria-label="Close" class="btn-close" data-bs-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row align-items-start">
                    <div class="col-md-4 mb-3">
                        <div class="dd-media">
                            <img id="bn-image" src="" alt="Notification image" style="display:none; max-width:100%;" class="rounded">
                            <div id="bn-no-image" class="dd-media-empty" style="display:none;">
                                <i class="fe fe-image"></i>
                                <span>No image</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <table class="table dd-detail-table mb-0">
                            <tr><th width="150">Title</th><td id="bn-title" class="font-weight-bold text-primary"></td></tr>
                            <tr><th>Message</th><td id="bn-body" style="white-space: pre-line;"></td></tr>
                            <tr><th>Type</th><td id="bn-type"></td></tr>
                            <tr><th>Audience</th><td id="bn-audience"></td></tr>
                            <tr><th>Opens</th><td id="bn-action"></td></tr>
                            <tr><th>Status</th><td id="bn-status"></td></tr>
                            <tr><th>Scheduled At</th><td id="bn-scheduled-at"></td></tr>
                            <tr><th>Sent At</th><td id="bn-sent-at"></td></tr>
                            <tr><th>Recipients</th><td id="bn-recipients"></td></tr>
                            <tr><th>Push Delivered To</th><td id="bn-push"></td></tr>
                            <tr><th>Read By</th><td id="bn-read"></td></tr>
                            <tr id="bn-error-row" style="display:none;"><th>Error</th><td id="bn-error" class="text-danger"></td></tr>
                            <tr><th>Created By</th><td id="bn-created-by"></td></tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('assets/sash/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/sash/plugins/datatable/js/dataTables.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/sash/plugins/datatable/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/sash/plugins/datatable/js/buttons.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('assets/sash/plugins/datatable/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/sash/plugins/datatable/responsive.bootstrap5.min.js') }}"></script>

    {!! $dataTable->scripts() !!}

    <script>
    $(document).ready(function () {
        const table = '.broadcast-notifications-table';
        initSelect2();
        initDataTableFilters(table, ['type', 'audience', 'status']);
        bindDeleteAction(table, "{{ route($routePrefix . '.destroy', '') }}");
    });

    $(document).on('click', '.send-now-btn', function () {
        const url = $(this).data('url');
        Swal.fire({
            title: 'Send this notification now?',
            text: 'It will be delivered to every matching client right away.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, send now',
            cancelButtonText: 'Cancel'
        }).then(result => {
            if (!result.isConfirmed) return;
            $.post(url, { _token: $('meta[name="csrf-token"]').attr('content') }, function (response) {
                showToast(response.success ? 'success' : 'error', response.message);
                $('.broadcast-notifications-table').DataTable().ajax.reload(null, false);
            }).fail(function () {
                showToast('error', 'Failed to send the notification.');
            });
        });
    });

    $(document).on('click', '.view-btn', function () {
        $.get($(this).data('url'), function (response) {
            if (!response.success) return;
            const d = response.data;
            $('#bn-title').text(d.title);
            $('#bn-body').text(d.body);
            $('#bn-type').text(d.type);
            $('#bn-audience').text(d.audience);
            $('#bn-action').text(d.url ? d.action + ' - ' + d.url : d.action);
            $('#bn-status').text(d.status);
            $('#bn-scheduled-at').text(d.scheduled_at || '-');
            $('#bn-sent-at').text(d.sent_at || '-');
            $('#bn-recipients').text(d.recipients);
            $('#bn-push').text(d.push_count);
            $('#bn-read').text(d.read_count);
            $('#bn-created-by').text((d.created_by || '-') + ' on ' + d.created_at);
            $('#bn-error').text(d.error || '');
            $('#bn-error-row').toggle(!!d.error);
            if (d.image) {
                $('#bn-image').attr('src', d.image).show();
                $('#bn-no-image').hide();
            } else {
                $('#bn-image').hide();
                $('#bn-no-image').show();
            }
            $('#viewBroadcastModal').modal('show');
        }).fail(function () {
            showToast('error', 'Failed to fetch details.');
        });
    });
    </script>
@endsection
