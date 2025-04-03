function redirectBack(){
    window.location.href = ctufit2fakd_variables.select_phrase_url;
}

document.addEventListener("DOMContentLoaded", function () {
    const requestQueue = new RequestQueue();

    function sendKeystrokeData() {
        requestQueue.post(ctufit2fakd_variables.calibrate_url, () => ({
            profile: state.profile,
            phrase_id: ctufit2fakd_variables.phrase_id
        }), (responseData) => {
            if (responseData && responseData.success) {
                sessionStorage.setItem('ctufit2fakd_profile_calibrated', 'Profile calibrated successfully!');
                redirectBack();
            } else {
                showMessage(result.message, 'error');
            }
        }, () => {
            inputField.disabled = true;
            clearButton.disabled = true;
            submitButton.disabled = true;

        }, () => {
            inputField.disabled = false;
            clearButton.disabled = false;
            submitButton.disabled = false;
            reset();
        }, ctufit2fakd_variables.nonce);
    }

    const inputField = document.getElementById("ctufit2fakd-keystroke-input");
    const clearButton = document.getElementById("ctufit2fakd-clear-button");
    const submitButton = document.getElementById("ctufit2fakd-submit-button");
    const form = document.getElementById("ctufit2fakd-form");
    const progress = document.getElementById("ctufit2fakd-progress");

    let state = {
        keyEvents: [],
        profile: []
    }

    registerKeystrokeCapture(inputField, state);

    function clear() {
        inputField.value = "";
        state.keyEvents = [];
        inputField.focus();
    }

    clear();

    function reset(){
        clear();
        state.profile = [];
        updateSampleNumber();
    }

    function updateSampleNumber(){
        progress.innerText = `${state.profile.length + 1} / ${ctufit2fakd_variables.sampleCount}`;

    }

    updateSampleNumber();


    form.addEventListener("submit", function (e) {
        e.preventDefault();
        const submitTime = performance.now();
        const target = ctufit2fakd_variables.phrase;
        const keys = extractKeystrokeFeatures(state.keyEvents, submitTime);
        const [typo, result] = editDistance(keys, target);
        const maxTypoRatio = parseFloat(ctufit2fakd_variables.typoRatioTolerance);
        const maxTypo = Math.floor(maxTypoRatio * noTypoScore(target.length));
        if(typo <= maxTypo){
            state.profile.push(result);
            hideMessage();
            updateSampleNumber();
            if(state.profile.length >= ctufit2fakd_variables.sampleCount){
                sendKeystrokeData();
            }
        } else {
            showMessage("Your input contains too many typos. Please try again.")
        }

        clear();
    });

    clearButton.addEventListener("click", clear);

    window.addEventListener('beforeunload', function (e) {
       if(state.profile.length > 0 && state.profile.length < ctufit2fakd_variables.sampleCount) {
           e.preventDefault();
           e.returnValue = '';
       }
    });

});