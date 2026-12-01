// PetSmart storefront behaviour: theme toggle, mobile menu, small UI helpers.
(function () {
    "use strict";

    var root = document.documentElement;
    var wrapper = document.querySelector(".big-wrapper");

    // ---------------------------------------------------- dark / light ---
    function setTheme(theme) {
        root.classList.remove("light", "dark");
        root.classList.add(theme);
        try {
            localStorage.setItem("ps-theme", theme);
        } catch (e) { /* storage disabled */ }
    }

    document.querySelectorAll(".toggle-btn").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var next = root.classList.contains("dark") ? "light" : "dark";
            var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            if (document.startViewTransition && !reduce) {
                document.startViewTransition(function () { setTheme(next); });
            } else {
                setTheme(next);
            }
            btn.setAttribute("aria-pressed", next === "dark" ? "true" : "false");
        });
    });

    // ------------------------------------------------------ mobile menu ---
    var hamburger = document.querySelector(".hamburger-menu");
    var overlay = document.querySelector(".overlay");

    function closeMenu() {
        if (!wrapper) return;
        wrapper.classList.remove("active");
        if (hamburger) hamburger.setAttribute("aria-expanded", "false");
    }

    if (hamburger && wrapper) {
        hamburger.addEventListener("click", function () {
            var open = wrapper.classList.toggle("active");
            hamburger.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }
    if (overlay) overlay.addEventListener("click", closeMenu);
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") closeMenu();
    });

    // --------------------------------------------------- flash messages ---
    document.querySelectorAll(".alert .close").forEach(function (btn) {
        btn.addEventListener("click", function () {
            btn.closest(".alert").remove();
        });
    });

    // -------------------------------------------------- qty +/- buttons ---
    document.querySelectorAll(".qty").forEach(function (box) {
        var input = box.querySelector("input");
        box.querySelectorAll("button[data-step]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var step = parseInt(btn.getAttribute("data-step"), 10);
                var min = parseInt(input.min || "0", 10);
                var max = parseInt(input.max || "99", 10);
                var value = (parseInt(input.value, 10) || 0) + step;
                input.value = Math.min(max, Math.max(min, value));
                input.dispatchEvent(new Event("change", { bubbles: true }));
            });
        });
    });

    // Auto-submit forms marked data-autosubmit when a field changes.
    document.querySelectorAll("form[data-autosubmit]").forEach(function (form) {
        form.addEventListener("change", function () { form.submit(); });
    });

    // ------------------------------------------------ confirm dialogs ---
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!window.confirm(form.getAttribute("data-confirm"))) {
                e.preventDefault();
            }
        });
    });
})();
