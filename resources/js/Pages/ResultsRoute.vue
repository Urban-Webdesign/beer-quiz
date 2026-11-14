<script setup>
import { ref, onMounted, watch } from "vue";
import { formatCzechDate } from '../dateFormatter.js'
import { useRoute } from "vue-router";

const event = ref(null);
const results = ref([]);
const previousEventId = ref(null);
const nextEventId = ref(null);
const isLoading = ref(true);

const route = useRoute();

const fetchEventResults = async () => {
  isLoading.value = true;
  try {
    const eventId = route.params.id || "";
    const response = await fetch(`/api/event-results/${eventId}`);
    if (!response.ok) throw new Error("Network response was not ok");
    const data = await response.json();

    event.value = data.event;
    results.value = data.results;
    previousEventId.value = data.previous_event_id || null;
    nextEventId.value = data.next_event_id || null;

    const maxScore = Math.max(...results.value.map(r => r.score));
    const teamsWithMaxScore = results.value.filter(r => r.score === maxScore);
    const isShootout = teamsWithMaxScore.length > 1;

    results.value.forEach(r => {
      r.inShootout = isShootout && r.score === maxScore;
    });
  } catch (error) {
      // do not log errors to avoid exposing sensitive info
  } finally {
    isLoading.value = false;
  }
};

// Plynulé "rozbalení" boxu na výšku nového obsahu (skeleton -> tabulka a zpět).
// Řádky se přitom objevují postupně, protože se odkrývají s rostoucí výškou boxu.
const resultsBox = ref(null);
let previousHeight = 0;

const rememberHeight = () => {
  previousHeight = resultsBox.value?.offsetHeight ?? 0;
};

const growToContent = (el, done) => {
  const box = resultsBox.value;
  if (!box || !previousHeight || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
    done();
    return;
  }

  box.style.overflow = 'hidden';
  box.style.height = 'auto';
  const target = box.offsetHeight;

  box.style.height = `${previousHeight}px`;
  box.getBoundingClientRect(); // vynutí reflow, aby se spustila transition
  box.style.transition = 'height 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
  box.style.height = `${target}px`;

  setTimeout(() => {
    box.style.height = '';
    box.style.transition = '';
    box.style.overflow = '';
    done();
  }, 650);
};

onMounted(fetchEventResults);

watch(() => route.params.id, fetchEventResults);
</script>

<template>
  <div>
    <Transition name="swap" mode="out-in">
    <div v-if="isLoading" class="animate-pulse text-center mb-3">
      <div class="h-5 w-40 bg-gray-200 rounded-sm mx-auto mb-2"></div>
      <div class="h-8 w-60 bg-gray-300 rounded-sm mx-auto"></div>
    </div>
    <div v-else>
      <span class="font-semibold text-xl block text-center">{{ formatCzechDate(event.date) }}</span>
      <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-center mb-3">{{ event.name }}</h2>
    </div>
    </Transition>

    <div class="min-h-[500px] grid grid-cols-2 lg:grid-cols-[1fr_minmax(0,38rem)_1fr] lg:items-center gap-4">
      <router-link
          class="order-3 lg:order-3 lg:justify-self-start lg:w-full lg:max-w-48 rounded-sm lg:h-60 flex flex-col gap-3 justify-center items-center uppercase px-3 py-2 bg-white/25 hover:bg-white/50"
          :class="{ 'opacity-40 pointer-events-none': !previousEventId }"
          :to="previousEventId ? `/kviz-${previousEventId}` : ''"
          :aria-disabled="!previousEventId"
      >
        <svg
            class="w-6 h-6 md:w-8 md:h-8 lg:w-10 lg:h-10 text-gray-800"
            aria-hidden="true"
            xmlns="http://www.w3.org/2000/svg"
            width="24"
            height="24"
            fill="none"
            viewBox="0 0 24 24"
        >
          <path
              stroke="currentColor"
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="m9 5 7 7-7 7"
          />
        </svg>
        Předchozí
      </router-link>

      <div class="col-span-2 lg:col-span-1 order-1 lg:order-2">
        <div ref="resultsBox" class="bg-gray-50 p-3 rounded-xl">
          <Transition name="swap" mode="out-in" @before-leave="rememberHeight" @enter="growToContent">
          <div v-if="isLoading" class="space-y-4">
            <div v-for="i in 5" :key="i" class="flex flex-row items-center gap-4 animate-pulse">
              <div class="w-32 h-6 bg-gray-200 rounded-sm"></div>
              <div class="w-16 h-6 bg-gray-200 rounded-sm"></div>
              <div class="w-8 h-6 bg-gray-300 rounded-sm ml-auto"></div>
            </div>
          </div>

          <div
              v-else-if="results && results.length"
              class="border-4 border-gray-700 w-full rounded-xl mx-auto border-dotted p-2 sm:p-4 md:p-8 text-lg sm:text-xl"
          >
            <div
                class="flex flex-row items-center justify-between gap-3 sm:grid sm:grid-cols-[3fr_2fr_1fr] p-3 border-b-2 border-gray-600/25 border-dotted"
                v-for="(result, index) in results"
                :key="result.id"
                v-reveal.shell="index * 60"
            >
              <div class="font-black basis-[40%] flex items-center gap-2">
                {{ result.team.name }}
                <div v-if="result.inShootout" class="tooltip rounded-full w-7 h-7 text-base bg-amber-100 shadow-xs flex justify-center items-center">
                  <span class="relative left-px top-[-0.5px]">🎯</span>
                  <span class="tooltiptext bg-white shadow-xs text-gray-900 text-sm p-2">Rozstřel</span>
                </div>
              </div>
              <div class="text-sm sm:text-base">
                ({{ result.score }} <span class="hidden sm:inline-block">bodů</span><span class="sm:hidden">b.</span>)
              </div>
              <div class="font-bold order-1 basis-10 justify-center sm:order-3 sm:m-auto cursor-default flex items-center gap-1">
                <div v-if="result.position === 1" class="tooltip rounded-full w-10 h-10 bg-amber-100 shadow-xs flex justify-center items-center">🏆
                  <span class="tooltiptext bg-white shadow-xs text-gray-900 text-sm p-2">Vítězství</span>
                </div>
                {{ result.position !== 1 ? result.position + '.' : '' }}
              </div>
            </div>
          </div>
          <p v-else class="text-center">Výsledky tohoto kola se nepodařilo načíst.</p>
          </Transition>
        </div>
      </div>

      <router-link
          class="rounded-sm order-2 lg:order-1 lg:justify-self-end lg:w-full lg:max-w-48 lg:h-60 flex flex-col gap-3 justify-center items-center uppercase px-3 py-2 bg-white/25 hover:bg-white/50"
          :class="{ 'opacity-40 pointer-events-none': !nextEventId }"
          :to="nextEventId ? `/kviz-${nextEventId}` : ''"
          :aria-disabled="!nextEventId"
      >
        <svg
            class="w-6 h-6 md:w-8 md:h-8 lg:w-10 lg:h-10 text-gray-800"
            aria-hidden="true"
            xmlns="http://www.w3.org/2000/svg"
            width="24"
            height="24"
            fill="none"
            viewBox="0 0 24 24"
        >
          <path
              stroke="currentColor"
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="m15 19-7-7 7-7"
          />
        </svg>
        Další
      </router-link>
    </div>
  </div>
</template>
