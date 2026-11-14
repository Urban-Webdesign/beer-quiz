<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useProgressive } from '../reveal.js'
import PhotoSwipeLightbox from 'photoswipe/lightbox'
import 'photoswipe/style.css'

const events = ref([])
const loading = ref(true)

// Placeholdery kopírují skutečné rozložení: poměry stran fotek z minulé návštěvy
// se uloží do localStorage a skeleton je použije (jinak obecný odhad).
const LAYOUT_KEY = 'gallery-skeleton-layout'
const defaultLayout = [{ ratios: [4 / 3, 4 / 3, 3 / 4] }, { ratios: [4 / 3, 3 / 4, 4 / 3] }]

const loadLayout = () => {
    try {
        const saved = JSON.parse(localStorage.getItem(LAYOUT_KEY))
        if (Array.isArray(saved) && saved.length) return saved
    } catch (e) { /* localStorage nemusí být dostupné */ }
    return defaultLayout
}

const saveLayout = (data) => {
    try {
        const layout = data
            .filter((e) => e.gallery?.length)
            .slice(0, 2)
            .map((e) => ({
                ratios: e.gallery.slice(0, 6).map((i) => (i.width && i.height ? +(i.width / i.height).toFixed(3) : 4 / 3)),
            }))
        if (layout.length) localStorage.setItem(LAYOUT_KEY, JSON.stringify(layout))
    } catch (e) { /* ignorováno */ }
}

const skeletonLayout = loadLayout()
let lightbox = null

// Galerie se vykreslují po několika kolech; další se přidají při scrollování dolů
const totalEvents = computed(() => events.value.length)
const { count: visibleCount, sentinel } = useProgressive(totalEvents, 3)
const visibleEvents = computed(() => events.value.slice(0, visibleCount.value))

// PhotoSwipe naváže události jen na prvky existující při inicializaci,
// proto se po každém přidání dalších kol inicializuje znovu.
const initLightbox = () => {
    lightbox?.destroy()
    lightbox = new PhotoSwipeLightbox({
        gallery: '.pswp-gallery',
        children: 'a',
        showHideAnimationType: 'zoom',
        pswpModule: () => import('photoswipe'),
    })
    lightbox.init()
}

watch(visibleCount, async () => {
    await nextTick()
    initLightbox()
})

onMounted(async () => {
    try {
        const res = await fetch('/api/events-with-gallery')
        if (!res.ok) {
            console.error('Failed to load events:', res.status, await res.text())
            return
        }

        const data = await res.json()

        events.value = Array.isArray(data) ? data : []
        saveLayout(events.value)

        await nextTick()
        initLightbox()
    } catch (e) {
        console.error('Error loading gallery:', e)
    } finally {
        loading.value = false
    }
})

onBeforeUnmount(() => {
    if (lightbox) {
        lightbox.destroy()
        lightbox = null
    }
})
</script>

<template>
    <div>
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-black mb-2">Galerie</h2>

        <!-- Placeholdery: dlaždice s názvem a fotky, které se po načtení "proměňují" ve skutečné -->
        <div v-if="loading" class="flex flex-wrap gap-2 sm:gap-3 items-stretch mt-4 animate-pulse" aria-busy="true">
            <template v-for="(group, gi) in skeletonLayout" :key="gi">
                <div v-if="gi > 0" class="basis-full h-0"></div>
                <div class="w-full sm:w-auto sm:min-w-[200px] h-14 sm:h-40 rounded-sm border-2 border-dashed border-gray-800/30 bg-white/30"></div>
                <div
                    v-for="(ratio, ri) in group.ratios"
                    :key="ri"
                    class="block h-32 sm:h-40 rounded-sm bg-white/30 shadow-md"
                    :style="{ aspectRatio: ratio }"
                ></div>
            </template>
        </div>

        <p v-else-if="!events || events.length === 0" class="text-sm text-gray-700">
            Zatím tu není žádná galerie.
        </p>

        <!-- Jeden flexbox: dlaždice s názvem kola (neklikací) + dlaždice s fotkami -->
        <div v-else class="flex flex-wrap gap-2 sm:gap-3 items-stretch mt-4">
            <template v-for="(event, index) in visibleEvents" :key="event.id">
                <template v-if="event.gallery && event.gallery.length > 0">
                    <!-- zalomení řádku: každé kolo začíná na novém řádku -->
                    <div v-if="index > 0" class="basis-full h-0" aria-hidden="true"></div>

                    <div
                        v-reveal.shell
                        class="w-full sm:w-auto sm:min-w-[200px] h-auto sm:h-40 rounded-sm border-2 border-dashed border-gray-800/30 bg-white/30 px-5 py-3 sm:py-0 flex flex-row sm:flex-col items-center justify-center gap-x-3 sm:gap-1 text-gray-800 text-center select-none cursor-default"
                    >
                        <span class="font-black text-lg md:text-xl leading-tight">{{ event.name }}</span>
                        <span class="text-sm md:text-base font-medium opacity-75">{{ event.date }}</span>
                    </div>

                    <div class="pswp-gallery contents">
                        <a
                            v-for="(image, imageIndex) in event.gallery"
                            :key="image.large_url"
                                            :href="image.large_url"
                            :data-pswp-width="image.width"
                            :data-pswp-height="image.height"
                            :data-pswp-srcset="image.large_srcset"
                            target="_blank"
                            rel="noopener"
                            class="block h-32 sm:h-40 rounded-sm overflow-hidden bg-white/30 shadow-md hover:brightness-110 hover:shadow-[0_0_20px_rgba(255,255,255,0.75)] transition duration-200 cursor-zoom-in"
                            :style="{ aspectRatio: image.width && image.height ? `${image.width} / ${image.height}` : '4 / 3' }"
                        >
                            <img
                                v-fade-img
                                :src="image.thumb_url"
                                :srcset="image.thumb_srcset"
                                sizes="(max-width: 640px) 50vw, 300px"
                                :alt="`${event.name} – fotka`"
                                class="w-full h-full object-cover"
                                loading="lazy"
                            />
                        </a>
                    </div>
                </template>
            </template>
        </div>

        <div v-if="visibleCount < totalEvents" ref="sentinel" class="h-10 mt-6 text-center text-sm text-gray-700">Načítám další galerie…</div>

        <div class="pswp" tabindex="-1" role="dialog" aria-hidden="true"></div>
    </div>
</template>
