var PREVIEW_PHONE_VIRTUAL_WIDTH = 1280;
var PREVIEW_PHONE_RATIO_HAUTEUR = 844 / 390;

document.addEventListener('DOMContentLoaded', function () {
    showPreviewPhoneInfos();
    updatePreviewPhone();
});

window.addEventListener('resize', function () {
    showPreviewPhoneInfos();
});

function showPreviewPhoneInfos() {
    setText('preview-phone-info-fenetre', window.innerWidth + ' x ' + window.innerHeight + ' px');
    setText('preview-phone-info-ecran', screen.width + ' x ' + screen.height + ' px');
    setText('preview-phone-info-ratio', String(window.devicePixelRatio));

    var echelle = getComputedStyle(document.documentElement).getPropertyValue('--echelle');
    setText('preview-phone-info-echelle', echelle.trim());

    var viewportMeta = document.querySelector('meta[name="viewport"]');
    if (viewportMeta === null) {
        setText('preview-phone-info-viewport', 'absent');
    }
    else {
        setText('preview-phone-info-viewport', viewportMeta.getAttribute('content'));
    }
}

function setText(elementId, text) {
    var element = document.getElementById(elementId);
    if (element === null) {
        return;
    }
    element.textContent = text;
}

function updatePreviewPhone() {
    var largeurSelect = document.getElementById('preview-phone-largeur');
    if (largeurSelect === null) {
        return;
    }

    var largeur = parseInt(largeurSelect.value, 10);
    if (isNaN(largeur) === true || largeur <= 0) {
        largeur = 390;
    }
    var hauteur = Math.round(largeur * PREVIEW_PHONE_RATIO_HAUTEUR);

    updatePreviewPhoneCadre('preview-phone-cadre-avant', largeur, hauteur, false);
    updatePreviewPhoneCadre('preview-phone-cadre-1280', largeur, hauteur, true);
}

function updatePreviewPhoneCadre(cadreId, largeur, hauteur, reduire) {
    var cadre = document.getElementById(cadreId);
    if (cadre === null) {
        return;
    }

    cadre.style.width = largeur + 'px';
    cadre.style.height = hauteur + 'px';

    var iframe = cadre.querySelector('iframe');
    if (iframe === null) {
        return;
    }

    if (reduire === true) {
        var echelle = largeur / PREVIEW_PHONE_VIRTUAL_WIDTH;
        iframe.style.width = PREVIEW_PHONE_VIRTUAL_WIDTH + 'px';
        iframe.style.height = Math.ceil(hauteur / echelle) + 'px';
        iframe.style.transform = 'scale(' + echelle + ')';
    }
    else {
        iframe.style.width = largeur + 'px';
        iframe.style.height = hauteur + 'px';
        iframe.style.transform = 'none';
    }
}

var previewPhoneLargeurSelect = document.getElementById('preview-phone-largeur');
if (previewPhoneLargeurSelect !== null) {
    previewPhoneLargeurSelect.addEventListener('change', function () {
        updatePreviewPhone();
    });
}
