// Collecte des erreurs JavaScript de la page, affichées ensuite par
// /outils/debug : sans console (téléphone), c'est le seul moyen de savoir
// quel script a échoué.
// à supprimer plus tard, car juste pour débug un téléphone sans SVG color et theme
// du coup une fois fix supprimer ce script et sa balise dans open_graph.php
window.__jsErrors = [];
window.addEventListener("error", function (event) {
    if (typeof event.message === "string" && event.message !== "") {
        window.__jsErrors.push(event.message + " (" + event.filename + ":" + event.lineno + ")");
    }
});
