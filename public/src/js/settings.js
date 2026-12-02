window.addEventListener('DOMContentLoaded', () => {
    console.log('settings.js loaded');
    syncMediaSettingsCookies();
    loadSettingsSwitch();
});

// Reglages lus aussi par le PHP : ils sont recopies en cookie.
// YouTubeLoop sert aux liens "ouvrir sur YouTube" construits par media/cards.php.
var mediaSettingsCookies = ["YoutubeShuffle", "IndividualsVids", "PlayListVideoAmount", "YouTubeLoop"];

function setSettingCookie(name, value) {
    var expires = new Date();
    expires.setFullYear(expires.getFullYear() + 1);
    document.cookie = name + "=" + encodeURIComponent(value) + "; path=/; expires=" + expires.toUTCString() + "; SameSite=Lax";
}

function getSettingCookie(name) {
    var parts = document.cookie.split(";");
    for (var index = 0; index < parts.length; index++) {
        var part = parts[index].trim();
        if (part.indexOf(name + "=") === 0) {
            return decodeURIComponent(part.substring(name.length + 1));
        }
    }
    return null;
}

function setPlayListVideoAmount(value) {
    localStorage.setItem("PlayListVideoAmount", value);
    setSettingCookie("PlayListVideoAmount", value);
}

function isMediaPage() {
    var path = window.location.pathname;
    if (path.indexOf("/admin/music") === 0) {
        return true;
    }
    if (path.indexOf("/admin/video") === 0) {
        return true;
    }
    return false;
}

function syncMediaSettingsCookies() {
    var changed = false;

    for (var index = 0; index < mediaSettingsCookies.length; index++) {
        var name = mediaSettingsCookies[index];
        var stored = localStorage.getItem(name);
        if (stored === null) {
            continue;
        }
        if (getSettingCookie(name) !== stored) {
            setSettingCookie(name, stored);
            changed = true;
        }
    }

    if (changed === true && isMediaPage() === true && sessionStorage.getItem("mediaSettingsSynced") !== "1") {
        sessionStorage.setItem("mediaSettingsSynced", "1");
        window.location.reload();
    }
}

function resetLocalStorage() {
    localStorage.clear();
    location.reload();
}

function resetWebSiteStorage() {
    localStorage.removeItem("theme");
    location.reload();
}

function SwitchYTIndividualsVids() {
    Switcher("IndividualsVids");
}

function SwitchYouTubeLoop() {
    Switcher("YouTubeLoop");
}

function SwitchYoutubeShuffle() {
    Switcher("YoutubeShuffle");
}

function SwitchOpenAllChapter() {
    Switcher("OpenAllChapter");
}

function SwitchCloseOnOpen() {
    Switcher("CloseOnOpen");
}

function SwitchTitre2() {
    Switcher("Titre2");
}

function SwitchTitre3Plus() {
    Switcher("Titre3Plus");
}

function SwitchShowSummary(){
    Switcher("ShowSummary");
}

function SwitchThemeTransparent(){
    Switcher("ThemeTransparent");
    if (localStorage.getItem('theme') !== 'transparent' && localStorage.getItem('ThemeTransparent') === "true") {
        setTheme('transparent');
    }
}

function SwitchBackgroundGride(){
    Switcher("BackgroundGride");
}

function Switcher(name) {
    var checkbox = document.getElementById(name);
    var state = checkbox.checked;
    localStorage.setItem(name, state);

    // Certains reglages sont relus cote serveur : on les copie en cookie.
    if (name === "YoutubeShuffle" || name === "IndividualsVids" || name === "YouTubeLoop") {
        setSettingCookie(name, state);
    }

    // Met a jour les liens "ouvrir sur YouTube" deja affiches, sans reload.
    if (name === "YouTubeLoop" && typeof updateYoutubeOpenLinks === "function") {
        updateYoutubeOpenLinks();
    }

    console.log("set " + name + " to " + state)
    setSwitch(name, null);
}

function setSwitch(name, defaultTrue) {
    var checkbox = document.getElementById(name);
    console.log("setting switch " + name);
    if(checkbox == null){ return; }
    
    var state = localStorage.getItem(name);

    if(state === undefined || state === null){
        if (defaultTrue) {
            checkbox.indeterminate = true;
            checkbox.classList.add("defaultTrue");
        }
        if (!defaultTrue) {
            checkbox.indeterminate = true;
            checkbox.classList.add("defaultFalse");
        }
    }
    else {
        // classList.remove : "className -= ..." produisait la classe "NaN".
        checkbox.classList.remove("defaultFalse");
        checkbox.classList.remove("defaultTrue");
        if (state === 'true') {
            checkbox.checked = true;
        }
        else if (state === 'false') {
            checkbox.checked = false;
        }
    }
}

function setInputValue(name, defaultValue) {
    var input = document.getElementById(name);
    if(input == null){ return; }
    
    var GotValue = localStorage.getItem(name);

    if(GotValue === undefined || GotValue === null){
        input.value = defaultValue;
        console.warn("Setting input " + name + " to default value ; " + defaultValue);
    }
    else {
        input.value = GotValue;
        console.log("Setting input " + name + " to found value ; " + GotValue);
    }
}

function loadSettingsSwitch() {
    setSwitch("YouTubeLoop", false);
    setSwitch("YoutubeShuffle", true);
    setInputValue("PlayListVideoAmount", 20);
    setInputValue("YouTubeVideoDelay", 20);
    setSwitch("IndividualsVids", true);
    setSwitch("OpenAllChapter", true);
    setSwitch("CloseOnOpen", false);
    setSwitch("Titre2", true);
    setSwitch("Titre3Plus", true);
    setSwitch("ShowSummary", true);
    setSwitch("BackgroundGride", true);

    setSwitch("ThemeTransparent", false);
    setTransparencyPowerSetting();
}

function setTransparencyPowerSetting(){
    if(localStorage.getItem("ThemeTransparent") === "true"){
        if(Number.isInteger(parseInt(localStorage.getItem('TransparencyPower')))){
            document.getElementById("TransparencyPower").value = localStorage.getItem('TransparencyPower');
        }
        else{
            document.getElementById("TransparencyPower").value = 0.1;
        }
    }
    else{
        if(document.getElementById("TransparencyPower") !== null){
            document.getElementById("TransparencyPower").value = 1;
        }
    }
}