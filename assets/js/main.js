
function updateClock() {
    const now = new Date();

    const clockElement = document.getElementById("clock");

    if (clockElement) {
        clockElement.textContent = now.toLocaleTimeString('fa-IR', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
    }
}

function updateDate() {
    const now = new Date();

    const dateElement = document.getElementById("current-date");

    if (dateElement) {
        dateElement.textContent = now.toLocaleDateString('fa-IR', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
}

updateDate();
updateClock();

setInterval(updateClock, 1000);
