<?php
// Recherche globale : liens, musiques, videos et films dans une seule liste.
// Utilisee par /api/search?q= (barre de recherche du header).

// Construit (une seule fois par requete) l'index de tous les elements
// cherchables, au format attendu par le JS : href, tag, title, text, svg.
function mediaSearchEntries() {
    static $entries = null;

    if ($entries !== null) {
        return $entries;
    }

    $entries = [];

    // Liens manuels (links.json).
    $linksData = mediaLoad('links');
    if (isset($linksData['links']) && is_array($linksData['links'])) {
        foreach ($linksData['links'] as $link) {
            if (!isset($link['text'])) {
                $link['text'] = '';
            }
            $entries[] = $link;
        }
    }

    // Musiques (music.json).
    $music = mediaLoad('music');
    foreach ($music as $song) {
        if (!isset($song['title'])) {
            continue;
        }

        $songVideoID = '';
        if (isset($song['videoID'])) {
            $songVideoID = (string) $song['videoID'];
        }

        $songCategory = '';
        if (isset($song['category'])) {
            $songCategory = (string) $song['category'];
        }

        $songText = '';
        if (isset($song['text'])) {
            $songText = (string) $song['text'];
        }

        $songLink = [
            'href' => '/admin/music?videoid=' . $songVideoID,
            'tag' => $songCategory,
            'title' => (string) $song['title'],
            'text' => $songText,
            'svg' => '/src/assets/svg/trademark/youtube-music.svg',
        ];
        $entries[] = $songLink;
    }

    // Videos (video.json).
    $video = mediaLoad('video');
    foreach ($video as $clip) {
        if (!isset($clip['title'])) {
            continue;
        }

        $clipVideoID = '';
        if (isset($clip['videoID'])) {
            $clipVideoID = (string) $clip['videoID'];
        }

        $clipCategory = '';
        if (isset($clip['category'])) {
            $clipCategory = (string) $clip['category'];
        }

        $clipText = '';
        if (isset($clip['text'])) {
            $clipText = (string) $clip['text'];
        }

        $clipLink = [
            'href' => '/admin/video?videoid=' . $clipVideoID,
            'tag' => $clipCategory,
            'title' => (string) $clip['title'],
            'text' => $clipText,
            'svg' => '/src/assets/svg/trademark/youtube.svg',
        ];
        $entries[] = $clipLink;
    }

    // Films, animés et séries (films.json).
    $films = mediaLoad('films');
    foreach ($films as $film) {
        if (!isset($film['title'])) {
            continue;
        }
        $category = '';
        if (isset($film['category'])) {
            $category = (string) $film['category'];
        }

        $filmID = '';
        if (isset($film['filmID'])) {
            $filmID = (string) $film['filmID'];
        }

        $filmLink = [
            'href' => '/admin/' . $category . '?imdb=' . $filmID,
            'tag' => $category,
            'title' => (string) $film['title'],
            'text' => '',
            'svg' => '/src/assets/svg/film.svg',
        ];
        $entries[] = $filmLink;
    }

    return $entries;
}

// Tags libres declares dans links.json (non utilises actuellement).
function mediaSearchTags() {
    $linksData = mediaLoad('links');
    if (isset($linksData['tags']) && is_array($linksData['tags'])) {
        return $linksData['tags'];
    }
    return [];
}

// Recherche multi-mots : chaque mot doit apparaitre dans le titre, le lien,
// la categorie ou le texte. Les liens "queryable" acceptent des mots libres.
function mediaSearch($query, $limit) {
    $entries = mediaSearchEntries();
    $tokens = explode(' ', $query);
    $results = [];

    foreach ($entries as $entry) {
        $title = '';
        if (isset($entry['title'])) {
            $title = (string) $entry['title'];
        }

        $text = '';
        if (isset($entry['text'])) {
            $text = (string) $entry['text'];
        }

        $tag = '';
        if (isset($entry['tag'])) {
            $tag = (string) $entry['tag'];
        }

        $href = '';
        if (isset($entry['href'])) {
            $href = (string) $entry['href'];
        }

        $svg = '/src/assets/svg/link.svg';
        if (isset($entry['svg'])) {
            $svg = (string) $entry['svg'];
        }

        $hrefWithoutHtml = str_replace('.html', '', $href);
        $hrefWithoutScheme = str_replace('https://', '', $href);

        $matchAll = true;
        foreach ($tokens as $tokenIndex => $token) {
            $match = false;

            if (mediaContains($title, $token)) {
                $match = true;
            }
            if (mediaContains($hrefWithoutScheme, $token)) {
                $match = true;
            }
            if (mediaContains($tag, $token)) {
                $match = true;
            }
            if (mediaContains($text, $token)) {
                $match = true;
            }
            // Un lien "queryable" accepte n'importe quel mot apres le premier
            // (le premier sert a trouver le moteur de recherche lui-meme).
            if (mediaContains($tag, 'queryable') === true && $tokenIndex >= 1) {
                $match = true;
            }

            if ($match === false) {
                $matchAll = false;
            }
        }

        if ($matchAll === false) {
            continue;
        }

        $result = [
            'href' => $hrefWithoutHtml,
            'svg' => $svg,
            'tag' => $tag,
            'title' => $title,
            'text' => $text,
        ];

        // Recherche externe : on renvoie les mots a passer au moteur.
        if (mediaContains($tag, 'queryable') === true) {
            $result['query'] = array_slice($tokens, 1);
            if (isset($entry['queryURL'])) {
                $result['queryURL'] = $entry['queryURL'];
            }
        }

        $results[] = $result;

        if (count($results) >= $limit) {
            break;
        }
    }

    return $results;
}
