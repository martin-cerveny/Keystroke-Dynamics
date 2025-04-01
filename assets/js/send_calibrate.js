function send_keystroke_data(profile){
    const data = {
        profile: profile,
        phrase_id: variablesSendCalibrate.phrase_id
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
                redirectBack();
            } else {
                showMessage(result.message, 'error');
            }


        })
        .catch(() => {
            showMessage("Could not send the data.")
        });
}

function redirectBack(){
    window.location.href = variablesSendCalibrate.select_phrase_url;
}

document.addEventListener("DOMContentLoaded", function () {

    const inputField = document.getElementById("keystroke-input");
    const clearButton = document.getElementById("clear-button");
    const form = document.getElementById("form");
    const exitButton = document.getElementById("exit-calibration-btn");
    const progress = document.getElementById("progress");
    let keyEvents = [];
    let profile = [];
    function clear() {
        inputField.value = "";
        keyEvents = [];
        inputField.focus();
    }

    exitButton.addEventListener('click', redirectBack);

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
        keyEvents.push({
            type: "down",
            code: e.code,
            key: null,
            isPrintable: false,
            isComposing: true,
            time: e.timeStamp,
        });
    });

    inputField.addEventListener("keyup", function (e) {
        keyEvents.push({
            type: "up",
            code: e.code,
            time: e.timeStamp,
        });
    });

    inputField.addEventListener("beforeinput", function (e){
        if(keyEvents.length > 0){
            keyEvents[keyEvents.length-1].key = e.data;
            keyEvents[keyEvents.length-1].isComposing = e.isComposing;
            keyEvents[keyEvents.length-1].isPrintable = !e.isComposing;
        }
        console.log(e.data);
    });

    inputField.addEventListener("compositionend", function (e){
        if(keyEvents.length > 0){
            keyEvents[keyEvents.length-1].isPrintable = !e.isComposing;
        }
    })



    form.addEventListener("submit", function (e) {
        e.preventDefault();
        const submitTime = performance.now();
        const target = variablesSendCalibrate.phrase;
        const keys = keyEventsToVectors(keyEvents, submitTime);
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



