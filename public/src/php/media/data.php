<?php
// Acces aux donnees media : chemins, lecture JSON, reglages et petits outils
// de texte. Toutes les fonctions sont globales pour rester simples a inclure.

// Chemin d'un fichier de donnees (music.json, video.json, films.json, links.json).
function mediaDataPath($name) {
    return __DIR__ . '/../../data/' . $name . '.json';
}

// Lit un reglage booleen stocke en cookie. Retourne $default si absent/invalide.
function mediaSettingBool($name, $default) {
    if (!isset($_COOKIE[$name])) {
        return $default;
    }

    $value = (string) $_COOKIE[$name];
    if ($value === 'true') {
        return true;
    }
    if ($value === 'false') {
        return false;
    }

    return $default;
}

// Lit le nombre de videos par Auto Mix (cookie PlayListVideoAmount).
// Borne entre 1 et 50 pour eviter une page vide ou trop lourde.
function mediaSettingAmount() {
    $default = 20;
    if (!isset($_COOKIE['PlayListVideoAmount'])) {
        return $default;
    }

    $value = (int) $_COOKIE['PlayListVideoAmount'];
    if ($value < 1) {
        return $default;
    }
    if ($value > 50) {
        return 50;
    }

    return $value;
}

// Charge un fichier JSON une seule fois par requete (cache statique).
// Retourne toujours un tableau, meme si le fichier est absent ou invalide.
function mediaLoad($name) {
    static $cache = [];

    if (array_key_exists($name, $cache)) {
        return $cache[$name];
    }

    $path = mediaDataPath($name);
    if (!file_exists($path)) {
        $cache[$name] = [];
        return $cache[$name];
    }

    $content = file_get_contents($path);
    $data = json_decode($content, true);

    if (!is_array($data)) {
        $data = [];
    }

    $cache[$name] = $data;
    return $cache[$name];
}

// Echappe une valeur pour l'inserer dans du HTML (attributs compris).
function mediaHtml($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Minuscule approximative : la table remplace les majuscules accentuees,
// car mbstring n'est pas garanti sur toutes les installations.
function mediaLower($value) {
    $value = (string) $value;

    $from = ['À', 'Á', 'Â', 'Ã', 'Ä', 'Å', 'Æ', 'Ç', 'È', 'É', 'Ê', 'Ë', 'Ì', 'Í', 'Î', 'Ï', 'Ð', 'Ñ', 'Ò', 'Ó', 'Ô', 'Õ', 'Ö', 'Ø', 'Ù', 'Ú', 'Û', 'Ü', 'Ý', 'Þ', 'Œ', 'ß'];
    $to = ['à', 'á', 'â', 'ã', 'ä', 'å', 'æ', 'ç', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ð', 'ñ', 'ò', 'ó', 'ô', 'õ', 'ö', 'ø', 'ù', 'ú', 'û', 'ü', 'ý', 'þ', 'œ', 'ß'];
    $value = str_replace($from, $to, $value);

    return strtolower($value);
}

// Recherche insensible a la casse et aux accents.
function mediaContains($haystack, $needle) {
    if ($needle === '') {
        return true;
    }
    return strpos(mediaLower($haystack), mediaLower($needle)) !== false;
}
