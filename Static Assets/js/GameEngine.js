class GameEngine extends EventTarget {
    constructor(steps) {
        super();
        this.steps = steps;
        this.state = "idle";
        this.monkeyX = 0;   // current (animated) position in steps
        this.targetX = 0;   // position the server told us
        this.score = 0;
        this.timeLeft = 0;
        this.won = false;
        this.lost = false;  // out of lives
        this.lives = 0;
        this.timer = null;
    }

    emit(name, detail = {}) {
        this.dispatchEvent(new CustomEvent(name, { detail }));
    }

    setState(state) {
        this.state = state;
        this.emit("state:changed", { state });
    }

    // game = state from the server (a new game, or the saved one after a refresh)
    start(game) {
        this.monkeyX = game.position;
        this.targetX = game.position;
        this.score = game.score;
        this.won = game.won;
        this.lost = game.lost;
        this.lives = game.lives;
        this.timeLeft = game.timeLeft;

        this.emit("monkey:moved", { x: this.monkeyX, dir: 1, arrived: true });
        this.emit("score:changed", { score: this.score });
        this.emit("lives:changed", { lives: this.lives });
        this.emit("time:changed", { timeLeft: this.timeLeft });

        // the game may have finished while the page was being reloaded
        if (game.won) return this.end(true, "win");
        if (game.lost) return this.end(false, "lives");
        if (game.timeLeft <= 0) return this.end(false, "time");
        if (game.paused) return this.setState("paused"); // timer stays stopped

        this.startTimer();
        this.setState("puzzle");
    }

    // a game can only be paused while a puzzle is waiting for an answer
    pause() {
        if (this.state !== "puzzle") return;
        clearInterval(this.timer);
        this.setState("paused");
    }

    // timeLeft comes from the server, which added the paused time to the deadline
    resume(timeLeft) {
        if (this.state !== "paused") return;
        this.timeLeft = timeLeft;
        this.emit("time:changed", { timeLeft });
        this.startTimer();
        this.setState("puzzle");
    }

    startTimer() {
        clearInterval(this.timer);
        this.timer = setInterval(() => {
            this.timeLeft = Math.max(0, this.timeLeft - 1);
            this.emit("time:changed", { timeLeft: this.timeLeft });
            if (this.timeLeft === 0) this.end(false, "time");
        }, 1000);
    }

    // called with the api/answer.php result: resumes the loop and moves the monkey
    resolvePuzzle(res) {
        if (this.state === "over") return;
        this.score = res.score;
        this.timeLeft = res.timeLeft; // stay in sync with the server clock
        this.won = res.won;
        this.lost = res.lost;
        this.lives = res.lives;
        this.emit("score:changed", { score: this.score });
        this.emit("lives:changed", { lives: this.lives });
        this.emit("time:changed", { timeLeft: this.timeLeft });
        this.moveTo(res.position);
    }

    moveTo(position) {
        this.targetX = position;
        this.setState("running");
        this.lastTime = null;
        requestAnimationFrame((t) => this.loop(t));
    }

    loop(time) {
        if (this.state !== "running") return; // stopped, e.g. time ran out

        const dt = this.lastTime === null ? 0 : Math.min((time - this.lastTime) / 1000, 0.05);
        this.lastTime = time;

        const speed = 1.5; // steps per second
        const diff = this.targetX - this.monkeyX;
        const dir = Math.sign(diff) || 1;

        if (Math.abs(diff) <= speed * dt) {
            this.monkeyX = this.targetX;
            this.emit("monkey:moved", { x: this.monkeyX, dir, arrived: true });

            if (this.won) this.end(true, "win");
            else if (this.lost) this.end(false, "lives");
            else this.setState("puzzle"); // next puzzle
            return;
        }

        this.monkeyX += dir * speed * dt;
        this.emit("monkey:moved", { x: this.monkeyX, dir });
        requestAnimationFrame((t) => this.loop(t));
    }

    // reason: "win", "time" (time ran out) or "lives" (no lives left)
    end(won, reason) {
        if (this.state === "over") return;
        clearInterval(this.timer);
        this.setState("over");
        this.emit("game:over", { won, reason });
    }
}
