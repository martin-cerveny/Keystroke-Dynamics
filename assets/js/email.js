function submitCode(code) {

    hideMessage();
    const payload = {
        user_login: variables.user_login,
        nonce: variables.nonce,
        code: code,
    };

    fetch(variables.verify_url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(result => {
            console.log("Response:", result);

            if (result.success) {
                window.location.href = variables.redirect_url;
            } else {
                showMessage(result.message);
            }
        })
        .catch(error => {
            console.error("Error:", error);
            showMessage("Something went wrong.");
        });
}


function resendCode() {

    hideMessage();

    const payload = {
        user_login: variables.user_login,
        nonce: variables.nonce,
    };

    showMessage("Sending ...", 'processing');

    fetch(variables.resend_url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(result => {
            console.log("Response:", result);

            showMessage(result.message, 'success');

        })
        .catch(error => {
            console.error("Error:", error);
            showMessage("Something went wrong.");
        });
}


document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("form");
    const input = document.getElementById("code-input");
    const resendBtn = document.getElementById("resend-button");
    input.focus();
    resendCode();


    resendBtn.addEventListener("click", function () {
        resendCode();
        input.focus();
    });

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        submitCode();
    });

    input.addEventListener('input', () => {
        const requiredLength = parseInt(variables.code_length);
        if (input.value.length === requiredLength) {
            const code = input.value.trim().toUpperCase();
            submitCode(code);
        }
    });


});