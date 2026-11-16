/** Adjia - accessibilite clavier de l'affichage du mot de passe. */
(function () {
    "use strict";
    document.addEventListener("keydown", function (e) {
        var t = e.target;
        if (t && t.classList && t.classList.contains("toggle-pass") && (e.key === "Enter" || e.key === " ")) {
            e.preventDefault();
            t.click();
        }
    });
})();
