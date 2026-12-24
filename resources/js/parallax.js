/**
 * Very gentle pointer parallax for the cut-paper collage.
 * Only runs for fine pointers (a mouse/trackpad) and never with reduced motion.
 */
export function initParallax() {
    const collage = document.querySelector('.collage');
    if (!collage) {
        return;
    }

    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const MAX_X = 7;
    const MAX_Y = 6;

    let frame = 0;
    let targetX = 0;
    let targetY = 0;

    const apply = () => {
        frame = 0;
        collage.style.setProperty('--px', `${targetX.toFixed(2)}px`);
        collage.style.setProperty('--py', `${targetY.toFixed(2)}px`);
    };

    const schedule = () => {
        if (!frame) {
            frame = window.requestAnimationFrame(apply);
        }
    };

    const reset = () => {
        targetX = 0;
        targetY = 0;
        schedule();
    };

    const onPointerMove = (event) => {
        if (event.pointerType && event.pointerType !== 'mouse') {
            return;
        }
        if (!finePointer.matches || reduceMotion.matches) {
            return;
        }

        const relativeX = (event.clientX / window.innerWidth - 0.5) * 2;
        const relativeY = (event.clientY / window.innerHeight - 0.5) * 2;

        targetX = Math.max(-1, Math.min(1, relativeX)) * MAX_X;
        targetY = Math.max(-1, Math.min(1, relativeY)) * MAX_Y;
        schedule();
    };

    window.addEventListener('pointermove', onPointerMove, { passive: true });
    document.documentElement.addEventListener('mouseleave', reset);
    window.addEventListener('blur', reset);

    const onPreferenceChange = () => {
        if (!finePointer.matches || reduceMotion.matches) {
            reset();
        }
    };

    if (typeof finePointer.addEventListener === 'function') {
        finePointer.addEventListener('change', onPreferenceChange);
        reduceMotion.addEventListener('change', onPreferenceChange);
    }
}
