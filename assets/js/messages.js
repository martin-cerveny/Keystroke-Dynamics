function showMessage(message, type = 'error') {
    const msgBox = document.getElementById('ctufit2fakd-form-popup-message');

    switch (type){
        case 'error':
            msgBox.className = 'ctufit2fakd ctufit2fakd-form-popup-message ctufit2fakd-error-message';
            break;
        case 'processing':
            msgBox.className = 'ctufit2fakd ctufit2fakd-form-popup-message ctufit2fakd-processing-message';
            break;
        case 'success':
            msgBox.className = 'ctufit2fakd ctufit2fakd-form-popup-message ctufit2fakd-success-message';
            break;
        default:
            msgBox.className = 'ctufit2fakd ctufit2fakd-form-popup-message';

    }

    msgBox.textContent = message;
}

function hideMessage() {
    const msgBox = document.getElementById('ctufit2fakd-form-popup-message');
    msgBox.textContent = '';
    msgBox.className = 'ctufit2fakd ctufit2fakd-form-popup-message';
}