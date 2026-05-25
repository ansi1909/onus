import { createI18n } from 'vue-i18n';
import es from './locales/es.json';
import en from './locales/en.json';
import pt from './locales/pt.json';
import fr from './locales/fr.json';

const i18n = createI18n({
  legacy: false, // use Composition API
  locale: 'es', // default locale
  fallbackLocale: 'en',
  messages: {
    es,
    en,
    pt,
    fr
  }
});

export default i18n;
