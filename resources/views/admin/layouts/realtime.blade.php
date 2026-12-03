{{-- Live chat for the admin panel: socket updates, toast / desktop notifications and browser push. --}}
@php
    $chatSocket = \App\Support\ChatRealtime::socketConfig();
    $chatWebPush = \App\Support\ChatRealtime::webPushConfig();
@endphp
@if($chatSocket || $chatWebPush)
    <button type="button" id="chatNotifyEnable" class="btn btn-primary btn-sm shadow d-none" style="position:fixed;right:20px;bottom:80px;z-index:1030;">
        <i class="fe fe-bell me-1"></i>Enable message notifications
    </button>
    @if($chatSocket)
        <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
    @endif
    @if($chatWebPush)
        <script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js"></script>
        <script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js"></script>
    @endif
@endif
<script>
(function () {
    const socket = @json($chatSocket);
    const webPush = @json($chatWebPush);
    const csrf = $('meta[name="csrf-token"]').attr('content');
    const clientUrl = "{{ route('admin.clients.show', '__uuid__') }}";
    let pushActive = false;

    window.adminChat = {
        live: false, // true while the socket is subscribed
        setUnread: function (total) {
            $('#chatUnreadBadge').text(total > 99 ? '99+' : total).toggleClass('d-none', !total);
        },
        // Is this client's chat on screen right now? (set by the client page)
        isViewing: function () { return false; },
    };

    // titleText / text are never parsed as HTML: names and messages come from app users.
    function toast(title, text, clientUuid) {
        if (!window.Swal) return;
        Swal.fire({
            toast: true, position: 'top-end', icon: 'info', titleText: title, text: text,
            showConfirmButton: !!clientUuid, confirmButtonText: 'Open chat', timer: 6000, timerProgressBar: true,
        }).then(function (result) {
            if (!result.isConfirmed) return;
            window.location.href = clientUrl.replace('__uuid__', encodeURIComponent(clientUuid)) + '#tab-chat';
            window.location.reload(); // same page with only a new #hash would not reload on its own
        });
    }

    function onMessage(m) {
        document.dispatchEvent(new CustomEvent('chat:message', { detail: m }));
        if (m.sender_type !== 'client') return;

        if ($.fn.dataTable && $.fn.dataTable.isDataTable('#clients-table')) {
            $('#clients-table').DataTable().ajax.reload(null, false);
        }
        if (window.adminChat.isViewing(m.client_uuid)) return;

        window.adminChat.setUnread((parseInt($('#chatUnreadBadge').text(), 10) || 0) + 1);
        toast('New message from ' + m.client_name, m.preview, m.client_uuid);

        // Without browser push, show the desktop notification ourselves while the panel is in the background.
        if (!pushActive && document.hidden && window.Notification && Notification.permission === 'granted') {
            try {
                const note = new Notification('New message from ' + m.client_name, { body: m.preview, tag: 'chat-' + m.id });
                note.onclick = function () {
                    window.focus();
                    window.location.href = clientUrl.replace('__uuid__', encodeURIComponent(m.client_uuid)) + '#tab-chat';
                };
            } catch (e) { /* some mobile browsers only allow service worker notifications */ }
        }
    }

    if (socket && window.Pusher) {
        const options = {
            cluster: socket.cluster,
            forceTLS: socket.tls,
            channelAuthorization: { endpoint: "{{ url('admin/broadcasting/auth') }}", headers: { 'X-CSRF-TOKEN': csrf } },
        };
        if (socket.host) {
            Object.assign(options, { wsHost: socket.host, wsPort: socket.port, wssPort: socket.port, enabledTransports: ['ws', 'wss'] });
        }
        const pusher = new Pusher(socket.key, options);
        const channel = pusher.subscribe('private-admin.chat');
        channel.bind('pusher:subscription_succeeded', function () { window.adminChat.live = true; });
        channel.bind('chat.message', onMessage);
        pusher.connection.bind('state_change', function (states) {
            if (states.current !== 'connected') window.adminChat.live = false;
        });
    }

    function registerWebPush() {
        if (!webPush || !window.firebase || !('serviceWorker' in navigator) || !firebase.messaging.isSupported()) return;

        if (!firebase.apps.length) firebase.initializeApp(webPush.firebase);
        const messaging = firebase.messaging();
        // A visible tab gets the message here instead of a system notification; the socket already handles it.
        messaging.onMessage(function (payload) {
            const data = payload.data || {};
            if (!socket && !window.adminChat.isViewing(data.client_uuid)) {
                toast(payload.notification?.title || 'New message', payload.notification?.body || '', data.client_uuid);
            }
        });
        navigator.serviceWorker.register("{{ route('admin.chat.service-worker') }}")
            .then(whenActive)
            .then(function (registration) {
                return messaging.getToken({ vapidKey: webPush.vapidKey, serviceWorkerRegistration: registration });
            })
            .then(function (token) {
                if (!token) throw new Error('Firebase returned no token');
                return $.post("{{ route('admin.chat.web-push-token') }}", { _token: csrf, fcm_token: token })
                    .then(function () {
                        pushActive = true;
                        console.info('Browser push registered for this browser.');
                    });
            })
            .catch(function (error) {
                console.warn('Browser push not available:', error);
                window.showToast?.('warning', 'Notifications with the panel closed could not be set up. See the browser console.');
            });
    }

    // On a first visit the worker is still installing, and subscribing then fails ("no active Service Worker").
    function whenActive(registration) {
        const worker = registration.installing || registration.waiting;
        if (registration.active || !worker) return registration;

        return new Promise(function (resolve, reject) {
            worker.addEventListener('statechange', function () {
                if (worker.state === 'activated') resolve(registration);
                if (worker.state === 'redundant') reject(new Error('Service worker failed to install'));
            });
        });
    }

    if ((socket || webPush) && window.Notification) {
        if (Notification.permission === 'granted') {
            registerWebPush();
        } else if (Notification.permission === 'default') {
            // Browsers only allow the permission prompt from a click.
            $('#chatNotifyEnable').removeClass('d-none').on('click', function () {
                Notification.requestPermission().then(function (permission) {
                    $('#chatNotifyEnable').addClass('d-none');
                    if (permission === 'granted') registerWebPush();
                });
            });
        }
    }
})();
</script>
