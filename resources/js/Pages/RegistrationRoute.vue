<script setup>
import {ref, computed, onMounted} from "vue";
import {useDateFormat} from '@vueuse/core';
import {useRoute} from "vue-router";
import {formatCzechMonth} from "../dateFormatter";

// Reactive state
const event = ref(null);
const registeredTeams = ref([]);
const teamName = ref("");
const captainName = ref("");
const phone = ref("");
const loading = ref(false);
const message = ref("");
const error = ref("");
const messageIsWarning = ref(false);
const waitlistCount = ref(0);

const route = useRoute();

// Helper function for API requests
const apiRequest = async (url, method = 'GET', body = null) => {
  const options = {
    method,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    }
  };

  if (body) options.body = JSON.stringify(body);

  try {
    const response = await fetch(url, options);
    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      // Laravel validace vrací { errors: { pole: [zpráva] } }, vlastní chyby { code, message }
      const firstValidationError = errorData.errors ? Object.values(errorData.errors).flat()[0] : null;
      const apiError = new Error(firstValidationError || errorData.message || `HTTP error! status: ${response.status}`);
      apiError.code = errorData.code || null;
      apiError.status = response.status;
      throw apiError;
    }
    return await response.json();
  } catch (err) {
    console.error(`API request failed: ${err.message}`);
    throw err;
  }
};

// Data fetching
const fetchEventData = async () => {
  try {
    const eventId = route.params.id || "";
    const data = await apiRequest(`/api/event-results/${eventId}`);
    event.value = data.event;

    if (event.value) {
      await fetchRegisteredTeams();
    }
  } catch (err) {
    console.error("Nepodařilo se načíst události:", err);
    error.value = "Nepodařilo se načíst informace o události.";
  }
};

const fetchRegisteredTeams = async () => {
  try {
    const response = await fetch(`/api/events/${event.value.id}/registrations`, {
      headers: {'Accept': 'application/json'},
      cache: 'no-store'
    });
    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
    registeredTeams.value = (await response.json()) || [];
    waitlistCount.value = parseInt(response.headers.get('X-Waitlist-Count') || '0', 10);
  } catch (err) {
    console.error("Nepodařilo se načíst přihlášené týmy:", err);
  }
};

onMounted(fetchEventData);

// Computed properties
const formattedDate = computed(() => {
  return event.value ? useDateFormat(event.value.date, 'D. MMMM YYYY', {locales: 'cs-CZ'}).value : '';
});

const formattedRegistrationStart = computed(() => {
  if (!event.value?.register_from) return '';
  return useDateFormat(event.value.register_from, 'D. M. YYYY v HH:mm', {locales: 'cs-CZ'}).value;
});

const isFutureEvent = computed(() => {
  return event.value && new Date(event.value.date) > new Date();
});

const isRegistrationOpen = computed(() => {
  return event.value && new Date(event.value.register_from) < new Date();
});

const isNotFull = computed(() => {
  return event.value && event.value.capacity > registeredTeams.value.length;
});

const waitlistEnabled = computed(() => !!event.value?.waitlist_enabled);

// Formulář je dostupný, dokud jsou volná místa, případně i po naplnění, pokud je zapnutá čekací listina
const canRegister = computed(() => {
  return isFutureEvent.value && isRegistrationOpen.value && (isNotFull.value || waitlistEnabled.value);
});

const registersToWaitlist = computed(() => !isNotFull.value && waitlistEnabled.value);

const eventDate = computed(() => {
  if (!event.value) return null;
  const date = event.value.date;
  return {
    weekday: useDateFormat(date, 'dddd', {locales: 'cs-CZ'}).value,
    day: useDateFormat(date, 'D.').value,
    month: formatCzechMonth(date),
  };
});

// Krátký štítek se stavem registrace vedle názvu události
const statusBadge = computed(() => {
  const green = 'bg-green-100 text-green-800';
  const amber = 'bg-amber-100 text-amber-900';
  const gray = 'bg-gray-100 text-gray-700';

  if (!isFutureEvent.value) return {text: 'Proběhlo', cls: gray};
  if (!isRegistrationOpen.value) return {text: 'Registrace brzy', cls: gray};
  if (isNotFull.value) return {text: 'Registrace otevřena', cls: green};
  return waitlistEnabled.value ? {text: 'Čekací listina', cls: amber} : {text: 'Obsazeno', cls: amber};
});

const occupancyPercent = computed(() => {
  const capacity = event.value?.capacity || 0;
  return capacity > 0 ? Math.min(100, Math.round((registeredTeams.value.length / capacity) * 100)) : 0;
});

const formatRegisteredAt = (iso) => iso ? useDateFormat(iso, 'HH:mm:ss').value : '';

const inputClass = 'w-full p-2.5 border border-gray-300 rounded-md bg-white focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-500 focus-visible:border-amber-500';

const capacityStatus = computed(() => {
  return event.value ? `Obsazeno ${registeredTeams.value.length} stolů z ${event.value.capacity}` : "";
});

const waitlistLabel = computed(() => {
  const n = waitlistCount.value;
  const word = n === 1 ? 'tým' : (n >= 2 && n <= 4 ? 'týmy' : 'týmů');
  return `Na čekací listině ${n === 1 ? 'čeká' : 'čekají'} ${n} ${word}`;
});

const statusMessage = computed(() => {
  if (!event.value) return "Žádná nadcházející událost.";

  if (!isFutureEvent.value) {
    return "Tato událost již proběhla";
  }

  if (!isRegistrationOpen.value) {
    return `Registrace bude spuštěna ${formattedRegistrationStart.value}`;
  }

  if (!isNotFull.value) {
    return "Kapacita události byla naplněna";
  }

  return "Registruj se!";
});

// Phone validation
const validatePhone = (phone) => {
  const cleaned = phone.replace(/\s+/g, '');
  return /^(\+[1-9][0-9][0-9])?[1-9][0-9]{8}$/.test(cleaned);
};

// Registration submission
const submitRegistration = async () => {
  if (!event.value) return;

  if (!validatePhone(phone.value)) {
    error.value = "Zadejte platné české telefonní číslo (9 nebo 12 číslic)";
    return;
  }

  loading.value = true;
  message.value = "";
  error.value = "";
  messageIsWarning.value = false;

  try {
    const data = await apiRequest(
        `/api/events/${event.value.id}/register`,
        'POST',
        {
          team_name: teamName.value,
          captain_name: captainName.value,
          phone: phone.value,
        }
    );

    message.value = data.message || "Registrace byla úspěšně odeslána!";
    messageIsWarning.value = data.status === 'waitlist';
    teamName.value = "";
    captainName.value = "";
    phone.value = "";

    await fetchRegisteredTeams();
  } catch (err) {
    error.value = err.message || "Chyba při registraci. Zkontrolujte zadané údaje.";

    // Mezitím se změnila situace (kapacita se naplnila, někdo zabral název) – obnovíme seznam
    if (['full', 'name_taken', 'closed'].includes(err.code)) {
      await fetchRegisteredTeams();
    }
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <Transition name="swap" mode="out-in">
  <div v-if="event" class="container mx-auto p-4">
    <header class="flex items-center gap-4 sm:gap-6 mb-6 bg-white rounded-sm p-4 sm:p-5 shadow-md">
      <div class="shrink-0 w-24 sm:w-28 font-semibold bg-primary-lighter rounded-sm py-3 flex flex-col items-center leading-tight">
        <span class="text-xs sm:text-sm">{{ eventDate.weekday }}</span>
        <span class="text-3xl sm:text-4xl font-black">{{ eventDate.day }}</span>
        <span class="text-xs sm:text-sm">{{ eventDate.month }}</span>
      </div>
      <div class="flex flex-col items-start gap-2 min-w-0">
        <span class="px-3 py-1 rounded-full text-xs sm:text-sm font-medium" :class="statusBadge.cls">{{ statusBadge.text }}</span>
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-black">{{ event.name }}</h2>
        <p class="text-sm text-gray-600"><span class="sr-only">Datum konání: </span>{{ formattedDate }}</p>
      </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 items-start">
      <!-- Registered Teams Column -->
      <section class="bg-gray-50 p-4 rounded-sm shadow-md md:col-span-3" aria-labelledby="teams-heading">
        <div class="flex flex-col gap-2 sm:flex-row items-start sm:justify-between sm:items-center mb-3">
          <h3 id="teams-heading" class="text-xl font-semibold">Přihlášené týmy</h3>
          <div class="px-4 py-1.5 bg-primary-lighter font-medium rounded-full text-xs sm:text-sm">
            {{ capacityStatus }}
          </div>
        </div>
        <div
            class="h-2 mb-5 rounded-full bg-gray-200 overflow-hidden"
            role="progressbar"
            aria-label="Obsazenost stolů"
            aria-valuemin="0"
            :aria-valuemax="event.capacity"
            :aria-valuenow="registeredTeams.length"
        >
          <div class="h-full rounded-full bg-primary transition-[width] duration-500 motion-reduce:transition-none" :style="{width: occupancyPercent + '%'}"></div>
        </div>

        <div v-if="waitlistEnabled && waitlistCount > 0" class="mb-4 px-4 py-2 rounded-sm bg-amber-100 text-amber-900 text-sm">
          {{ waitlistLabel }}
        </div>

        <template v-if="registeredTeams.length > 0">
          <ul class="space-y-2 list-none p-0 m-0">
            <li
                v-for="(team, index) in registeredTeams"
                :key="team.id"
                class="py-2.5 px-3 bg-white rounded-sm shadow-xs flex items-center gap-3"
            >
              <span class="shrink-0 size-9 rounded-full bg-primary-lighter font-bold text-sm flex items-center justify-center tabular-nums">
                <span class="sr-only">Pořadí registrace </span>{{ index + 1 }}
              </span>
              <span class="grow min-w-0">
                <span class="block font-semibold break-words">{{ team.name }}</span>
                <span class="block text-sm text-gray-600"><span class="sr-only">Kapitán: </span>{{ team.leader }}</span>
              </span>
              <span class="shrink-0 text-xs sm:text-sm text-gray-600 tabular-nums text-right">
                <span class="sr-only">Přihlášeno </span><time :datetime="team.registered_at">{{ formatRegisteredAt(team.registered_at) }}</time>
              </span>
            </li>
          </ul>

          <p class="mt-4 text-sm text-gray-600 bg-gray-100 rounded-sm p-3">Případné odhlášky prosím hlašte pořadateli na telefonní číslo: <a href="tel:+420724431422" class="font-bold underline hover:no-underline">+420 724 431 422</a></p>
        </template>

        <p v-else class="p-6 bg-white rounded-sm text-center text-gray-700">
          Zatím se nikdo nepřihlásil – buďte první!
        </p>
      </section>

      <!-- Registration Form Column -->
      <section class="bg-gray-50 p-4 rounded-sm shadow-md md:col-span-2 md:sticky md:top-4" aria-labelledby="register-heading">
        <h3 id="register-heading" class="text-xl font-semibold mb-4">Registrovat tým</h3>

        <div v-if="registersToWaitlist && canRegister" class="mb-4 p-3 rounded-sm bg-amber-100 text-amber-900 text-sm">
          Kapacita události je naplněná. Můžete se zapsat na <strong>čekací listinu</strong> – v případě
          zápisu bude tým kontaktován na zadané telefonní číslo.
        </div>

        <form
            v-if="canRegister"
            @submit.prevent="submitRegistration"
            class="space-y-3"
        >
          <div>
            <label for="name" class="block mb-1 font-medium">Jméno týmu *</label>
            <input
                id="name"
                v-model="teamName"
                type="text"
                maxlength="50"
                autocomplete="off"
                :class="inputClass"
                required
            />
          </div>

          <div>
            <label for="leader" class="block mb-1 font-medium">Jméno kapitána *</label>
            <input
                id="leader"
                v-model="captainName"
                type="text"
                maxlength="50"
                autocomplete="name"
                :class="inputClass"
                required
            />
          </div>

          <div>
            <label for="phone" class="block mb-1 font-medium">Telefon *</label>
            <input
                id="phone"
                v-model="phone"
                type="tel"
                autocomplete="tel"
                aria-describedby="phone-hint"
                :class="inputClass"
                required
            />
            <p id="phone-hint" class="text-sm text-gray-600 mt-1">Např. 724 431 422</p>
          </div>

          <button
              type="submit"
              class="w-full bg-green-600 text-white font-medium px-6 py-3 rounded-full shadow-md hover:bg-green-700 disabled:bg-green-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700"
              :disabled="loading"
          >
            {{ loading ? "Odesílám..." : (registersToWaitlist ? "Zapsat na čekací listinu" : "Odeslat přihlášku") }}
          </button>

          <p v-if="message" role="status" class="p-3 rounded-sm" :class="messageIsWarning ? 'text-amber-900 bg-amber-100' : 'text-green-700 bg-green-100'">
            {{ message }}
          </p>
          <p v-if="error" role="alert" class="p-3 text-red-700 bg-red-100 rounded-sm">
            {{ error }}
          </p>
        </form>

        <div v-else class="space-y-3">
          <p v-if="error" role="alert" class="p-3 text-red-700 bg-red-100 rounded-sm">
            {{ error }}
          </p>
          <p class="p-3 rounded-sm bg-white text-center text-gray-700">
            {{ statusMessage }}
          </p>
        </div>
      </section>
    </div>
  </div>

  <div v-else class="p-3 bg-gray-200 rounded-sm text-center text-gray-700">
    <span v-if="!error">Načítání události...</span>
    <span v-else class="text-red-600">{{ error }}</span>
  </div>
  </Transition>
</template>