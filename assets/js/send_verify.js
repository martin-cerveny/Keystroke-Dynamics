function send_keystroke_data(keys){
    const data = {
        user_login: variablesSendVerify.user_login,
        nonce: variablesSendVerify.nonce,
        keys: keys
    };


    fetch(variablesSendVerify.verify_url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(data)
    })
        .then(response => response.json())
        .then(result => {

            if (result.success){
                window.location.replace(variablesSendVerify.redirect);
            } else {
                showMessage(result.message, 'error');
                variablesSendVerify.nonce = result.nonce
            }


        })
        .catch(error => {
            showMessage("Could not send the data.")
        });
}



document.addEventListener("DOMContentLoaded", function () {
    const inputField = document.getElementById("ctufit2fakd-keystroke-input");
    const clearButton = document.getElementById("ctufit2fakd-clear-button");
    const form = document.getElementById("ctufit2fakd-form");

    let keyEvents = [];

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
    });

    inputField.addEventListener("compositionend", function (e){
        if(keyEvents.length > 0){
            keyEvents[keyEvents.length-1].isPrintable = !e.isComposing;
        }
    })


    function reset() {
        inputField.value = "";
        keyEvents = [];
        inputField.focus();
    }

    reset();

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        const submitTime = performance.now();

        const target = variablesSendVerify.phrase;
        const keys = keyEventsToVectors(keyEvents, submitTime);
        const [typo, result] = editDistance(keys, target);
        const maxTypoRatio = parseFloat(variablesSendVerify.typoRatioTolerance);
        const maxTypo = Math.floor(maxTypoRatio * noTypoScore(target));
        if(typo <= maxTypo){
            send_keystroke_data(result);
        } else {
            showMessage("Your input contains too many typos. Please try again.")
        }

        reset();
    });

    clearButton.addEventListener("click", reset);
});