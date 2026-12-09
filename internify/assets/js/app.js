// Confirmation before any form that has data-confirm="message" is submitted
// (used for all DELETE buttons).
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// Any button with the data-print attribute prints the current page (hidden parts are set in style.css @media print).
document.addEventListener('click', function (event) {
    var btn = event.target.closest('[data-print]');
    if (btn) {
        event.preventDefault();
        window.print();
    }
});
