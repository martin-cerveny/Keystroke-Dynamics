function showMessage(message, type = 'error') {
    const msgBox = document.getElementById('message');

    switch (type){
        case 'error':
            msgBox.className = 'keystroke-message keystroke-error-message';
            break;
        case 'processing':
            msgBox.className = 'keystroke-message keystroke-processing-message';
            break;
        case 'success':
            msgBox.className = 'keystroke-message keystroke-success-message';
            break;
        default:
            msgBox.className = 'keystroke-message';

    }


    msgBox.textContent = message;
    msgBox.style.display = 'block';
}

function hideMessage() {
    const msgBox = document.getElementById('message');
    msgBox.textContent = '';
    msgBox.className = 'keystroke-message';
}