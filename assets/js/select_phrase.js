document.addEventListener("DOMContentLoaded", function () {
    const requestQueue = new RequestQueue();
    const form = document.getElementById("ctufit2fakd-form");
    const languageSelector = document.getElementById("ctufit2fakd-language");
    const changePhraseButton = document.getElementById("ctufit2fakd-change-phrase-button");
    const phraseElement = document.getElementById("ctufit2fakd-phrase");
    let selectedLanguage = languageSelector.value;
    let phraseText = undefined;
    let phraseID = undefined;

    const message = sessionStorage.getItem('ctufit2fakd_profile_calibrated');
    if (message) {
        showMessage(message, 'success');
        sessionStorage.removeItem('ctufit2fakd_profile_calibrated');
    }

    if (selectedLanguage && selectedLanguage !== "") {
        sendChangePhrase();
    }

    languageSelector.addEventListener('change', function (e) {
        selectedLanguage = e.target.value;
        sendChangePhrase();
    });

    changePhraseButton.addEventListener("click", function () {
        sendChangePhrase();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if(phraseID) {
            const url = new URL(window.location.href);
            url.searchParams.set("phrase", phraseID);
            window.location.href = url.toString();
        } else {
            showMessage("You must select a phrase.");
        }
    })

    function sendChangePhrase() {
        requestQueue.post(ctufit2fakd_variables.change_phrase_url, () => {
            const payload = {language_code: selectedLanguage};
            if (phraseID) {
                payload["old_phrase_id"] = phraseID;
            }
            return payload;

        }, (responseData) => {
            if (responseData && responseData.success && responseData.phrase_id && responseData.phrase_text) {
                phraseID = responseData.phrase_id;
                phraseText = responseData.phrase_text;
                phraseElement.innerText = phraseText;
            }
        }, () => {
        }, () => {
        }, ctufit2fakd_variables.nonce);
    }

});



