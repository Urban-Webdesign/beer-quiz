<script setup>
import { ref } from "vue";
import { useRoute } from "vue-router";
import { formatCzechDate } from '../dateFormatter.js';
import { useDateFormat } from "@vueuse/core";

const team = ref(null);
const loading = ref(true);

const route = useRoute();
const fetchTeam = async () => {
  try {
    const teamId = route.params.id || "";
    const response = await fetch(`/api/teams/${teamId}`);
    if (!response.ok) throw new Error("Network response was not ok");
    team.value = await response.json();
  } catch (error) {
    console.log("Chyba při načítání týmu:", error);
  } finally {
    loading.value = false;
  }
};
fetchTeam();
</script>

<template>
  <Transition name="swap" mode="out-in">
  <div v-if="loading" class="flex flex-col gap-6 animate-pulse">
    <div class="h-10 w-1/2 bg-gray-200 rounded-sm"></div>

    <div>
      <div class="h-6 w-32 bg-gray-200 rounded-sm mb-3"></div>
      <div class="grid grid-cols-1 sm:grid-cols-3 items-center gap-4">
        <div class="rounded-sm bg-gray-200 p-6 h-24"></div>
        <div class="rounded-sm bg-gray-200 p-6 h-24"></div>
        <div class="rounded-sm bg-gray-200 p-6 h-24"></div>
      </div>
    </div>

    <div>
      <div class="h-6 w-40 bg-gray-200 rounded-sm mb-3"></div>
      <div class="flex flex-col gap-2">
        <div v-for="i in 3" :key="i" class="grid grid-cols-1 sm:grid-cols-[150px_1fr_150px] gap-2 bg-gray-100 p-4 rounded-sm">
          <div class="h-5 bg-gray-300 rounded-sm w-24"></div>
          <div class="h-5 bg-gray-300 rounded-sm w-full"></div>
          <div class="h-5 bg-gray-300 rounded-sm w-20"></div>
        </div>
      </div>
    </div>
  </div>

  <div v-else-if="team" class="flex flex-col gap-5 md:gap-8">
    <h2 class="text-2xl sm:text-3xl md:text-4xl font-black">Tým {{ team.name }}</h2>

    <div>
      <h3 class="text-xl font-bold mb-2">Přehled</h3>
      <div class="grid grid-cols-1 sm:grid-cols-3 items-center gap-4">
        <div class="rounded-sm shadow-xs bg-gray-50 p-2 md:p-4 font-semibold flex flex-col gap-1 items-center">
          <span>🗓️ Účasti</span>
          <span class="font-black text-2xl">{{ team.stats.total_participations }}</span>
        </div>
        <div class="rounded-sm shadow-xs bg-gray-50 p-2 md:p-4 font-semibold flex flex-col gap-1 items-center">
          <span>🏆 Vítězství</span>
          <span class="font-black text-2xl">{{ team.stats.victories }}</span>
        </div>
        <div class="rounded-sm shadow-xs bg-gray-50 p-2 md:p-4 font-semibold flex flex-col gap-1 items-center">
          <span>🎯 Rozstřely</span>
          <span class="font-black text-2xl">{{ team.stats.shootouts }}</span>
        </div>
      </div>
    </div>

    <div>
      <h3 class="text-xl font-bold mb-2">Týmové účasti</h3>
      <div v-for="(participation, index) in team.participations"
           :key="participation.event.id"
           v-reveal.shell="Math.min(index, 8) * 50"
           class="justify-items-center sm:justify-items-start rounded-sm shadow-md p-2 sm:py-0 sm:px-4 sm:h-14 md:p-4 md:py-0 md:h-14 grid grid-cols-1 sm:grid-cols-[150px_1fr_190px] gap-2 mb-2 items-center"
           :class="participation.position === 1 ? 'bg-amber-200 ring-2 ring-amber-500' : 'bg-primary-lighter'">
        <div>
          {{ formatCzechDate(participation.event.date) }} {{ useDateFormat(participation.event.date, 'YYYY') }}
        </div>
        <div>
          <router-link :to="`/kviz-${participation.event.id}`" class="font-semibold hover:underline">
            {{ participation.event.name }}
          </router-link>
        </div>
        <!-- pevné sloupce: umístění | body | rozstřel – ve všech řádcích zarovnané pod sebou -->
        <div class="font-bold grid grid-cols-[2rem_5.5rem_2rem] gap-2 items-center">
          <span v-if="participation.position === 1" class="flex justify-center items-center w-8 h-8 rounded-full bg-white shadow-xs" title="Vítězství">🏆</span>
          <span v-else class="text-center">{{ participation.position }}.</span>
          <span class="whitespace-nowrap">({{ participation.score }} bodů)</span>
          <span v-if="participation.shootout" class="flex justify-center items-center w-8 h-8 rounded-full bg-white shadow-xs" title="Rozstřel">🎯</span>
          <span v-else></span>
        </div>
      </div>
    </div>
  </div>

  <div v-else>
    Tento tým nebyl nalezen.
  </div>
  </Transition>
</template>
