// main.js - connects the modules on the game page.
document.addEventListener("DOMContentLoaded", async () => {
    const root = document.getElementById("game");
    const difficulty = root.dataset.difficulty;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const overlayBtn = document.getElementById("overlayBtn");
    const overlayText = document.getElementById("overlayText");

    const api = new BananaApiService(csrf);
    let engine = null;
    let ui = null;

    function run(game) {
        if (!engine) {
            engine = new GameEngine(game.settings.steps);
            ui = new UIController({ engine, api, difficulty, settings: game.settings });
        }
        engine.start(game);
    }

    // the same button is "Start", "Resume" and "Play again"
    overlayBtn.addEventListener("click", async () => {
        if (engine && engine.state === "paused") return ui.togglePause();
        overlayBtn.disabled = true;
        try {
            run(await api.startGame(difficulty));
        } catch (err) {
            overlayText.textContent = "Could not start the game: " + err.message;
        } finally {
            overlayBtn.disabled = false;
        }
    });

    // page refresh: continue the game saved on the server instead of starting again
    try {
        const saved = await api.getGame();
        if (saved.active && saved.difficulty === difficulty) {
            run(saved);
        } else if (saved.active) {
            overlayText.insertAdjacentHTML("beforeend",
                `<br><small>You have an unfinished <b>${saved.settings.label}</b> game. Starting this one will end it.</small>`);
        }
    } catch (err) {
        overlayText.textContent = "Could not load your game: " + err.message;
    }
});
