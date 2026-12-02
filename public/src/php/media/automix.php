<?php
// Auto Mix : regroupement automatique des videos par combinaisons de tags.
// Exemple : les tags "chill" et "histoire" produisent l'Auto Mix "chill histoire".

// Melange la liste (utilise quand le reglage YoutubeShuffle est actif).
function mediaShuffleEntries($entries) {
    shuffle($entries);
    return $entries;
}

// Construit toutes les combinaisons de 1 ou 2 categories, pour chaque type
// de "top" (uniquement les tops, uniquement les non-tops, ou les deux).
function mediaBuildCombos($categories) {
    $combos = [];
    $done = '';
    $categoryCount = count($categories);

    for ($first = 0; $first < $categoryCount; $first++) {
        for ($second = 0; $second < $categoryCount; $second++) {
            $nameOne = $categories[$first] . ' ' . $categories[$second];
            $nameTwo = $categories[$second] . ' ' . $categories[$first];

            // Evite de creer deux fois la meme paire (ordre inverse compris).
            if (strpos($done, $nameOne) === false && strpos($done, $nameTwo) === false) {
                $done .= $nameOne;

                if ($first !== $second) {
                    $tag = $nameOne;
                }
                else {
                    $tag = $categories[$first];
                }

                foreach (['true', 'false', 'mixed'] as $topType) {
                    $combos[] = [
                        'tag' => $tag,
                        'topType' => $topType,
                    ];
                }
            }
        }
    }

    return $combos;
}

// Index inverse : pour chaque tag, la liste des combos qui le contiennent.
// Evite de parcourir tous les combos pour chaque video.
function mediaIndexCombos($combos) {
    $index = [];

    foreach ($combos as $comboIndex => $combo) {
        $tags = explode(' ', $combo['tag']);
        foreach ($tags as $tag) {
            if (!isset($index[$tag])) {
                $index[$tag] = [];
            }
            if (!in_array($comboIndex, $index[$tag], true)) {
                $index[$tag][] = $comboIndex;
            }
        }
    }

    return $index;
}

// Vrai si la categorie d'une video contient tous les tags du combo.
function mediaComboInclude($comboTag, $category) {
    $comboTags = explode(' ', $comboTag);
    foreach ($comboTags as $comboTagItem) {
        if (strpos($category, $comboTagItem) === false) {
            return false;
        }
    }
    return true;
}

// Carte d'un Auto Mix : la "videoID" est en fait une liste d'IDs separes par
// des virgules, utilisee par youtubeEmbed.js (watch_videos).
function mediaAutoMixCardHtml($videoType, $videoIDList, $tag, $topType, $amount) {
    if ($topType === 'true') {
        $text = 'Auto Mix Top : ' . $amount;
        $top = true;
    }
    else if ($topType === 'mixed') {
        $text = 'Auto Mix Mixed : ' . $amount;
        $top = false;
    }
    else {
        $text = 'Auto Mix No Top: ' . $amount;
        $top = false;
    }

    $card = mediaCardDefaults();
    $card['videoID'] = $videoIDList;
    $card['category'] = $tag;
    $card['top'] = $top;
    $card['playlist'] = true;
    $card['premadePlayList'] = true;
    $card['short'] = false;
    $card['title'] = $tag;
    $card['text'] = $text;
    $card['thumbnail'] = '/src/assets/gif/logo.gif';

    return mediaVideoCardHtml($videoType, $card);
}

// Affiche la liste complete : une carte par video, puis les Auto Mix.
// $individuals : afficher les cartes seules (reglage IndividualsVids).
// $limit : nombre de videos par Auto Mix (reglage PlayListVideoAmount).
function mediaRenderListCards($videoType, $entries, $individuals, $limit) {
    $categories = mediaCategories($videoType);
    $combos = mediaBuildCombos($categories);
    $index = mediaIndexCombos($combos);

    // Accumulateurs : un "petit" Auto Mix (coupe a $limit) et un complet.
    $smallCombos = [];
    $fullCombos = [];
    foreach ($combos as $comboIndex => $combo) {
        $smallCombos[$comboIndex] = ['videoIDList' => '', 'amount' => 0];
        $fullCombos[$comboIndex] = ['videoIDList' => '', 'amount' => 0];
    }

    $html = '';

    foreach ($entries as $entry) {
        $card = mediaCardFromEntry($entry, []);

        // Une video morte n'entre jamais dans un Auto Mix.
        if (isset($entry['status']) && (int) $entry['status'] > 0) {
            if ($individuals === true) {
                $html .= mediaVideoUnavailableCardHtml($videoType, $card, (int) $entry['status']);
            }
            continue;
        }

        if ($individuals === true) {
            $html .= mediaVideoCardHtml($videoType, $card);
        }

        // Une playlist et une video sans categorie ne participent pas aux mixes.
        if ($card['playlist'] === true) {
            continue;
        }

        if ($card['category'] === '') {
            continue;
        }

        if ($card['top'] === true) {
            $allowedTopTypes = ['true', 'mixed'];
        }
        else {
            $allowedTopTypes = ['false', 'mixed'];
        }

        $videoTags = explode(' ', $card['category']);
        foreach ($videoTags as $videoTag) {
            if (!isset($index[$videoTag])) {
                continue;
            }

            foreach ($index[$videoTag] as $comboIndex) {
                $comboTopType = $combos[$comboIndex]['topType'];

                if (!in_array($comboTopType, $allowedTopTypes, true)) {
                    continue;
                }

                if (mediaComboInclude($combos[$comboIndex]['tag'], $card['category']) === false) {
                    continue;
                }

                // strpos evite d'ajouter deux fois la meme video dans un mix.
                if (strpos($smallCombos[$comboIndex]['videoIDList'], $card['videoID']) === false) {
                    $smallCombos[$comboIndex]['videoIDList'] .= $card['videoID'] . ',';
                    $smallCombos[$comboIndex]['amount'] += 1;
                }

                if (strpos($fullCombos[$comboIndex]['videoIDList'], $card['videoID']) === false) {
                    $fullCombos[$comboIndex]['videoIDList'] .= $card['videoID'] . ',';
                    $fullCombos[$comboIndex]['amount'] += 1;
                }

                // Auto Mix plein : on l'affiche et on repart de zero.
                if ($smallCombos[$comboIndex]['amount'] >= $limit) {
                    $html .= mediaAutoMixCardHtml(
                        $videoType,
                        $smallCombos[$comboIndex]['videoIDList'],
                        $combos[$comboIndex]['tag'],
                        $comboTopType,
                        $smallCombos[$comboIndex]['amount']
                    );

                    $smallCombos[$comboIndex]['videoIDList'] = '';
                    $smallCombos[$comboIndex]['amount'] = 0;
                }
            }
        }
    }

    // Auto Mix complets restants, dans l'ordre des categories.
    foreach ($categories as $category) {
        foreach (['true', 'mixed', 'false'] as $topType) {
            foreach ($combos as $comboIndex => $combo) {
                if ($combo['tag'] !== $category) {
                    continue;
                }
                if ($combo['topType'] !== $topType) {
                    continue;
                }

                $html .= mediaAutoMixCardHtml(
                    $videoType,
                    $fullCombos[$comboIndex]['videoIDList'],
                    $combo['tag'],
                    $combo['topType'],
                    $fullCombos[$comboIndex]['amount']
                );
            }
        }
    }

    return $html;
}
