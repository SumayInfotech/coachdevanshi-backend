// Firebase messaging service worker for the admin panel. FCM shows the notification itself when no
// panel tab is visible, and opens its link (the client's chat) on click.
@if($webPush)
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

firebase.initializeApp(@json($webPush['firebase']));
firebase.messaging();
@endif
