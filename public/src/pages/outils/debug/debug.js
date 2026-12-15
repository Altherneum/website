// Page de diagnostic sans console : tout est affiché à l'écran pour pouvoir
// vérifier un téléphone où les outils de développement ne sont pas accessibles.
// Les fonctions sont préfixées "debug" pour ne pas dépendre de theme.js, qui
// peut justement être le script en panne.

document.addEventListener('DOMContentLoaded', function () {
    debugAfficherDiagnostic();

    var bouton = document.getElementById('debug-recharger');
    if (bouton !== null) {
        bouton.addEventListener('click', function () {
            debugAfficherDiagnostic();
        });
    }
});

function debugLireStockage(nom) {
    try {
        var valeur = localStorage.getItem(nom);
        if (valeur === null) {
            return '(vide)';
        }
        return valeur;
    }
    catch (error) {
        return 'illisible';
    }
}

function debugTesterStockage() {
    try {
        localStorage.setItem('debug-storage-test', 'ok');
        var relecture = localStorage.getItem('debug-storage-test');
        localStorage.removeItem('debug-storage-test');

        if (relecture === 'ok') {
            return 'accessible';
        }
        return 'écriture sans relecture';
    }
    catch (error) {
        return 'refusé (' + error.name + ')';
    }
}

function debugFiltreSvg() {
    var icone = document.querySelector('.svg');
    if (icone === null) {
        return 'aucune icône .svg sur cette page';
    }
    return getComputedStyle(icone).filter;
}

function debugValeurCalculee(element, propriete) {
    if (element === null) {
        return '(élément absent)';
    }
    return getComputedStyle(element).getPropertyValue(propriete).trim();
}

function debugValeurVariable(nom) {
    var valeur = debugValeurCalculee(document.documentElement, nom);
    if (valeur === '') {
        return '(vide)';
    }
    return valeur;
}

function debugOuiNon(valeur) {
    if (valeur === true) {
        return 'oui';
    }
    return 'non';
}

function debugElementTexte() {
    // Le body n'a pas de couleur de texte propre : on lit un vrai élément de
    // contenu (un titre de l'article), comme le fait le CSS du site.
    var titre = document.querySelector('#contentArticle h1');
    if (titre === null) {
        return document.body;
    }
    return titre;
}

function debugAjouterLigne(nom, valeur, etat) {
    var liste = document.getElementById('debug-liste');
    if (liste === null) {
        return;
    }

    var ligne = document.createElement('div');
    ligne.className = 'debug-ligne';

    var nomElement = document.createElement('span');
    nomElement.className = 'debug-nom';
    nomElement.textContent = nom;

    var valeurElement = document.createElement('span');
    valeurElement.className = 'debug-valeur';
    if (etat === 'ok') {
        valeurElement.className = 'debug-valeur debug-ok';
    }
    else if (etat === 'ko') {
        valeurElement.className = 'debug-valeur debug-ko';
    }
    valeurElement.textContent = valeur;

    ligne.appendChild(nomElement);
    ligne.appendChild(valeurElement);
    liste.appendChild(ligne);
}

function debugAfficherVerdict() {
    var zone = document.getElementById('debug-verdict');
    if (zone === null) {
        return;
    }

    var classeHtml = document.documentElement.className;
    var themeCharge = (typeof setTheme === 'function');
    var filtre = debugFiltreSvg();

    if (classeHtml === '') {
        zone.className = 'debug-ko';
        zone.textContent = "Problème : la classe de thème n'est pas posée sur <html>. C'est la cause des SVG noirs, de la grille absente et du thème clair inopérant : theme.js ne s'exécute pas jusqu'au bout.";
        return;
    }

    if (themeCharge === false) {
        zone.className = 'debug-ko';
        zone.textContent = "Problème : la classe de thème vaut « " + classeHtml + " » mais theme.js n'est pas chargé, le bouton de thème ne fera rien.";
        return;
    }

    if (classeHtml === 'light' && filtre === 'none') {
        zone.className = 'debug-ok';
        zone.textContent = "Normal : thème clair, les SVG restent noirs et ne sont pas inversés.";
        return;
    }

    if (filtre === 'none') {
        zone.className = 'debug-ko';
        zone.textContent = "Problème : la classe « " + classeHtml + " » est posée mais le filtre SVG calculé vaut none, les SVG restent noirs.";
        return;
    }

    zone.className = 'debug-ok';
    zone.textContent = "Thème appliqué correctement (classe « " + classeHtml + " », filtre SVG : " + filtre + ").";
}

function debugAfficherErreurs() {
    var zone = document.getElementById('debug-erreurs');
    if (zone === null) {
        return;
    }
    zone.textContent = '';

    if (typeof window.__jsErrors === 'undefined') {
        zone.textContent = "Collecteur absent : la page a été chargée depuis un cache plus ancien que le site actuel.";
        return;
    }

    if (window.__jsErrors.length === 0) {
        zone.textContent = "Aucune erreur JavaScript enregistrée sur cette page.";
        return;
    }

    var index;
    for (index = 0; index < window.__jsErrors.length; index++) {
        var paragraphe = document.createElement('p');
        paragraphe.textContent = window.__jsErrors[index];
        zone.appendChild(paragraphe);
    }
}

function debugAfficherListe() {
    var liste = document.getElementById('debug-liste');
    if (liste === null) {
        return;
    }
    liste.textContent = '';

    var classeHtml = document.documentElement.className;
    var etatClasse = 'ok';
    if (classeHtml === '') {
        classeHtml = '(vide)';
        etatClasse = 'ko';
    }
    debugAjouterLigne('Classe de <html>', classeHtml, etatClasse);

    var etatThemeJs = 'ok';
    if (typeof setTheme !== 'function') {
        etatThemeJs = 'ko';
    }
    debugAjouterLigne('Fichier theme.js chargé', debugOuiNon(typeof setTheme === 'function'), etatThemeJs);

    var stockage = debugTesterStockage();
    var etatStockage = 'ko';
    if (stockage === 'accessible') {
        etatStockage = 'ok';
    }
    debugAjouterLigne('Stockage local', stockage, etatStockage);

    debugAjouterLigne('Thème enregistré', debugLireStockage('theme'), '');
    debugAjouterLigne('Grille de fond enregistrée', debugLireStockage('BackgroundGride'), '');
    debugAjouterLigne('Grille de fond appliquée', debugOuiNon(document.body.classList.contains('gride')), '');
    debugAjouterLigne('Transparence activée', debugLireStockage('ThemeTransparent'), '');
    debugAjouterLigne('Puissance de transparence', debugLireStockage('TransparencyPower'), '');

    debugAjouterLigne('Variable --background-color', debugValeurVariable('--background-color'), '');
    debugAjouterLigne('Variable --text-color', debugValeurVariable('--text-color'), '');
    debugAjouterLigne('Fond du body', debugValeurCalculee(document.body, 'background-color'), '');
    debugAjouterLigne('Couleur du texte', debugValeurCalculee(debugElementTexte(), 'color'), '');
    debugAjouterLigne('Style en ligne de <html>', document.documentElement.style.cssText, '');

    var filtre = debugFiltreSvg();
    var etatFiltre = '';
    if (classeHtml !== 'light' && classeHtml !== '(vide)' && filtre === 'none') {
        etatFiltre = 'ko';
    }
    if (filtre !== 'none' && filtre !== 'aucune icône .svg sur cette page') {
        etatFiltre = 'ok';
    }
    debugAjouterLigne('Filtre calculé sur une icône .svg', filtre, etatFiltre);

    var filtreSupporte = 'non';
    var etatFiltreSupporte = 'ko';
    if (typeof CSS !== 'undefined' && CSS.supports('filter', 'invert(1)') === true) {
        filtreSupporte = 'oui';
        etatFiltreSupporte = 'ok';
    }
    debugAjouterLigne('CSS filter supporté', filtreSupporte, etatFiltreSupporte);

    var matchMediaPresent = 'non';
    if (typeof window.matchMedia === 'function') {
        matchMediaPresent = 'oui';
    }
    debugAjouterLigne('matchMedia disponible', matchMediaPresent, '');

    var systemeSombre = 'indisponible';
    if (typeof window.matchMedia === 'function') {
        systemeSombre = debugOuiNon(window.matchMedia('(prefers-color-scheme: dark)').matches);
    }
    debugAjouterLigne('Préférence système : sombre', systemeSombre, '');

    var viewport = document.querySelector('meta[name="viewport"]');
    var contenuViewport = 'absent';
    if (viewport !== null) {
        contenuViewport = viewport.getAttribute('content');
    }
    debugAjouterLigne('Meta viewport', contenuViewport, '');

    debugAjouterLigne('Fenêtre', window.innerWidth + ' x ' + window.innerHeight + ' px', '');
    debugAjouterLigne('Écran', screen.width + ' x ' + screen.height + ' px', '');
    debugAjouterLigne('Ratio de pixels', String(window.devicePixelRatio), '');
    debugAjouterLigne('Largeur de <html>', document.documentElement.clientWidth + ' px', '');
    debugAjouterLigne('Mode de rendu', document.compatMode, '');

    debugAjouterLigne('Cookies activés', debugOuiNon(navigator.cookieEnabled), '');
    debugAjouterLigne('Contexte sécurisé (HTTPS)', debugOuiNon(window.isSecureContext), '');
    debugAjouterLigne('Langue', navigator.language, '');
    debugAjouterLigne('User agent', navigator.userAgent, '');
}

function debugAfficherDiagnostic() {
    debugAfficherVerdict();
    debugAfficherListe();
    debugAfficherErreurs();
}
