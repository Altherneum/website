<?php
// Construction des cartes video (musique, video, Auto Mix) et de leurs liens.
// Une "carte" est un tableau associatif normalise par mediaCardDefaults().

// Tronque un titre trop long en gardant la place pour "...".
function mediaTrimTitle($title) {
    $length = 75;
    if (strlen($title) > $length) {
        return substr($title, 0, $length - 3) . '...';
    }
    return $title;
}

// Vrai si l'entree pointe vers une playlist YouTube (et non une video).
function mediaIsPlaylistEntry($entry) {
    if (isset($entry['playlist']) && $entry['playlist'] === true) {
        return true;
    }
    return false;
}

// Miniature : celle du JSON, sinon le logo pour une playlist, sinon YouTube.
function mediaVideoThumbnail($entry) {
    if (isset($entry['thumbnail']) && is_string($entry['thumbnail']) && $entry['thumbnail'] !== '') {
        return $entry['thumbnail'];
    }

    if (mediaIsPlaylistEntry($entry) === true) {
        return '/src/assets/gif/logo.gif';
    }

    $videoID = '';
    if (isset($entry['videoID'])) {
        $videoID = (string) $entry['videoID'];
    }

    return 'https://i.ytimg.com/vi/' . rawurlencode($videoID) . '/hqdefault.jpg';
}

// URL d'ouverture sur YouTube selon le type (video, short, playlist, Auto Mix).
// $loop vient du reglage YouTubeLoop. Pour une video simple, loop=1 ne suffit
// pas : YouTube boucle seulement si playlist=ID est aussi present.
function mediaVideoOpenUrl($videoID, $short, $playlist, $premadePlayList, $loop) {
    // Auto Mix : Watch Videos ne gere pas le parametre loop.
    if ($premadePlayList === true) {
        return 'https://www.youtube.com/watch_videos?video_ids=' . $videoID . '&autoplay=1&rel=0';
    }

    // Short : la boucle est geree par l'application YouTube, pas par l'URL.
    // Le prefixe /shorts/ est obligatoire : youtube.com/<ID> renvoie une 404.
    if ($short === true) {
        $shortPath = 'shorts/' . $videoID;
        if (strpos($videoID, 'shorts/') === 0) {
            $shortPath = $videoID;                   // ID deja prefixe
        }
        return 'https://www.youtube.com/' . $shortPath . '?autoplay=1&rel=0';
    }

    // Playlist : loop fonctionne directement sur une playlist.
    if ($playlist === true) {
        $loopValue = 'loop=0';                       // valeur par defaut
        if ($loop === true) {
            $loopValue = 'loop=1';                   // boucle demandee
        }
        return 'https://www.youtube.com/playlist?list=' . $videoID . '&listType=playlist&autoplay=1&' . $loopValue . '&rel=0';
    }

    // Video simple avec boucle : playlist=ID est obligatoire pour que loop=1 agisse.
    if ($loop === true) {
        return 'https://www.youtube.com/watch?v=' . $videoID . '&playlist=' . $videoID . '&autoplay=1&loop=1&rel=0&si=Altherneum.fr';
    }

    // "&si=" et non "?si=" : un second "?" serait avale par le parametre v.
    return 'https://www.youtube.com/watch?v=' . $videoID . '&autoplay=1&loop=0&rel=0&si=Altherneum.fr';
}

// Bascule un lien YouTube classique vers YouTube Music.
function mediaMusicOpenUrl($url) {
    $musicUrl = str_replace('www.', 'music.', $url);

    // Un Short n'existe pas sur YouTube Music : on pointe la video equivalente.
    $musicUrl = str_replace('music.youtube.com/shorts/', 'music.youtube.com/watch?v=', $musicUrl);

    return $musicUrl;
}

// Valeurs par defaut d'une carte : evite les "undefined index" partout.
function mediaCardDefaults() {
    return [
        'videoID' => '',
        'category' => '',
        'top' => false,
        'playlist' => false,
        'latest' => false,
        'premadePlayList' => false,
        'short' => false,
        'title' => '',
        'text' => '',
        'thumbnail' => '',
        'errorStatus' => 0,
        'errorText' => '',
    ];
}

// Convertit une entree JSON en carte, puis applique les surcharges eventuelles.
function mediaCardFromEntry($entry, $overrides) {
    $card = mediaCardDefaults();

    $videoID = '';
    if (isset($entry['videoID'])) {
        $videoID = (string) $entry['videoID'];
    }
    $card['videoID'] = $videoID;

    if (isset($entry['category'])) {
        $card['category'] = (string) $entry['category'];
    }

    if (isset($entry['top']) && $entry['top'] === true) {
        $card['top'] = true;
    }
    if (isset($entry['playlist']) && $entry['playlist'] === true) {
        $card['playlist'] = true;
    }
    if (isset($entry['short']) && $entry['short'] === true) {
        $card['short'] = true;
    }

    if (isset($entry['title'])) {
        $card['title'] = (string) $entry['title'];
    }
    else {
        $card['title'] = $videoID;
    }

    if (isset($entry['text'])) {
        $card['text'] = (string) $entry['text'];
    }

    $card['thumbnail'] = mediaVideoThumbnail($entry);

    foreach ($overrides as $key => $value) {
        $card[$key] = $value;
    }

    return $card;
}

// Colonne de gauche : liens (ancre, YouTube, YouTube Music) et badges.
function mediaVideoLogoHolderHtml($videoType, $card) {
    $videoID = $card['videoID'];
    $short = $card['short'];
    $playlist = $card['playlist'];
    $premadePlayList = $card['premadePlayList'];

    $html = '';
    $html .= '<div id="logoHolder">';

    // Pas d'ancre interne pour un Auto Mix : l'ID contient plusieurs videos.
    if ($premadePlayList === false) {
        $html .= '<a href="?videoid=' . mediaHtml(rawurlencode($videoID)) . '" id="' . mediaHtml($videoID) . '" onclick="autoScroll(true, \'center\');">';
        $html .= '<img src="/src/assets/svg/link.svg" class="topimg svg" alt="">';
        $html .= '</a>';
    }

    if ($card['top'] === true) {
        $html .= '<img src="/src/assets/svg/star.svg" class="topimg svg" alt="">';
    }
    if ($playlist === true) {
        $html .= '<img src="/src/assets/svg/playlist.svg" class="playlistimg svg" alt="">';
    }
    if ($card['latest'] === true) {
        $html .= '<img src="/src/assets/svg/new.svg" class="newimg svg" alt="">';
    }
    if ($premadePlayList === true) {
        $html .= '<img src="/src/assets/svg/dj-turntable-vinyl.svg" class="premadePlayList svg" alt="">';
    }

    // Reglage YouTubeLoop (cookie synchronise par settings.js).
    $loop = mediaSettingBool('YouTubeLoop', false);
    $url = mediaVideoOpenUrl($videoID, $short, $playlist, $premadePlayList, $loop);

    // Type d'ouverture : youtubeEmbed.js s'en sert pour rafraichir le lien
    // quand l'utilisateur change YouTubeLoop, sans recharger la page.
    $openType = 'watch';
    if ($premadePlayList === true) {
        $openType = 'premade';
    }
    else if ($short === true) {
        $openType = 'short';
    }
    else if ($playlist === true) {
        $openType = 'playlist';
    }

    // Lien YouTube Music uniquement pour les musiques.
    if ($videoType === 'music') {
        $html .= '<a href="' . mediaHtml(mediaMusicOpenUrl($url)) . '" data-youtube-open="' . $openType . '" data-youtube-id="' . mediaHtml($videoID) . '">';
        $html .= '<img src="/src/assets/svg/trademark/youtube-music.svg" class="OpenOnYoutube svg" alt="">';
        $html .= '</a>';
    }

    $html .= '<a href="' . mediaHtml($url) . '" data-youtube-open="' . $openType . '" data-youtube-id="' . mediaHtml($videoID) . '">';
    $html .= '<img src="/src/assets/svg/trademark/youtube.svg" class="OpenOnYoutube svg" alt="">';
    $html .= '</a>';

    $html .= '<button type="button" title="Copier l\'identifiant" data-video-id="' . mediaHtml($videoID) . '" onclick="copyVideoID(this.dataset.videoId, this);">';
    $html .= '<img src="/src/assets/svg/copy.svg" class="copyurl svg" alt="">';
    $html .= '</button>';

    $html .= '</div>';

    return $html;
}

// Carte complete : logo, categorie, titre et miniature cliquable.
// Si errorStatus/errorText est renseigne, affiche une carte d'erreur a la place.
function mediaVideoCardHtml($videoType, $card) {
    $classList = '';

    if ($card['top'] === true) {
        $classList .= 'top ';
    }
    if ($card['playlist'] === true) {
        $classList .= 'playlist ';
    }
    if ($card['latest'] === true) {
        $classList .= 'latest ';
    }
    if ($card['premadePlayList'] === true) {
        $classList .= 'premadePlayList ';
    }
    $classList .= 'card';
    $classList .= mediaCategoryClasses($card['category']);
    if ($card['errorStatus'] > 0) {
        $classList .= ' ' . $card['errorStatus'];
    }

    $html = '';
    $html .= '<div class="' . mediaHtml($classList) . '" style="display:flex;">';
    $html .= mediaVideoLogoHolderHtml($videoType, $card);
    $html .= '<p class="categoryList">' . mediaCategoryEmojis($videoType, $card['category']) . '</p>';

    $isError = false;
    if ($card['errorStatus'] > 0) {
        $isError = true;
    }
    if ($card['errorText'] !== '') {
        $isError = true;
    }

    if ($isError === true) {
        $title = '404';
        if ($card['errorStatus'] > 0) {
            $title = (string) $card['errorStatus'];
        }
        if ($card['title'] !== '' && $card['title'] !== $card['videoID']) {
            $title .= ' : ' . $card['title'];
        }

        $text = $card['errorText'];
        if ($text === '') {
            if ($card['errorStatus'] === 400) {
                $text = 'Code vidéo invalide !';
            }
            else if ($card['errorStatus'] === 404) {
                $text = 'Vidéo supprimée !';
            }
            else if ($card['errorStatus'] === 403) {
                $text = 'Vidéo privée !';
            }
            else if ($card['errorStatus'] === 401) {
                $text = 'Vidéo sans embed !';
            }
        }

        $html .= '<h1>' . mediaHtml($title) . '</h1>';
        $html .= '<p class="textSub">' . mediaHtml($text) . '</p>';
        $html .= '<div class="videoDiv">';
        $html .= '<img src="/src/assets/svg/link-broken.svg" class="svg" style="width:100%;height:100%;max-width:none;" loading="lazy" alt="">';
        $html .= '</div>';
        $html .= '</div>';
        return $html;
    }

    $html .= '<h1>' . mediaHtml(mediaTrimTitle($card['title'])) . '</h1>';
    $html .= '<p class="textSub">' . $card['text'] . '</p>';

    $html .= '<div class="videoDiv">';
    $html .= '<img src="' . mediaHtml($card['thumbnail']) . '" loading="lazy" alt="">';
    $html .= '<button type="button"';
    $html .= ' data-youtube-button="' . mediaHtml($card['videoID']) . '"';
    if ($card['playlist'] === true) {
        $html .= ' data-youtube-play-list="true"';
    }
    else {
        $html .= ' data-youtube-play-list="false"';
    }
    if ($card['short'] === true) {
        $html .= ' data-youtube-short="true"';
    }
    else {
        $html .= ' data-youtube-short="false"';
    }
    if ($card['premadePlayList'] === true) {
        $html .= ' data-youtube-premade-play-list="true"';
    }
    else {
        $html .= ' data-youtube-premade-play-list="false"';
    }
    $html .= ' onclick="createIframe(this)"></button>';
    $html .= '</div>';

    $html .= '</div>';

    return $html;
}

// Carte d'une video dont le statut YouTube est connu (400/401/403/404).
function mediaVideoUnavailableCardHtml($videoType, $card, $status) {
    $card['errorStatus'] = $status;
    return mediaVideoCardHtml($videoType, $card);
}

// Carte d'erreur quand l'ID demande dans l'URL n'existe pas du tout.
function mediaVideoErrorCardHtml($videoType, $videoID) {
    $card = mediaCardDefaults();
    $card['videoID'] = $videoID;
    $card['title'] = $videoID;
    $card['errorStatus'] = 404;
    $card['errorText'] = 'Code YouTube " ' . $videoID . ' " incorrect !';
    return mediaVideoCardHtml($videoType, $card);
}
