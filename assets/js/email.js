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
        const requiredLength = parseInt(ctufit2fakd_variables.code_length);
        if (codeInput.value.length === requiredLength) {
            const code = codeInput.value.toUpperCase();
            submitCode(code);
        }
    });

    function submitCode(code) {
        requestQueue.post(ctufit2fakd_variables.verify_url, () => {
            const payload = {
                user_login: ctufit2fakd_variables.user_login, nonce: ctufit2fakd_variables.nonce, code: code
            }
            if(ctufit2fakd_variables.remember_me){
                payload['remember_me'] = ctufit2fakd_variables.remember_me
            }
            return payload;
        }, (responseData) => {
            if (responseData && responseData.success) {
                window.location.href = ctufit2fakd_variables.redirect;
                return;
            }
            if (responseData && 'nonce' in responseData) {
                ctufit2fakd_variables.nonce = responseData.nonce;
            }
            if (responseData && 'message' in responseData) {
                const type = responseData.success ? 'success' : 'error';
                showMessage(responseData.message, type);
            }
        }, () => {
            showMessage('Sending...', 'processing');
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
        requestQueue.post(ctufit2fakd_variables.resend_url, () => ({
            user_login: ctufit2fakd_variables.user_login, nonce: ctufit2fakd_variables.nonce
        }), (responseData) => {
            if (responseData && 'nonce' in responseData) {
                ctufit2fakd_variables.nonce = responseData.nonce;
            }
            if (responseData && 'message' in responseData) {
                const type = responseData.success ? 'success' : 'error';
                showMessage(responseData.message, type);
            }
        }, () => {
            showMessage('Sending...', 'processing');
            resendButton.disabled = true;
            codeInput.disabled = true;
        }, () => {
            resendButton.disabled = false;
            codeInput.disabled = false;
            codeInput.focus();
        },);
    }
});