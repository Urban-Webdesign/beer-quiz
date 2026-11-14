<script setup>
import { ref, computed, onMounted } from "vue";
import EventCard from './EventCard.vue';
import { useProgressive } from '../reveal.js';

const events = ref([]);
const isLoading = ref(true);
const error = ref(null);

onMounted(async () => {
  try {
    const res = await fetch("/api/events");
    if (!res.ok) throw new Error("Network response was not ok");
    events.value = await res.json();
  } catch (err) {
    console.error("Failed to load events:", err);
    error.value = "Nepodařilo se načíst události. Zkuste to prosím později.";
  } finally {
    isLoading.value = false;
  }
});

const now = new Date();

// Kola se vykreslují postupně – další se přidají, až uživatel doscrolluje dolů
const totalEvents = computed(() => events.value.length);
const { count: visibleCount, sentinel } = useProgressive(totalEvents, 8);

const eventsByYear = computed(() => {
  const grouped = {};
  const sorted = [...events.value].sort((a, b) => new Date(b.date) - new Date(a.date));
  for (const ev of sorted.slice(0, visibleCount.value)) {
    const year = new Date(ev.date).getFullYear();
    (grouped[year] ||= []).push(ev);
  }
  return Object.entries(grouped)
      .sort(([a], [b]) => b - a)
      .map(([year, evs]) => ({
        year: +year,
        events: evs.sort((a, b) => new Date(b.date) - new Date(a.date)),
      }));
});
</script>

<template>
  <div>
    <h2 class="text-2xl sm:text-3xl md:text-4xl font-black mb-2">Kalendář akcí</h2>

    <div v-if="isLoading" class="flex flex-col gap-3 mt-4" aria-busy="true">
      <div
          v-for="i in 4"
          :key="'skeleton-' + i"
          class="min-h-[150px] rounded-sm shadow-md bg-gray-50 p-4 animate-pulse grid grid-cols-1 md:grid-cols-[120px_3fr] gap-4 md:gap-8 items-center"
      >
        <div class="h-24 rounded-sm bg-white shadow-sm"></div>
        <div class="flex flex-col gap-3">
          <div class="h-6 w-1/3 bg-gray-200 rounded-sm"></div>
          <div class="h-4 w-2/3 bg-gray-200 rounded-sm"></div>
          <div class="h-4 w-1/2 bg-gray-200 rounded-sm"></div>
        </div>
      </div>
    </div>

    <div v-else-if="error" class="text-red-500 text-center py-8">
      {{ error }}
    </div>

    <div v-else-if="eventsByYear.length" class="flex flex-col gap-6">
      <div v-for="group in eventsByYear" :key="group.year" class="flex flex-col gap-3">
        <span class="text-3xl font-black">{{ group.year }}</span>
        <EventCard
            v-for="event in group.events"
            :key="event.id"
            v-reveal.shell
            :event="event"
            :now="now"
        />
      </div>

      <div v-if="visibleCount < totalEvents" ref="sentinel" class="h-10 text-center text-sm text-gray-700">Načítám další kola…</div>
    </div>

    <p v-else class="text-center py-8">
      Žádné události nebyly nalezeny.
    </p>
  </div>
</template>