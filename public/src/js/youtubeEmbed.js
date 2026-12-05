// https://developers.google.com/youtube/player_parameters
var shown = ["all"];
function show(name) {
    setMenuActiveColor(name);

    var rootElement = document.getElementById("videoholder");
    var rootChilds = rootElement.children;
    for(children in rootChilds) {
        var child = rootChilds[children];
        showOrHideSong(shown, child);
    }
}

function setMenuActiveColor(MenuID) {
    var menu = document.getElementById(MenuID);
    menu.classList.toggle("active");

    if (MenuID === "all") {
        var allMenu = document.getElementById("menu-all").querySelectorAll("button");
        for(element in allMenu) {
            allMenu[element].classList = "";
        }

        var defaultMenu = document.getElementById("menu-default").querySelectorAll("button");
        for(element in defaultMenu) {
            defaultMenu[element].classList = "";
        }
        shown = ["all"];
    } else {
        if (menu.classList.contains("active")) {
            shown.push(MenuID);
        }
        else {
            var NewShown = shown.filter(e => e !== MenuID);
            shown = NewShown;
        }
    }
}

function getEmoji(type) {
    return "❓";
}

function copyVideoID(videoID, element) {
    // execCommand d'abord : il fonctionne dans les webviews ou la Clipboard API
    // se resout sans rien ecrire. Il doit rester synchrone (activation utilisateur).
    var copied = copyWithTextarea(videoID);

    if (copied === true) {
        showCopyResult(element, true);
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(videoID).catch(function () { });
        }
        return;
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(videoID).then(function () {
            showCopyResult(element, true);
        }).catch(function () {
            showCopyResult(element, false);
        });
    }
    else {
        showCopyResult(element, false);
    }
}

function copyWithTextarea(text) {
    var textarea = document.createElement("textarea");
    textarea.value = text;
    textarea.setAttribute("readonly", "");
    textarea.style.position = "fixed";
    textarea.style.top = "0";
    textarea.style.left = "0";
    textarea.style.width = "1px";
    textarea.style.height = "1px";
    textarea.style.opacity = "0";
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();
    textarea.setSelectionRange(0, textarea.value.length);

    var copied = false;
    try {
        copied = document.execCommand("copy");
    }
    catch (error) {
        copied = false;
    }

    document.body.removeChild(textarea);
    return copied;
}

function showCopyResult(element, copied) {
    if (element === undefined || element === null) {
        return;
    }

    var image = element.querySelector("img");
    if (image === null) {
        return;
    }

    if (element.dataset.originalSrc === undefined) {
        element.dataset.originalSrc = image.getAttribute("src");
    }

    if (copied === true) {
        image.setAttribute("src", "/src/assets/svg/verify.svg");
        element.classList.add("copied");
        element.classList.remove("copyFailed");
    }
    else {
        image.setAttribute("src", "/src/assets/svg/warning.svg");
        element.classList.add("copyFailed");
        element.classList.remove("copied");
    }

    if (element.copyTimer !== undefined) {
        clearTimeout(element.copyTimer);
    }

    element.copyTimer = setTimeout(function () {
        image.setAttribute("src", element.dataset.originalSrc);
        element.classList.remove("copied");
        element.classList.remove("copyFailed");
    }, 1200);
}

function showOrHideSong(name, element) {
    if (element != undefined && element.classList != undefined) {
        var found = true;
        for(tags in name) {
            if (!element.classList.contains(name[tags])) {
                found = false;
                element.style.display = "none";
            }
            if (name[tags] === "all") {
                found = true;
                element.style.display = "flex";
            }
        }
        if (found) {
            if (element.style.display === "none" || element.style.display === undefined || element.style.display === "") {
                element.style.display = "flex";
            }
        }
    }
}


async function addIFrame(playlist, videoID, top, category, text, short, premadePlayList, title, thumbnail, videoholder, div_card, videoType) {
    var length = 75;
    // Titre trop long : on coupe et on garde la place pour "...".
    if (title.length > length) {
        title = title.substring(0, length - 3) + "...";
    }

    var video_div = addCardData(div_card, title, text, thumbnail, false);
    addVideoCard(video_div, videoID, playlist, short, premadePlayList);

    videoholder.appendChild(div_card);

    showOrHideSong(shown, div_card);
}

async function parseResponse(playlist, videoID, top, category, fetchUrl, text, short, premadePlayList, latest, element, videoType) {
    try {
        //skip query with settings ?
        //Create a setting flag, retrieve it for here
        let doQuery = localStorage.getItem("IndividualsVids");
        if(doQuery == null){ doQuery = "true"; }
        
        if(doQuery === "true" || category === "Markdown" ){
            var response = await fetch(fetchUrl);
            var status = response.status;

            var videoholder = document.getElementById(element);
            let div_card = addCard(top, playlist, videoID, category, latest, premadePlayList, videoType, short);

            let SavedText = "";

            if (status === 200) {
                var jsonResponse = await response.json();
                JSONdata = jsonResponse;

                var title = JSONdata.title;
                var length = 75;
                var titleTrimed = title;
                // Meme troncature que dans addIFrame().
                if (title.length > length) {
                    titleTrimed = title.substring(0, length - 3) + "...";
                }
                var thumbnail = JSONdata.thumbnail_url;

                addIFrame(playlist, videoID, top, category, text, short, premadePlayList, titleTrimed, thumbnail, videoholder, div_card, videoType);

                return;
            }
            else if (status === 404) {
                addCardData(div_card, "404" + SavedText, "Vidéo supprimée !", "/src/assets/svg/link-broken.svg", true);
                videoholder.appendChild(div_card);
            }
            else if (status === 403) {
                addCardData(div_card, "403" + SavedText, "Vidéo privée !", "/src/assets/svg/link-broken.svg", true);
                videoholder.appendChild(div_card);
            }
            else if (status === 401) {
                addCardData(div_card, "401" + SavedText, "Vidéo sans embed !", "/src/assets/svg/link-broken.svg", true);
                videoholder.appendChild(div_card);
            }
            else {
                console.error(response);
                var jsonResponse = null;
            }
            showOrHideSong(shown, div_card);
        }
    } catch (error) {
        console.error(error + "\n" + videoID);
    }
}

function addCard(top, playlist, videoID, category, latest, premadePlayList, videoType, short) {
    var div_card = document.createElement("div");
    var classname = "";
    if (top) {
        classname += "top ";
    }
    if (playlist) {
        classname += "playlist ";
    }
    if (latest) {
        classname += "latest ";
    }

    if (premadePlayList) {
        classname += "premadePlayList ";
    }

    classname += "card " + category;
    div_card.className = classname;

    var divLogoHolder = document.createElement("div");
    divLogoHolder.id = "logoHolder";

    if (!premadePlayList) {
        var anchor = document.createElement("a");
        anchor.href = "?videoid=" + videoID;
        anchor.onclick = () => { };

        anchor.id = videoID;
        setScrollBehavior(anchor, "center");
        divLogoHolder.appendChild(anchor);

        var imageAnchor = document.createElement("img");
        imageAnchor.src = "/src/assets/svg/link.svg";
        imageAnchor.className = "topimg svg";
        anchor.appendChild(imageAnchor);
    }

    if (top) {
        var imageTop = document.createElement("img");
        imageTop.src = "/src/assets/svg/star.svg";
        imageTop.className = "topimg svg";
        divLogoHolder.appendChild(imageTop);
    }
    if (playlist) {
        var imagePlayList = document.createElement("img");
        imagePlayList.src = "/src/assets/svg/playlist.svg";
        imagePlayList.className = "playlistimg svg";
        divLogoHolder.appendChild(imagePlayList);
    }
    if (latest) {
        var imageNew = document.createElement("img");
        imageNew.src = "/src/assets/svg/new.svg";
        imageNew.className = "newimg svg";
        divLogoHolder.appendChild(imageNew);
    }
    if (premadePlayList) {
        var imagepremadePlayList = document.createElement("img");
        imagepremadePlayList.src = "/src/assets/svg/dj-turntable-vinyl.svg";
        imagepremadePlayList.className = "premadePlayList svg";
        divLogoHolder.appendChild(imagepremadePlayList);
    }

    // Lien "ouvrir sur YouTube" (page normale, pas l'embed).
    let url = getURL(premadePlayList, short, playlist, videoID, false);

    // Type d'ouverture, utilise par updateYoutubeOpenLinks().
    let openType = "watch";
    if (premadePlayList === true) {
        openType = "premade";
    }
    else if (short === true) {
        openType = "short";
    }
    else if (playlist === true) {
        openType = "playlist";
    }

    if(videoType === "music"){ //add also a music.youtube if it's a song
        var urlOpenYoutubeMusic = document.createElement("a");
        var musicUrl = url.replace("www.", "music.");
        // Un Short n'existe pas sur YouTube Music : on pointe la video equivalente.
        musicUrl = musicUrl.replace("music.youtube.com/shorts/", "music.youtube.com/watch?v=");
        urlOpenYoutubeMusic.href = musicUrl;
        urlOpenYoutubeMusic.dataset.youtubeOpen = openType;
        urlOpenYoutubeMusic.dataset.youtubeId = videoID;
        var imageOpenOnYoutubeMusic = document.createElement("img");
        imageOpenOnYoutubeMusic.src = "/src/assets/svg/trademark/youtube-music.svg";
        imageOpenOnYoutubeMusic.className = "OpenOnYoutube svg";

        urlOpenYoutubeMusic.appendChild(imageOpenOnYoutubeMusic);
        divLogoHolder.appendChild(urlOpenYoutubeMusic);
    }

    var urlOpenYoutube = document.createElement("a");
    urlOpenYoutube.href = url;
    urlOpenYoutube.dataset.youtubeOpen = openType;
    urlOpenYoutube.dataset.youtubeId = videoID;
    var imageOpenOnYoutube = document.createElement("img");
    imageOpenOnYoutube.src = "/src/assets/svg/trademark/youtube.svg";
    imageOpenOnYoutube.className = "OpenOnYoutube svg";

    urlOpenYoutube.appendChild(imageOpenOnYoutube);
    divLogoHolder.appendChild(urlOpenYoutube);

    //removed car Github ne supporte pas de chercher dans des fichier trop lourd
    /*
    var urlOpenGithub = document.createElement("a");
    if(videoType === "music"){
        urlOpenGithub.href = "https://github.com/search?q=" + videoID + "+repo:Altherneum/Altherneum.github.io+path:src/js/content/music.js&type=code";
    }
    else{
        urlOpenGithub.href = "https://github.com/search?q=" + videoID + "+repo:Altherneum/Altherneum.github.io+path:src/js/content/video.js&type=code";    
    }
    var imageOpenOnGithub = document.createElement("img");
    imageOpenOnGithub.src = "/src/assets/svg/trademark/github.svg";
    imageOpenOnGithub.className = "OpenOnGithub svg";

    urlOpenGithub.appendChild(imageOpenOnGithub);
    divLogoHolder.appendChild(urlOpenGithub);
    */

    var urlCopy = document.createElement("button");
    urlCopy.type = "button";
    urlCopy.title = "Copier l'identifiant";
    urlCopy.onclick = function () { copyVideoID(videoID, urlCopy); };

    var copyUrlImage = document.createElement("img");
    copyUrlImage.src = "/src/assets/svg/copy.svg";
    copyUrlImage.className = "copyurl svg";
    copyUrlImage.alt = "";

    urlCopy.appendChild(copyUrlImage);
    divLogoHolder.appendChild(urlCopy);

    div_card.appendChild(divLogoHolder);

    var categorys = category;
    let categoryList = categorys.split(" ");
    var categoryHolder = document.createElement("p");
    categoryHolder.className = "categoryList";

    if (categorys !== "Markdown") {
        for(categoryIndex in categoryList) {
            categoryHolder.textContent += " " + getEmoji(categoryList[categoryIndex]);
        }
    }

    div_card.appendChild(categoryHolder);

    return div_card;
}

function addCardData(div_card, title, text, thumbnail, error) {
    var video_title = document.createElement("h1");
    video_title.textContent = title;
    div_card.appendChild(video_title);

    var video_subtext = document.createElement("p");
    video_subtext.innerHTML = text;
    video_subtext.className = "textSub";
    div_card.appendChild(video_subtext);

    var video_div = document.createElement("div");
    video_div.className += "videoDiv";
    div_card.appendChild(video_div);

    var video_image = document.createElement("img");
    video_image.src = thumbnail;
    if (error) {
        video_image.style.width = "100%";
        video_image.style.height = "100%";
        video_image.style.maxWidth = "none";
        video_image.className = "svg";
    }
    video_image.loading = "lazy";
    video_div.appendChild(video_image);

    return video_div;
}

function addVideoCard(video_div, videoID, playlist, short, premadePlayList) {
    var video_button = document.createElement("button");
    video_button.dataset.youtubeButton = videoID;
    video_button.dataset.youtubePlayList = playlist;
    video_button.dataset.youtubeShort = short;
    video_button.dataset.youtubePremadePlayList = premadePlayList;

    video_button.setAttribute("onclick", "createIframe(this)");

    video_div.appendChild(video_button);
}

async function createIframe(event) {
    var videoID = event.dataset.youtubeButton;          // ID de la video ou liste d'IDs
    var playlist = event.dataset.youtubePlayList;       // "true" si playlist
    var short = event.dataset.youtubeShort;             // "true" si Short
    var premadePlayList = event.dataset.youtubePremadePlayList; // "true" si Auto Mix
    var youtubePlaceholder = event.parentNode;          // .videoDiv qui contient la miniature

    // emebed=true : on construit une URL /embed/.
    var url = getURL(premadePlayList === "true", short === "true", playlist === "true", videoID, true);

    console.log("Loading embed : " + url);

    var iframe = '<iframe src="' + url + '" title="YouTube video player" frameborder="0" allow="screen-wake-lock; accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>'
    var htmlString = '<div id=' + videoID + ' class="videoDiv">' + iframe + '</div>';

    var card = youtubePlaceholder.parentNode;
    var classname = card.className;
    card.className = classname + " playing";            // marque la carte comme active

    youtubePlaceholder.style.display = 'none';          // cache la miniature
    youtubePlaceholder.insertAdjacentHTML('beforebegin', htmlString);
    youtubePlaceholder.parentNode.removeChild(youtubePlaceholder);

    if (premadePlayList == true) {
        // Auto Mix : l'API YouTube met parfois du temps a creer la playlist.
        // On recharge l'iframe apres 1,5 s (equivalent d'un "refresh" manuel).
        setTimeout(() => {
            var vid = document.getElementById(videoID);
            vid.firstChild.remove();
            vid.innerHTML += iframe;
        }, 1500);
    }
}

// Construit l'URL YouTube (iframe ou page normale) selon le type de media.
// premadePlayList = Auto Mix, short = Short, playlist = playlist, emebed = iframe.
// Le reglage YouTubeLoop est lu dans localStorage a chaque appel.
function getURL(premadePlayList, short, playlist, videoID, emebed) {
    let loop;
    let autoplay = "&autoplay=1";
    let playlistarg;
    let rel = "&rel=0";
    let prot = "https://www.";
    let sitename = "youtube.com/"

    let preURL;
    if(emebed === true){
        preURL = prot + sitename + "embed/";   // lecteur integre
    }
    else
    {
        preURL = prot + sitename + "";         // page YouTube normale
    }

    // Auto Mix : Watch Videos ne boucle pas et utilise une liste d'IDs.
    if (premadePlayList === true) {
        if(emebed === true){
            playlistarg = "?playlist=" + videoID;              // embed : toute la liste
        }
        else
        {
            playlistarg = "watch_videos?video_ids=" + videoID; // site : Watch Videos
        }

        loop = "";

        if(emebed === true){
            let firstVideoID = videoID.split(",")[0];         // demarre sur la 1re video
            return preURL + firstVideoID + playlistarg + autoplay + loop + rel;
        }
        else
        {
            return preURL + playlistarg + autoplay + loop + rel;
        }
    }
    else {
        if (short === false) {
            // Reglage : null ou "false" = pas de boucle, sinon boucle active.
            let YouTubeLoop = localStorage.getItem('YouTubeLoop');
            if(YouTubeLoop === null || YouTubeLoop === "false"){
                YouTubeLoop = false;
            }
            else{
                YouTubeLoop = true;
            }

            // Video simple en embed : playlist=ID est obligatoire pour boucler.
            if (YouTubeLoop === true && playlist === false && emebed === true) {
                loop = "&loop=1";
                playlistarg = videoID + "?playlist=" + videoID;
            }
            // Video simple sur le site : meme regle que l'embed.
            else if (YouTubeLoop === true && playlist === false && emebed === false) {
                loop = "&loop=1";
                playlistarg = "watch?v=" + videoID + "&playlist=" + videoID;
            }
            // Playlist en embed : loop agit directement.
            else if (YouTubeLoop === true && playlist === true && emebed === true) {
                loop = "&loop=1";
                playlistarg = "?list=" + videoID + "&listType=playlist";
            }
            // Playlist sur le site : loop agit directement.
            else if (YouTubeLoop === true && playlist === true && emebed === false) {
                loop = "&loop=1";
                playlistarg = "playlist?list=" + videoID + "&listType=playlist";
            }
            // Memes cas, mais sans boucle.
            else if (YouTubeLoop === false && playlist === false && emebed === true) {
                loop = "&loop=0";
                playlistarg = videoID + "?si=Altherneum.fr";
            }
            else if (YouTubeLoop === false && playlist === false && emebed === false) {
                loop = "&loop=0";
                // "&si=" et non "?si=" : sinon le "?" est avale par le parametre v.
                playlistarg = "watch?v=" + videoID + "&si=Altherneum.fr";
            }
            else if (YouTubeLoop === false && playlist === true && emebed === true) {
                loop = "&loop=0";
                playlistarg = "?list=" + videoID + "&listType=playlist";
            }
            else if (YouTubeLoop === false && playlist === true && emebed === false) {
                loop = "&loop=0";
                playlistarg = "playlist?list=" + videoID + "&listType=playlist";
            }
        }
        else {
            // Short : URL minimale, l'autoplay est le premier parametre.
            loop = "";
            autoplay = "?autoplay=1";
            if (emebed === true) {
                playlistarg = videoID;                   // /embed/ID marche aussi pour un Short
            }
            else if (videoID.indexOf("shorts/") === 0) {
                playlistarg = videoID;                   // ID deja prefixe
            }
            else {
                playlistarg = "shorts/" + videoID;       // /shorts/ID obligatoire sur le site
            }
        }

        return preURL + playlistarg + autoplay + loop + rel;
    }
}

// Met a jour les liens "ouvrir sur YouTube" quand YouTubeLoop change.
// Le PHP rend deja le bon lien ; ceci evite un rechargement de page.
function updateYoutubeOpenLinks() {
    let loop = localStorage.getItem('YouTubeLoop') === 'true';   // reglage actuel
    let links = document.querySelectorAll('a[data-youtube-open]');

    for (let index = 0; index < links.length; index++) {
        let link = links[index];
        let openType = link.dataset.youtubeOpen;
        let videoID = link.dataset.youtubeId;
        let url = new URL(link.href);

        // Video simple : loop seul ne suffit pas, il faut aussi playlist=ID.
        if (openType === 'watch') {
            let loopValue = '0';
            if (loop === true) {
                loopValue = '1';
                url.searchParams.set('playlist', videoID);
            }
            else {
                url.searchParams.delete('playlist');
            }
            url.searchParams.set('loop', loopValue);
        }
        // Playlist : loop s'applique directement.
        else if (openType === 'playlist') {
            let loopValue = '0';
            if (loop === true) {
                loopValue = '1';
            }
            url.searchParams.set('loop', loopValue);
        }
        // premade et short : aucun parametre loop a changer.

        link.href = url.toString();
    }
}

async function setVideoScreenLocking() {
    //https://developer.mozilla.org/en-US/docs/Web/API/Screen_Wake_Lock_API
    try {
        if ("wakeLock" in navigator) {
            console.log("Screen Wake Lock API supported!");

            var wakeLock = null;

            if (document.visibilityState === 'visible') {
                wakeLock = await navigator.wakeLock.request("screen");
                console.log("Wake Lock is active!");

                wakeLock.addEventListener('release', () => {
                    console.log('Screen Wake State used : ' + !wakeLock.released);
                });
            }
            else {
                console.log("Screen is not visible : Document visibilty state ; " + document.visibilityState);
            }

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    console.log("Requesting WakeLock ...");
                    navigator.wakeLock.request('screen').then(result => {
                        wakeLock = result;
                        console.log(wakeLock);
                    });
                }
                else {
                    console.log("Releasing WakeLock ...");
                    console.log(wakeLock);

                    wakeLock.release();

                    if (wakeLock === null) {
                        console.log("WakeLock is equal to \"null\", release OK !");
                    } else {
                        console.log("WakeLock not equal to \"null\" ...");
                        if (wakeLock.released) {
                            console.log("WakeLock is released (sucess)");
                        }
                        else {
                            console.log("WakeLock is not released (error)");
                        }
                        console.log(wakeLock);
                    }
                }
            });
        }
        else {
            console.log("Wake lock is not supported by this browser.");
        }
    } catch (err) {
        console.error(err);
    }
}

// Le script est charge tot, avant les cartes, pour rester utilisable pendant
// le rendu des pages media volumineuses. Les liens n'existent donc pas encore
// a l'execution : on attend la fin du DOM. Sur les autres pages, l'appel ne
// trouve aucun lien : sans effet.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', updateYoutubeOpenLinks);
}
else {
    updateYoutubeOpenLinks();
}
