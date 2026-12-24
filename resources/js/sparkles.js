const PALETTE = ['#D8AF68', '#C65B54', '#28513D', '#762F3B', '#EBD1CB'];

const STAR_MARKUP =
    '<svg viewBox="-20 -20 40 40" aria-hidden="true" focusable="false"><path d="M0-18C2-6 6-2 18 0C6 2 2 6 0 18C-2 6-6 2-18 0C-6-2-2-6 0-18Z" fill="currentColor"/></svg>';

export function prefersReducedMotion() {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/**
 * Spawn a handful of self-removing paper sparkles from a point on the screen.
 * Purely decorative: skipped entirely when the visitor prefers reduced motion.
 */
export function burstSparkles(x, y, options = {}) {
    if (prefersReducedMotion() || typeof document === 'undefined') {
        return;
    }

    const {
        count = 10,
        colors = PALETTE,
        radius = 82,
        spread = 360,
        angle = -90,
        size = 14,
    } = options;

    const prefersReduced = prefersReducedMotion();
    if (prefersReduced) {
        return;
    }

    for (let index = 0; index < count; index += 1) {
        const sparkle = document.createElement('span');
        const isDot = index % 4 === 3;
        const direction = ((angle + (Math.random() - 0.5) * spread) * Math.PI) / 180;
        const distance = radius * (0.5 + Math.random() * 0.7);
        const sparkleSize = (isDot ? 5 : size * 0.62) + Math.random() * (isDot ? 4 : size * 0.6);
        const duration = 620 + Math.random() * 420;

        sparkle.className = isDot ? 'sparkle sparkle--round' : 'sparkle';
        sparkle.setAttribute('aria-hidden', 'true');
        sparkle.style.left = `${x}px`;
        sparkle.style.top = `${y}px`;
        sparkle.style.color = colors[index % colors.length];
        sparkle.style.setProperty('--dx', `${Math.cos(direction) * distance}px`);
        sparkle.style.setProperty('--dy', `${Math.sin(direction) * distance + 18}px`);
        sparkle.style.setProperty('--rot', `${Math.round(Math.random() * 420 - 210)}deg`);
        sparkle.style.setProperty('--size', `${sparkleSize.toFixed(1)}px`);
        sparkle.style.setProperty('--duration', `${Math.round(duration)}ms`);

        if (!isDot) {
            sparkle.innerHTML = STAR_MARKUP;
        }

        document.body.appendChild(sparkle);

        const remove = () => sparkle.remove();
        sparkle.addEventListener('animationend', remove, { once: true });
        window.setTimeout(remove, duration + 250);
    }
}

/**
 * Convenience helper: burst from the centre of an element (button, SVG piece…).
 */
export function burstFromElement(element, options = {}) {
    if (!element) {
        return;
    }

    const rect = element.getBoundingClientRect();
    burstSparkles(rect.left + rect.width / 2, rect.top + rect.height / 2, options);
}
