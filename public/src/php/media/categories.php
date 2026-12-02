<?php
// Categories, emojis et classes CSS des listes media.
// Les categories servent a la fois de filtres (boutons) et de tags de contenu.

// Liste des categories connues pour un type de media.
// L'ordre est celui des boutons affiches sous le titre de la page.
function mediaCategories($type) {
    if ($type === 'music') {
        return ['todo', 'jazz', 'rain', 'chill', 'asian', 'classic', 'histoire', 'phonk', 'rap', 'reggae', 'trool', 'rock', 'electro', 'hardbass', 'slavic', 'long', 'moody', 'nightcore'];
    }
    if ($type === 'video') {
        return ['todo', 'politique', 'hack', 'IT', 'discord', 'code', 'malware', 'game', 'science', 'DeepWeb', 'linux', 'humour', 'IA', 'OpSec', 'chem', 'police', 'news', 'archive', 'crypto', 'hardware'];
    }
    if ($type === 'film') {
        return ['todo', 'film', 'animes', 'series', 'to-watch'];
    }
    return [];
}

// Emoji associe a un tag. Les codes de statut (401/403/404) sont traites
// avant les categories, car ils ne dependent pas du type de media.
function mediaEmoji($type, $tag) {
    $statusMap = [
        '400' => '❓',
        '401' => '🔒',
        '403' => '🚫',
        '404' => '⛔',
    ];

    if (isset($statusMap[$tag])) {
        return $statusMap[$tag];
    }

    if ($type === 'music') {
        $map = [
            'rain' => '☔',
            'chill' => '☕',
            'asian' => '🀄',
            'classic' => '🎹',
            'histoire' => '🌌',
            'phonk' => '🔥',
            'rap' => '🐀',
            'trool' => '💩',
            'rock' => '🎸',
            'hardbass' => '🥁',
            'electro' => '⚡',
            'nightcore' => '🌃',
            'slavic' => '❄️',
            'long' => '⌛',
            'moody' => '😔',
            'jazz' => '🎷',
            'todo' => '⏰',
            'reggae' => '🌴',
        ];
    }
    else if ($type === 'video') {
        $map = [
            'hack' => '💀',
            'IT' => '💻',
            'discord' => '📞',
            'code' => '👩‍💻',
            'malware' => '🦠',
            'game' => '🕹',
            'science' => '🔬',
            'DeepWeb' => '🕸️',
            'linux' => '🐧',
            'humour' => '🤣',
            'IA' => '🤖',
            'OpSec' => '🔐',
            'chem' => '🧪',
            'police' => '👮‍♂️',
            'news' => '📰',
            'archive' => '🕸',
            'crypto' => '💲',
            'hardware' => '💾',
            'politique' => '📖',
            'todo' => '⏰',
        ];
    }
    else if ($type === 'film') {
        $map = [
            'todo' => '⏰',
            'film' => '🎬',
            'animes' => '🖌',
            'series' => '📽',
            'to-watch' => '👀',
        ];
    }
    else {
        $map = [];
    }

    if (isset($map[$tag])) {
        return $map[$tag];
    }
    return '❓';
}

// Concatene les emojis d'une categorie ("chill histoire" -> " ☕ 🌌").
function mediaCategoryEmojis($type, $category) {
    if ($category === '' || $category === 'Markdown') {
        return '';
    }

    $result = '';
    $tags = explode(' ', $category);
    foreach ($tags as $tag) {
        $result .= ' ' . mediaEmoji($type, $tag);
    }
    return $result;
}

// Transforme "chill histoire" en classes CSS " chill histoire".
function mediaCategoryClasses($category) {
    if ($category === '') {
        return '';
    }

    $classes = '';
    $tags = explode(' ', $category);
    foreach ($tags as $tag) {
        if ($tag === '') {
            continue;
        }
        $classes .= ' ' . $tag;
    }
    return $classes;
}

// Classe CSS de la note d'un film (zero, bad, medium, best, love).
function mediaFilmNoteClass($note) {
    if ($note === 0 || $note === 1 || $note === 'zero') {
        return 'zero';
    }
    if ($note === 2 || $note === 'bad') {
        return 'bad';
    }
    if ($note === 3 || $note === 'medium') {
        return 'medium';
    }
    if ($note === 4 || $note === 'best') {
        return 'best';
    }
    if ($note === 5 || $note === 'love') {
        return 'love';
    }
    return 'unknow';
}

// Statuts reellement presents dans un fichier, dans l'ordre 400, 401, 403, 404.
// Sert a n'afficher que les boutons de filtre utiles.
function mediaStatusCategories($videoType) {
    $entries = mediaLoad($videoType);
    $found = [];

    foreach ($entries as $entry) {
        if (isset($entry['status'])) {
            $found[(string) $entry['status']] = true;
        }
    }

    $statuses = [];
    foreach (['400', '401', '403', '404'] as $status) {
        if (isset($found[$status])) {
            $statuses[] = $status;
        }
    }

    return $statuses;
}
