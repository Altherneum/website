(function () {
    "use strict";

    var output = document.getElementById("fastfetch-output");
    var source = document.getElementById("fastfetch-source");

    if (output === null || source === null) {
        return;
    }

    var sourceText = source.textContent;
    if (sourceText.charAt(0) === "\r") {
        sourceText = sourceText.slice(1);
    }
    if (sourceText.charAt(0) === "\n") {
        sourceText = sourceText.slice(1);
    }

    var lines = sourceText.split("\n");
    if (lines.length > 0 && lines[lines.length - 1] === "") {
        lines.pop();
    }

    var reducedMotion = false;
    if (window.matchMedia) {
        reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    }

    if (reducedMotion) {
        output.textContent = lines.join("\n");
        return;
    }

    var cursor = document.createElement("span");
    cursor.id = "fastfetch-cursor";
    cursor.setAttribute("aria-hidden", "true");
    output.appendChild(cursor);

    var lineIndex = 0;
    var lineDelay = 90;

    function appendLine(line) {
        output.insertBefore(document.createTextNode(line + "\n"), cursor);
    }

    function displayNextLine() {
        if (lineIndex >= lines.length) {
            return;
        }

        appendLine(lines[lineIndex]);
        lineIndex += 1;
        setTimeout(displayNextLine, lineDelay);
    }

    setTimeout(displayNextLine, 250);
})();
