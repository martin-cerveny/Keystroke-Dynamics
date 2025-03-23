

function submitCode(event) {
    event.preventDefault();

    hideMessage();

    const payload = {
        user_login: "mates",
        nonce: "xx",
        code: input.value.trim(),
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
    // showMessage("");

    form.addEventListener("submit", submitCode);
    form.addEventListener("submit", submitCode);
    resendBtn.addEventListener("click", function (){
        resendCode();
        input.focus();
    });

});