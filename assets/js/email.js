document.addEventListener("DOMContentLoaded", function () {
    const requestQueue = new RequestQueue();
    const form = document.getElementById("ctufit2fakd-form");
    const codeInput = document.getElementById("ctufit2fakd-code-input");
    const resendButton = document.getElementById("ctufit2fakd-resend-button");
    const changeMethodLink = document.getElementById('ctufit2fakd-change-method-link');

    resendCode();

    resendButton.addEventListener("click", function () {
        resendCode();
    });

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        submitCode();
    });

    codeInput.addEventListener('input', function () {
        const requiredLength = parseInt(ctufit2fakdVariables.codeLength);
        if (codeInput.value.length === requiredLength) {
            const code = codeInput.value.toUpperCase();
            submitCode(code);
        }
    });

    function submitCode(code) {
        requestQueue.post(ctufit2fakdVariables.verifyUrl, () => {
            const payload = {
                user_login: ctufit2fakdVariables.userLogin, nonce: ctufit2fakdVariables.nonce, code: code
            }
            if(ctufit2fakdVariables.rememberMe){
                payload['remember_me'] = ctufit2fakdVariables.rememberMe
            }
            return payload;
        }, (responseData) => {
            if (!responseData || responseData.success || !responseData.nonce) {
                window.location.href = ctufit2fakdVariables.redirectUrl;
                return;
            }

            ctufit2fakdVariables.nonce = responseData.nonce;

            if ('message' in responseData) {
                const type = responseData.success ? 'success' : 'error';
                showMessage(responseData.message, type);
            }
        }, () => {
            hideMessage();
            resendButton.disabled = true;
            codeInput.disabled = true;
            changeMethodLink.disabled = true;

        }, () => {
            codeInput.value = "";
            resendButton.disabled = false;
            codeInput.disabled = false;
            changeMethodLink.disabled = false;
            codeInput.focus();
        });
    }

    function resendCode() {
        requestQueue.post(ctufit2fakdVariables.resendUrl, () => ({
            user_login: ctufit2fakdVariables.userLogin, nonce: ctufit2fakdVariables.nonce
        }), (responseData) => {
            if (!responseData || !responseData.nonce) {
               window.location.href = ctufit2fakdVariables.redirectUrl;
                return;
            }

            ctufit2fakdVariables.nonce = responseData.nonce;

            if ('message' in responseData) {
                const type = responseData.success ? 'success' : 'error';
                showMessage(responseData.message, type);
            }
        }, () => {
            showMessage(ctufit2fakdVariables.sendingMessageText, 'processing');
            resendButton.disabled = true;
            codeInput.disabled = true;
        }, () => {
            resendButton.disabled = false;
            codeInput.disabled = false;
            codeInput.focus();
        },);
    }
});