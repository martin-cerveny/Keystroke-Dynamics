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
        requestQueue.post(ctufit2fakdVariables.verifyUrl, () => {
            const payload = {
                user_login: ctufit2fakdVariables.userLogin, nonce: ctufit2fakdVariables.nonce, keys: keys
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

        const target = ctufit2fakdVariables.phrase;
        const keys = extractKeystrokeFeatures(state.keyEvents, submitTime);
        const [typo, result] = editDistance(keys, target, ctufit2fakdVariables.phraseLocale);
        const maxTypoRatio = parseFloat(ctufit2fakdVariables.typoRatioTolerance);
        const maxTypo = Math.floor(maxTypoRatio * noTypoScore(target.length));
        if (typo <= maxTypo) {
            send_keystroke_data(result);
        } else {
            showMessage(ctufit2fakdVariables.tooManyTypoMessage);
        }

        reset();
    });

    clearButton.addEventListener("click", reset);
});