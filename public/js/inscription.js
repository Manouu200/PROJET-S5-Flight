(function () {
    var password = document.getElementById("mdp");
    var passwordToggle = document.getElementById("toggle-password");
    if (!password || !passwordToggle) {
        return;
    }

    var eyeOpen = passwordToggle.querySelector(".eye-open");
    var eyeClosed = passwordToggle.querySelector(".eye-closed");

    passwordToggle.addEventListener("click", function () {
        var showPassword = password.type === "password";
        password.type = showPassword ? "text" : "password";
        passwordToggle.setAttribute(
            "aria-label",
            showPassword ? "Masquer le mot de passe" : "Afficher le mot de passe"
        );
        passwordToggle.setAttribute("aria-pressed", String(showPassword));
        if (eyeOpen) {
            eyeOpen.hidden = showPassword;
        }
        if (eyeClosed) {
            eyeClosed.hidden = !showPassword;
        }
    });
})();
