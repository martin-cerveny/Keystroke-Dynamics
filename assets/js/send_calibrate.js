function redirectBack(){
    window.location.href = ctufit2fakdVariables.selectPhraseUrl;
}

document.addEventListener("DOMContentLoaded", function () {
    const requestQueue = new RequestQueue();

    function sendKeystrokeData() {
        requestQueue.post(ctufit2fakdVariables.calibrateUrl, () => ({
            profile: state.profile,
            phrase_id: ctufit2fakdVariables.phraseId
        }), (responseData) => {
            if (responseData && responseData.success) {
                if(responseData.message){
                    sessionStorage.setItem('ctufit2fakd_profile_calibrated', responseData.message);
                }
                redirectBack();
            } else {
                showMessage(result.message, 'error');
            }
        }, () => {
            hideMessage();
            inputField.disabled = true;
            clearButton.disabled = true;
            submitButton.disabled = true;

        }, () => {
            inputField.disabled = false;
            clearButton.disabled = false;
            submitButton.disabled = false;
            reset();
        }, ctufit2fakdVariables.nonce);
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
        progress.innerText = `${state.profile.length + 1} / ${ctufit2fakdVariables.sampleCount}`;

    }

    updateSampleNumber();


    form.addEventListener("submit", function (e) {
        e.preventDefault();
        const submitTime = performance.now();
        const target = ctufit2fakdVariables.phrase;
        const keys = extractKeystrokeFeatures(state.keyEvents, submitTime);
        const [typo, result] = editDistance(keys, target, ctufit2fakdVariables.phraseLocale);
        const maxTypoRatio = parseFloat(ctufit2fakdVariables.typoRatioTolerance);
        const maxTypo = Math.floor(maxTypoRatio * noTypoScore(target.length));
        if(typo <= maxTypo){
            state.profile.push(result);
            hideMessage();
            updateSampleNumber();
            if(state.profile.length >= ctufit2fakdVariables.sampleCount){
                sendKeystrokeData();
            }
        } else {
            showMessage(ctufit2fakdVariables.tooManyTypoMessage);
        }

        clear();
    });

    clearButton.addEventListener("click", clear);

    window.addEventListener('beforeunload', function (e) {
       if(state.profile.length > 0 && state.profile.length < ctufit2fakdVariables.sampleCount) {
           e.preventDefault();
           e.returnValue = '';
       }
    });

});