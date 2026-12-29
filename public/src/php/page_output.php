<?php
// Tampon de sortie de la page : permet de mesurer le poids total du HTML
// et de l'envoyer au navigateur a des moments precis (ex : apres le header)
// sans fermer le tampon, pour que les pages lourdes restent interactives.

// Demarre le tampon et remet le compteur d'octets a zero.
function pageOutputStart() {
    ob_start();
    $GLOBALS['pageOutputBytes'] = 0;
}

// Envoie le contenu deja mis en tampon au navigateur sans fermer le tampon.
// A appeler explicitement quand on veut que le navigateur recoive le HTML
// deja genere (il n'y a pas de seuil de taille automatique).
function pageOutputFlush() {
    // Verifie qu'un tampon est bien actif avant ob_flush() (evite une notice).
    // Ce n'est pas une condition de declenchement : si cette fonction est
    // appelee et qu'un tampon existe, le contenu part tout de suite.
    if (ob_get_level() > 0) {
        // memorise la taille du contenu deja envoye pour le poids total du footer.
        $bufferLength = ob_get_length();
        if ($bufferLength !== false) {
            $GLOBALS['pageOutputBytes'] += $bufferLength;
        }
        // envoie le tampon PHP vers la couche suivante sans appeler ob_end_flush().
        ob_flush();
    }
    // pousse le contenu jusqu'au navigateur.
    flush();
}

// Poids total du HTML produit jusqu'ici (partie deja envoyee + tampon actuel).
function pageOutputLength() {
    $length = 0;
    if (isset($GLOBALS['pageOutputBytes'])) {
        $length = $GLOBALS['pageOutputBytes'];
    }
    if (ob_get_level() > 0) {
        $bufferLength = ob_get_length();
        if ($bufferLength !== false) {
            $length += $bufferLength;
        }
    }
    return $length;
}
