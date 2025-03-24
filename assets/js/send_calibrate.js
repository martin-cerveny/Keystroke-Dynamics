function send_keystroke_data(profile){
    const data = {
        user_login: variablesSendCalibrate.user_login,
        nonce: variablesSendCalibrate.nonce,
        profile: profile
    };


    fetch(variablesSendCalibrate.calibrate_url, {
        method: "POST",
        headers: {
            'X-WP-Nonce': variablesSendCalibrate.nonce,
            "Content-Type": "application/json"
        },
        body: JSON.stringify(data)
    })
        .then(response => response.json())
        .then(result => {

            if (result.success){
                showMessage(result.message, 'success');
            } else {
                showMessage(result.message, 'error');
            }


        })
        .catch(() => {
            showMessage("Could not send the data.")
        });
}



document.addEventListener("DOMContentLoaded", function () {

    const inputField = document.getElementById("keystroke-input");
    const clearButton = document.getElementById("clear-button");
    const form = document.getElementById("form");
    const progress = document.getElementById("progress");

    let keyEvents = [];
    let profile = [];
    function clear() {
        inputField.value = "";
        keyEvents = [];
        inputField.focus();
    }

    clear();

    function reset(){
        clear();
        profile = [];
        updateSampleNumber();
    }

    function updateSampleNumber(){
        progress.innerText = `${profile.length + 1} / ${variablesSendCalibrate.sampleCount}`;

    }
    updateSampleNumber();

    inputField.addEventListener("keydown", function (e) {
        const now = performance.now();
        keyEvents.push({
            type: "down",
            code: e.code,
            key: e.key,
            time: now,
        });

    });

    inputField.addEventListener("keyup", function (e) {
        const now = performance.now();
        keyEvents.push({
            type: "up",
            code: e.code,
            key: e.key,
            time: now,
        });
    });

    form.addEventListener("submit", function (e) {
        e.preventDefault();

        const target = variablesSendCalibrate.phrase;
        const keys = keyEventsToVectors(keyEvents);
        const [typo, result] = editDistance(keys, target);
        const maxTypoRatio = parseFloat(variablesSendCalibrate.typoRatioTolerance);
        const maxTypo = Math.floor(maxTypoRatio * noTypoScore(target));
        console.log(typo);
        if(typo <= maxTypo){
            profile.push(result);
            hideMessage();
            updateSampleNumber();
            if(profile.length >= variablesSendCalibrate.sampleCount){
                send_keystroke_data(profile);
                reset();
            }
        } else {
            showMessage("Your input contains too many typos. Please try again.")
        }

        clear();
    });

    clearButton.addEventListener("click", clear);

    window.addEventListener('beforeunload', function (e) {
       if(profile.length > 0) {
           e.preventDefault();
           e.returnValue = '';
       }
    });

});



