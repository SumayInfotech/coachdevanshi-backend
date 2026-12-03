// Firebase messaging service worker for the admin panel. FCM shows the notification itself when no
// panel tab is visible, and opens its link (the client's chat) on click.
@if($webPush)
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

// Firebase's own handler for a cancelled or replaced push subscription crashes inside a service worker
// ("reading 'pushManager'"). Added first, this listener stops it; the panel registers again on its next load.
self.addEventListener('pushsubscriptionchange', function (event) {
    event.stopImmediatePropagation();
});

firebase.initializeApp(@json($webPush['firebase']));
firebase.messaging();
@endif
