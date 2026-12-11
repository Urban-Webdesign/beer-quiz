<script setup>
import kalendar from '../../img/kalendar.webp';
import vysledky from '../../img/vysledky.webp';
import tymy from '../../img/tymy.webp';
import { ref, computed, onMounted } from 'vue';
import {useDateFormat} from "@vueuse/core";
import {formatCzechDateTime, formatCzechMonth} from "../dateFormatter.js";

// State for next event
// Při prvním načtení stránky přijdou data rovnou v HTML (viz welcome.blade.php); použijí se jen jednou
const initialData = window.__HOME__ ?? {};
delete window.__HOME__;
const initialEvent = initialData.nextEvent ?? null;

const nextEvent = ref(initialEvent);
const loading = ref(!initialEvent);
const error = ref(null);
// Fetch next upcoming event
const fetchNextEvent = async () => {
  try {
    loading.value = true;
    const response = await fetch('/api/events/next');
    if (!response.ok) throw new Error("Network response was not ok");
    nextEvent.value = await response.json();
  } catch (err) {
    console.error("Failed to fetch next event:", err);
    error.value = "Další kolo soutěže bude včas zveřejněno.";
  } finally {
    loading.value = false;
  }
};

const isRegistrationOpen = (event) => {
  if (!event.register_from) return false;
  const registerFrom = new Date(event.register_from);
  const today = new Date();
  return registerFrom < today && today < new Date(event.date);
};

// Souhrnné statistiky soutěže (API je cachované)
const stats = ref(initialData.stats ?? null);
const statsLoading = ref(!stats.value);
const fetchStats = async () => {
  try {
    const [eventsRes, teamsRes] = await Promise.all([fetch('/api/events'), fetch('/api/teams')]);
    if (!eventsRes.ok || !teamsRes.ok) return;
    const events = await eventsRes.json();
    const teams = await teamsRes.json();
    const played = events.filter((e) => e.teams_count > 0);
    const last = played[0]; // API řadí od nejnovější
    stats.value = {
      rounds: played.length,
      teams: teams.length,
      lastWinner: last?.winning_team || null,
      lastRoundId: last?.id || null,
    };
  } catch (err) {
    console.error("Failed to fetch stats:", err);
  } finally {
    statsLoading.value = false;
  }
};

const daysUntil = computed(() => {
  if (!nextEvent.value) return '';
  const start = new Date(); start.setHours(0, 0, 0, 0);
  const day = new Date(nextEvent.value.date); day.setHours(0, 0, 0, 0);
  const diff = Math.round((day - start) / 86400000);
  if (diff <= 0) return 'Dnes!';
  if (diff === 1) return 'Zítra';
  if (diff <= 4) return `Za ${diff} dny`;
  return `Za ${diff} dní`;
});

const freeSpots = computed(() => nextEvent.value ? Math.max(0, nextEvent.value.capacity - nextEvent.value.registrations_count) : 0);

// Stav registrace pro štítek v bannerku
const registrationState = computed(() => {
  const e = nextEvent.value;
  if (!e) return null;
  if (!isRegistrationOpen(e)) {
    return { label: e.register_from ? `Registrace od ${formatCzechDateTime(e.register_from)}` : 'Registrace bude brzy spuštěna', tone: 'gray' };
  }
  if (freeSpots.value > 0) {
    return { label: freeSpots.value === 1 ? 'Poslední volné místo!' : 'Registrace otevřena', tone: freeSpots.value <= 2 ? 'amber' : 'green' };
  }
  return { label: 'Obsazeno', tone: 'red' };
});

onMounted(async () => {
  // nejdřív to, co uživatel vidí nahoře; statistiky až potom, ať se nepřetahují o spojení a PHP workery
  if (!initialEvent) await fetchNextEvent();
  if (!stats.value) fetchStats();
});
</script>

<template>
  <div class="max-w-[450px] md:max-w-none mx-auto">
  <header class="mb-4 sm:mb-8 md:mb-12 ">
    <div class="flex flex-col items-center relative">
      <h1 class="font-semibold text-4xl sm:text-5xl md:text-6xl lg:text-8xl mb-3 text-gray-900">
        Pioneer Beer Quiz
      </h1>
      <p class="text-lg px-2 lg:text-xl text-center">
        Předveď své znalosti v pub kvízu nejenom o <span class="font-black">chmelu</span> a <span class="font-black">pivu</span>!
      </p>
    </div>
  </header>

  <!-- Next Event Banner -->
  <h2 class="text-lg md:text-xl font-bold text-center md:text-left pb-4 md:pb-0 md:px-4 md:py-1.5 md:bg-gray-50 md:inline-block md:rounded-t">Nejbližší kolo kvízu</h2>
  <div class="mb-8 lg:mb-12 rounded-sm md:rounded-ss-none shadow-md bg-gray-50 px-3 py-5 sm:p-5 md:p-4 text-lg">
    <Transition name="swap" mode="out-in">
    <div v-if="!loading && nextEvent" class="grid grid-cols-1 md:grid-cols-[120px_3fr] items-center gap-4 sm:gap-6 md:gap-8">
      <div class="font-semibold text-base bg-white rounded-sm shadow-sm p-3 gap-1 flex md:flex-col justify-center md:items-center">
        <span class="md:text-sm">{{ useDateFormat(nextEvent.date, 'dddd', { locales: 'cs-CZ' }) }}</span>
        <span class="md:text-2xl">{{ useDateFormat(nextEvent.date, 'D.') }}</span>
        <span>{{ formatCzechMonth(nextEvent.date) }}</span>
      </div>

      <div class="flex flex-col text-base gap-4 md:flex-row md:justify-between items-center">

        <div class="flex flex-col items-center md:items-start gap-1">
          <h3 class="font-bold text-xl sm:text-2xl md:text-3xl mb-2">
            {{ nextEvent.name }}
          </h3>
          <div v-if="nextEvent.date">Začátek: <span class="font-bold">{{ useDateFormat(nextEvent.date, 'H:mm') }}</span> <span class="text-gray-600">({{ daysUntil.toLowerCase().replace('!', '') }})</span></div>
          <div v-if="nextEvent.capacity && isRegistrationOpen(nextEvent)">
            Obsazeno <span class="font-bold">{{ nextEvent.registrations_count }} z {{ nextEvent.capacity }}</span> stolů
          </div>
          <div v-else-if="nextEvent.capacity">
            Kapacita: <span class="font-bold">{{ nextEvent.capacity }} týmů</span>
          </div>
          <div v-if="registrationState && (registrationState.tone === 'gray' || freeSpots === 1)" class="text-gray-600">
            {{ registrationState.label }}
          </div>
        </div>

        <a :href="`/registrace-${nextEvent.id}`" class="shrink-0 flex flex-row items-center gap-1.5 rounded-full font-medium tracking-wider shadow-md text-white px-5 py-2.5 transition" :class="freeSpots > 0 && isRegistrationOpen(nextEvent) ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-600 hover:bg-gray-700'">
          <span v-if="freeSpots > 0 && isRegistrationOpen(nextEvent)">Přihlásit tým!</span>
          <span v-else-if="isRegistrationOpen(nextEvent) && nextEvent.waitlist_enabled">Zapsat na čekací listinu</span>
          <span v-else>Detail události</span>
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25 21 12m0 0-3.75 3.75M21 12H3" />
          </svg>
        </a>

      </div>
    </div>

    <div v-else-if="loading" class="grid grid-cols-1 md:grid-cols-[120px_3fr] items-center gap-4 sm:gap-6 md:gap-8 animate-pulse">
      <div class="bg-white rounded-sm shadow-sm p-3 gap-1 flex md:flex-col justify-center md:items-center h-full">
        <div class="w-10 h-4 bg-gray-200 rounded-sm mb-1"></div>
        <div class="w-6 h-6 bg-gray-200 rounded-sm mb-1"></div>
        <div class="w-16 h-4 bg-gray-200 rounded-sm"></div>
      </div>

      <div class="flex flex-col text-base gap-3 sm:gap-5 lg:flex-row lg:justify-between items-start lg:items-center">
        <div class="flex flex-col sm:flex-row gap-1 w-full">
          <div class="flex-1">
            <div class="w-3/4 h-7 bg-gray-200 rounded-sm mb-2"></div>
            <div class="w-1/2 h-4 bg-gray-200 rounded-sm mb-1"></div>
            <div class="w-2/3 h-4 bg-gray-200 rounded-sm"></div>
          </div>
        </div>
        <div class="w-40 h-10 bg-gray-200 rounded-full"></div>
      </div>
    </div>

    <div v-else class="w-full font-medium py-3 flex justify-center items-center">{{ error }}</div>
    </Transition>
  </div>

  <!-- Statistiky soutěže: tři stejné dílky, popisek nad hodnotou -->
  <Transition name="swap" mode="out-in">
  <div v-if="statsLoading" class="mb-8 lg:mb-12 grid grid-cols-1 sm:grid-cols-3 gap-3 md:gap-6 animate-pulse" aria-busy="true">
    <div v-for="i in 3" :key="i" class="rounded-sm bg-gray-50/60 h-[78px] md:h-[88px]"></div>
  </div>
  <div v-else-if="stats" class="mb-8 lg:mb-12 grid grid-cols-1 sm:grid-cols-3 gap-3 md:gap-6">
    <div class="rounded-sm bg-gray-50/60 px-3 py-3 text-center flex flex-col gap-0.5 justify-center">
      <div class="text-base md:text-lg text-gray-700">Odehraných kol</div>
      <div class="text-2xl md:text-3xl font-bold text-gray-900">{{ stats.rounds }}</div>
    </div>
    <div class="rounded-sm bg-gray-50/60 px-3 py-3 text-center flex flex-col gap-0.5 justify-center">
      <div class="text-base md:text-lg text-gray-700">Zúčastněných týmů</div>
      <div class="text-2xl md:text-3xl font-bold text-gray-900">{{ stats.teams }}</div>
    </div>
    <component :is="stats.lastWinner ? 'a' : 'div'" :href="stats.lastWinner ? `/kviz-${stats.lastRoundId}` : undefined" class="rounded-sm bg-gray-50/60 hover:bg-gray-50 transition-colors px-3 py-3 text-center flex flex-col gap-0.5 justify-center">
      <div class="text-base md:text-lg text-gray-700">Vítěz posledního kola</div>
      <div class="text-2xl md:text-3xl font-bold text-gray-900">{{ stats.lastWinner ? '🏆 ' + stats.lastWinner : '–' }}</div>
    </component>
  </div>
  </Transition>

  <!-- Original Cards Section -->
  <div class="mb-8 md:mb-12 lg:mb-16 grid md:grid-cols-3 gap-10 md:gap-6">
    <div class="rounded-sm shadow-xs hover:shadow-md transition-shadow bg-gray-50 p-5 flex flex-col gap-5 items-center justify-between">
      <div class="text-center flex flex-col items-center gap-3">
        <div class="aspect-2/1 w-full">
          <img :src="kalendar" width="500" height="250" loading="lazy" decoding="async" alt="Pioneer Beer kvíz - kalendář" class="mb-3 rounded-sm shadow-xs">
        </div>
        <h3 class="text-xl font-black">Přehled všech kol</h3>
        <p class="text-center">V kalendáři najdeš všechna uskutečněná kola stejně tak jako ta, co se teprve uskuteční.</p>
      </div>
      <a href="/kalendar" target="_top" class="min-w-[150px] max-w-full w-auto font-medium text-center bg-green-600 text-white px-5 py-1.5 rounded-full hover:bg-green-700 disabled:bg-green-400">
        Kalendář
      </a>
    </div>
    <div class="rounded-sm shadow-xs hover:shadow-md transition-shadow bg-gray-50 p-5 flex flex-col gap-5 items-center justify-between">
      <div class="text-center flex flex-col items-center gap-3">
        <div class="aspect-2/1 w-full">
          <img :src="vysledky" width="500" height="250" loading="lazy" decoding="async" alt="Pioneer Beer kvíz - výsledky" class="mb-3 rounded-sm shadow-xs">
        </div>
        <h3 class="text-xl font-black">Nejnovější výsledky</h3>
        <p class="text-center">Výsledková tabule ti automaticky zobrazí nejnovější výsledky.</p>
      </div>
      <a href="/kviz" target="_top" class="min-w-[150px] max-w-full w-auto font-medium text-center bg-green-600 text-white px-5 py-1.5 rounded-full hover:bg-green-700 disabled:bg-green-400">
        Výsledky
      </a>
    </div>
    <div class="rounded-sm shadow-xs hover:shadow-md transition-shadow bg-gray-50 p-5 flex flex-col gap-5 items-center justify-between">
      <div class="text-center flex flex-col items-center gap-3">
        <div class="aspect-2/1 w-full">
          <img :src="tymy" width="500" height="250" loading="lazy" decoding="async" alt="Pioneer Beer kvíz - týmy" class="mb-3 rounded-sm shadow-xs">
        </div>
        <h3 class="text-xl font-black">Seznam týmů</h3>
        <p class="text-center">Historický přehled všech týmů, které se této soutěže zúčastnily.</p>
      </div>
      <a href="/tymy" target="_top" class="min-w-[150px] max-w-full w-auto font-medium text-center bg-green-600 text-white px-5 py-1.5 rounded-full hover:bg-green-700 disabled:bg-green-400">
        Týmy
      </a>
    </div>
  </div>

  <!-- Quiz Information Section -->
  <section class="bg-white rounded-lg shadow-xs p-5 sm:p-8">
    <h2 class="text-2xl md:text-3xl font-bold mb-2 text-gray-900">O Pioneer Beer Quizu</h2>
    <p class="text-gray-700 max-w-3xl mb-8">
      Pravidelné pub kvízy v příjemném prostředí Pioneer Beer pivovaru v Žatci.<br>
      Pořádá Vladimír Valeš z Chmelařského muzea v Žatci.
    </p>

    <div class="grid md:grid-cols-2 gap-8 md:gap-12">
      <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">Jak to funguje</h3>
        <ul class="divide-y divide-gray-200">
          <li class="py-4 first:pt-0 flex gap-4 items-center">
            <span class="w-16 shrink-0 text-center text-3xl font-black text-gray-900 leading-none">21</span>
            <span>zajímavých otázek z různých oblastí (pivo, chmel, historie, kultura, zeměpis, příroda, sport, Žatec). Správná odpověď se volí ze tří možností (A, B, C).</span>
          </li>
          <li class="py-4 flex gap-4 items-center">
            <span class="w-16 shrink-0 text-center text-3xl font-black text-gray-900 leading-none">3</span>
            <span>členné týmy, celkem soutěží {{ nextEvent?.capacity || 10 }} týmů.</span>
          </li>
          <li class="py-4 last:pb-0 flex gap-4 items-center">
            <span class="w-16 shrink-0 text-center text-3xl font-black text-gray-900 leading-none">75</span>
            <span>minut trvá celý kvíz včetně přestávky v polovině.</span>
          </li>
        </ul>
      </div>

      <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">Praktické informace</h3>
        <dl class="divide-y divide-gray-200">
          <div class="py-3 first:pt-0 grid sm:grid-cols-[130px_1fr] gap-x-4 gap-y-1">
            <dt class="font-bold">Místo konání</dt>
            <dd>Pioneer Beer (nám. Prokopa Velkého 303, 438 01 Žatec)</dd>
          </div>
          <div class="py-3 grid sm:grid-cols-[130px_1fr] gap-x-4 gap-y-1">
            <dt class="font-bold">Vstupní poplatek</dt>
            <dd>150 Kč za tým</dd>
          </div>
          <div class="py-3 grid sm:grid-cols-[130px_1fr] gap-x-4 gap-y-1">
            <dt class="font-bold">Ceny</dt>
            <dd>Každý člen vítězného týmu obdrží odměnu od pivovaru Pioneer Beer.</dd>
          </div>
          <div class="py-3 grid sm:grid-cols-[130px_1fr] gap-x-4 gap-y-1">
            <dt class="font-bold">Termíny</dt>
            <dd>Budou včas zveřejněny zde na webu. Kvízy se konají ve čtvrtek od 19:30 zpravidla 8x do roka (od října do května). Registrace se otevírá týden předem v 18:00.</dd>
          </div>
          <div class="py-3 last:pb-0 grid sm:grid-cols-[130px_1fr] gap-x-4 gap-y-1">
            <dt class="font-bold">Fotoreportáž</dt>
            <dd>Účastníci berou na vědomí, že svou účastí v soutěži souhlasí s pořízením fotografií své osoby a se sdílením těchto fotografií na sociálních sítích.</dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
  </div>
</template>