(function () {
    var email = document.getElementById("email");
    var mdp = document.getElementById("mdp");
    var toggle = document.getElementById("toggle-mdp");
    var demo = document.getElementById("d");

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

    if (demo && email) {
        demo.addEventListener("click", function (event) {
            var target = event.target;
            if (!target || typeof target.closest !== "function") {
                return;
            }
            var btn = target.closest("button[data-email]");
            if (!btn) {
                return;
            }
            var demoEmail = btn.getAttribute("data-email");
            if (demoEmail) {
                email.value = demoEmail;
                if (mdp) {
                    mdp.focus();
                }
            }
        });
    }
})();
