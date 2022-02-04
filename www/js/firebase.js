import { initializeApp } from "https://www.gstatic.com/firebasejs/9.6.4/firebase-app.js";
import { getMessaging, getToken, onMessage } from "https://www.gstatic.com/firebasejs/9.6.4/firebase-messaging.js";

const firebaseConfig = {
    apiKey: "AIzaSyAieh3USwiv_QTscCwnLT-3fpUcMQwmhfg",
    authDomain: "pravnipozice-cz.firebaseapp.com",
    databaseURL: "https://pravnipozice-cz.firebaseio.com",
    projectId: "pravnipozice-cz",
    storageBucket: "pravnipozice-cz.appspot.com",
    messagingSenderId: "271058736355",
    appId: "1:271058736355:web:7566051cc7d1bd388da1d6",
    measurementId: "G-Z23KTSM0EP"
};

const app = initializeApp(firebaseConfig);
const messaging = getMessaging(app);

const requestToken = function () {
    getToken(messaging, { vapidKey: 'BOdeFn5thUL0D33-FfetdwLKw7lLuoQ_SNiOKswLBCLRVOLvyFfvkUJ4A3iQJ2MFTVDVTkEADMn5QVY3kPkgjx4'}).then((currentToken) => {
        if (currentToken) {
            $.post('/?do=saveToken', { token: currentToken}, function () { });
        }
    }).catch((err) => {
        console.log('An error occurred while retrieving token. ', err);
    });
};

$('#push-notifications .btn-neutral').on('click', function () {
    $('#push-notifications').removeClass('show');

    $.post('/?do=denyToken', {}, function () { });
});

$('#push-notifications .btn-secondary').on('click', function () {
    $('#push-notifications').removeClass('show');

    requestToken();
});

if (state === null) {
    $('#push-notifications').addClass('show');
} else if (state === 1) {
    requestToken();
}

onMessage(messaging, (payload) => {
    console.log('Message received. ', payload);
    //FBase.push.swRegistration.showNotification(payload.notification.title, options);
});