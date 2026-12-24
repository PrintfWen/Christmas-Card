const DEFAULT_VOLUME = 0.7;
const MUTE_KEY = 'print-wen:music-muted';
const VOLUME_KEY = 'print-wen:music-volume';

const MESSAGES = {
    unplayable: 'We couldn’t load “Jingle Bells”. Check your connection, then press play to try again.',
    blocked: 'Your browser paused the tune. Press play once more to start the music.',
    generic: 'The music could not start just now. Press play to try again.',
    buffering: 'Buffering Jingle Bells…',
};

function readSession(key) {
    try {
        return window.sessionStorage.getItem(key);
    } catch {
        return null;
    }
}

function writeSession(key, value) {
    try {
        window.sessionStorage.setItem(key, value);
    } catch {
        // Private mode or blocked storage: the player still works without remembering state.
    }
}

function clampVolume(value) {
    const number = Number.parseFloat(value);
    if (Number.isNaN(number)) {
        return DEFAULT_VOLUME;
    }
    return Math.min(1, Math.max(0, number));
}

/**
 * Wire up the floating music player. Nothing here calls play() until the
 * visitor presses the play button — no autoplay, ever.
 */
export function initMusicPlayers() {
    document.querySelectorAll('[data-player]').forEach(setupPlayer);
}

function setupPlayer(root) {
    const audio = root.querySelector('[data-player-audio]');
    const toggleButton = root.querySelector('[data-player-toggle]');
    const muteButton = root.querySelector('[data-player-mute]');
    const range = root.querySelector('[data-player-volume]');
    const percent = root.querySelector('[data-player-percent]');
    const status = root.querySelector('[data-player-status]');

    if (!audio || !toggleButton || !muteButton || !range || !percent || !status) {
        return;
    }

    audio.loop = true;
    audio.preload = 'metadata';

    let lastNonZeroVolume = DEFAULT_VOLUME;

    function setStatus(message) {
        status.textContent = message || '';
    }

    function effectiveVolume() {
        if (audio.muted) {
            return 0;
        }
        return clampVolume(audio.volume);
    }

    function paintVolume() {
        const value = effectiveVolume();
        const rounded = Math.round(value * 100);
        const isSilent = audio.muted || rounded === 0;

        range.value = String(value);
        range.style.setProperty('--fill', `${rounded}%`);
        percent.textContent = `${rounded}%`;
        root.classList.toggle('is-muted', isSilent);
        muteButton.setAttribute('aria-pressed', isSilent ? 'true' : 'false');
        muteButton.setAttribute('aria-label', isSilent ? 'Unmute music' : 'Mute music');
    }

    function paintPlayback() {
        const isPlaying = !audio.paused && !audio.ended;
        root.classList.toggle('is-playing', isPlaying);
        toggleButton.setAttribute('aria-pressed', isPlaying ? 'true' : 'false');
        toggleButton.setAttribute('aria-label', isPlaying ? 'Pause Jingle Bells' : 'Play Jingle Bells');
    }

    function describeError() {
        const code = audio.error ? audio.error.code : 0;

        // 2 = network, 3 = decode, 4 = source not supported. 1 = aborted (ignore).
        if (code === 2 || code === 3 || code === 4) {
            return MESSAGES.unplayable;
        }
        return MESSAGES.generic;
    }

    function showPlaybackError(error) {
        paintPlayback();

        if (error?.name === 'AbortError') {
            return;
        }
        if (error?.name === 'NotAllowedError') {
            setStatus(MESSAGES.blocked);
            return;
        }
        if (error?.name === 'NotSupportedError') {
            setStatus(MESSAGES.unplayable);
            return;
        }
        if (audio.error) {
            setStatus(describeError());
            return;
        }

        setStatus(MESSAGES.generic);
    }

    function restorePreferences() {
        const storedVolume = readSession(VOLUME_KEY);
        const parsedVolume = storedVolume === null ? DEFAULT_VOLUME : Number.parseFloat(storedVolume);
        const initialVolume = Number.isNaN(parsedVolume) ? DEFAULT_VOLUME : clampVolume(parsedVolume);

        audio.volume = initialVolume;
        lastNonZeroVolume = initialVolume > 0 ? initialVolume : DEFAULT_VOLUME;
        audio.muted = initialVolume === 0 ? true : readSession(MUTE_KEY) === '1';
        paintVolume();
    }

    toggleButton.addEventListener('click', async () => {
        if (!audio.paused) {
            audio.pause();
            return;
        }

        // A previous network failure leaves the element in an error state; reload before retrying.
        if (audio.error) {
            audio.load();
        }

        try {
            await audio.play();
        } catch (error) {
            showPlaybackError(error);
        }
    });

    muteButton.addEventListener('click', () => {
        const silent = audio.muted || audio.volume === 0;

        if (silent) {
            if (lastNonZeroVolume < 0.05) {
                lastNonZeroVolume = DEFAULT_VOLUME;
            }
            audio.muted = false;
            audio.volume = lastNonZeroVolume;
        } else {
            lastNonZeroVolume = clampVolume(audio.volume);
            audio.muted = true;
        }

        writeSession(MUTE_KEY, audio.muted ? '1' : '0');
        paintVolume();
    });

    range.addEventListener('input', () => {
        const value = clampVolume(range.value);

        if (value > 0) {
            audio.muted = false;
            audio.volume = value;
            lastNonZeroVolume = value;
            writeSession(VOLUME_KEY, String(value));
            writeSession(MUTE_KEY, '0');
        } else {
            audio.volume = 0;
            audio.muted = true;
            writeSession(VOLUME_KEY, '0');
            writeSession(MUTE_KEY, '1');
        }

        paintVolume();
    });

    audio.addEventListener('play', paintPlayback);
    audio.addEventListener('pause', () => {
        paintPlayback();
        if (status.textContent === MESSAGES.buffering) {
            setStatus('');
        }
    });
    audio.addEventListener('playing', () => {
        setStatus('');
        paintPlayback();
    });
    audio.addEventListener('waiting', () => {
        if (!audio.paused) {
            setStatus(MESSAGES.buffering);
        }
    });
    audio.addEventListener('canplay', () => {
        if (status.textContent === MESSAGES.buffering) {
            setStatus('');
        }
    });
    audio.addEventListener('error', () => {
        setStatus(describeError());
        paintPlayback();
    });

    restorePreferences();
    paintPlayback();
}
