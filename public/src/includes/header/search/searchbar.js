const resultsBox = document.getElementById("result-box");
resultsBox.style.display = "none"
var showMore = false;

var lastResult = [];

// Suggestions affichees quand la barre de recherche est vide.
// Anciennement dans searchbar-list.js, fusionne ici car le fichier etait trop petit.
var tagList = ["Compte", "IP", "Queryable", "Google", "Cours", "URL", "Network", "Github", "CMD", ".gg", "Discord", "OpSec", "Crypto", "OS", "Outils", "ReadMe", "RSS", "XML", "Windows", "Web", "IA", "Linux", "Repo", "Jeux", "Admin", "Développement", "://", "video", "music", "film", "anime", "serie"];

// Retourne maxSize tags au hasard (sans doublon), ou toute la liste si maxSize < 1.
function getTagList(maxSize){
    var tagListReturned = [];

    if (maxSize >= 1) {
        var id = 0;
        while (id < maxSize) {
            var random = Math.floor(Math.random() * tagList.length);

            if (!tagListReturned.includes(tagList[random])) {
                tagListReturned.push(tagList[random]);
                id++;
            }
        }
    }
    else {
        tagListReturned = tagList;
    }

    return tagListReturned;
}

// Delai (en ms) avant de lancer la recherche apres la derniere frappe.
var searchDebounceDelay = 100;
var searchDebounceTimer = null;

// L'evenement "input" couvre la frappe, le collage, le glisser-deposer,
// l'autocompletion et les methodes de saisie (IME). "keyup" ne se declenche
// pas lors d'un collage via le menu contextuel, d'ou la recherche figee.
function inputChanged(event, inputBoxParam) {
    scheduleSearch(inputBoxParam.value);
}

function keyup(event, inputBoxParam) {
    var code = event.charCode || event.keyCode;

    if (code == 27) {
        inputBoxParam.value = '';
        scheduleSearch('');
    }
}

// Attend que l'utilisateur arrete de taper avant de lancer getResult.
// Chaque nouvelle frappe relance le delai, ce qui evite une requete par lettre.
function scheduleSearch(query) {
    cancelScheduledSearch();

    // Une recherche vide ne fait aucune requete : on peut l'executer tout de suite.
    if (query.length === 0) {
        getResult(query);
        return;
    }

    searchDebounceTimer = setTimeout(function () {
        searchDebounceTimer = null;
        getResult(query);
    }, searchDebounceDelay);
}

function cancelScheduledSearch() {
    if (searchDebounceTimer !== null) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
}

var lastQuery = "";

async function getResult(query) {
    lastQuery = query;

    if (query.length > 0) {
        checkIfInputMatchLink(query).then(function (result) {
            if (lastQuery !== query) {
                return;
            }

            console.log("SearchBar : " + query + " : " + result.length + " resultat !");

            var needToShowMore = false;
            if (result.length > 6 && showMore === false) {
                result = result.slice(0, 6);
                needToShowMore = true;
            }

            if (!compareArrays(result, lastResult) || showMore === true) {
                if (showMore === true) {
                    showMore = false;
                }

                showSearchbarResult(result);

                if (needToShowMore) {
                    AddShowMoreButton(query);
                }
            }

            hideTips();

            lastResult = result;
        });
    }
    else {
        console.log("SearchBar vide");
        clearAllSearchBar();
        showTips();
    }
}

function AddShowMoreButton(PrevQuery) {
    var resultBox = document.getElementById("result-box");
    var ShowMore = document.createElement("div");
    ShowMore.id = "showMore";
    ShowMore.className = "showMoreElem";

    var showMoreLink = document.createElement("a");
    showMoreLink.tabIndex = 0;
    showMoreLink.textContent = "Plus de résultat";
    showMoreLink.className = "showMoreElem";
    showMoreLink.href = ""; //permet de rendre le lien cliquable
    showMoreLink.addEventListener('click', function (e) {
        e.preventDefault();
        showMore = true;
        let query = document.getElementById("input-box").value;
        getResult(query);
    });

    var showMoreImage = document.createElement("img");
    showMoreImage.src = "/src/assets/svg/magnifier-plus.svg";
    showMoreImage.className = "svg showMoreElem";

    ShowMore.appendChild(showMoreLink);
    showMoreLink.appendChild(showMoreImage);
    resultBox.appendChild(ShowMore);
}

async function checkIfInputMatchLink(query) {
    var url = "/api/search?q=" + encodeURIComponent(query);

    try {
        var response = await fetch(url);

        if (!response.ok) {
            console.error("SearchBar : " + response.status + " : " + response.statusText);
            return [];
        }

        var data = await response.json();

        if (Array.isArray(data)) {
            return data;
        }

        return [];
    }
    catch (error) {
        console.error(error);
        return [];
    }
}

function compareArrays(a, b) {
    return JSON.stringify(a) === JSON.stringify(b);
}

function showTips() {
    if (!isTipsOpen()) {
        addSearchTips();
    }
    var tips = document.getElementById("search-tips");
    tips.style.display = "flex";
}

function hideTips() {
    var tips = document.getElementById("search-tips");
    tips.style.display = "none";
}

function isTipsOpen() {
    const tipsBox = document.getElementById("search-tips");

    if (tipsBox === null) { return false; }

    if ((tipsBox.style.display !== "none")) {
        return true;
    }
    return false;
}

function showSearchbarResult(result) {
    const resultsBox = document.getElementById("result-box");
    clearSearchBarResultHTML();
    if (result.length) {
        for (i in result) {
            //check if result
            var query = "";
            if(result[i].query != undefined && result[i].query.length > 0 && result[i].query[0] != ""){
                // we have a query
                var queryText = "";
                for(textqueryIndex in result[i].query){
                    queryText += result[i].query[textqueryIndex] + " ";
                }
                query = '<p>Rechercher : </p><a target="_blank" href="' + result[i].queryURL + queryText + '">' + queryText + '</a>';
                console.info(queryText);
            }

            const href = result[i].href;
            const title = result[i].title;
            const text = result[i].text;
            let svg;
            if (result[i].svg === undefined) {
                svg = "/src/assets/svg/link.svg";
            }
            else if (result[i].svg === "/src/assets/svg/.svg") {
                svg = "/src/assets/svg/help-question.svg";
            }
            else { svg = result[i].svg; }

            resultsBox.innerHTML += '<div><a href="' + href + '"><img src="' + svg + '" class="svg">' + title + '<p>' + text + '</p></a>' + query + '</div>'
        }
        resultsBox.style.display = "flex";
    } else {
        resultsBox.style.display = "none";
    }
}

function clearAllSearchBar() {
    cancelScheduledSearch();
    clearSearchBarResult();
    clearInputSearchBar();
    clearSearchBarResultHTML();
    clearLastResult();
}

function clearLastResult() {
    lastResult = [];
}

function clearSearchBarResult() {
    const resultsBox = document.getElementById("result-box");
    resultsBox.style.display = "none"
}

function clearSearchBarResultHTML() {
    const resultsBox = document.getElementById("result-box");
    resultsBox.innerHTML = '';
}

function clearInputSearchBar() {
    const inputBox = document.getElementById("input-box");
    inputBox.value = '';
}

document.body.addEventListener('keydown', function (e) {
    if (e.key == "Escape") {
        closeSearchBar();
    }
});

window.addEventListener('click', function (e) {
    if (e.target.classList.contains("showMoreElem")) {
        return;
    }

    if (!document.getElementById('searchbar').contains(e.target)) {
        closeSearchBar();
        return;
    }

    if (document.getElementById('input-box').contains(e.target)) {
        if(document.getElementById("result-box").style.display === "none"){
            showTips();
        }
        return;
    }
});

function isSearchBarOpend() {
    const inputBox = document.getElementById("input-box");
    const resultsBox = document.getElementById("result-box");

    if (inputBox === null) { return false; }
    if (resultsBox === null) { return false; }

    if ((resultsBox.style.display !== "none") || (inputBox.value !== '')) {
        return true;
    }
    return false;
}

function closeSearchBar() {
    if (isSearchBarOpend()) {
        clearAllSearchBar();
    }

    hideTips();

    var inputBox = document.getElementById("input-box");
    inputBox.blur();
}

//Target Search bar with shortcut Shift+F
let keysPressed = {};

document.addEventListener('keydown', function (event) {
    keysPressed[event.key] = true;
});

document.addEventListener('keyup', function (event) {
    keysPressed[event.key] = '';
    if (event.key == "Tab") {
        if (!document.getElementById("searchbar").contains(event.target)) {
            hideTips();
            clearAllSearchBar();
            console.log(event.target);
        }
    }
});

document.body.addEventListener('keydown', function (e) {
    keysPressed[e.key] = true;
    if ((keysPressed["Shift"] && e.key == "F") || (keysPressed["Shift"] && e.key == "f")) {
        var inputBox = document.getElementById("input-box");
        if (inputBox !== null) {
            if (!inputBox.contains(e.target)) {
                e.preventDefault();
                inputBox.focus();
            }
        }
    }
});

function addSearchTips() {
    var tips = document.getElementById("search-tips-holder");
    tips.innerHTML = '';
    var tipsList = getTagList(3);
    for (tipsText in tipsList) {
        var a = document.createElement("a");

        var tip = tipsList[tipsText]
        a.textContent = tip;
        a.tabIndex = 0;

        a.setAttribute("onClick", "setURLParameterClick(\"" + tip + "\", " + true + ", " + true + ", " + true + ")");
        a.setAttribute("onkeypress", "setURLParameterClick(\"" + tip + "\", " + true + ", " + true + ", " + true + ")");

        tips.appendChild(a);
    }
}

function setURLParameterClick(value, runGetAfter, setSearchInput, doHideTips) {
    const queryString = window.location.search;
    const urlParams = new URLSearchParams(queryString);
    const paramName = "search";

    urlParams.set(paramName, value);
    console.warn("set ; " + paramName + " = " + value);

    if (runGetAfter) {
        getResult(value);
    }

    if (setSearchInput) {
        const inputBox = document.getElementById("input-box");
        inputBox.value = value;
    }

    if (doHideTips) {
        hideTips();
    }
}

function getURLParameter() {
    const queryString = window.location.search;
    const urlParams = new URLSearchParams(queryString);
    const paramName = "search";
    if (urlParams.has(paramName)) {
        const searchQuery = urlParams.get(paramName);
        console.warn("found ; " + paramName + " = " + searchQuery);

        getResult(searchQuery);

        const inputBox = document.getElementById("input-box");
        inputBox.value = searchQuery;
        document.getElementById("input-box").setAttribute('value', searchQuery);
    }
}