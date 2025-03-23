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
                showMessage(result.message, 'success');
                // window.location.replace(variablesSendVerify.redirect);
            } else {
                showMessage(result.message, 'error');
            }


        })
        .catch(error => {
            console.error("Chyba při odesílání dat:", error);
        });
}