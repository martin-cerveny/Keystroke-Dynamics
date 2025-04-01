
document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("form");
    const language = document.getElementById("language");
    const changePhraseButton = document.getElementById("changePhraseBtn");
    const phraseElement = document.getElementById("phrase");

    let phraseLanguage = language.value;
    let phraseText = undefined;
    let phraseID = undefined;


    if(phraseLanguage){
        sendChangePhrase();
    }


    function sendChangePhrase(){

        const data = {
            language_code: phraseLanguage,
        };
        if (phraseID !== undefined) {
            data.old_phrase_id = phraseID;
        }

        fetch(variablesSendCalibrate.change_phrase_url, {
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
                    phraseID = result.phrase_id;
                    phraseText = result.phrase_text;
                    phraseElement.innerText = phraseText;
                } else {
                    showMessage(result.message, 'error');
                }

            })
            .catch(() => {
                showMessage("Could not send the data.")
            });

    }

    language.addEventListener('change', function (e){
        phraseLanguage = e.target.value;
        sendChangePhrase();
    });


    changePhraseButton.addEventListener("click", function(){
            sendChangePhrase();
    });


    form.addEventListener('submit', function (e){
        e.preventDefault();

        const url = new URL(window.location.href);
        url.searchParams.set("phrase", phraseID);
        window.location.href = url.toString();
    })

});



