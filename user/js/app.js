// Sliding sign-in / sign-up panels.
(function () {
    "use strict";
    var container = document.querySelector(".container");
    var signInBtn = document.querySelector("#sign-in-btn");
    var signUpBtn = document.querySelector("#sign-up-btn");
    var signInForm = document.querySelector(".sign-in-form");
    var signUpForm = document.querySelector(".sign-up-form");

    function show(register) {
        container.classList.toggle("sign-up-mode", register);
        // Keep the hidden form out of the tab order / accessibility tree.
        if (signInForm) signInForm.inert = register;
        if (signUpForm) signUpForm.inert = !register;
        var url = new URL(window.location.href);
        if (register) {
            url.searchParams.set("mode", "register");
        } else {
            url.searchParams.delete("mode");
        }
        history.replaceState(null, "", url);
        var target = register ? signUpForm : signInForm;
        var first = target && target.querySelector("input:not([type=hidden])");
        if (first) setTimeout(function () { first.focus(); }, 900);
    }

    if (signUpBtn) signUpBtn.addEventListener("click", function () { show(true); });
    if (signInBtn) signInBtn.addEventListener("click", function () { show(false); });
})();
