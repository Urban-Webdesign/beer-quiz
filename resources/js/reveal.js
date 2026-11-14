import { ref, watch, onBeforeUnmount } from "vue";

const prefersReducedMotion = () =>
    typeof window !== "undefined" && window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;

let observer = null;

function getObserver() {
    if (observer) return observer;

    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                const el = entry.target;
                const delay = parseFloat(el.style.getPropertyValue("--reveal-delay")) || 0;
                el.classList.add("is-visible");
                observer.unobserve(el);

                // po dokončení animace se vrátí normální stav, aby zpoždění nebrzdilo hover efekty
                setTimeout(() => {
                    el.classList.remove("reveal", "reveal-shell", "is-visible");
                    el.style.transitionDelay = "";
                    el.style.removeProperty("--reveal-delay");
                }, delay + 700);
            }
        },
        { rootMargin: "0px 0px -8% 0px", threshold: 0.05 },
    );

    return observer;
}

/**
 * v-reveal – prvek se plynule objeví (fade + posun), až se při scrollování dostane do výřezu.
 * Volitelná hodnota = zpoždění v ms (pro postupné objevování dlaždic): v-reveal="index * 60"
 */
export const vReveal = {
    mounted(el, binding) {
        if (!("IntersectionObserver" in window) || prefersReducedMotion()) return;

        // v-reveal.shell: "obal" (pozadí, stín) je vidět hned – jako placeholder –
        // a objevuje se až jeho obsah. Nevzniká tak prázdné místo mezi skeletonem a obsahem.
        const shell = binding.modifiers?.shell;
        const delay = binding.value ? Math.min(Number(binding.value), 600) : 0;

        el.classList.add(shell ? "reveal-shell" : "reveal");
        if (delay) {
            el.style.setProperty("--reveal-delay", `${delay}ms`);
            if (!shell) el.style.transitionDelay = `${delay}ms`;
        }

        getObserver().observe(el);
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

/**
 * v-fade-img – obrázek se po načtení plynule zobrazí (do té doby je vidět placeholder pod ním).
 */
export const vFadeImg = {
    mounted(img) {
        if (img.complete && img.naturalWidth > 0) return;

        img.style.opacity = "0";
        img.style.transition = "opacity 0.4s ease-out";
        const show = () => {
            img.style.opacity = "1";
        };
        img.addEventListener("load", show, { once: true });
        img.addEventListener("error", show, { once: true });
    },
};

/**
 * Postupné vykreslování seznamu: zobrazí prvních `step` položek a další přidává,
 * jakmile uživatel doscrolluje ke "sentinelu" (element s ref="sentinel" pod seznamem).
 */
export function useProgressive(total, step = 10) {
    const count = ref(step);
    const sentinel = ref(null);
    let io = null;

    const stop = () => {
        io?.disconnect();
        io = null;
    };

    watch(
        [sentinel, count, total],
        () => {
            stop();
            if (!sentinel.value || count.value >= total.value || !("IntersectionObserver" in window)) {
                if (!("IntersectionObserver" in window)) count.value = total.value;
                return;
            }

            io = new IntersectionObserver(
                (entries) => {
                    if (entries.some((e) => e.isIntersecting)) count.value += step;
                },
                { rootMargin: "300px 0px" },
            );
            io.observe(sentinel.value);
        },
        { flush: "post" },
    );

    onBeforeUnmount(stop);

    return { count, sentinel };
}
