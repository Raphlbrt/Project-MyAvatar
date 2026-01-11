export function showFlashMessage(type, message) {
    const container = document.getElementById('flashes-container');
    const flash = document.createElement('div');
    flash.className = `flash ${type}`;
    flash.textContent = message;
    container.appendChild(flash);

    setTimeout(() => flash.remove(), 5000);
}