start()

async function start() {
    fetchIPv4();
    fetchIPv6();
    fetchLocalIp();

    await show();
}

function fetchIPv4() {
    fetch('https://api.ipify.org?format=json')
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            setIPv4(data.ip);
        })
        .catch(function () {
            setIPv4('Non disponible');
        });
}

function fetchIPv6() {
    fetch('https://api64.ipify.org?format=json')
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            setIPv6(data.ip);
        })
        .catch(function () {
            setIPv6('Non disponible');
        });
}

// getLocalIP() est fourni par /src/js/visitor-function.js
// Il ne faut pas le redéfinir ici : cela écrasait la version avec timeout
// et bloquait l'envoi des données visiteur sur cette page.
function fetchLocalIp() {
    if (typeof getLocalIP !== 'function') {
        setIPLocal('Non supporté');
        return;
    }

    getLocalIP().then(function (ipAddr) {
        if (ipAddr === '') {
            setIPLocal('Non disponible');
            return;
        }
        setIPLocal(ipAddr);
    }).catch(function () {
        setIPLocal('Non disponible');
    });
}

function setIPv4(string) {
    document.getElementById('ipv4').textContent = string;
}

function setIPv6(string) {
    document.getElementById('ipv6').textContent = string;
}

function setIPLocal(string) {
    document.getElementById('ipLocal').textContent = string;
}

function logIntoDocument(text, data) {
    var logger = document.getElementById('logger');
    if (logger === null) {
        return;
    }

    var heading = document.createElement('h1');
    heading.textContent = text;

    var paragraph = document.createElement('p');
    paragraph.textContent = formatValue(data);

    logger.appendChild(heading);
    logger.appendChild(paragraph);
    logger.appendChild(document.createElement('br'));
}

function logIntoDocumentHR() {
    var logger = document.getElementById('logger');
    if (logger === null) {
        return;
    }
    logger.appendChild(document.createElement('hr'));
}

function formatValue(value) {
    if (value === undefined || value === null) {
        return 'Non disponible';
    }

    if (typeof value === 'boolean') {
        if (value === true) {
            return 'Oui';
        }
        return 'Non';
    }

    if (typeof value === 'number') {
        if (isNaN(value) === true || isFinite(value) === false) {
            return 'Non disponible';
        }
        return String(value);
    }

    if (Array.isArray(value) === true) {
        if (value.length === 0) {
            return 'Aucun';
        }
        return value.join(', ');
    }

    if (typeof value === 'string') {
        if (value.length === 0) {
            return 'Non disponible';
        }
        return value;
    }

    if (typeof value === 'object') {
        try {
            return JSON.stringify(value);
        } catch (error) {
            return String(value);
        }
    }

    return String(value);
}

function formatBytes(bytes) {
    if (typeof bytes !== 'number') {
        return 'Non disponible';
    }
    if (isFinite(bytes) === false || bytes < 0) {
        return 'Non disponible';
    }

    var units = ['octets', 'Ko', 'Mo', 'Go', 'To'];
    var value = bytes;
    var index = 0;

    while (value >= 1024 && index < units.length - 1) {
        value = value / 1024;
        index = index + 1;
    }

    return value.toFixed(2) + ' ' + units[index] + ' (' + bytes + ' octets)';
}

function formatSeconds(seconds) {
    if (typeof seconds !== 'number') {
        return 'Non disponible';
    }
    if (isFinite(seconds) === false || seconds < 0) {
        return 'Non disponible';
    }
    return seconds + ' secondes';
}

function formatBrowserMemory(memory) {
    if (memory === undefined || memory === null) {
        return 'Non disponible';
    }
    return memory + ' GB';
}

async function show() {
    showLanguages();
    showSystemInfo();
    await showClientHints();
    showHardwareInfo();
    await showBatteryInfo();
    showGpuInfo();
    await showWebGpuInfo();
    showNetworkInfo();
    showScreenInfo();
    await showMediaInfo();
    await showPermissionsInfo();
    await showStorageInfo();
    showFeatureSupport();
    await showFingerprints();

    showCredentialInfo();
    showVisitorSentData();
    showGeolocationInfo();
}

function showLanguages() {
    logIntoDocumentHR();

    try {
        logIntoDocument('Langue : ', navigator.language);
        logIntoDocument('Langue(s) : ', navigator.languages);
    } catch (error) {
    }

    try {
        logIntoDocument('Fuseau horaire : ', Intl.DateTimeFormat().resolvedOptions().timeZone);
        logIntoDocument('Décalage UTC (minutes) : ', new Date().getTimezoneOffset());
        logIntoDocument('Locale (Intl) : ', Intl.DateTimeFormat().resolvedOptions().locale);
    } catch (error) {
    }
}

function showSystemInfo() {
    logIntoDocumentHR();

    try {
        logIntoDocument('OS (userAgentData.platform) : ', navigator.userAgentData.platform);
        logIntoDocument('Téléphone (mobile) : ', navigator.userAgentData.mobile);
    } catch (error) {
    }

    try {
        logIntoDocument('Plateforme (navigator.platform) : ', navigator.platform);
        logIntoDocument('OS / CPU (navigator.oscpu) : ', navigator.oscpu);
    } catch (error) {
    }

    try {
        logIntoDocument('Navigateur (vendor) : ', navigator.vendor);
        logIntoDocument('Application : ', navigator.appName);
        logIntoDocument('Version application : ', navigator.appVersion);
        logIntoDocument('Code application : ', navigator.appCodeName);
        logIntoDocument('Produit : ', navigator.product);
        logIntoDocument('Sous-produit : ', navigator.productSub);
    } catch (error) {
    }

    try {
        logIntoDocument('UserAgent : ', navigator.userAgent);
    } catch (error) {
    }

    try {
        logIntoDocument('Automatisation (webdriver) : ', navigator.webdriver);
        logIntoDocument('PDF intégré : ', navigator.pdfViewerEnabled);
        logIntoDocument('Cookies actifs : ', navigator.cookieEnabled);
        logIntoDocument('Java actif : ', navigator.javaEnabled());
    } catch (error) {
    }

    try {
        logIntoDocument('Do Not Track : ', navigator.doNotTrack);
        logIntoDocument('Global Privacy Control : ', navigator.globalPrivacyControl);
        logIntoDocument('Contexte sécurisé (HTTPS) : ', window.isSecureContext);
    } catch (error) {
    }
}

async function showClientHints() {
    logIntoDocumentHR();

    if (typeof navigator.userAgentData === 'undefined' || navigator.userAgentData === null) {
        logIntoDocument('User-Agent Client Hints : ', 'Non supportés par ce navigateur');
        return;
    }

    logIntoDocument('User-Agent Client Hints : ', 'Supportés');

    if (typeof navigator.userAgentData.getHighEntropyValues !== 'function') {
        logIntoDocument('High entropy values : ', 'Non supportés par ce navigateur');
        return;
    }

    try {
        var brands = [];
        var index;
        for (index = 0; index < navigator.userAgentData.brands.length; index = index + 1) {
            brands.push(navigator.userAgentData.brands[index].brand + ' ' + navigator.userAgentData.brands[index].version);
        }
        logIntoDocument('Marques (brands) : ', brands);
    } catch (error) {
    }

    try {
        var hints = await navigator.userAgentData.getHighEntropyValues([
            'architecture',
            'bitness',
            'formFactors',
            'fullVersionList',
            'model',
            'platformVersion',
            'uaFullVersion',
            'wow64'
        ]);

        logIntoDocument('Architecture : ', hints.architecture);
        logIntoDocument('Bitness : ', hints.bitness);
        logIntoDocument('WoW64 : ', hints.wow64);
        logIntoDocument('Modèle : ', hints.model);
        logIntoDocument('Version OS : ', hints.platformVersion);

        var versions = [];
        var versionIndex;
        if (hints.fullVersionList !== undefined && hints.fullVersionList !== null) {
            for (versionIndex = 0; versionIndex < hints.fullVersionList.length; versionIndex = versionIndex + 1) {
                versions.push(hints.fullVersionList[versionIndex].brand + ' ' + hints.fullVersionList[versionIndex].version);
            }
        }
        logIntoDocument('Versions complètes : ', versions);
        logIntoDocument('Form factors : ', hints.formFactors);
    } catch (error) {
        logIntoDocument('High entropy values : ', 'Non disponible (' + error.name + ')');
    }
}

function showHardwareInfo() {
    logIntoDocumentHR();

    try {
        if (navigator.hardwareConcurrency === undefined || navigator.hardwareConcurrency === null) {
            logIntoDocument('CPU (processeurs logiques) : ', 'Non disponible');
        } else {
            logIntoDocument('CPU (processeurs logiques) : ', navigator.hardwareConcurrency);
        }
    } catch (error) {
        logIntoDocument('CPU (processeurs logiques) : ', 'Non disponible');
    }

    try {
        logIntoDocument('RAM navigateur (deviceMemory) : ', formatBrowserMemory(navigator.deviceMemory));
    } catch (error) {
        logIntoDocument('RAM navigateur (deviceMemory) : ', 'Non disponible');
    }

    try {
        if (performance.memory !== undefined && performance.memory !== null) {
            logIntoDocument('Mémoire JS (limite) : ', formatBytes(performance.memory.jsHeapSizeLimit));
            logIntoDocument('Mémoire JS (utilisée) : ', formatBytes(performance.memory.usedJSHeapSize));
            logIntoDocument('Mémoire JS (totale) : ', formatBytes(performance.memory.totalJSHeapSize));
        } else {
            logIntoDocument('Mémoire JS (performance.memory) : ', 'Non disponible');
        }
    } catch (error) {
        logIntoDocument('Mémoire JS (performance.memory) : ', 'Non disponible');
    }

    try {
        logIntoDocument('Points tactiles (maxTouchPoints) : ', navigator.maxTouchPoints);
    } catch (error) {
    }

    logIntoDocument('Note CPU : ', 'Le modèle exact du processeur n\'est pas exposé par JavaScript');
}

async function showBatteryInfo() {
    logIntoDocumentHR();

    if (typeof navigator.getBattery !== 'function') {
        logIntoDocument('Batterie : ', 'Non supportée par ce navigateur');
        return;
    }

    try {
        var battery = await navigator.getBattery();
        logIntoDocument('Batterie : ', Math.round(battery.level * 100) + ' %');
        logIntoDocument('En charge : ', battery.charging);
        logIntoDocument('Temps de charge : ', formatSeconds(battery.chargingTime));
        logIntoDocument('Temps restant : ', formatSeconds(battery.dischargingTime));
    } catch (error) {
        logIntoDocument('Batterie : ', 'Non disponible (' + error.name + ')');
    }
}

function getWebGlDetails() {
    var canvas = null;
    var gl = null;

    try {
        canvas = document.createElement('canvas');
        gl = canvas.getContext('webgl');
        if (gl === null) {
            gl = canvas.getContext('experimental-webgl');
        }
    } catch (error) {
        gl = null;
    }

    if (gl === null) {
        return null;
    }

    var vendor = '';
    var renderer = '';

    try {
        var debugInfo = gl.getExtension('WEBGL_debug_renderer_info');
        if (debugInfo !== null) {
            vendor = gl.getParameter(debugInfo.UNMASKED_VENDOR_WEBGL);
            renderer = gl.getParameter(debugInfo.UNMASKED_RENDERER_WEBGL);
        }
        if (vendor === '' || vendor === null) {
            vendor = gl.getParameter(gl.VENDOR);
        }
        if (renderer === '' || renderer === null) {
            renderer = gl.getParameter(gl.RENDERER);
        }
    } catch (error) {
    }

    var details = {
        vendor: vendor,
        renderer: renderer,
        version: '',
        shadingLanguageVersion: '',
        maxTextureSize: 0,
        maxRenderbufferSize: 0,
        maxViewportDimensions: '',
        extensions: 0
    };

    try {
        details.version = gl.getParameter(gl.VERSION);
        details.shadingLanguageVersion = gl.getParameter(gl.SHADING_LANGUAGE_VERSION);
        details.maxTextureSize = gl.getParameter(gl.MAX_TEXTURE_SIZE);
        details.maxRenderbufferSize = gl.getParameter(gl.MAX_RENDERBUFFER_SIZE);

        var viewport = gl.getParameter(gl.MAX_VIEWPORT_DIMS);
        if (viewport !== null && viewport !== undefined && viewport.length !== undefined) {
            details.maxViewportDimensions = viewport[0] + ' x ' + viewport[1];
        }

        var extensions = gl.getSupportedExtensions();
        if (extensions !== null && extensions !== undefined) {
            details.extensions = extensions.length;
        }
    } catch (error) {
    }

    return details;
}

function getGraphicsApiSupport() {
    var apiList = [];

    if (typeof window.WebGLRenderingContext !== 'undefined') {
        apiList.push('WebGL');
    }
    if (typeof window.WebGL2RenderingContext !== 'undefined') {
        apiList.push('WebGL2');
    }
    if (typeof navigator.gpu !== 'undefined' && navigator.gpu !== null) {
        apiList.push('WebGPU');
    }

    if (apiList.length === 0) {
        return 'Aucune API graphique détectée';
    }

    return apiList;
}

function showGpuInfo() {
    logIntoDocumentHR();

    logIntoDocument('API graphique : ', getGraphicsApiSupport());

    var details = getWebGlDetails();
    if (details === null) {
        logIntoDocument('WebGL : ', 'Non supporté par ce navigateur');
        return;
    }

    logIntoDocument('GPU (fournisseur) : ', details.vendor);
    logIntoDocument('GPU (renderer) : ', details.renderer);
    logIntoDocument('WebGL (version) : ', details.version);
    logIntoDocument('GLSL (version) : ', details.shadingLanguageVersion);
    logIntoDocument('Texture maximale : ', details.maxTextureSize + ' px');
    logIntoDocument('Renderbuffer maximal : ', details.maxRenderbufferSize + ' px');
    logIntoDocument('Viewport maximal : ', details.maxViewportDimensions);
    logIntoDocument('Extensions WebGL : ', details.extensions);
    logIntoDocument('Note GPU : ', 'Le renderer peut être masqué ou générique selon le navigateur');
}

async function showWebGpuInfo() {
    logIntoDocumentHR();

    if (typeof navigator.gpu === 'undefined' || navigator.gpu === null) {
        logIntoDocument('WebGPU : ', 'Non supporté par ce navigateur');
        return;
    }

    try {
        var adapter = await navigator.gpu.requestAdapter();
        if (adapter === null || adapter === undefined) {
            logIntoDocument('WebGPU : ', 'Aucun adaptateur disponible');
            return;
        }

        var info = {};
        if (adapter.info !== undefined && adapter.info !== null) {
            info = adapter.info;
        }

        logIntoDocument('WebGPU (fournisseur) : ', info.vendor);
        logIntoDocument('WebGPU (architecture) : ', info.architecture);
        logIntoDocument('WebGPU (device) : ', info.device);
        logIntoDocument('WebGPU (description) : ', info.description);

        var features = [];
        if (adapter.features !== undefined && adapter.features !== null) {
            adapter.features.forEach(function (feature) {
                features.push(feature);
            });
        }
        logIntoDocument('WebGPU (features) : ', features);

        logWebGpuLimit(adapter.limits, 'maxTextureDimension2D');
        logWebGpuLimit(adapter.limits, 'maxBufferSize');
        logWebGpuLimit(adapter.limits, 'maxStorageBufferBindingSize');
        logWebGpuLimit(adapter.limits, 'maxUniformBufferBindingSize');
        logWebGpuLimit(adapter.limits, 'maxComputeWorkgroupStorageSize');
        logWebGpuLimit(adapter.limits, 'maxComputeInvocationsPerWorkgroup');
        logWebGpuLimit(adapter.limits, 'maxVertexBuffers');
        logWebGpuLimit(adapter.limits, 'maxBindGroups');
    } catch (error) {
        logIntoDocument('WebGPU : ', 'Non disponible (' + error.name + ' : ' + error.message + ')');
    }
}

function logWebGpuLimit(limits, name) {
    try {
        if (limits === undefined || limits === null) {
            return;
        }

        var value = limits[name];
        if (value === undefined || value === null) {
            return;
        }

        if (name === 'maxBufferSize' || name === 'maxStorageBufferBindingSize' || name === 'maxUniformBufferBindingSize') {
            logIntoDocument('WebGPU ' + name + ' : ', formatBytes(value));
            return;
        }

        logIntoDocument('WebGPU ' + name + ' : ', value);
    } catch (error) {
    }
}

function getNetworkConnection() {
    if (typeof getConnection === 'function') {
        return getConnection();
    }

    var connection = null;
    if (navigator.connection !== undefined && navigator.connection !== null) {
        connection = navigator.connection;
    } else if (navigator.mozConnection !== undefined && navigator.mozConnection !== null) {
        connection = navigator.mozConnection;
    } else if (navigator.webkitConnection !== undefined && navigator.webkitConnection !== null) {
        connection = navigator.webkitConnection;
    }
    return connection;
}

function logConnectionValue(label, value, unit) {
    if (value === undefined || value === null) {
        logIntoDocument(label + ' : ', 'Non disponible');
        return;
    }
    logIntoDocument(label + ' : ', value + unit);
}

function showNetworkInfo() {
    logIntoDocumentHR();

    try {
        logIntoDocument('En ligne : ', navigator.onLine);
    } catch (error) {
    }

    var connection = getNetworkConnection();
    if (connection === null || connection === undefined) {
        logIntoDocument('Informations réseau : ', 'Non supportées par ce navigateur');
        return;
    }

    logConnectionValue('Réseau (type)', connection.type, '');
    logConnectionValue('Réseau (effectiveType)', connection.effectiveType, '');
    logConnectionValue('Débit descendant (downlink)', connection.downlink, ' Mb/s');
    logConnectionValue('Débit maximal (downlinkMax)', connection.downlinkMax, ' Mb/s');
    logConnectionValue('Latence (rtt)', connection.rtt, ' ms');
    logIntoDocument('Économiseur de données : ', connection.saveData);
}

function getMediaQueryValue(query) {
    try {
        return window.matchMedia(query).matches;
    } catch (error) {
        return 'Non disponible';
    }
}

function getColorGamut() {
    if (getMediaQueryValue('(color-gamut: rec2020)') === true) {
        return 'rec2020';
    }
    if (getMediaQueryValue('(color-gamut: p3)') === true) {
        return 'p3';
    }
    if (getMediaQueryValue('(color-gamut: srgb)') === true) {
        return 'srgb';
    }
    return 'Non disponible';
}

function getColorSchemeName() {
    var prefersDark = getMediaQueryValue('(prefers-color-scheme: dark)');
    if (prefersDark === true) {
        return 'Sombre';
    }
    if (prefersDark === false) {
        return 'Clair';
    }
    return 'Non disponible';
}

function showScreenInfo() {
    logIntoDocumentHR();

    try {
        logIntoDocument('Écran (résolution) : ', screen.width + ' x ' + screen.height);
        logIntoDocument('Écran (disponible) : ', screen.availWidth + ' x ' + screen.availHeight);
        logIntoDocument('Profondeur couleur : ', screen.colorDepth + ' bits');
        logIntoDocument('Profondeur pixel : ', screen.pixelDepth + ' bits');
        logIntoDocument('Ratio de pixels : ', window.devicePixelRatio);
    } catch (error) {
    }

    try {
        logIntoDocument('Fenêtre (intérieure) : ', window.innerWidth + ' x ' + window.innerHeight);
        logIntoDocument('Fenêtre (extérieure) : ', window.outerWidth + ' x ' + window.outerHeight);
    } catch (error) {
    }

    try {
        if (screen.orientation !== undefined && screen.orientation !== null) {
            logIntoDocument('Orientation : ', screen.orientation.type + ' (' + screen.orientation.angle + '°)');
        } else {
            logIntoDocument('Orientation : ', 'Non disponible');
        }
    } catch (error) {
    }

    logIntoDocument('Thème préféré : ', getColorSchemeName());
    logIntoDocument('Animations réduites : ', getMediaQueryValue('(prefers-reduced-motion: reduce)'));
    logIntoDocument('Pointeur précis : ', getMediaQueryValue('(pointer: fine)'));
    logIntoDocument('Survol (hover) : ', getMediaQueryValue('(hover: hover)'));
    logIntoDocument('Gamut couleur : ', getColorGamut());
}

async function showMediaInfo() {
    logIntoDocumentHR();

    if (navigator.mediaDevices === undefined || navigator.mediaDevices === null || typeof navigator.mediaDevices.enumerateDevices !== 'function') {
        logIntoDocument('Périphériques média : ', 'Non supportés par ce navigateur');
    } else {
        try {
            var devices = await navigator.mediaDevices.enumerateDevices();
            var audioInput = 0;
            var audioOutput = 0;
            var videoInput = 0;
            var index;

            for (index = 0; index < devices.length; index = index + 1) {
                if (devices[index].kind === 'audioinput') {
                    audioInput = audioInput + 1;
                } else if (devices[index].kind === 'audiooutput') {
                    audioOutput = audioOutput + 1;
                } else if (devices[index].kind === 'videoinput') {
                    videoInput = videoInput + 1;
                }
            }

            logIntoDocument('Entrées audio (micros) : ', audioInput);
            logIntoDocument('Sorties audio (haut-parleurs) : ', audioOutput);
            logIntoDocument('Entrées vidéo (caméras) : ', videoInput);
            logIntoDocument('Note périphériques : ', 'Les noms restent vides sans permission explicite');
        } catch (error) {
            logIntoDocument('Périphériques média : ', 'Non disponible (' + error.name + ')');
        }
    }

    if (window.speechSynthesis === undefined || window.speechSynthesis === null) {
        logIntoDocument('Synthèse vocale : ', 'Non supportée par ce navigateur');
        return;
    }

    try {
        var voices = window.speechSynthesis.getVoices();
        logIntoDocument('Voix de synthèse vocale : ', voices.length);

        if (voices.length > 0) {
            var voiceNames = [];
            var voiceIndex;
            var maxVoices = voices.length;
            if (maxVoices > 10) {
                maxVoices = 10;
            }
            for (voiceIndex = 0; voiceIndex < maxVoices; voiceIndex = voiceIndex + 1) {
                voiceNames.push(voices[voiceIndex].name + ' (' + voices[voiceIndex].lang + ')');
            }
            logIntoDocument('Voix (aperçu) : ', voiceNames);
        } else {
            logIntoDocument('Voix (aperçu) : ', 'Liste potentiellement chargée après interaction');
        }
    } catch (error) {
    }
}

async function showPermissionsInfo() {
    logIntoDocumentHR();

    if (navigator.permissions === undefined || navigator.permissions === null || typeof navigator.permissions.query !== 'function') {
        logIntoDocument('Permissions : ', 'API non supportée par ce navigateur');
        return;
    }

    var names = [
        'geolocation',
        'notifications',
        'camera',
        'microphone',
        'clipboard-read',
        'clipboard-write',
        'midi',
        'persistent-storage',
        'push',
        'screen-wake-lock',
        'storage-access',
        'local-fonts'
    ];

    var results = [];
    var index;

    for (index = 0; index < names.length; index = index + 1) {
        var state = 'Non disponible';
        try {
            var status = await navigator.permissions.query({ name: names[index] });
            state = status.state;
        } catch (error) {
            state = 'Inconnu';
        }
        results.push(names[index] + ' : ' + state);
    }

    logIntoDocument('Permissions : ', results);
}

async function showStorageInfo() {
    logIntoDocumentHR();

    if (navigator.storage === undefined || navigator.storage === null) {
        logIntoDocument('Stockage : ', 'API non supportée par ce navigateur');
        return;
    }

    try {
        var estimate = await navigator.storage.estimate();
        logIntoDocument('Stockage utilisé : ', formatBytes(estimate.usage));
        logIntoDocument('Quota de stockage : ', formatBytes(estimate.quota));
    } catch (error) {
        logIntoDocument('Stockage : ', 'Non disponible (' + error.name + ')');
    }

    try {
        var persisted = await navigator.storage.persisted();
        logIntoDocument('Stockage persistant : ', persisted);
    } catch (error) {
    }
}

function showFeatureSupport() {
    logIntoDocumentHR();

    var localStorageAvailable = false;
    try {
        localStorageAvailable = window.localStorage !== null && typeof window.localStorage !== 'undefined';
    } catch (error) {
        localStorageAvailable = false;
    }

    var sessionStorageAvailable = false;
    try {
        sessionStorageAvailable = window.sessionStorage !== null && typeof window.sessionStorage !== 'undefined';
    } catch (error) {
        sessionStorageAvailable = false;
    }

    var features = [
        { name: 'WebAssembly', supported: typeof WebAssembly !== 'undefined' },
        { name: 'WebGL', supported: typeof window.WebGLRenderingContext !== 'undefined' },
        { name: 'WebGL2', supported: typeof window.WebGL2RenderingContext !== 'undefined' },
        { name: 'WebGPU', supported: typeof navigator.gpu !== 'undefined' },
        { name: 'WebRTC', supported: typeof window.RTCPeerConnection !== 'undefined' },
        { name: 'WebSocket', supported: typeof window.WebSocket !== 'undefined' },
        { name: 'Server-Sent Events', supported: typeof window.EventSource !== 'undefined' },
        { name: 'WebTransport', supported: typeof window.WebTransport !== 'undefined' },
        { name: 'WebUSB', supported: typeof navigator.usb !== 'undefined' },
        { name: 'Web Bluetooth', supported: typeof navigator.bluetooth !== 'undefined' },
        { name: 'Web Serial', supported: typeof navigator.serial !== 'undefined' },
        { name: 'WebHID', supported: typeof navigator.hid !== 'undefined' },
        { name: 'Gamepad', supported: typeof navigator.getGamepads === 'function' },
        { name: 'Service Worker', supported: typeof navigator.serviceWorker !== 'undefined' },
        { name: 'IndexedDB', supported: typeof window.indexedDB !== 'undefined' },
        { name: 'localStorage', supported: localStorageAvailable },
        { name: 'sessionStorage', supported: sessionStorageAvailable },
        { name: 'Notifications', supported: typeof window.Notification !== 'undefined' },
        { name: 'Payment Request', supported: typeof window.PaymentRequest !== 'undefined' },
        { name: 'WebAuthn', supported: typeof window.PublicKeyCredential !== 'undefined' },
        { name: 'Credential Management', supported: typeof navigator.credentials !== 'undefined' },
        { name: 'PasswordCredential', supported: typeof window.PasswordCredential !== 'undefined' },
        { name: 'Géolocalisation', supported: typeof navigator.geolocation !== 'undefined' },
        { name: 'MediaDevices', supported: typeof navigator.mediaDevices !== 'undefined' },
        { name: 'Synthèse vocale', supported: typeof window.speechSynthesis !== 'undefined' },
        { name: 'Reconnaissance vocale', supported: typeof window.SpeechRecognition !== 'undefined' || typeof window.webkitSpeechRecognition !== 'undefined' },
        { name: 'Web Crypto', supported: typeof window.crypto !== 'undefined' && typeof window.crypto.subtle !== 'undefined' },
        { name: 'SharedArrayBuffer', supported: typeof window.SharedArrayBuffer !== 'undefined' },
        { name: 'Atomics', supported: typeof window.Atomics !== 'undefined' },
        { name: 'OffscreenCanvas', supported: typeof window.OffscreenCanvas !== 'undefined' },
        { name: 'WebXR', supported: typeof navigator.xr !== 'undefined' },
        { name: 'Vibration', supported: typeof navigator.vibrate === 'function' },
        { name: 'Wake Lock', supported: typeof navigator.wakeLock !== 'undefined' },
        { name: 'Clipboard', supported: typeof navigator.clipboard !== 'undefined' },
        { name: 'File System Access', supported: typeof window.showOpenFilePicker === 'function' },
        { name: 'BroadcastChannel', supported: typeof window.BroadcastChannel !== 'undefined' },
        { name: 'ResizeObserver', supported: typeof window.ResizeObserver !== 'undefined' },
        { name: 'IntersectionObserver', supported: typeof window.IntersectionObserver !== 'undefined' },
        { name: 'Web Worker', supported: typeof window.Worker !== 'undefined' },
        { name: 'sendBeacon', supported: typeof navigator.sendBeacon === 'function' }
    ];

    var supportedList = [];
    var unsupportedList = [];
    var index;

    for (index = 0; index < features.length; index = index + 1) {
        if (features[index].supported === true) {
            supportedList.push(features[index].name);
        } else {
            unsupportedList.push(features[index].name);
        }
    }

    logIntoDocument('API supportées (' + supportedList.length + ') : ', supportedList);
    logIntoDocument('API non supportées (' + unsupportedList.length + ') : ', unsupportedList);
}

function hashText(text) {
    return new Promise(function (resolve) {
        if (typeof generateFingerprint !== 'function') {
            resolve('');
            return;
        }

        generateFingerprint(String(text)).then(function (hash) {
            resolve(hash);
        }).catch(function () {
            resolve('');
        });
    });
}

function getCanvasFingerprintData() {
    try {
        var canvas = document.createElement('canvas');
        canvas.width = 300;
        canvas.height = 60;

        var context = canvas.getContext('2d');
        if (context === null) {
            return '';
        }

        context.textBaseline = 'top';
        context.font = '14px Arial';
        context.fillStyle = '#f60';
        context.fillRect(100, 10, 62, 20);
        context.fillStyle = '#069';
        context.fillText('Altherneum logger', 2, 15);
        context.fillStyle = 'rgba(102, 204, 0, 0.7)';
        context.fillText('Altherneum logger', 4, 17);

        return canvas.toDataURL();
    } catch (error) {
        return '';
    }
}

function getWebGlFingerprintSource() {
    var details = getWebGlDetails();
    if (details === null) {
        return '';
    }

    return details.vendor + '|' +
        details.renderer + '|' +
        details.version + '|' +
        details.shadingLanguageVersion + '|' +
        details.maxTextureSize + '|' +
        details.extensions;
}

function getAudioFingerprintSource() {
    return new Promise(function (resolve) {
        var OfflineAudioContextClass = window.OfflineAudioContext || window.webkitOfflineAudioContext;
        if (OfflineAudioContextClass === undefined || OfflineAudioContextClass === null) {
            resolve('');
            return;
        }

        try {
            var context = new OfflineAudioContextClass(1, 44100, 44100);
            var oscillator = context.createOscillator();
            var compressor = context.createDynamicsCompressor();

            oscillator.type = 'triangle';
            oscillator.frequency.setValueAtTime(10000, context.currentTime);

            compressor.threshold.setValueAtTime(-50, context.currentTime);
            compressor.knee.setValueAtTime(40, context.currentTime);
            compressor.ratio.setValueAtTime(12, context.currentTime);
            compressor.attack.setValueAtTime(0, context.currentTime);
            compressor.release.setValueAtTime(0.25, context.currentTime);

            oscillator.connect(compressor);
            compressor.connect(context.destination);
            oscillator.start(0);

            context.startRendering().then(function (buffer) {
                var data = buffer.getChannelData(0);
                var samples = [];
                var index;
                for (index = 0; index < data.length; index = index + 100) {
                    samples.push(data[index].toFixed(6));
                }
                resolve(samples.join(','));
            }).catch(function () {
                resolve('');
            });
        } catch (error) {
            resolve('');
        }
    });
}

function getDetectedFonts() {
    var fontList = [
        'Arial',
        'Arial Black',
        'Calibri',
        'Cambria',
        'Cantarell',
        'Comic Sans MS',
        'Courier New',
        'DejaVu Sans',
        'DejaVu Serif',
        'FreeSans',
        'Georgia',
        'Helvetica',
        'Impact',
        'Liberation Sans',
        'Liberation Serif',
        'Lucida Console',
        'Menlo',
        'Monaco',
        'Nimbus Sans',
        'Noto Color Emoji',
        'Noto Sans',
        'Roboto',
        'Segoe UI',
        'Tahoma',
        'Times New Roman',
        'Trebuchet MS',
        'Ubuntu',
        'Verdana'
    ];
    var baseFontList = ['monospace', 'sans-serif', 'serif'];
    var testText = 'mmmmmmmmmmlli';
    var detected = [];

    try {
        var canvas = document.createElement('canvas');
        var context = canvas.getContext('2d');
        if (context === null) {
            return detected;
        }

        var baseWidths = {};
        var index;
        var baseIndex;

        for (index = 0; index < baseFontList.length; index = index + 1) {
            context.font = '72px ' + baseFontList[index];
            baseWidths[baseFontList[index]] = context.measureText(testText).width;
        }

        for (index = 0; index < fontList.length; index = index + 1) {
            var fontDetected = false;
            for (baseIndex = 0; baseIndex < baseFontList.length; baseIndex = baseIndex + 1) {
                context.font = '72px "' + fontList[index] + '", ' + baseFontList[baseIndex];
                var width = context.measureText(testText).width;
                if (width !== baseWidths[baseFontList[baseIndex]]) {
                    fontDetected = true;
                    break;
                }
            }

            if (fontDetected === true) {
                detected.push(fontList[index]);
            }
        }
    } catch (error) {
        return [];
    }

    return detected;
}

async function showFingerprints() {
    logIntoDocumentHR();

    logIntoDocument('Fingerprinting : ', 'Les empreintes ci-dessous peuvent identifier un navigateur sans cookie');

    var canvasData = getCanvasFingerprintData();
    var canvasHash = '';
    if (canvasData !== '') {
        canvasHash = await hashText(canvasData);
    }
    logIntoDocument('Empreinte canvas (SHA-256) : ', canvasHash);

    var webglSource = getWebGlFingerprintSource();
    var webglHash = '';
    if (webglSource !== '') {
        webglHash = await hashText(webglSource);
    }
    logIntoDocument('Empreinte WebGL (SHA-256) : ', webglHash);

    var audioSource = await getAudioFingerprintSource();
    var audioHash = '';
    if (audioSource !== '') {
        audioHash = await hashText(audioSource);
    }
    logIntoDocument('Empreinte audio (SHA-256) : ', audioHash);

    var fonts = getDetectedFonts();
    logIntoDocument('Polices détectées (' + fonts.length + ') : ', fonts);
}

function showCredentialInfo() {
    logIntoDocumentHR();

    var hasCredentialsContainer = false;
    try {
        hasCredentialsContainer = 'credentials' in navigator;
    } catch (error) {
        hasCredentialsContainer = false;
    }

    logIntoDocument('Credential Management API : ', hasCredentialsContainer);
    logIntoDocument('PasswordCredential : ', typeof window.PasswordCredential !== 'undefined');
    logIntoDocument('FederatedCredential : ', typeof window.FederatedCredential !== 'undefined');
    logIntoDocument('WebAuthn (PublicKeyCredential) : ', typeof window.PublicKeyCredential !== 'undefined');

    if (hasCredentialsContainer === false) {
        logIntoDocument('Accès aux mots de passe : ', 'Non supporté (CredentialsContainer absent)');
        return;
    }

    if (typeof window.PasswordCredential === 'undefined') {
        logIntoDocument('Accès aux mots de passe : ', 'Non supporté (PasswordCredential absent)');
        return;
    }

    if (typeof navigator.credentials.get !== 'function') {
        logIntoDocument('Accès aux mots de passe : ', 'Non supporté (méthode get absente)');
        return;
    }

    var request = null;

    try {
        request = navigator.credentials.get({ password: true, mediation: 'silent' });
    } catch (error) {
        logIntoDocument('Accès aux mots de passe : ', 'Non supporté (' + error.name + ' : ' + error.message + ')');
        return;
    }

    if (request === null || request === undefined || typeof request.then !== 'function') {
        logIntoDocument('Accès aux mots de passe : ', 'Aucune réponse du navigateur');
        return;
    }

    request.then(function (credential) {
        if (credential === null || credential === undefined) {
            logIntoDocument('Accès aux mots de passe : ', 'Aucun identifiant enregistré accessible');
            return;
        }
        logIntoDocument('Accès aux mots de passe : ', 'Un identifiant est disponible (contenu volontairement non affiché)');

    }).catch(function (error) {
        // Corrige l'erreur non catchée : "CredentialsContainer request is not supported"
        logIntoDocument('Accès aux mots de passe : ', 'Non supporté (' + error.name + ' : ' + error.message + ')');
    });
}

function showVisitorSentData() {
    logIntoDocumentHR();
    logIntoDocument('Données envoyées au site : ', 'POST /api/data (visitor.js)');

    if (typeof visitorBaseData === 'undefined' || visitorBaseData === null) {
        logIntoDocument('Empreinte visiteur du site : ', 'Non disponible');
        return;
    }

    var attempts = 0;

    function checkVisitorData() {
        if (visitorBaseData.fingerprint !== undefined && visitorBaseData.fingerprint !== '') {
            logIntoDocument('Empreinte visiteur du site (SHA-256) : ', visitorBaseData.fingerprint);

            var fields = [];
            var key;
            for (key in visitorBaseData) {
                if (visitorBaseData.hasOwnProperty(key)) {
                    fields.push(key);
                }
            }
            logIntoDocument('Champs envoyés (' + fields.length + ') : ', fields);
            return;
        }

        attempts = attempts + 1;
        if (attempts < 20) {
            setTimeout(checkVisitorData, 500);
        } else {
            logIntoDocument('Empreinte visiteur du site : ', 'Non disponible (données pas encore prêtes)');
        }
    }

    checkVisitorData();
}

function showGeolocationInfo() {
    logIntoDocumentHR();

    if (navigator.geolocation === undefined || navigator.geolocation === null) {
        logIntoDocument('Géolocalisation : ', 'Non supportée par ce navigateur');
        return;
    }

    logIntoDocument('Géolocalisation : ', 'Permission demandée (résultat ci-dessous)');

    try {
        navigator.geolocation.getCurrentPosition(
            geolocationCallBack,
            geolocationErrorCallBack,
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 }
        );
    } catch (error) {
        logIntoDocument('Géolocalisation : ', 'Erreur (' + error.name + ')');
    }
}

function geolocationCallBack(position) {
    logIntoDocument('Latitude : ', position.coords.latitude);
    logIntoDocument('Longitude : ', position.coords.longitude);
    logIntoDocument('Précision : ', position.coords.accuracy + ' m');
    logIntoDocumentHR();
}

function geolocationErrorCallBack(error) {
    var message = 'Indisponible';

    if (error.code === 1) {
        message = 'Permission refusée';
    } else if (error.code === 2) {
        message = 'Position indisponible';
    } else if (error.code === 3) {
        message = 'Délai dépassé';
    }

    logIntoDocument('Géolocalisation : ', message + ' (' + error.message + ')');
    logIntoDocumentHR();
}
