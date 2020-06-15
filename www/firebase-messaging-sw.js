importScripts('https://www.gstatic.com/firebasejs/7.15.0/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/7.15.0/firebase-messaging.js');

var firebaseConfig = {
    apiKey: "AIzaSyAieh3USwiv_QTscCwnLT-3fpUcMQwmhfg",
    authDomain: "pravnipozice-cz.firebaseapp.com",
    databaseURL: "https://pravnipozice-cz.firebaseio.com",
    projectId: "pravnipozice-cz",
    storageBucket: "pravnipozice-cz.appspot.com",
    messagingSenderId: "271058736355",
    appId: "1:271058736355:web:7566051cc7d1bd388da1d6"
};

firebase.initializeApp(firebaseConfig);

const messaging = firebase.messaging();

messaging.setBackgroundMessageHandler(function(payload) {
    console.log('[firebase-messaging-sw.js] Received background message ', payload);

    // Customize notification here
    const notificationTitle = 'Background Message Title';
    const notificationOptions = {
        body: 'Background Message body.',
        icon: '/firebase-logo.png'
    };

    return self.registration.showNotification(notificationTitle,
        notificationOptions);
});