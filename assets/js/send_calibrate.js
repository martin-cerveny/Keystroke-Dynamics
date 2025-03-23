function send_keystroke_data(keys){
    const data = {
        user_login: variablesSendCalibrate.user_login,
        nonce: variablesSendCalibrate.nonce,
        profile: [keys]
    };


    fetch(variablesSendCalibrate.calibrate_url, {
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
            } else {
                showMessage(result.message, 'error');
            }
        })
        .catch(error => {
            console.error("Chyba při odesílání dat:", error);
        });
}