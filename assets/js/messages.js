function showMessage(messageText, type = 'error') {
    const message = document.getElementById('ctufit2fakd-form-popup-message');
    const baseClass = 'ctufit2fakd ctufit2fakd-form-popup-message';
    const typeClasses = {
        error: `${baseClass} ctufit2fakd-error-message`,
        processing: `${baseClass} ctufit2fakd-processing-message`,
        success: `${baseClass} ctufit2fakd-success-message`
    };

    message.textContent = messageText;
    message.className = typeClasses[type] || baseClass;
}

function hideMessage() {
    const message = document.getElementById('ctufit2fakd-form-popup-message');
    message.textContent = '';
    message.className = 'ctufit2fakd ctufit2fakd-form-popup-message';
}