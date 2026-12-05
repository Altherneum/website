<?php
// Rendu des pages : boutons de filtre, page musique/video et page films.

// Boutons de filtre : d'abord les statuts presents, puis les categories.
function mediaRenderMenuButtons($videoType) {
    $categories = mediaCategories($videoType);
    $statuses = mediaStatusCategories($videoType);
    $html = '';

    foreach ($statuses as $status) {
        $emoji = mediaEmoji($videoType, $status);
        $html .= '<button id="' . mediaHtml($status) . '" onclick="show(\'' . mediaHtml($status) . '\');">';
        $html .= '<p>' . mediaHtml($emoji . ' ' . $status) . '</p>';
        $html .= '</button>';
    }

    foreach ($categories as $category) {
        $emoji = mediaEmoji($videoType, $category);
        $html .= '<button id="' . mediaHtml($category) . '" onclick="show(\'' . mediaHtml($category) . '\');">';
        $html .= '<p>' . mediaHtml($emoji . ' ' . $category) . '</p>';
        $html .= '</button>';
    }

    return $html;
}

// Page musique ou video : liste complete, ou une seule video via ?videoid=.
function mediaRenderMediaPage($videoType) {
    $entries = mediaLoad($videoType);

    $videoID = '';
    if (isset($_GET['videoid'])) {
        $videoID = (string) $_GET['videoid'];
    }

    $mediaIsSingle = false;
    if ($videoID !== '') {
        $mediaIsSingle = true;
    }

    if ($mediaIsSingle === true) {
        // Vue unique : on cherche l'entree correspondante.
        $matchingEntry = null;
        foreach ($entries as $entry) {
            if (isset($entry['videoID']) && (string) $entry['videoID'] === $videoID) {
                $matchingEntry = $entry;
                break;
            }
        }

        if ($matchingEntry === null) {
            $mediaVideoCards = mediaVideoErrorCardHtml($videoType, $videoID);
        }
        else {
            $card = mediaCardFromEntry($matchingEntry, []);
            if (isset($matchingEntry['status']) && (int) $matchingEntry['status'] > 0) {
                $mediaVideoCards = mediaVideoUnavailableCardHtml($videoType, $card, (int) $matchingEntry['status']);
            }
            else {
                $mediaVideoCards = mediaVideoCardHtml($videoType, $card);
            }
        }
    }
    else {
        // Vue liste : melange optionnel, puis cartes + Auto Mix.
        if (mediaSettingBool('YoutubeShuffle', true) === true) {
            $entries = mediaShuffleEntries($entries);
        }
        $mediaVideoCards = mediaRenderListCards(
            $videoType,
            $entries,
            mediaSettingBool('IndividualsVids', true),
            mediaSettingAmount()
        );
    }

    $mediaMenuButtons = mediaRenderMenuButtons($videoType);

    // Les pages media contiennent des milliers de cartes : les scripts sont chargés avant elles pour que les boutons soient utilisables des le debut du rendu, sans attendre la fin du chargement de la page
    echo '<link rel="stylesheet" href="/src/css/youtubeEmbed.css">';
    echo '<script src="/src/js/youtubeEmbed.js"></script>';
    echo '<script src="/src/js/settings.js"></script>';
    echo '<script src="/src/js/auto-scroll.js"></script>';
    echo '<script>setVideoScreenLocking();</script>';
    include $_SERVER['DOCUMENT_ROOT'] . '/src/includes/partials/youtubeEmbed.html';
}

// Carte d'un film : titre, affiche et description.
// $single : masque les liens internes quand on affiche un seul film.
function mediaFilmCardHtml($film, $single) {
    $filmID = '';
    if (isset($film['filmID'])) {
        $filmID = (string) $film['filmID'];
    }

    $title = '';
    if (isset($film['title'])) {
        $title = (string) $film['title'];
    }

    $description = '';
    if (isset($film['description'])) {
        $description = (string) $film['description'];
    }

    $note = '';
    if (isset($film['note'])) {
        $note = $film['note'];
    }

    $html = '';
    $html .= '<div class="card ' . mediaFilmNoteClass($note) . '">';

    $html .= '<div class="divlogo">';
    $html .= '<img class="svg" alt="">';

    if ($single === false) {
        $html .= '<a href="?imdb=' . mediaHtml(rawurlencode($filmID)) . '" onclick="autoScroll(true, \'center\');">';
        $html .= '<img src="/src/assets/svg/link.svg" class="svg" alt="">';
        $html .= '</a>';
        $html .= '<a href="#' . mediaHtml($filmID) . '" id="' . mediaHtml($filmID) . '" onclick="autoScroll(true, \'center\');">#</a>';
    }

    $html .= '</div>';

    $html .= '<a href="https://www.imdb.com/title/' . mediaHtml($filmID) . '">' . mediaHtml($title) . '</a>';
    $html .= '<img src="/src/assets/image/film/' . mediaHtml($filmID) . '.jpg" loading="lazy" alt="">';
    $html .= '<p>' . mediaHtml($description) . '</p>';
    $html .= '</div>';

    return $html;
}

// Carte affichee quand l'ID IMDB demande n'existe pas.
function mediaFilmErrorCardHtml($filmID) {
    $html = '';
    $html .= '<div class="card error">';
    $html .= '<h1>Erreur : Film introuvable</h1>';
    $html .= '<p>Le film avec l\'ID IMDB "' . mediaHtml($filmID) . '" n\'a pas été trouvé dans la liste.</p>';
    $html .= '<button onclick="window.location.href = window.location.pathname; return false;">Retour à la liste</button>';
    $html .= '</div>';
    return $html;
}

// Page films (film, animes, series, to-watch), ou un seul film via ?imdb=.
function mediaRenderFilmPage($category, $divID, $pageTitle) {
    $films = mediaLoad('films');

    $imdbID = '';
    if (isset($_GET['imdb'])) {
        $imdbID = (string) $_GET['imdb'];
    }

    $isSingle = false;
    if ($imdbID !== '') {
        $isSingle = true;
    }

    echo '<link rel="stylesheet" href="/src/css/film.css">';
    echo '<div style="min-width:95%;" class="films">';

    if ($isSingle === true) {
        echo '<h1 id="filmh1" style="display:none;">' . mediaHtml($pageTitle) . '</h1>';
    }
    else {
        echo '<h1 id="filmh1">' . mediaHtml($pageTitle) . '</h1>';
    }

    if ($isSingle === true) {
        echo '<a class="returnlink" href="" onclick="window.location.href = window.location.pathname; return false;">Retourner sur la liste complète</a>';
    }
    else {
        echo '<a class="returnlink" href="" style="display:none;" onclick="window.location.href = window.location.pathname; return false;">Retourner sur la liste complète</a>';
    }

    echo '<div class="' . mediaHtml($divID) . '">';

    if ($isSingle === true) {
        $matchingFilm = null;
        foreach ($films as $film) {
            if (isset($film['filmID']) && (string) $film['filmID'] === $imdbID) {
                $matchingFilm = $film;
                break;
            }
        }

        if ($matchingFilm === null) {
            echo mediaFilmErrorCardHtml($imdbID);
        }
        else {
            echo mediaFilmCardHtml($matchingFilm, true);
        }
    }
    else {
        foreach ($films as $film) {
            $filmCategory = '';
            if (isset($film['category'])) {
                $filmCategory = (string) $film['category'];
            }

            if ($filmCategory === $category) {
                echo mediaFilmCardHtml($film, false);
            }
        }
    }

    echo '</div>';
    echo '</div>';
    echo '<script src="/src/js/auto-scroll.js"></script>';
}
