function showMessage(message, type = 'error') {
    const msgBox = document.getElementById('message');

    switch (type){
        case 'error':
            msgBox.className = 'keystroke-message error';
            break;
        case 'processing':
            msgBox.className = 'keystroke-message error';
            break;
        case 'success':
            msgBox.className = 'keystroke-message success';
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
    msgBox.className = 'form-message';
}