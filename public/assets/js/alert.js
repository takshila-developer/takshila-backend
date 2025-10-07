function showCustomConfirm(message, callback) {
    document.getElementById("action-alert-content").innerText = message;
    document.getElementById("action-alert").style.display = "flex";

    // Handle Yes Button Click
    document.getElementById("action-alert-yes").onclick = function () {
        document.getElementById("action-alert").style.display = "none";
        callback(true); // Perform the action
    };

    // Handle No Button Click
    document.getElementById("action-alert-no").onclick = function () {
        document.getElementById("action-alert").style.display = "none";
        callback(false); // Cancel the action
    };
}

function showMessage(message, callback) {
    document.getElementById("message-alert-content").innerText = message;
    document.getElementById("message-alert").style.display = "flex";

    // Handle No Button Click
    document.getElementById("message-alert-close").onclick = function () {
        document.getElementById("message-alert").style.display = "none";
        callback(false); // Cancel the action
    };
}
