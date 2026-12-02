// UIController - HUD, track, puzzle card, overlays and sounds. It only reacts to GameEngine events.
class UIController {
    constructor({ engine, api, difficulty, settings }) {
        this.engine = engine;
        this.api = api;
        this.difficulty = difficulty;
        this.settings = settings;
        this.sfxOn = true;
        this.hud = { score: 0, timeLeft: settings.time, position: 0, lives: settings.lives };

        this.$ = (id) => document.getElementById(id);
        this.sounds = {
            correct: new Audio("../Static Assets/assets/audio/correct.mp3"),
            wrong: new Audio("../Static Assets/assets/audio/incorrect.mp3"),
            win: new Audio("../Static Assets/assets/audio/levelComplete.mp3"),
            lose: new Audio("../Static Assets/assets/audio/timesUp.mp3"),
        };

        this.buildTrack();
        this.listenToEngine();
        this.listenToDom();
        this.renderTopBar();
    }

    play(name) {
        if (!this.sfxOn) return;
        const s = this.sounds[name];
        s.currentTime = 0;
        s.play().catch(() => {});
    }

    renderTopBar() {
        const h = this.hud;
        const low = h.timeLeft <= 15 ? "low" : "";
        // full hearts = lives left, black hearts = lives lost
        const hearts = '<i class="bi bi-heart-fill"></i>'.repeat(Math.max(0, h.lives)) +
            '<i class="bi bi-heart"></i>'.repeat(Math.max(0, this.settings.lives - h.lives));
        this.$("hud").innerHTML = `
            <span class="chip level-${this.difficulty}">${this.settings.label}</span>
            <span class="chip"><i class="bi bi-star-fill"></i> Score ${h.score}</span>
            <span class="chip time ${low}"><i class="bi bi-stopwatch-fill"></i> ${h.timeLeft}s</span>
            <span class="chip"><i class="bi bi-flag-fill"></i> Step ${h.position} / ${this.settings.steps}</span>
            <span class="chip hearts" title="Lives">${hearts}</span>
            <span class="hud-actions">
                <button type="button" class="icon-btn" data-action="pause" title="Pause (P)">
                    <i class="bi ${this.engine.state === "paused" ? "bi-play-fill" : "bi-pause-fill"}"></i>
                </button>
                <button type="button" class="icon-btn" data-action="sfx" title="Sound effects">
                    <i class="bi ${this.sfxOn ? "bi-bell-fill" : "bi-bell-slash-fill"}"></i>
                </button>
            </span>`;
    }

    // centre of each step: from 8% to 80% of the track width (the bananas sit at 91%)
    leftFor(x) {
        return 8 + (x / this.settings.steps) * 72;
    }

    buildTrack() {
        const stones = this.$("stones");
        stones.innerHTML = "";
        for (let i = 0; i <= this.settings.steps; i++) {
            const stone = document.createElement("span");
            stone.className = "stone";
            stone.style.left = this.leftFor(i) + "%";
            stones.appendChild(stone);
        }
    }

    listenToEngine() {
        const e = this.engine;

        e.addEventListener("time:changed", (ev) => {
            this.hud.timeLeft = ev.detail.timeLeft;
            this.renderTopBar();
        });
        e.addEventListener("lives:changed", (ev) => {
            this.hud.lives = ev.detail.lives;
            this.renderTopBar();
        });
        e.addEventListener("score:changed", (ev) => {
            this.hud.score = ev.detail.score;
            this.renderTopBar();
        });
        e.addEventListener("monkey:moved", (ev) => {
            const monkey = this.$("monkey");
            monkey.style.left = this.leftFor(ev.detail.x) + "%";
            monkey.classList.toggle("back", ev.detail.dir < 0);   // face backwards when pushed back
            monkey.classList.toggle("walking", !ev.detail.arrived);
            if (ev.detail.arrived) {
                this.hud.position = Math.round(ev.detail.x);
                this.renderTopBar();
            }
        });
        e.addEventListener("state:changed", (ev) => {
            const state = ev.detail.state;
            this.$("game").classList.toggle("is-paused", state === "paused"); // hides the puzzle
            this.renderTopBar();
            if (state === "puzzle") this.loadPuzzle();
            if (state === "puzzle" || state === "running") this.hideOverlay();
            if (state === "paused") {
                this.setPadEnabled(false);
                this.showOverlay('<i class="bi bi-pause-circle-fill"></i>', "Paused",
                    "The timer is stopped. Press <b>Resume</b> or <b>P</b> to continue.", "Resume");
            }
        });
        e.addEventListener("game:over", (ev) => this.gameOver(ev.detail.won, ev.detail.reason));

        this.api.addEventListener("api:timeout", () => this.setFeedback("The server is slow right now.", "bad"));
    }

    listenToDom() {
        this.$("hud").addEventListener("click", (ev) => {
            if (ev.target.closest("[data-action=pause]")) this.togglePause();
            if (ev.target.closest("[data-action=sfx]")) {
                this.sfxOn = !this.sfxOn;
                this.renderTopBar();
            }
        });

        // P or Esc pauses / resumes
        document.addEventListener("keydown", (ev) => {
            if (ev.key === "p" || ev.key === "P" || ev.key === "Escape") this.togglePause();
        });

        // pause automatically when the player switches to another tab
        // (waits a moment, because a page refresh also hides the page for an instant)
        document.addEventListener("visibilitychange", () => {
            if (!document.hidden) return;
            setTimeout(() => {
                if (document.hidden && this.engine.state === "puzzle") this.togglePause();
            }, 500);
        });

        this.$("numPad").addEventListener("click", (ev) => {
            const btn = ev.target.closest("[data-num]");
            if (btn && !btn.disabled) this.submitAnswer(Number(btn.dataset.num), btn);
        });

        // or press 0-9 on the keyboard
        document.addEventListener("keydown", (ev) => {
            if (!/^[0-9]$/.test(ev.key)) return;
            const btn = this.$("numPad").querySelector(`[data-num="${ev.key}"]`);
            if (!btn.disabled) this.submitAnswer(Number(ev.key), btn);
        });

        this.$("retryPuzzle").addEventListener("click", () => this.loadPuzzle());
    }

    // the server stops (or restarts) the clock, then the engine changes state
    async togglePause() {
        const state = this.engine.state;
        if ((state !== "puzzle" && state !== "paused") || this.pausing) return;
        this.pausing = true;
        try {
            const game = await this.api.setPaused(state === "puzzle");
            if (state === "puzzle") this.engine.pause();
            else this.engine.resume(game.timeLeft);
        } catch (err) {
            if (/time/i.test(err.message)) this.engine.end(false, "time");
        } finally {
            this.pausing = false;
        }
    }

    async loadPuzzle() {
        this.$("puzzleImage").classList.add("hidden");
        this.$("puzzleLoader").classList.remove("hidden");
        this.$("retryPuzzle").classList.add("hidden");
        this.setPadEnabled(false);
        this.setFeedback("Loading puzzle from the Banana API…");

        try {
            const data = await this.api.getPuzzle();
            const img = this.$("puzzleImage");
            img.onload = () => {
                this.$("puzzleLoader").classList.add("hidden");
                img.classList.remove("hidden");
                this.setPadEnabled(true);
                this.setFeedback("");
            };
            img.onerror = () => this.puzzleFailed("Could not load the puzzle image.");
            img.src = data.image;

            // demo mode: shows the answer in the Network tab
            if (data.showAnswer) this.api.peekAnswer().catch(() => {});
        } catch (err) {
            this.puzzleFailed(err.message);
        }
    }

    puzzleFailed(message) {
        if (this.engine.state === "over") return;
        this.$("puzzleLoader").classList.add("hidden");
        this.setFeedback(message, "bad");
        this.$("retryPuzzle").classList.remove("hidden");
    }

    setPadEnabled(on) {
        this.$("numPad").querySelectorAll(".num-btn").forEach((b) => {
            b.disabled = !on;
            if (on) b.classList.remove("picked", "good", "bad");
        });
    }

    async submitAnswer(value, btn) {
        if (this.engine.state !== "puzzle") return;
        this.setPadEnabled(false);
        btn.classList.add("picked");

        try {
            const res = await this.api.checkAnswer(value);
            btn.classList.add(res.correct ? "good" : "bad");
            if (res.correct) {
                this.play("correct");
                this.setFeedback("Correct! The monkey moves forward.", "good");
            } else {
                this.play("wrong");
                this.setFeedback(res.lost ? "Wrong! No lives left." : "Wrong! The monkey goes back and you lose a life.", "bad");
            }
            setTimeout(() => this.engine.resolvePuzzle(res), 700);
        } catch (err) {
            this.setFeedback(err.message, "bad");
            if (/time/i.test(err.message)) this.engine.end(false, "time");
            else this.setPadEnabled(true);
        }
    }

    setFeedback(text, type = "") {
        const fb = this.$("feedback");
        fb.textContent = text;
        fb.className = type;
    }

    showOverlay(icon, title, html, buttonText, showLeaderboard = false) {
        this.$("overlayIcon").innerHTML = icon;
        this.$("overlayTitle").textContent = title;
        this.$("overlayText").innerHTML = html;
        this.$("overlayBtn").textContent = buttonText;
        this.$("overlayBtn").disabled = false;
        this.$("overlayLeaderboard").classList.toggle("hidden", !showLeaderboard);
        this.$("overlay").classList.remove("hidden");
    }

    hideOverlay() {
        this.$("overlay").classList.add("hidden");
    }

    async gameOver(won, reason) {
        const endings = {
            win: ['<img src="../Static Assets/assets/images/bananas.svg" alt="">', "You got the bananas!"],
            time: ['<i class="bi bi-alarm-fill"></i>', "Time's up!"],
            lives: ['<i class="bi bi-heartbreak-fill"></i>', "Out of lives!"],
        };
        const [icon, title] = endings[reason] || endings.time;

        this.setPadEnabled(false);
        this.play(won ? "win" : "lose");
        this.showOverlay(icon, title, "Saving your score…", "Play again");
        this.$("overlayBtn").disabled = true;

        try {
            const res = await this.api.saveScore();
            const bonus = res.won ? `<br>Time bonus: <b>+${res.timeBonus}</b>` : "";
            this.showOverlay(
                icon,
                title,
                `Correct answers: <b>${res.correct}</b>${bonus}<br>Final score: <b class="final-score">${res.score}</b>`,
                "Play again",
                true
            );
        } catch (err) {
            this.showOverlay('<i class="bi bi-exclamation-triangle-fill"></i>', "Game over", "Score could not be saved: " + err.message, "Play again", true);
        }
    }
}
