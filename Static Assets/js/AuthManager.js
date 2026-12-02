const AuthManager = {
    rules: {
        email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || "Please enter a valid email.",
        password: (v) => v.length >= 6 || "Password must be at least 6 characters.",
        fullName: (v) => v.trim().length > 0 || "Please enter your name.",
        age: (v) => (Number.isInteger(Number(v)) && v >= 1 && v <= 120) || "Please enter a valid age.",
    },

    validate(form) {
        const mode = form.dataset.auth;
        const get = (name) => (form.elements[name] ? form.elements[name].value : "");
        const fields = mode === "register" ? ["fullName", "age", "email", "password"] : ["email"];

        for (const name of fields) {
            const result = this.rules[name](get(name));
            if (result !== true) return { field: name, message: result };
        }
        if (mode === "login" && get("password") === "") {
            return { field: "password", message: "Please enter your password." };
        }
        if (mode === "register" && get("password") !== get("confirmPassword")) {
            return { field: "confirmPassword", message: "Passwords do not match." };
        }
        return null;
    },

    init() {
        document.querySelectorAll("form[data-auth]").forEach((form) => {
            const errorBox = form.querySelector(".form-error");

            form.addEventListener("submit", (event) => {
                const error = this.validate(form);
                form.querySelectorAll(".invalid").forEach((el) => el.classList.remove("invalid"));
                errorBox.textContent = "";

                if (error) {
                    event.preventDefault(); // stop the form from being sent
                    errorBox.textContent = error.message;
                    form.elements[error.field].classList.add("invalid");
                    form.elements[error.field].focus();
                }
            });

            // clear the error as soon as the user types
            form.addEventListener("input", (event) => {
                event.target.classList.remove("invalid");
                errorBox.textContent = "";
            });
        });
    },
};

document.addEventListener("DOMContentLoaded", () => AuthManager.init());
