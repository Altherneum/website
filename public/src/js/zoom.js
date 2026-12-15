(function () {
    var LARGEUR_MINIMALE = 1580;
    var CLE_STOCKAGE_DPR = 'zoom-dpr-base';

    function lireDprBase() {
        var dprActuel = window.devicePixelRatio || 1;
        try {
            var dprStocke = window.sessionStorage.getItem(CLE_STOCKAGE_DPR);
            if (dprStocke !== null && parseFloat(dprStocke) > 0) {
                return parseFloat(dprStocke);
            }
            window.sessionStorage.setItem(CLE_STOCKAGE_DPR, String(dprActuel));
        } catch (error) {
            return dprActuel;
        }
        return dprActuel;
    }

    var dprBase = lireDprBase();

    function calculerEchelle() {
        var largeur = document.documentElement.clientWidth;

        if (largeur >= LARGEUR_MINIMALE) {
            return 1;
        }

        var dprActuel = window.devicePixelRatio || 1;
        var facteurZoomNavigateur = dprActuel / dprBase;
        var largeurSansZoomNavigateur = largeur * facteurZoomNavigateur;

        if (largeurSansZoomNavigateur < LARGEUR_MINIMALE) {
            return largeurSansZoomNavigateur / LARGEUR_MINIMALE;
        }
        return 1;
    }

    function appliquerEchelle() {
        var echelle = calculerEchelle();
        var racine = document.documentElement;

        racine.style.setProperty('--echelle', String(echelle));
        racine.style.zoom = String(echelle);
    }

    appliquerEchelle();
    window.addEventListener('resize', appliquerEchelle);
    document.addEventListener('DOMContentLoaded', appliquerEchelle);
    window.addEventListener('load', appliquerEchelle);
})();
