importScripts('https://www.gstatic.com/firebasejs/8.10.0/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.10.0/firebase-messaging.js');

var firebaseConfig = {
    apiKey: "AIzaSyAieh3USwiv_QTscCwnLT-3fpUcMQwmhfg",
    authDomain: "pravnipozice-cz.firebaseapp.com",
    databaseURL: "https://pravnipozice-cz.firebaseio.com",
    projectId: "pravnipozice-cz",
    storageBucket: "pravnipozice-cz.appspot.com",
    messagingSenderId: "271058736355",
    appId: "1:271058736355:web:7566051cc7d1bd388da1d6",
    measurementId: "G-Z23KTSM0EP"
};

firebase.initializeApp(firebaseConfig);

if (firebase.messaging.isSupported()) {
    const messaging = firebase.messaging();

    messaging.onBackgroundMessage((payload) => {
        console.log(payload);
    });
}

self.addEventListener('notificationclick', function(event) {
    console.log('notification click');

    const clickedNotification = event.notification;
    clickedNotification.close();

    var url = 'https://pravnipozice.cz';

    event.waitUntil(
        clients.matchAll({type: 'window'}).then( windowClients => {
            if (event.action !== '') {
                url = event.action;
            } else if (event.notification.actions.length > 0) {
                url = event.notification.actions[0].action;
            }

            for (var i = 0; i < windowClients.length; i++) {
                var client = windowClients[i];

                if (client.url === url && 'focus' in client) {
                    return client.focus();
                }
            }

            if (clients.openWindow) {
                return clients.openWindow(url + '?utm_source=notification');
            }
        })
    );
});