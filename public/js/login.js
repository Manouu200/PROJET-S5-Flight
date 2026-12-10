(function () {
    var mdp = document.getElementById("mdp");
    var toggle = document.getElementById("toggle-mdp");

    if (mdp && toggle) {
        var eyeOpen = toggle.querySelector(".eye-open");
        var eyeClosed = toggle.querySelector(".eye-closed");

        toggle.addEventListener("click", function () {
            var afficher = mdp.type === "password";
            mdp.type = afficher ? "text" : "password";
            toggle.setAttribute("aria-pressed", afficher ? "true" : "false");
            toggle.setAttribute("aria-label", afficher ? "Masquer le mot de passe" : "Afficher le mot de passe");
            toggle.setAttribute("title", afficher ? "Masquer le mot de passe" : "Afficher le mot de passe");
            if (eyeOpen) {
                eyeOpen.hidden = afficher;
            }
            if (eyeClosed) {
                eyeClosed.hidden = !afficher;
            }
        });
    }

})();
