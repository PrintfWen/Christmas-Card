"""Render "Paper Snowfall" - an original, royalty-free festive piano loop.

The piece is composed and synthesized from scratch with numpy and encoded
with lameenc. No samples, recordings or third-party compositions are used.

Usage:
    python scripts/generate_music.py

Output:
    public/audio/paper-snowfall.mp3  (80 seconds, seamlessly looping)
"""

from __future__ import annotations

import math
from pathlib import Path

import lameenc
import numpy as np

SR = 44100
BPM = 84
BEATS_PER_BAR = 4
BARS = 28
BEAT = 60.0 / BPM
BAR = BEAT * BEATS_PER_BAR
LOOP_SECONDS = BARS * BAR  # 80.0 seconds at 84 BPM
LOOP = int(round(LOOP_SECONDS * SR))
SWING = 0.16  # beats added to every off-beat eighth

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "public" / "audio" / "paper-snowfall.mp3"

rng = np.random.default_rng(1225)

left = np.zeros(LOOP, dtype=np.float64)
right = np.zeros(LOOP, dtype=np.float64)


def swing_beat(beat: float) -> float:
    """Turn a straight eighth-note grid into a gentle swing feel."""
    whole = math.floor(beat + 1e-9)
    frac = beat - whole

    if abs(frac - 0.5) < 1e-6:
        frac = 0.5 + SWING

    return whole + frac


def add(signal: np.ndarray, start_seconds: float, gain: float = 1.0, pan: float = 0.0) -> None:
    """Mix a mono signal into the stereo loop, wrapping tails for a seamless loop."""
    start = int(round(start_seconds * SR)) % LOOP
    angle = (pan + 1.0) * math.pi / 4.0
    idx = (start + np.arange(len(signal))) % LOOP
    left[idx] += signal * gain * math.cos(angle)
    right[idx] += signal * gain * math.sin(angle)


# ---------------------------------------------------------------------------
# Instruments
# ---------------------------------------------------------------------------


def make_piano(freq: float, duration: float, velocity: float = 0.6, brightness: float = 0.85) -> np.ndarray:
    """A soft, felted upright piano voice built from decaying partials."""
    tail = 2.6
    length = duration + tail
    t = np.arange(int(length * SR)) / SR

    tau = max(0.55, 2.05 - 0.0048 * (freq - 65.0))
    attack = 1.0 - np.exp(-t / 0.006)
    body = attack * np.exp(-t / tau)

    signal = np.zeros_like(t)
    partials = 8 if freq < 420 else 6
    inharmonicity = 0.00032

    for k in range(1, partials + 1):
        fk = freq * k * math.sqrt(1.0 + inharmonicity * k * k)
        if fk > SR * 0.42:
            break

        amp = (1.0 / (k**1.75)) * (brightness ** (k - 1))
        partial_env = np.exp(-t * (k - 1) * 0.85)
        signal += amp * np.sin(2 * np.pi * fk * t + 0.2 * k) * body * partial_env
        # A quiet, slightly sharp unison string gives a felt-piano shimmer.
        if k <= 3:
            signal += 0.22 * amp * np.sin(2 * np.pi * fk * 1.0018 * t + 0.7 * k) * body * np.exp(-t * 0.45)

    # Soft hammer / felt thump at the very start of the note.
    hammer = rng.standard_normal(len(t)) * np.exp(-t / 0.011) * (1.0 - np.exp(-t / 0.0008))
    signal += hammer * 0.035

    release = np.where(t > duration, np.exp(-(t - duration) / 0.24), 1.0)
    signal *= release

    fade = min(600, len(signal))
    signal[-fade:] *= np.linspace(1.0, 0.0, fade)

    peak = np.max(np.abs(signal))
    if peak > 0:
        signal /= peak

    return signal * (velocity**1.45)


def make_bass(freq: float, duration: float, velocity: float = 0.7) -> np.ndarray:
    """Warm upright bass: round fundamental, a touch of growl, soft pluck."""
    length = duration + 0.9
    t = np.arange(int(length * SR)) / SR
    env = (1.0 - np.exp(-t / 0.009)) * np.exp(-t / 1.35)

    signal = (
        1.0 * np.sin(2 * np.pi * freq * t)
        + 0.38 * np.sin(2 * np.pi * freq * 2 * t + 0.3) * np.exp(-t * 1.8)
        + 0.16 * np.sin(2 * np.pi * freq * 3 * t + 0.7) * np.exp(-t * 3.4)
        + 0.07 * np.sin(2 * np.pi * freq * 4 * t + 0.2) * np.exp(-t * 5.0)
    ) * env

    pluck = rng.standard_normal(len(t)) * np.exp(-t / 0.018) * 0.035
    signal += pluck

    release = np.where(t > duration, np.exp(-(t - duration) / 0.16), 1.0)
    signal *= release

    fade = 500
    signal[-fade:] *= np.linspace(1.0, 0.0, fade)

    signal /= max(1e-9, np.max(np.abs(signal)))
    return signal * (velocity**1.3)


def make_celesta(freq: float, duration: float, velocity: float = 0.6) -> np.ndarray:
    """Music-box sparkle used sparingly in the B section."""
    length = max(duration, 0.45) + 1.3
    t = np.arange(int(length * SR)) / SR
    env = (1.0 - np.exp(-t / 0.003)) * np.exp(-t / 0.55)

    signal = (
        np.sin(2 * np.pi * freq * t)
        + 0.34 * np.sin(2 * np.pi * freq * 2.76 * t) * np.exp(-t * 5.0)
        + 0.16 * np.sin(2 * np.pi * freq * 5.40 * t) * np.exp(-t * 9.0)
    ) * env

    fade = 500
    signal[-fade:] *= np.linspace(1.0, 0.0, fade)
    signal /= max(1e-9, np.max(np.abs(signal)))
    return signal * (velocity**1.3)


def bandpass(signal: np.ndarray, low: float, high: float) -> np.ndarray:
    """Simple zero-phase FFT band-pass for noise-based percussion."""
    spectrum = np.fft.rfft(signal)
    freqs = np.fft.rfftfreq(len(signal), 1 / SR)
    mask = 1.0 / (1.0 + (low / np.maximum(freqs, 1e-6)) ** 6)
    mask *= 1.0 / (1.0 + (freqs / high) ** 6)
    return np.fft.irfft(spectrum * mask, len(signal))


def make_brush(velocity: float = 0.5, length: float = 0.32) -> np.ndarray:
    """A soft snare brush: filtered noise with a slow, feathery swish."""
    n = int(length * SR)
    t = np.arange(n) / SR
    noise = bandpass(rng.standard_normal(n), 1100.0, 6200.0)
    env = (1.0 - np.exp(-t / 0.028)) * np.exp(-t / 0.085)
    signal = noise * env
    signal /= max(1e-9, np.max(np.abs(signal)))
    return signal * velocity


def make_ride(velocity: float = 0.2) -> np.ndarray:
    """A light ride-cymbal tick."""
    n = int(0.34 * SR)
    t = np.arange(n) / SR
    noise = bandpass(rng.standard_normal(n), 4200.0, 11000.0)
    shimmer = (
        np.sin(2 * np.pi * 5213 * t)
        + 0.6 * np.sin(2 * np.pi * 6871 * t + 0.4)
        + 0.4 * np.sin(2 * np.pi * 8347 * t + 1.1)
    ) * 0.2
    env = (1.0 - np.exp(-t / 0.002)) * np.exp(-t / 0.075)
    signal = (noise * 0.75 + shimmer) * env
    signal /= max(1e-9, np.max(np.abs(signal)))
    return signal * velocity


def make_sleigh_bell(velocity: float = 0.2) -> np.ndarray:
    """A tiny cluster of high, inharmonic jingles."""
    n = int(0.26 * SR)
    t = np.arange(n) / SR
    signal = np.zeros(n)

    for _ in range(7):
        freq = rng.uniform(2900.0, 7400.0)
        onset = rng.uniform(0.0, 0.016)
        local = np.clip(t - onset, 0.0, None)
        env = (1.0 - np.exp(-local / 0.0012)) * np.exp(-local / rng.uniform(0.04, 0.085))
        env[t < onset] = 0.0
        signal += np.sin(2 * np.pi * freq * t + rng.uniform(0, 6.28)) * env * rng.uniform(0.5, 1.0)

    signal /= max(1e-9, np.max(np.abs(signal)))
    return signal * velocity


def circular_convolve(signal: np.ndarray, impulse: np.ndarray) -> np.ndarray:
    """Convolve a loop with an impulse response and wrap the tail around."""
    n = len(signal)
    m = len(impulse)
    size = 1 << int(math.ceil(math.log2(n + m - 1)))
    result = np.fft.irfft(np.fft.rfft(signal, size) * np.fft.rfft(impulse, size), size)[: n + m - 1]

    folded = result[:n].copy()
    folded[: m - 1] += result[n:]
    return folded


def make_impulse(seconds: float = 2.1, decay: float = 0.55, seed: int = 7) -> np.ndarray:
    local_rng = np.random.default_rng(seed)
    n = int(seconds * SR)
    t = np.arange(n) / SR
    noise = local_rng.standard_normal(n) * np.exp(-t / decay)
    # Smooth the highs so the room feels warm and cosy.
    kernel = np.hanning(55)
    kernel /= kernel.sum()
    noise = np.convolve(noise, kernel, mode="same")
    # Early reflections.
    for delay_ms, amp in ((17, 0.55), (29, 0.42), (47, 0.32), (71, 0.22), (103, 0.16)):
        pos = int(delay_ms * SR / 1000)
        if pos < n:
            noise[pos] += amp * (1 if local_rng.random() > 0.5 else -1)
    noise[: int(0.004 * SR)] *= np.linspace(0.0, 1.0, int(0.004 * SR))
    noise /= max(1e-9, np.max(np.abs(noise)))
    return noise


# ---------------------------------------------------------------------------
# Harmony
# ---------------------------------------------------------------------------

CHORDS: dict[str, dict[str, object]] = {
    "Cmaj9": {"keys": [48, 55, 59, 62, 64], "bass": 36, "alt": 43},
    "C69": {"keys": [48, 55, 57, 62, 64, 67], "bass": 36, "alt": 43},
    "Am9": {"keys": [45, 52, 59, 60, 64], "bass": 33, "alt": 40},
    "Dm9": {"keys": [50, 53, 57, 60, 64], "bass": 38, "alt": 45},
    "G13": {"keys": [43, 53, 57, 59, 64], "bass": 43, "alt": 50},
    "Em7": {"keys": [40, 47, 50, 55, 59, 62], "bass": 40, "alt": 47},
    "A7b13": {"keys": [45, 52, 55, 61, 65], "bass": 45, "alt": 52},
    "A7b9": {"keys": [45, 52, 55, 58, 61], "bass": 45, "alt": 52},
    "Fmaj9": {"keys": [41, 48, 55, 57, 60, 64], "bass": 41, "alt": 48},
    "F#dim7": {"keys": [42, 48, 51, 57, 60], "bass": 42, "alt": 48},
}

# Each bar holds one chord, or two chords split evenly across the bar.
BARS_HARMONY: list[tuple[str, ...]] = [
    # A (8)
    ("Cmaj9",), ("Am9",), ("Dm9",), ("G13",),
    ("Em7",), ("A7b13",), ("Dm9", "G13"), ("C69",),
    # B (8)
    ("Fmaj9",), ("F#dim7",), ("Em7",), ("A7b9",),
    ("Dm9",), ("G13",), ("Cmaj9",), ("A7b13",),
    # A' (8)
    ("Cmaj9",), ("Am9",), ("Dm9",), ("G13",),
    ("Em7",), ("A7b13",), ("Dm9", "G13"), ("C69",),
    # Outro / turnaround (4)
    ("Dm9",), ("G13",), ("Cmaj9",), ("C69",),
]

# Original melody: (beat in bar, midi note, duration in beats, velocity).
MELODY: list[list[tuple[float, int, float, float]]] = [
    # A
    [(0, 76, 1.0, .68), (1, 74, .5, .58), (1.5, 72, .5, .56), (2, 71, .5, .55), (2.5, 72, .5, .56), (3, 74, 1.0, .62)],
    [(0, 76, 1.5, .68), (1.5, 72, .5, .56), (2, 71, .5, .54), (2.5, 69, .5, .52), (3, 71, 1.0, .58)],
    [(0, 77, 1.0, .68), (1, 76, .5, .58), (1.5, 74, .5, .56), (2, 72, 1.0, .6), (3, 69, 1.0, .56)],
    [(0, 71, .5, .56), (0.5, 74, .5, .58), (1, 76, 1.0, .64), (2, 77, 1.0, .66), (3, 76, .5, .58), (3.5, 74, .5, .54)],
    [(0, 79, 1.0, .7), (1, 76, .5, .58), (1.5, 74, .5, .56), (2, 71, .5, .54), (2.5, 74, .5, .56), (3, 76, 1.0, .62)],
    [(0, 76, .5, .6), (0.5, 74, .5, .56), (1, 73, 1.0, .62), (2, 74, .5, .56), (2.5, 76, .5, .58), (3, 77, 1.0, .64)],
    [(0, 76, 1.0, .64), (1, 74, .5, .56), (1.5, 72, .5, .54), (2, 74, 1.0, .6), (3, 71, .5, .54), (3.5, 74, .5, .58)],
    [(0, 72, 1.5, .64), (1.5, 71, .5, .54), (2, 72, .5, .56), (2.5, 74, .5, .58), (3, 76, 1.0, .64)],
    # B
    [(0, 81, 1.0, .72), (1, 79, .5, .6), (1.5, 76, .5, .58), (2, 79, 1.0, .64), (3, 76, 1.0, .6)],
    [(0, 78, 1.0, .68), (1, 76, .5, .58), (1.5, 72, .5, .54), (2, 75, 1.0, .62), (3, 72, .5, .54), (3.5, 69, .5, .52)],
    [(0, 71, .5, .56), (0.5, 74, .5, .58), (1, 76, 1.5, .66), (2.5, 79, .5, .62), (3, 76, 1.0, .6)],
    [(0, 73, 1.0, .64), (1, 76, .5, .58), (1.5, 74, .5, .56), (2, 70, 1.0, .6), (3, 69, 1.0, .56)],
    [(0, 74, 1.0, .64), (1, 77, .5, .6), (1.5, 76, .5, .58), (2, 74, 1.0, .62), (3, 72, 1.0, .58)],
    [(0, 77, 1.0, .66), (1, 76, .5, .58), (1.5, 74, .5, .56), (2, 71, 1.0, .6), (3, 74, .5, .56), (3.5, 76, .5, .6)],
    [(0, 76, 1.5, .68), (1.5, 74, .5, .56), (2, 72, 1.0, .6), (3, 71, 1.0, .58)],
    [(0, 69, 1.0, .58), (1, 73, .5, .56), (1.5, 76, .5, .6), (2, 77, 1.0, .64), (3, 76, .5, .58), (3.5, 74, .5, .56)],
    # A'
    [(0, 76, 1.0, .7), (1, 74, .5, .6), (1.5, 72, .5, .58), (2, 71, .5, .56), (2.5, 72, .5, .58), (3, 74, 1.0, .64)],
    [(0, 76, 1.5, .7), (1.5, 72, .5, .58), (2, 71, .5, .56), (2.5, 69, .5, .54), (3, 71, .5, .56), (3.5, 72, .5, .58)],
    [(0, 77, 1.0, .7), (1, 76, .5, .6), (1.5, 74, .5, .58), (2, 72, 1.0, .62), (3, 69, 1.0, .58)],
    [(0, 71, .5, .58), (0.5, 74, .5, .6), (1, 76, 1.0, .66), (2, 77, 1.0, .68), (3, 76, .5, .6), (3.5, 74, .5, .56)],
    [(0, 79, .5, .68), (0.5, 81, .5, .7), (1, 79, .5, .62), (1.5, 76, .5, .58), (2, 74, .5, .58), (2.5, 71, .5, .56), (3, 74, 1.0, .62)],
    [(0, 76, .5, .62), (0.5, 74, .5, .58), (1, 73, 1.0, .64), (2, 74, .5, .58), (2.5, 76, .5, .6), (3, 77, .5, .64), (3.5, 74, .5, .56)],
    [(0, 76, 1.0, .66), (1, 74, .5, .58), (1.5, 72, .5, .56), (2, 74, 1.0, .62), (3, 71, .5, .56), (3.5, 74, .5, .6)],
    [(0, 76, 1.0, .66), (1, 74, .5, .58), (1.5, 72, .5, .56), (2, 72, 2.0, .62)],
    # Outro
    [(0, 74, 1.0, .58), (1, 72, 1.0, .52), (2, 69, 2.0, .5)],
    [(0, 71, 1.0, .55), (1, 69, 1.0, .5), (2, 67, 2.0, .48)],
    [(0, 64, 1.0, .46), (1, 67, 1.0, .48), (2, 72, 2.0, .54)],
    [(0, 64, 2.0, .46), (2, 71, .5, .44), (2.5, 72, .5, .46), (3, 74, .5, .48), (3.5, 76, .5, .52)],
]


def midi_to_freq(note: int) -> float:
    return 440.0 * 2.0 ** ((note - 69) / 12.0)


# ---------------------------------------------------------------------------
# Arrangement
# ---------------------------------------------------------------------------

for bar in range(BARS):
    bar_start = bar * BAR

    # --- Piano melody ------------------------------------------------------
    for beat, note, duration, velocity in MELODY[bar]:
        start = bar_start + swing_beat(beat) * BEAT
        piano = make_piano(midi_to_freq(note), duration * BEAT * 0.92, velocity, brightness=0.82)
        pan = np.clip((note - 67) / 48.0, -0.28, 0.3)
        add(piano, start, gain=0.62, pan=pan)

        # Octave shimmer in A' on the long notes.
        if 16 <= bar <= 23 and duration >= 1.0:
            add(
                make_piano(midi_to_freq(note + 12), duration * BEAT * 0.8, velocity * 0.32, brightness=0.7),
                start + 0.012,
                gain=0.42,
                pan=min(0.5, pan + 0.28),
            )

        # Music-box / celesta sparkle in the B section.
        if 8 <= bar <= 15:
            add(
                make_celesta(midi_to_freq(note + 12), duration * BEAT * 0.85, velocity * 0.45),
                start + 0.018,
                gain=0.34,
                pan=0.38,
            )

    # --- Celesta twinkles for the turnaround & final bar -------------------
    if bar in (23, 26):
        for beat, note in ((2.5, 84), (3.0, 88), (3.5, 91)):
            add(make_celesta(midi_to_freq(note), 0.5, 0.26), bar_start + swing_beat(beat) * BEAT, gain=0.3, pan=0.42)

    # --- Piano comping -----------------------------------------------------
    if bar in (0, 1):
        hits = [(0, 1.7, 0.45, 0.0), (2.66, 0.9, 0.28, 0.0)]
    elif bar in (24, 25, 26, 27):
        hits = [(0, 1.8, 0.46, 0.0), (2.66, 1.0, 0.3, 0.0)]
    elif bar in (8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23):
        hits = [(0, 1.35, 0.6, 0.0), (1.66, 0.5, 0.36, 0.0), (2.66, 0.85, 0.46, 0.0)]
    else:
        hits = [(0, 1.5, 0.55, 0.0), (1.66, 0.55, 0.33, 0.0), (2.66, 0.95, 0.42, 0.0)]

    for beat, duration, velocity, _ in hits:
        chord = BARS_HARMONY[bar][0] if len(BARS_HARMONY[bar]) == 1 or beat < 2 else BARS_HARMONY[bar][1]
        if len(BARS_HARMONY[bar]) == 2 and beat == 2.66:
            chord = BARS_HARMONY[bar][1]
        voicing = CHORDS[chord]["keys"]
        for i, note in enumerate(voicing):
            offset = i * 0.013
            add(
                make_piano(midi_to_freq(note), duration * BEAT * 0.9, velocity * (0.84 + 0.035 * i), brightness=0.62),
                bar_start + swing_beat(beat) * BEAT + offset,
                gain=0.37,
                pan=-0.18 + 0.07 * i,
            )

    # Second half of split bars: make sure the new chord lands clearly on beat 3.
    if len(BARS_HARMONY[bar]) == 2 and bar not in (6, 22):
        chord = BARS_HARMONY[bar][1]
        for i, note in enumerate(CHORDS[chord]["keys"]):
            add(
                make_piano(midi_to_freq(note), 0.95 * BEAT, 0.44, brightness=0.62),
                bar_start + 2.0 * BEAT + i * 0.013,
                gain=0.37,
                pan=-0.18 + 0.07 * i,
            )

    # --- Bass --------------------------------------------------------------
    harmony = BARS_HARMONY[bar]

    def add_bass(beat_pos: float, note: int, duration_beats: float, velocity: float) -> None:
        add(
            make_bass(midi_to_freq(note), duration_beats * BEAT, velocity),
            bar_start + beat_pos * BEAT,
            gain=0.5,
            pan=-0.04,
        )

    if len(harmony) == 1:
        root = CHORDS[harmony[0]]["bass"]
        alt = CHORDS[harmony[0]]["alt"]
        if bar in (0, 1) or bar in (24, 25, 26):
            add_bass(0.0, root, 1.9, 0.56)
            add_bass(2.66, alt, 0.85, 0.36)
        elif bar == 27:
            add_bass(0.0, root, 1.9, 0.5)
            add_bass(2.66, alt, 0.75, 0.34)
        else:
            add_bass(0.0, root, 1.6, 0.68)
            add_bass(2.66, alt, 0.9, 0.48)
            if 8 <= bar <= 23:
                # A soft chromatic approach into the next bar's root.
                next_root = CHORDS[BARS_HARMONY[(bar + 1) % BARS][0]]["bass"]
                approach = next_root + (1 if next_root <= root else -1)
                add_bass(3.66, approach, 0.42, 0.3)
    else:
        first, second = harmony
        add_bass(0.0, CHORDS[first]["bass"], 1.35, 0.64)
        add_bass(1.66, CHORDS[first]["alt"], 0.48, 0.36)
        add_bass(2.0, CHORDS[second]["bass"], 1.1, 0.62)
        add_bass(3.33, CHORDS[second]["alt"], 0.55, 0.4)

    # --- Brushes, ride & sleigh bells -------------------------------------
    brushes_on = bar not in (0, 1, 24, 25, 26, 27)
    if bar in (2, 3, 4, 5, 6, 7):
        for beat, vel in ((1.0, 0.34), (3.0, 0.38)):
            add(make_brush(vel), bar_start + beat * BEAT + 0.012, gain=0.36, pan=0.12)
    elif brushes_on:
        for beat, vel in ((1.0, 0.48), (3.0, 0.52)):
            add(make_brush(vel), bar_start + beat * BEAT + 0.014, gain=0.4, pan=0.12)
        # A little brush tap on the swung "and of 2".
        add(make_brush(0.2, 0.22), bar_start + swing_beat(2.5) * BEAT, gain=0.3, pan=0.2)
    elif bar in (25, 26):
        add(make_brush(0.22, 0.26), bar_start + 3.0 * BEAT + 0.015, gain=0.3, pan=0.12)

    ride_bars = set(range(8, 16)) | set(range(16, 24))
    if bar in ride_bars:
        pattern = [(0.0, 0.18), (1.0, 0.15), (1.66, 0.14), (2.0, 0.18), (2.66, 0.14), (3.0, 0.15), (3.66, 0.13)]
        if bar in (16, 17, 18, 19):
            pattern = [(0.0, 0.14), (1.0, 0.11), (2.0, 0.14), (3.0, 0.11)]
        for beat, vel in pattern:
            pos = swing_beat(beat) if beat not in (1.0, 2.0, 3.0, 0.0) else beat
            add(make_ride(vel), bar_start + pos * BEAT, gain=0.35, pan=0.36)

    bell_bars = set(range(8, 16)) | {16, 17, 18, 19, 20, 21, 22, 23, 26, 27}
    if bar in bell_bars:
        rattle = [(0.0, 0.2), (0.5, 0.1), (1.0, 0.16), (1.5, 0.09), (2.0, 0.18), (2.5, 0.1), (3.0, 0.16), (3.5, 0.09)]
        if bar in (26, 27):
            rattle = [(0.0, 0.14), (1.0, 0.11), (2.0, 0.14), (3.0, 0.11)]
        for beat, vel in rattle:
            add(make_sleigh_bell(vel), bar_start + swing_beat(beat) * BEAT + rng.uniform(-0.008, 0.008), gain=0.28, pan=0.48)


# ---------------------------------------------------------------------------
# Space, glue and master
# ---------------------------------------------------------------------------

# Warm room reverb, folded circularly so the loop point stays seamless.
ir_left = make_impulse(2.2, 0.58, seed=11)
ir_right = make_impulse(2.2, 0.58, seed=29)
wet_left = circular_convolve(left, ir_left)
wet_right = circular_convolve(right, ir_right)

left = left + wet_left * 0.15
right = right + wet_right * 0.15

# Gentle, loop-safe high-pass to remove sub rumble.
frequencies = np.fft.rfftfreq(LOOP, 1 / SR)
high_pass = 1.0 / (1.0 + (28.0 / np.maximum(frequencies, 1e-6)) ** 4)
left = np.fft.irfft(np.fft.rfft(left) * high_pass, LOOP)
right = np.fft.irfft(np.fft.rfft(right) * high_pass, LOOP)

# Soft-knee bus saturation via tanh, then peak-normalise.
peak = max(np.max(np.abs(left)), np.max(np.abs(right)))
pre_rms = math.sqrt(float(np.mean((left / peak) ** 2 + (right / peak) ** 2) / 2.0))
print(f"Pre-master  : peak-normalised RMS {20 * math.log10(pre_rms):.2f} dBFS")
left = np.tanh((left / peak) * 0.72)
right = np.tanh((right / peak) * 0.72)
peak = max(np.max(np.abs(left)), np.max(np.abs(right)))
left = left / peak * 0.9
right = right / peak * 0.9

rms = math.sqrt(float(np.mean(left**2 + right**2) / 2.0))
print(f"Loop length : {LOOP_SECONDS:.2f}s ({LOOP} samples)")
print(f"Peak        : {20 * math.log10(max(np.max(np.abs(left)), np.max(np.abs(right)))):.2f} dBFS")
print(f"RMS         : {20 * math.log10(rms):.2f} dBFS")

OUT.parent.mkdir(parents=True, exist_ok=True)

pcm = np.empty(LOOP * 2, dtype=np.int16)
pcm[0::2] = np.clip(left * 32767.0, -32768, 32767).astype(np.int16)
pcm[1::2] = np.clip(right * 32767.0, -32768, 32767).astype(np.int16)

encoder = lameenc.Encoder()
encoder.set_bit_rate(160)
encoder.set_in_sample_rate(SR)
encoder.set_channels(2)
encoder.set_quality(2)
encoded = encoder.encode(pcm.tobytes()) + encoder.flush()

OUT.write_bytes(encoded)
print(f"Wrote       : {OUT.relative_to(ROOT)} ({len(encoded) / 1024:.1f} KiB)")
