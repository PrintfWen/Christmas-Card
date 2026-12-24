{{--
    Floating music player. No autoplay: the audio only starts after a deliberate
    press on the play button. The original track loops seamlessly.
--}}
<aside class="player" data-player aria-label="Music player for Jingle Bells">
    <div class="player__top">
        <span class="player__badge" aria-hidden="true">
            <svg><use href="#icon-snow"></use></svg>
        </span>

        <div class="player__meta">
            <p class="player__eyebrow">
                <span>Now playing</span>
                <span class="eq" data-player-eq aria-hidden="true">
                    <i></i><i></i><i></i><i></i><i></i>
                </span>
            </p>
            <p class="player__title">Jingle Bells</p>
        </div>

        <button
            type="button"
            class="player__toggle"
            data-player-toggle
            aria-label="Play Jingle Bells"
            aria-pressed="false"
        >
            <svg class="icon-play" aria-hidden="true"><use href="#icon-play"></use></svg>
            <svg class="icon-pause" aria-hidden="true"><use href="#icon-pause"></use></svg>
        </button>
    </div>

    <div class="player__bottom">
        <button
            type="button"
            class="player__mute"
            data-player-mute
            aria-label="Mute music"
            aria-pressed="false"
        >
            <svg class="icon-volume" aria-hidden="true"><use href="#icon-volume"></use></svg>
            <svg class="icon-muted" aria-hidden="true"><use href="#icon-muted"></use></svg>
        </button>

        <input
            type="range"
            class="player__range"
            data-player-volume
            min="0"
            max="1"
            step="0.01"
            value="0.7"
            aria-label="Music volume"
        >

        <span class="player__percent" data-player-percent aria-hidden="true">70%</span>
    </div>

    <p class="player__status" data-player-status role="status" aria-live="polite"></p>

    <audio
        data-player-audio
        src="{{ asset('audio/jingle-bells.mp3') }}"
        preload="metadata"
        loop
    ></audio>
</aside>
