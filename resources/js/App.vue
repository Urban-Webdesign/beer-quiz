<template>
  <nav class="bg-white shadow-2xs fixed w-full z-50 top-0 inset-s-0">
    <div class="container flex flex-wrap items-center justify-between mx-auto p-2 md:px-8 lg:px-12 md:py-3">
      <a href="/" class="flex items-center space-x-3 rtl:space-x-reverse">
        <img :src="logo" width="40" height="40" alt="" class="size-10 rounded-xl shadow-xs hover:shadow-md">
        <span class="self-center text-xl font-semibold whitespace-nowrap">Pioneer Beer Quiz</span>
      </a>

      <!-- Hamburger toggle button -->
      <button
          @click="isOpen = !isOpen"
          type="button"
          class="inline-flex items-center p-2 w-10 h-10 justify-center text-gray-500 rounded-lg md:hidden hover:bg-gray-100 focus:outline-hidden focus:ring-2 focus:ring-gray-200"
          aria-controls="navbar-default"
          :aria-expanded="isOpen.toString()"
      >
        <span class="sr-only">Open main menu</span>
        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 17 14">
          <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1h15M1 7h15M1 13h15"/>
        </svg>
      </button>

      <!-- Menu -->
      <div
          :class="[
          'w-full md:block md:w-auto transition-all duration-300 ease-in-out',
          isOpen ? 'block' : 'hidden'
        ]"
          id="navbar-default"
      >
        <ul class="font-semibold flex flex-col p-4 md:p-0 mt-4 border border-gray-100 rounded-lg bg-gray-50 md:flex-row md:space-x-10 rtl:space-x-reverse md:mt-0 md:border-0 md:bg-white sm:text-lg">
          <li><a href="/" class="block py-2 px-3 text-gray-900 hover:text-[#dba221]">Úvod</a></li>
          <li><a href="/kalendar" class="block py-2 px-3 text-gray-900 hover:text-[#dba221]">Kalendář</a></li>
          <li><a href="/kviz" class="block py-2 px-3 text-gray-900 hover:text-[#dba221]">Výsledky</a></li>
          <li><a href="/tymy" class="block py-2 px-3 text-gray-900 hover:text-[#dba221]">Týmy</a></li>
          <li><a href="/galerie" class="block py-2 px-3 text-gray-900 hover:text-[#dba221]">Galerie</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <img
        class="w-full top-[50px] sm:top-[35px] absolute z-0"
        src="../img/background.svg"
        alt="Beer Foam Background"
    />

    <main
        class="pt-[130px] sm:pt-[160px] md:pt-[190px] lg:pt-[220px] z-10 relative p-4 sm:p-6 max-w-(--breakpoint-xl) min-h-[40vh] flex flex-col m-auto"
    >
        <router-view v-slot="{ Component, route }">
            <div :key="route.name">
              <transition name="fade" mode="out-in">
                <component :is="Component" :key="route.path"/>
              </transition>
            </div>
        </router-view>
    </main>

  <footer class="min-h-[150px] max-w-(--breakpoint-xl) m-auto flex flex-col justify-center items-center md:flex-row md:justify-between sm:px-6 gap-6">
    <span>
      Vytvořil <a class="underline font-semibold hover:no-underline" href="https://filipurban.cz/" target="_blank" rel="noreferrer noopener">Filip</a> z týmu <a class="underline font-semibold hover:no-underline"
        href="/tymy/3" target="_top">Ptactvo</a>
    </span>

    <span class="text-center md:text-right">
      Našli jste chybu?<br>Nahlašte ji prosím na <a class="underline font-semibold hover:no-underline" href="mailto:info@filipurban.cz">info@filipurban.cz</a>
    </span>
  </footer>
</template>

<style>
.fade-enter-active,
.fade-leave-active {
  transition: opacity .4s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
.fade-enter-to,
.fade-leave-from {
  opacity: 1;
}
</style>
<script setup lang="ts">
import { ref } from 'vue'
import logo from '../img/logo.webp'

const isOpen = ref(false)
</script>
