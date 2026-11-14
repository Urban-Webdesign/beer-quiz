<script setup>
import {ref, computed, onMounted} from "vue";
import {useDateFormat} from '@vueuse/core';
import {useRoute} from "vue-router";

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
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5 bg-white rounded-sm p-4 shadow-md">
      <h2 class="text-2xl sm:text-3xl md:text-4xl font-black">{{ event.name }}</h2>
      <div>
        Datum konání:<br>
        <span class="block sm:inline-block text-lg font-bold">{{ formattedDate }}</span>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Registration Form Column -->
      <div class="bg-gray-50 p-4 rounded-sm shadow-md">
        <h3 class="text-xl font-semibold mb-5">Registrovat tým</h3>

        <div v-if="registersToWaitlist && canRegister" class="mb-4 p-3 rounded-sm bg-amber-100 text-amber-900 text-sm">
          Kapacita události je naplněná. Můžete se zapsat na <strong>čekací listinu</strong> – v případě
          zápisu bude tým kontaktován na zadané telefonní číslo.
        </div>

        <form
            v-if="canRegister"
            @submit.prevent="submitRegistration"
            class="space-y-4"
        >
          <div>
            <label for="name" class="block mb-2 font-medium">Jméno týmu *</label>
            <input
                id="name"
                v-model="teamName"
                type="text"
                maxlength="50"
                class="w-full p-2 border rounded-sm"
                required
            />
            <p class="text-sm text-gray-500 mt-1">Maximálně 50 znaků</p>
          </div>

          <div>
            <label for="leader" class="block mb-2 font-medium">Jméno kapitána *</label>
            <input
                id="leader"
                v-model="captainName"
                type="text"
                maxlength="50"
                class="w-full p-2 border rounded-sm"
                required
            />
            <p class="text-sm text-gray-500 mt-1">Maximálně 50 znaků</p>
          </div>

          <div>
            <label for="phone" class="block mb-2 font-medium">Telefon *</label>
            <input
                id="phone"
                v-model="phone"
                type="tel"
                class="w-full p-2 border rounded-sm"
                required
            />
            <p class="text-sm text-gray-500 mt-1">Zadejte platné telefonní číslo</p>
          </div>

          <div class="text-center">
            <button
                type="submit"
                class="max-w-full w-auto text-center bg-green-600 text-white px-6 py-3 rounded-full hover:bg-green-700 disabled:bg-green-400"
                :disabled="loading"
            >
              {{ loading ? "Odesílám..." : (registersToWaitlist ? "Zapsat na čekací listinu" : "Odeslat přihlášku") }}
            </button>
          </div>

          <p v-if="message" class="p-3 rounded-sm" :class="messageIsWarning ? 'text-amber-900 bg-amber-100' : 'text-green-700 bg-green-100'">
            {{ message }}
          </p>
          <p v-if="error" class="p-3 text-red-700 bg-red-100 rounded-sm">
            {{ error }}
          </p>
        </form>

        <div v-else class="space-y-3">
          <p v-if="error" class="p-3 text-red-700 bg-red-100 rounded-sm">
            {{ error }}
          </p>
          <div class="p-3 rounded-sm bg-white text-center text-gray-700">
            {{ statusMessage }}
          </div>
        </div>
      </div>

      <!-- Registered Teams Column -->
      <div class="bg-gray-50 p-4 rounded-sm shadow-md">
        <div class="flex flex-col gap-2 sm:flex-row items-start sm:justify-between sm:items-center mb-5">
          <h3 class="text-xl font-semibold">Přihlášené týmy</h3>
          <div class="px-4 py-1.5 bg-primary-lighter font-medium rounded-full text-xs sm:text-sm">
            {{ capacityStatus }}
          </div>
        </div>

        <div v-if="waitlistEnabled && waitlistCount > 0" class="mb-4 px-4 py-2 rounded-sm bg-amber-100 text-amber-900 text-sm">
          {{ waitlistLabel }}
        </div>

        <div v-if="registeredTeams.length > 0" class="space-y-2">
          <div
              class="px-4 text-sm text-gray-600 rounded-sm flex flex-col sm:flex-row items-start sm:justify-between gap-1 sm:gap-3 sm:items-center">
            <div>Název týmu</div>
            <div>Kapitán</div>
          </div>
          <div
              v-for="team in registeredTeams"
              :key="team.id"
              class="py-2 px-4 bg-white rounded-sm shadow-xs flex flex-col sm:flex-row items-start sm:justify-between gap-1 sm:gap-3 sm:items-center"
          >
            <div class="font-medium">{{ team.name }}</div>
            <div class="text-gray-600 text-sm">{{ team.leader }}</div>
          </div>

          <div class="mt-4 text-sm text-gray-600 bg-gray-100 rounded-sm p-3">Případné odhlášky prosím hlašte pořadateli na telefonní číslo: <a href="tel:+420724431422" class="font-bold underline hover:no-underline">+420 724 431 422</a></div>
        </div>

        <div v-else class="p-3 bg-white rounded-sm text-center text-gray-700">
          Zatím žádné přihlášené týmy
        </div>
      </div>
    </div>
  </div>

  <div v-else class="p-3 bg-gray-200 rounded-sm text-center text-gray-700">
    <span v-if="!error">Načítání události...</span>
    <span v-else class="text-red-600">{{ error }}</span>
  </div>
  </Transition>
</template>