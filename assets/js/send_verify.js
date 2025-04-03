document.addEventListener("DOMContentLoaded", function () {
    const requestQueue = new RequestQueue();
    const queue = new RequestQueue();
    const inputField = document.getElementById("ctufit2fakd-keystroke-input");
    const clearButton = document.getElementById("ctufit2fakd-clear-button");
    const form = document.getElementById("ctufit2fakd-form");

    let state = {
        keyEvents: []
    };
    function send_keystroke_data(keys) {
        requestQueue.post(ctufit2fakd_variables.verify_url, () => {
            const payload = {
                user_login: ctufit2fakd_variables.user_login, nonce: ctufit2fakd_variables.nonce, keys: keys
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
        }, () => {
        });
    }

    registerKeystrokeCapture(inputField, state);

    function reset() {
        inputField.value = "";
        state.keyEvents = [];
        inputField.focus();
    }

    reset();

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        const submitTime = performance.now();

        const target = ctufit2fakd_variables.phrase;
        const keys = extractKeystrokeFeatures(state.keyEvents, submitTime);
        const [typo, result] = editDistance(keys, target);
        const maxTypoRatio = parseFloat(ctufit2fakd_variables.typoRatioTolerance);
        const maxTypo = Math.floor(maxTypoRatio * noTypoScore(target.length));
        if (typo <= maxTypo) {
            send_keystroke_data(result);
        } else {
            showMessage("Your input contains too many typos. Please try again.")
        }

        reset();
    });

    clearButton.addEventListener("click", reset);
});