import router from "./router";
import { createApp } from "vue";
import App from "./App.vue";
import { vReveal, vFadeImg } from "./reveal";

createApp(App).use(router).directive("reveal", vReveal).directive("fade-img", vFadeImg).mount("#app");
