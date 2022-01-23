importScripts('https://www.gstatic.com/firebasejs/9.6.4/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.6.4/firebase-messaging-compat.js');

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

const messaging = firebase.messaging();