class BananaApiService extends EventTarget {
    constructor(csrfToken, baseUrl = "../api/", timeoutMs = 10000) {
        super();
        this.csrfToken = csrfToken;
        this.baseUrl = baseUrl;
        this.timeoutMs = timeoutMs;
    }

    async request(path, options = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), this.timeoutMs);

        try {
            const res = await fetch(this.baseUrl + path, {
                credentials: "same-origin",
                signal: controller.signal,
                ...options,
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": this.csrfToken,
                    ...(options.headers || {}),
                },
            });
            const data = await res.json().catch(() => ({}));

            if (res.status === 401) {
                window.location.href = "login.php"; // session expired
            }
            if (!res.ok) {
                throw new Error(data.error || "Server error (" + res.status + ")");
            }
            return data;
        } catch (err) {
            if (err.name === "AbortError") {
                this.dispatchEvent(new CustomEvent("api:timeout", { detail: { path } }));
                throw new Error("The server took too long to answer. Please try again.");
            }
            throw err;
        } finally {
            clearTimeout(timer);
        }
    }

    getGame() {
        return this.request("game.php", { method: "GET" });
    }

    startGame(difficulty) {
        return this.request("game.php", { method: "POST", body: JSON.stringify({ difficulty }) });
    }

    getPuzzle() {
        return this.request("puzzle.php", { method: "GET" });
    }

    // demo mode only
    peekAnswer() {
        return this.request("answer.php", { method: "GET" });
    }

    checkAnswer(answer) {
        return this.request("answer.php", { method: "POST", body: JSON.stringify({ answer }) });
    }

    setPaused(paused) {
        return this.request("pause.php", { method: "POST", body: JSON.stringify({ paused }) });
    }

    saveScore() {
        return this.request("score.php", { method: "POST", body: "{}" });
    }
}
