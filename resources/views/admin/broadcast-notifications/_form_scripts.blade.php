<script>
$(document).ready(function () {
    const $form = $('#broadcastForm');
    const countUrl = @json(route($routePrefix . '.recipients-count'));
    const csrf = $('meta[name="csrf-token"]').attr('content');

    $form.find('.select2').select2({ width: '100%' });
    $('#bn-clients').select2({
        width: '100%',
        placeholder: 'Search clients',
        minimumInputLength: 0,
        ajax: {
            url: @json(route($routePrefix . '.search-clients')),
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '' }),
            processResults: data => data
        }
    });

    function toggleFields() {
        const audience = $('#bn-audience').val();
        $('.bn-audience-field').each(function () {
            $(this).toggle($(this).data('audience') === audience);
        });
        $('#bn-url-wrap').toggle($('#bn-action').val() === 'url');
        const schedule = $form.find('input[name="send_mode"]:checked').val() === 'schedule';
        $('#bn-schedule-wrap').toggle(schedule);
        $('#bn-submit span').text(schedule ? 'Schedule' : 'Send Now');
        $('#bn-type-help').toggle($('#bn-type').val() === 'marketing');
    }

    function updatePreview() {
        const title = $('#bn-title').val().trim();
        const body = $('#bn-body').val();
        $('#bn-preview-title').text(title || 'Notification title');
        $('#bn-preview-body').text(body.trim() || 'Your message will appear here.');
        $('#bn-body-count').text(body.length);
    }

    let countTimer = null;
    function refreshCount() {
        clearTimeout(countTimer);
        countTimer = setTimeout(function () {
            $.post(countUrl, {
                _token: csrf,
                type: $('#bn-type').val(),
                audience: $('#bn-audience').val(),
                pathway_uuids: $('#bn-pathways').val() || [],
                user_uuids: $('#bn-clients').val() || []
            }, function (res) {
                if (!res.success) return;
                $('#bn-recipients-text').html('<strong>' + res.count + '</strong> client(s) will receive this in the app inbox, <strong>'
                    + res.push + '</strong> of them by push notification.');
                $('#bn-recipients').toggleClass('alert-info', res.count > 0).toggleClass('alert-warning', res.count === 0);
            });
        }, 250);
    }

    $('#bn-image-input').on('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        $('#bn-preview-image').attr('src', URL.createObjectURL(file)).show();
    });

    $('#bn-audience, #bn-action, #bn-type, input[name="send_mode"]').on('change', toggleFields);
    $('#bn-type, #bn-audience, #bn-pathways, #bn-clients').on('change', refreshCount);
    $('#bn-title, #bn-body').on('input', updatePreview);

    $form.on('submit', function (e) {
        const schedule = $form.find('input[name="send_mode"]:checked').val() === 'schedule';
        if (schedule || $form.data('confirmed')) {
            $('#global-loader').show();
            return;
        }
        e.preventDefault();
        Swal.fire({
            title: 'Send now?',
            text: $('#bn-recipients-text').text(),
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, send',
            cancelButtonText: 'Cancel'
        }).then(result => {
            if (!result.isConfirmed) return;
            $form.data('confirmed', true);
            $('#global-loader').show();
            $form.get(0).submit();
        });
    });

    toggleFields();
    updatePreview();
    refreshCount();
});
</script>
