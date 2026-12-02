// background music toggle (music is off until the player clicks, browsers block autoplay)
document.addEventListener("DOMContentLoaded", function () {
    const music = document.getElementById("music");
    const mutebtn = document.getElementById("mutebtn");
    if (!music || !mutebtn) return;

    mutebtn.addEventListener("click", function () {
        const icon = mutebtn.querySelector("i");
        if (music.paused) {
            music.play().catch(() => {});
            icon.className = "bi bi-volume-up-fill";
        } else {
            music.pause();
            icon.className = "bi bi-volume-mute-fill";
        }
    });
});
