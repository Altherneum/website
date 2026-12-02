<?php
// Bibliotheque media : point d'entree unique.
// Les pages et l'API incluent seulement ce fichier ; le code est reparti
// dans ./media/ pour rester lisible :
//   - data.php       : chemins, lecture JSON, reglages, outils de texte
//   - categories.php : categories, emojis, classes CSS, statuts
//   - cards.php      : construction des cartes video et de leurs liens
//   - automix.php    : regroupement automatique par tags (Auto Mix)
//   - pages.php      : rendu des pages musique/video et films
//   - search.php     : index et recherche globale

require_once __DIR__ . '/media/data.php';
require_once __DIR__ . '/media/categories.php';
require_once __DIR__ . '/media/cards.php';
require_once __DIR__ . '/media/automix.php';
require_once __DIR__ . '/media/pages.php';
require_once __DIR__ . '/media/search.php';
