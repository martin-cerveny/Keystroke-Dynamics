document.addEventListener("DOMContentLoaded", function () {
    const requestQueue = new RequestQueue();
    const form = document.getElementById("ctufit2fakd-form");
    const codeInput = document.getElementById("ctufit2fakd-code-input");
    const resendButton = document.getElementById("ctufit2fakd-resend-button");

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
        requestQueue.post(ctufit2fakd_variables.verify_url, () => ({
            user_login: ctufit2fakd_variables.user_login, nonce: ctufit2fakd_variables.nonce, code: code
        }), (responseData) => {
            if (responseData && responseData.success) {
                window.location.href = ctufit2fakd_variables.redirect;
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
            console.log("here");
            resendButton.disabled = true;
            codeInput.disabled = true;
        }, () => {
            codeInput.value = "";
            resendButton.disabled = false;
            codeInput.disabled = false;
            codeInput.focus();
        });
    }

    function resendCode() {
        requestQueue.post(variables.resend_url, () => ({
            user_login: variables.user_login, nonce: variables.nonce
        }), (responseData) => {
            if (responseData && 'nonce' in responseData) {
                variables.nonce = responseData.nonce;
            }
            if (responseData && 'message' in responseData) {
                const type = responseData.success ? 'success' : 'error';
                showMessage(responseData.message, type);
            }
        }, () => {
            showMessage('Sending...', 'processing');
            console.log("here");
            resendButton.disabled = true;
            codeInput.disabled = true;
        }, () => {
            resendButton.disabled = false;
            codeInput.disabled = false;
            codeInput.focus();
        },);
    }
});