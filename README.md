# Keystroke Dynamics

Two-Factor Authentication (2FA) plugin for WordPress using **Keystroke Dynamics** and **Email Verification**.  
This plugin adds an extra layer of security by analyzing how users type.

> 🎓 **Academic Project:** This plugin was developed as part of a Bachelor's thesis at FIT CTU. The full text of the thesis is available [here](https://dspace.cvut.cz/entities/publication/965073e0-8d89-4e21-ab4c-3807c71bea40).

---

## 🔐 How It Works

After entering correct username and password:

- The user is prompted to verify their identity using a second factor: **Keystroke Dynamics**, which analyzes their typing rhythm on a predefined phrase.

- If the typing pattern doesn't match the stored profile, the user can fall back to email verification.
---

## 🛠️ Features

- ✅ Two-factor authentication via **keystroke dynamics**
- ✅ Fallback method via **email code**
- ✅ Keystroke calibration interface in wp-admin
- ✅ Support for phrases in multiple languages
- ✅ Compatible with standard WordPress login forms

---

## 🖼️ Screenshots

![Calibrate Phrase Selection](assets/images/screenshots/calibrate_select_phrase.png)  
*Select a phrase during keystroke calibration.*

![Calibrate Typing Input](assets/images/screenshots/calibrate_type_phrase.png)  
*Type the phrase multiple times to calibrate typing profile.*

![Verify via Keystroke](assets/images/screenshots/verify_keystroke.png)  
*2FA login page using keystroke dynamics.*

![Verify via Email](assets/images/screenshots/verify_email.png)  
*Fallback verification using an email code.*

---

## 📥 Installation

1. Download the plugin .zip file.
2. In your WordPress admin dashboard, go to Plugins > Add New.
3. Click the Upload Plugin button at the top of the page.
4. Choose the .zip file you downloaded and click Install Now.
5. After the installation completes, click Activate Plugin.

---

## 💡 Inspiration

This plugin was inspired by the official WordPress plugin:  
👉 [Two-Factor](https://wordpress.org/plugins/two-factor/) – simple, extensible 2FA support for WordPress core.

---

## 📄 License

Released under the [GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html)

---

## ✨ Author

Martin Cerveny
Student at Faculty of Information Technology, CTU in Prague.  
GitHub: [@martin-cerveny](https://github.com/martin-cerveny)

