<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { Head } from '@inertiajs/vue3';
import { i18n, setLocale, type Lang } from '@/i18n';
import { forceLight } from '@/lib/theme';
import {
  defaultHeroMedia, defaultHistoryImage, defaultIntroImage, defaultPlain, defaultProcessSteps,
  defaultTexts, defaultWhyChooseUs, pick, TRANSLATABLE_KEYS, type BilingualItem
} from '@/lib/siteDefaults';

// ==========================================
// TYPES
// ==========================================
type View = 'home' | 'about' | 'catalog' | 'contact';

interface Specification {
  attribute_name: string;
  attribute_value: string;
  unit?: string;
}

interface Category {
  id: number;
  name: string;
  slug: string;
  description?: string;
}

interface Product {
  id: number;
  category_id: number;
  name: string;
  slug: string;
  origin?: string;
  grade?: string;
  packaging?: string;
  moq?: string;
  short_description?: string;
  full_description?: string;
  is_featured: boolean;
  status: string;
  image?: string;
  specifications?: Specification[];
}

interface CompanyProfile {
  company_name: string;
  short_description: string;
  full_history: string;
  vision: string;
  mission: string;
  company_values: string;
  image_path?: string | null;
}

interface ContactInfo {
  office_address: string;
  phone_number: string;
  whatsapp_number: string;
  email: string;
  maps_embed_url: string;
}

interface WhyChooseUs {
  id: number;
  title: string;
  description: string;
  icon: string;
}

interface Testimonial {
  id: number;
  client_name: string;
  company_name?: string | null;
  content: string;
  rating: number;
}

// ==========================================
// DATA DARI API (DATABASE)
// ==========================================
const API = '/api/public';

const companyProfile = ref<CompanyProfile | null>(null);
const contactInfo = ref<ContactInfo | null>(null);
const categories = ref<Category[]>([]);
const products = ref<Product[]>([]);
const whyDb = ref<WhyChooseUs[]>([]);
const testimonials = ref<Testimonial[]>([]);
const rawSettings = ref<Record<string, string>>({});

// ==========================================
// BAHASA (i18n)
// ==========================================
const locale = i18n.global.locale;
const lang = computed<Lang>(() => (locale.value === 'id' ? 'id' : 'en'));
// teks tetap (menu, tombol, label) dari file terjemahan
const tr = (key: string, params?: Record<string, unknown>): string => {
  void locale.value; // supaya tampilan ikut berubah saat bahasa diganti
  return i18n.global.t(key, params ?? {}) as string;
};

// Teks yang bisa diubah admin: <kunci>_<bahasa> -> <kunci> (format lama) -> teks bawaan
const t = computed<Record<string, string>>(() => {
  const out: Record<string, string> = { ...defaultPlain, ...rawSettings.value };
  for (const key of TRANSLATABLE_KEYS) {
    const other: Lang = lang.value === 'en' ? 'id' : 'en';
    out[key] =
      rawSettings.value[`${key}_${lang.value}`] ||
      rawSettings.value[key] ||
      defaultTexts[lang.value][key] ||
      rawSettings.value[`${key}_${other}`] ||
      defaultTexts.en[key];
  }
  return out;
});
const fill = (text: string): string => text.replace(/\{company\}/g, companyProfile.value?.company_name || '');

// Teks profil perusahaan: versi English (opsional) atau teks utama
type ProfileField = 'short_description' | 'full_history' | 'vision' | 'mission';
const cp = (field: ProfileField): string => {
  const base = companyProfile.value?.[field] || '';
  if (lang.value === 'en') return rawSettings.value[`company_${field}_en`] || base;
  return base;
};
const loading = ref(true);
const loadError = ref('');

async function getJson<T = any>(path: string): Promise<T> {
  const res = await fetch(`${API}${path}`, { headers: { Accept: 'application/json' } });
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const json = await res.json();
  return json.data as T;
}

const toImageUrl = (path?: string | null): string | undefined => {
  if (!path) return undefined;
  return /^https?:\/\//.test(path) || path.startsWith('/') ? path : `/storage/${path}`;
};

const normalizeProduct = (p: any): Product => {
  const primary = p.primary_image ?? p.images?.find((i: any) => i.is_primary) ?? p.images?.[0];
  return {
    id: p.id,
    category_id: p.category_id,
    name: p.name,
    slug: p.slug,
    origin: p.origin ?? undefined,
    grade: p.grade ?? undefined,
    packaging: p.packaging ?? undefined,
    moq: p.moq ?? undefined,
    short_description: p.short_description ?? undefined,
    full_description: p.full_description ?? undefined,
    is_featured: !!p.is_featured,
    status: p.status,
    image: toImageUrl(primary?.image_path),
    specifications: p.specifications?.map((s: any) => ({
      attribute_name: s.attribute_name,
      attribute_value: s.attribute_value,
      unit: s.unit ?? undefined
    }))
  };
};

const loadData = async (): Promise<void> => {
  loading.value = true;
  loadError.value = '';
  try {
    const [home, list, cats, contacts] = await Promise.all([
      getJson<any>('/home'),
      getJson<any>('/products?per_page=100'),
      getJson<Category[]>('/categories'),
      getJson<any>('/contacts')
    ]);

    companyProfile.value = home.company ?? null;
    testimonials.value = home.testimonials ?? [];

    // pengaturan website: hanya ambil yang terisi, sisanya pakai default
    const filled = Object.fromEntries(Object.entries(home.settings ?? {}).filter(([, v]) => v)) as Record<string, string>;
    rawSettings.value = filled;
    whyDb.value = home.why_choose_us ?? [];

    products.value = (list.data ?? []).map(normalizeProduct);
    categories.value = cats ?? [];
    contactInfo.value = contacts.contact ?? null;
  } catch {
    loadError.value = 'failed';
  } finally {
    loading.value = false;
  }
};

// ==========================================
// STATE & REACTIVE VARIABLES
// ==========================================
const currentView = ref<View>('home');
const isScrolled = ref(false);
const mobileMenuOpen = ref(false);

// Latar hero: video dan foto disimpan terpisah; hanya jenis yang dipilih admin yang tampil.
// Sebelum data selesai dimuat tidak ada media yang ditampilkan (tidak ada kedip foto bawaan).
const isVideoPath = (v?: string | null): boolean => !!v && /\.(mp4|webm|ogg)(\?.*)?$/i.test(v);

const heroMedia = computed<{ src: string; isVideo: boolean; type: string }>(() => {
  const r = rawSettings.value;
  // r.hero_media_file / r.hero_media_url = format lama (satu slot), tetap dibaca
  const videoSrc =
    toImageUrl(r.hero_video_file || (isVideoPath(r.hero_media_file) ? r.hero_media_file : '')) ||
    r.hero_video_url ||
    (isVideoPath(r.hero_media_url) ? r.hero_media_url : '');
  const imageSrc =
    toImageUrl(r.hero_image_file || (r.hero_media_file && !isVideoPath(r.hero_media_file) ? r.hero_media_file : '')) ||
    r.hero_image_url ||
    (r.hero_media_url && !isVideoPath(r.hero_media_url) ? r.hero_media_url : '');

  const chosen = r.hero_media_type === 'video' || r.hero_media_type === 'image' ? r.hero_media_type : videoSrc && !imageSrc ? 'video' : 'image';

  if (chosen === 'video' && videoSrc) {
    const mime = /\.webm(\?.*)?$/i.test(videoSrc) ? 'video/webm' : /\.ogg(\?.*)?$/i.test(videoSrc) ? 'video/ogg' : 'video/mp4';
    return { src: videoSrc, isVideo: true, type: mime };
  }
  return { src: imageSrc || defaultHeroMedia, isVideo: false, type: '' };
});

const heroVideoEl = ref<HTMLVideoElement | null>(null);
const heroReady = ref(false); // media sudah siap -> fade-in
const heroFailed = ref(false); // media gagal dimuat -> tetap tampil latar hijau

const playHeroVideo = (): void => {
  const el = heroVideoEl.value;
  if (!el) return;
  el.muted = true; // autoplay hanya diizinkan browser bila video bisu
  el.defaultMuted = true;
  el.play().catch(() => (heroFailed.value = true));
};
const onHeroReady = (): void => {
  heroReady.value = true;
  heroFailed.value = false;
};
const onHeroError = (): void => {
  heroFailed.value = true;
};
watch(
  () => heroMedia.value.src,
  async () => {
    heroReady.value = false;
    heroFailed.value = false;
    await nextTick();
    if (heroMedia.value.isVideo) playHeroVideo();
  }
);

// Catalog Filter States
const filterSearch = ref('');
const filterCategory = ref<number | ''>('');
const filterSort = ref<'newest' | 'name_asc'>('newest');
const selectedProductModal = ref<Product | null>(null);

// Contact Form State
const contactForm = ref({
  name: '',
  email: '',
  phone: '',
  subject: '',
  message: ''
});
const contactSuccess = ref(false);

// Animated Counter States
const statsRef = ref<HTMLElement | null>(null);
const countBuyers = ref(0);
const countDistributors = ref(0);
const countProducts = ref(0);
const countYears = ref(0);
let animationExecuted = false;

// Daftar dari pengaturan (JSON dua bahasa)
const parseList = (raw?: string): BilingualItem[] | null => {
  if (!raw) return null;
  try {
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : null;
  } catch {
    return null;
  }
};

const processSteps = computed(() =>
  (parseList(rawSettings.value.process_steps) ?? defaultProcessSteps).map((p) => ({
    title: pick(p, 'title', lang.value),
    description: pick(p, 'description', lang.value)
  }))
);

const whyChooseUsList = computed(() => {
  const source: BilingualItem[] = parseList(rawSettings.value.why_items) ?? (whyDb.value.length ? whyDb.value : defaultWhyChooseUs);
  return source
    .filter((i) => ![false, 0, '0'].includes(i.is_active as any))
    .map((i, idx) => ({ id: idx, title: pick(i, 'title', lang.value), description: pick(i, 'description', lang.value) }));
});

const logoMeanings = computed(() =>
  (parseList(rawSettings.value.logo_meanings) ?? [])
    .map((m) => ({ title: pick(m, 'title', lang.value), description: pick(m, 'description', lang.value) }))
    .filter((m) => m.title)
);
const showAboutLogo = computed<boolean>(() => !!(t.value.about_logo_title || t.value.about_logo_text || logoMeanings.value.length));

const companyImageUrl = computed<string>(() => toImageUrl(companyProfile.value?.image_path) || defaultHistoryImage);

// Peta: hanya link embed Google Maps yang bisa ditampilkan (kode <iframe> lengkap juga diterima)
const mapsEmbedSrc = computed<string | null>(() => {
  let src = (contactInfo.value?.maps_embed_url || '').trim();
  const m = src.match(/src\s*=\s*["']([^"']+)["']/i);
  if (m) src = m[1].replace(/&amp;/g, '&');
  return /^https:\/\/(www\.)?(google\.com\/maps|maps\.google\.com)/i.test(src) && (src.includes('/maps/embed') || src.includes('output=embed')) ? src : null;
});

const logoUrl = computed<string | undefined>(() => toImageUrl(rawSettings.value.logo_image));
const introImageUrl = computed<string>(() => toImageUrl(rawSettings.value.intro_image) || defaultIntroImage);

// ==========================================
// COMPUTED PROPERTIES
// ==========================================
const publishedProducts = computed<Product[]>(() =>
  products.value.filter((p: Product) => p.status === 'published')
);

const featuredProducts = computed<Product[]>(() =>
  publishedProducts.value.filter((p: Product) => p.is_featured)
);

const filteredProducts = computed<Product[]>(() => {
  let list = [...publishedProducts.value];

  const q = filterSearch.value.trim().toLowerCase();
  if (q !== '') {
    list = list.filter(
      (p: Product) =>
        p.name.toLowerCase().includes(q) ||
        (p.short_description?.toLowerCase().includes(q) ?? false)
    );
  }

  if (filterCategory.value !== '') {
    list = list.filter((p: Product) => p.category_id === Number(filterCategory.value));
  }

  if (filterSort.value === 'name_asc') {
    list.sort((a: Product, b: Product) => a.name.localeCompare(b.name));
  } else {
    list.sort((a: Product, b: Product) => b.id - a.id);
  }

  return list;
});

// ==========================================
// HELPER FUNCTIONS
// ==========================================
const getCategoryName = (categoryId: number): string => {
  const cat = categories.value.find((c: Category) => c.id === categoryId);
  return cat ? cat.name : 'Komoditas';
};

// Nomor lokal (08xx) diubah ke format internasional (628xx) untuk link wa.me
const waNumber = computed<string>(() => {
  let digits = (contactInfo.value?.whatsapp_number || '').replace(/\D/g, '');
  if (digits.startsWith('0')) digits = '62' + digits.slice(1);
  return digits;
});

const generateWhatsAppUrl = (product: Product): string => {
  const text = tr('modal.waMessage', { company: companyProfile.value?.company_name || '', product: product.name });
  return `https://wa.me/${waNumber.value}?text=${encodeURIComponent(text)}`;
};

// Buka detail produk; spesifikasi diambil dari API detail produk
const openProduct = async (prod: Product): Promise<void> => {
  selectedProductModal.value = prod;
  if (prod.specifications) return;
  try {
    const detail = await getJson<any>(`/products/${encodeURIComponent(prod.slug)}`);
    if (selectedProductModal.value?.id === prod.id) {
      selectedProductModal.value = normalizeProduct({ ...detail, primary_image: undefined, images: detail.images });
    }
  } catch {
    /* detail gagal dimuat: modal tetap tampil tanpa tabel spesifikasi */
  }
};

const contactSubmitting = ref(false);
const contactError = ref('');

const submitContact = async (): Promise<void> => {
  contactError.value = '';
  contactSubmitting.value = true;
  try {
    const res = await fetch(`${API}/contact-messages`, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(contactForm.value)
    });
    const json = await res.json().catch(() => null);

    if (!res.ok) {
      contactError.value =
        res.status === 422
          ? (Object.values(json?.errors ?? {}) as string[][]).flat().join(' ')
          : json?.message ?? tr('contact.errorGeneric');
      return;
    }

    contactSuccess.value = true;
    contactForm.value = { name: '', email: '', phone: '', subject: '', message: '' };
    setTimeout(() => (contactSuccess.value = false), 5000);
  } catch {
    contactError.value = tr('contact.errorNetwork');
  } finally {
    contactSubmitting.value = false;
  }
};

// Loading singkat setiap pindah halaman (mis. Beranda -> Produk)
const isNavigating = ref(false);
const navigateTo = (view: View): void => {
  mobileMenuOpen.value = false;
  if (view === currentView.value) {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    return;
  }
  if (isNavigating.value) return;
  isNavigating.value = true;
  setTimeout(() => {
    currentView.value = view;
    window.scrollTo({ top: 0 });
    setTimeout(() => (isNavigating.value = false), 250);
  }, 450);
};

// Ganti bahasa: loading singkat yang sama seperti pindah halaman
const switchLang = (l: Lang): void => {
  mobileMenuOpen.value = false;
  if (l === lang.value || isNavigating.value) return;
  isNavigating.value = true;
  setTimeout(() => {
    setLocale(l);
    setTimeout(() => (isNavigating.value = false), 250);
  }, 450);
};

// Dipakai di template sebagai pengganti `window.scrollTo(...)`
const scrollToNextSection = (): void => {
  window.scrollTo({ top: window.innerHeight, behavior: 'smooth' });
};

// ==========================================
// ANIMATED COUNT-UP LOGIC
// ==========================================
const animateValue = (
  start: number,
  end: number,
  duration: number,
  callback: (value: number) => void
): void => {
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReducedMotion) {
    callback(end);
    return;
  }

  let startTime: number | null = null;
  const step = (timestamp: number): void => {
    if (startTime === null) startTime = timestamp;
    const progress = Math.min((timestamp - startTime) / duration, 1);
    const easeProgress = 1 - Math.pow(1 - progress, 3);
    const current = Math.floor(start + (end - start) * easeProgress);
    callback(current);
    if (progress < 1) {
      window.requestAnimationFrame(step);
    } else {
      callback(end);
    }
  };
  window.requestAnimationFrame(step);
};

const statNumber = (key: string, fallback: number): number => {
  const n = Number(rawSettings.value[key]);
  return Number.isFinite(n) && n > 0 ? n : fallback;
};

const triggerCounters = (): void => {
  if (animationExecuted) return;
  animationExecuted = true;
  animateValue(0, statNumber('stat_buyers', 100), 2000, (val: number) => (countBuyers.value = val));
  animateValue(0, statNumber('stat_distributors', 100), 2000, (val: number) => (countDistributors.value = val));
  animateValue(0, statNumber('stat_commodities', products.value.length), 1800, (val: number) => (countProducts.value = val));
  animateValue(0, statNumber('stat_years', 10), 1500, (val: number) => (countYears.value = val));
};

// ==========================================
// LIFECYCLE HOOKS
// ==========================================
let observer: IntersectionObserver | null = null;

const handleScroll = (): void => {
  isScrolled.value = window.scrollY > 40;
};

const setupObserver = (): void => {
  if (!statsRef.value) return;
  observer = new IntersectionObserver(
    (entries: IntersectionObserverEntry[]) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          triggerCounters();
        }
      });
    },
    { threshold: 0.25 }
  );
  observer.observe(statsRef.value);
};

let restoreTheme: (() => void) | null = null;

onMounted(async () => {
  restoreTheme = forceLight();
  document.documentElement.lang = lang.value;
  window.addEventListener('scroll', handleScroll);
  await loadData();
  await nextTick();
  setupObserver();
});

onUnmounted(() => {
  restoreTheme?.();
  window.removeEventListener('scroll', handleScroll);
  observer?.disconnect();
});

</script>

<template>
  <Head :title="companyProfile?.company_name || 'Distributor Komoditas Utama'" />

  <div class="min-h-screen flex flex-col overflow-x-clip font-sans bg-[#FFFFFF] text-[#202923] selection:bg-[#286B45] selection:text-white">

    <!-- ========================================== -->
    <!-- NAVIGATION BAR                             -->
    <!-- ========================================== -->
    <!-- Loading: saat data pertama dimuat dan setiap pindah halaman -->
    <transition name="fade">
      <div
        v-if="loading || isNavigating"
        class="fixed inset-0 z-[70] flex flex-col items-center justify-center gap-3"
        :class="loading ? 'bg-white' : 'bg-white/85 backdrop-blur-sm'"
        role="status"
        aria-live="polite"
      >
        <div class="nav-progress fixed left-0 top-0 h-1 bg-[#79A987]" aria-hidden="true"></div>
        <div class="h-10 w-10 animate-spin rounded-full border-4 border-[#EAF2E9] border-t-[#286B45]" aria-hidden="true"></div>
        <span class="text-xs font-semibold uppercase tracking-widest text-[#286B45]">{{ tr('common.loading') }}</span>
      </div>
    </transition>

    <header
      :class="[
        'fixed top-0 left-0 right-0 z-50 transition-all duration-300',
        currentView === 'home' && !isScrolled
          ? 'bg-transparent text-white border-b border-white/10'
          : 'bg-white/95 text-[#202923] backdrop-blur-md shadow-sm border-b border-[#EAF2E9]'
      ]"
    >
      <div class="max-w-7xl mx-auto px-6 sm:px-8 h-20 flex items-center justify-between">

        <!-- Logo -->
        <div @click="navigateTo('home')" class="cursor-pointer flex items-center gap-3 group">
          <div v-if="loading" class="h-10 w-10" aria-hidden="true"></div>
          <img
            v-else-if="logoUrl"
            :src="logoUrl"
            :alt="companyProfile?.company_name || 'Logo'"
            class="h-10 w-auto max-w-[180px] object-contain"
          />
          <div
            v-else
            :class="[
              'w-10 h-10 rounded-xl flex items-center justify-center font-bold text-xl transition duration-300 shadow-md',
              currentView === 'home' && !isScrolled
                ? 'bg-white text-[#153D2B]'
                : 'bg-[#153D2B] text-white'
            ]"
          >
            {{ t.logo_text }}
          </div>
          <div>
            <h1 class="font-extrabold tracking-tight text-base sm:text-lg leading-none">
              {{ companyProfile?.company_name || 'PT Nusantara Trade Global' }}
            </h1>
            <span class="text-[10px] uppercase font-bold tracking-widest text-[#79A987]">
              {{ t.brand_subtitle }}
            </span>
          </div>
        </div>

        <!-- Desktop Navigation Links -->
        <nav class="hidden md:flex items-center space-x-9 font-medium text-sm">
          <button
            @click="navigateTo('home')"
            :class="currentView === 'home' ? 'font-bold text-[#79A987]' : 'hover:text-[#79A987] transition'"
          >
            {{ tr('nav.home') }}
          </button>
          <button
            @click="navigateTo('about')"
            :class="currentView === 'about' ? 'font-bold text-[#79A987]' : 'hover:text-[#79A987] transition'"
          >
            {{ tr('nav.about') }}
          </button>
          <button
            @click="navigateTo('catalog')"
            :class="currentView === 'catalog' ? 'font-bold text-[#79A987]' : 'hover:text-[#79A987] transition'"
          >
            {{ tr('nav.products') }}
          </button>
          <button
            @click="navigateTo('contact')"
            :class="currentView === 'contact' ? 'font-bold text-[#79A987]' : 'hover:text-[#79A987] transition'"
          >
            {{ tr('nav.contact') }}
          </button>
        </nav>

        <!-- Desktop CTA -->
        <div class="hidden md:flex items-center gap-4">
          <!-- Language switcher -->
          <div
            class="flex items-center overflow-hidden rounded-full border text-[11px] font-bold"
            :class="currentView === 'home' && !isScrolled ? 'border-white/30' : 'border-[#153D2B]/20'"
            role="group"
            :aria-label="tr('nav.language')"
          >
            <button
              v-for="l in (['en', 'id'] as const)"
              :key="l"
              type="button"
              :aria-pressed="lang === l"
              class="px-2.5 py-1.5 uppercase transition"
              :class="
                lang === l
                  ? 'bg-[#79A987] text-white'
                  : currentView === 'home' && !isScrolled
                    ? 'text-white/80 hover:text-white'
                    : 'text-[#202923]/70 hover:text-[#153D2B]'
              "
              @click="switchLang(l)"
            >
              {{ l }}
            </button>
          </div>

          <button
            @click="navigateTo('contact')"
            :class="[
              'px-6 py-2.5 rounded-full font-semibold text-xs uppercase tracking-wider transition duration-300 shadow-sm',
              currentView === 'home' && !isScrolled
                ? 'bg-[#79A987] hover:bg-[#286B45] text-white'
                : 'bg-[#153D2B] hover:bg-[#286B45] text-white'
            ]"
          >
            {{ t.nav_cta_label }}
          </button>
        </div>

        <!-- Mobile Menu Trigger -->
        <button
          @click="mobileMenuOpen = !mobileMenuOpen"
          class="md:hidden p-2 rounded-lg focus:outline-none"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              v-if="!mobileMenuOpen"
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 6h16M4 12h16M4 18h16"
            />
            <path
              v-else
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M6 18L18 6M6 6l12 12"
            />
          </svg>
        </button>
      </div>

      <!-- Mobile Dropdown Menu -->
      <transition name="fade">
        <div v-if="mobileMenuOpen" class="md:hidden bg-white text-[#202923] border-b border-[#EAF2E9] px-6 pt-4 pb-6 space-y-4">
          <button @click="navigateTo('home')" class="block w-full text-left py-2 font-medium border-b border-gray-100">{{ tr('nav.home') }}</button>
          <button @click="navigateTo('about')" class="block w-full text-left py-2 font-medium border-b border-gray-100">{{ tr('nav.about') }}</button>
          <button @click="navigateTo('catalog')" class="block w-full text-left py-2 font-medium border-b border-gray-100">{{ tr('nav.productsCatalog') }}</button>
          <button @click="navigateTo('contact')" class="block w-full text-left py-2 font-medium border-b border-gray-100">{{ tr('nav.contact') }}</button>
          <div class="flex items-center gap-2 pt-2" role="group" :aria-label="tr('nav.language')">
            <button
              v-for="l in (['en', 'id'] as const)"
              :key="l"
              type="button"
              :aria-pressed="lang === l"
              class="rounded-full border px-4 py-1.5 text-xs font-bold uppercase transition"
              :class="lang === l ? 'border-[#79A987] bg-[#79A987] text-white' : 'border-gray-200 text-[#202923]/70'"
              @click="switchLang(l)"
            >
              {{ l === 'en' ? 'English' : 'Indonesia' }}
            </button>
          </div>
          <button @click="navigateTo('contact')" class="w-full bg-[#153D2B] text-white text-center py-3 rounded-xl font-semibold text-xs uppercase tracking-wider mt-4">
            {{ t.nav_cta_label }}
          </button>
        </div>
      </transition>
    </header>

    <!-- MAIN CONTENT AREA -->
    <main class="flex-grow" :class="loading ? 'opacity-0' : 'opacity-100 transition-opacity duration-500'">

      <div v-if="loadError" class="relative z-40 mx-auto mt-28 max-w-3xl rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ tr('common.loadError') }}
        <button type="button" class="ml-2 font-semibold underline" @click="loadData">{{ tr('common.retry') }}</button>
      </div>

      <!-- ========================================== -->
      <!-- VIEW: HOME PAGE                            -->
      <!-- ========================================== -->
      <div v-if="currentView === 'home'">

        <!-- HERO SECTION — FULLSCREEN VIDEO BACKGROUND -->
        <section class="relative min-h-screen flex items-center justify-center overflow-hidden pt-20">

          <!-- Latar dasar hijau (tampil selama media dimuat / bila media gagal) -->
          <div class="absolute inset-0 z-0 bg-gradient-to-br from-[#153D2B] via-[#1c4d37] to-[#286B45]"></div>

          <!-- Media hero: SATU jenis, video atau foto -->
          <template v-if="!loading">
            <video
              v-if="heroMedia.isVideo && !heroFailed"
              ref="heroVideoEl"
              :key="`video-${heroMedia.src}`"
              autoplay
              muted
              loop
              playsinline
              preload="auto"
              class="absolute inset-0 z-0 h-full w-full object-cover transition-opacity duration-700"
              :class="heroReady ? 'opacity-100' : 'opacity-0'"
              @loadeddata="playHeroVideo"
              @canplay="onHeroReady"
              @error="onHeroError"
            >
              <source :src="heroMedia.src" :type="heroMedia.type" @error="onHeroError" />
            </video>
            <img
              v-else-if="!heroMedia.isVideo"
              :key="`image-${heroMedia.src}`"
              :src="heroMedia.src"
              alt=""
              class="absolute inset-0 z-0 h-full w-full object-cover transition-opacity duration-700"
              :class="heroReady ? 'opacity-100' : 'opacity-0'"
              @load="onHeroReady"
              @error="onHeroError"
            />
          </template>

          <!-- Dark Forest Green Gradient Overlay -->
          <div class="absolute inset-0 bg-gradient-to-r from-[#153D2B]/90 via-[#153D2B]/75 to-[#153D2B]/40 z-10"></div>

          <!-- Hero Content -->
          <div class="relative z-20 max-w-7xl mx-auto px-6 sm:px-8 py-24 w-full grid lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-8 space-y-8 animate-fade-in-up">

              <!-- Label -->
              <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-semibold bg-[#79A987]/20 text-[#EAF2E9] border border-[#79A987]/30 backdrop-blur-sm tracking-widest uppercase">
                <span class="w-2 h-2 rounded-full bg-[#79A987] animate-pulse"></span>
                {{ t.hero_tagline }}
              </div>

              <!-- Headline -->
              <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold text-white tracking-tight leading-[1.1]">
                {{ t.hero_title }}
              </h1>

              <!-- Description -->
              <p class="text-base sm:text-xl text-[#EAF2E9]/90 max-w-2xl font-light leading-relaxed">
                {{ t.hero_description }}
              </p>

              <!-- CTAs -->
              <div class="pt-4 flex flex-wrap gap-4">
                <button
                  @click="navigateTo('catalog')"
                  class="bg-[#286B45] hover:bg-[#79A987] text-white px-8 py-4 rounded-full font-semibold text-sm tracking-wide transition-all duration-300 shadow-xl flex items-center gap-3 group"
                >
                  {{ t.hero_primary_button }}
                  <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                  </svg>
                </button>
                <button
                  @click="navigateTo('about')"
                  class="bg-white/10 hover:bg-white/20 text-white border border-white/30 backdrop-blur-md px-8 py-4 rounded-full font-semibold text-sm tracking-wide transition-all duration-300"
                >
                  {{ t.hero_secondary_button }}
                </button>
              </div>
            </div>
          </div>

          <!-- Bottom Scroll Indicator -->
          <div class="absolute bottom-8 left-1/2 -translate-x-1/2 z-20 text-white/70 text-center animate-bounce cursor-pointer" @click="scrollToNextSection">
            <span class="text-[10px] tracking-widest uppercase block mb-1">{{ tr('common.scroll') }}</span>
            <svg class="w-5 h-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
          </div>
        </section>

        <!-- COMPANY STATISTICS — ANIMATED COUNTER -->
        <section ref="statsRef" class="py-20 bg-[#F5F5EF] border-b border-[#EAF2E9]">
          <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-12">

            <div class="text-center max-w-3xl mx-auto space-y-3">
              <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ t.stats_label }}</span>
              <h2 class="text-3xl sm:text-4xl font-extrabold text-[#153D2B]">{{ t.stats_title }}</h2>
              <p class="text-[#737D75] text-sm sm:text-base">{{ t.stats_subtitle }}</p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-8">

              <div class="bg-white p-8 rounded-2xl border border-[#EAF2E9] text-center space-y-2 shadow-sm">
                <div class="text-4xl sm:text-5xl font-extrabold text-[#153D2B] font-mono tracking-tight">
                  {{ countBuyers }}+
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#737D75]">{{ t.stat_buyers_label }}</div>
              </div>

              <div class="bg-white p-8 rounded-2xl border border-[#EAF2E9] text-center space-y-2 shadow-sm">
                <div class="text-4xl sm:text-5xl font-extrabold text-[#153D2B] font-mono tracking-tight">
                  {{ countDistributors }}+
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#737D75]">{{ t.stat_distributors_label }}</div>
              </div>

              <div class="bg-white p-8 rounded-2xl border border-[#EAF2E9] text-center space-y-2 shadow-sm">
                <div class="text-4xl sm:text-5xl font-extrabold text-[#153D2B] font-mono tracking-tight">
                  {{ countProducts }}+
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#737D75]">{{ t.stat_commodities_label }}</div>
              </div>

              <div class="bg-white p-8 rounded-2xl border border-[#EAF2E9] text-center space-y-2 shadow-sm">
                <div class="text-4xl sm:text-5xl font-extrabold text-[#153D2B] font-mono tracking-tight">
                  {{ countYears }}+
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#737D75]">{{ t.stat_years_label }}</div>
              </div>

            </div>
          </div>
        </section>

        <!-- COMPANY INTRODUCTION -->
        <section class="py-24 bg-white">
          <div class="max-w-7xl mx-auto px-6 sm:px-8 grid lg:grid-cols-12 gap-16 items-center">

            <div class="lg:col-span-6 relative">
              <div class="relative rounded-3xl overflow-hidden shadow-2xl">
                <img
                  :src="introImageUrl"
                  :alt="companyProfile?.company_name || ''"
                  class="w-full h-[460px] object-cover"
                />
                <div class="absolute inset-0 bg-[#153D2B]/10"></div>
              </div>

              <!-- Floating Editorial Card -->
              <div class="absolute -bottom-6 right-0 lg:-right-6 bg-[#153D2B] text-white p-6 rounded-2xl hidden sm:block max-w-xs shadow-xl border border-[#79A987]/30">
                <div class="text-xs font-semibold text-[#79A987] uppercase tracking-wider mb-1">{{ t.intro_card_title }}</div>
                <p class="text-xs text-[#EAF2E9]/90 leading-relaxed">{{ t.intro_card_text }}</p>
              </div>
            </div>

            <div class="lg:col-span-6 space-y-6">
              <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ t.intro_label }}</span>
              <h2 class="text-3xl sm:text-4xl font-extrabold text-[#202923] leading-tight">
                {{ t.intro_title }}
              </h2>
              <p class="text-[#737D75] text-sm sm:text-base leading-relaxed">
                {{ cp('short_description') }}
              </p>
              <div class="pt-4">
                <button
                  @click="navigateTo('about')"
                  class="bg-[#153D2B] hover:bg-[#286B45] text-white px-7 py-3.5 rounded-full font-semibold text-xs uppercase tracking-wider transition-all duration-300 shadow-md inline-flex items-center gap-2"
                >
                  {{ t.intro_button }}
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                  </svg>
                </button>
              </div>
            </div>

          </div>
        </section>

        <!-- FEATURED PRODUCTS SHOWCASE -->
        <section class="py-24 bg-[#EAF2E9]/40 border-t border-[#EAF2E9]">
          <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-16">

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-6 border-b border-[#79A987]/30 pb-6">
              <div>
                <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ t.featured_label }}</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[#153D2B] mt-1">{{ t.featured_title }}</h2>
              </div>
              <button
                @click="navigateTo('catalog')"
                class="text-[#286B45] hover:text-[#153D2B] font-bold text-xs uppercase tracking-wider inline-flex items-center gap-2 transition"
              >
                {{ tr('home.viewCatalog', { count: publishedProducts.length }) }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                </svg>
              </button>
            </div>

            <!-- Product Cards Grid -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
              <div
                v-for="prod in featuredProducts"
                :key="prod.id"
                class="bg-white rounded-2xl border border-[#EAF2E9] overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group"
              >
                <div class="relative h-60 bg-gray-100 overflow-hidden">
                  <img
                    :src="prod.image || 'https://images.unsplash.com/photo-1615485290382-441e4d049cb5?auto=format&fit=crop&w=800&q=80'"
                    :alt="prod.name"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  />
                  <span class="absolute top-4 left-4 bg-[#153D2B]/90 backdrop-blur-md text-white text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full">
                    {{ getCategoryName(prod.category_id) }}
                  </span>
                  <span v-if="prod.grade" class="absolute top-4 right-4 bg-[#79A987] text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md shadow-sm">
                    {{ prod.grade }}
                  </span>
                </div>

                <div class="p-6 flex-grow flex flex-col justify-between space-y-4">
                  <div>
                    <h3 class="font-bold text-[#202923] text-lg group-hover:text-[#286B45] transition">
                      {{ prod.name }}
                    </h3>
                    <p class="text-xs text-[#737D75] mt-1 font-medium">{{ tr('common.origin') }}: {{ prod.origin || tr('common.defaultOrigin') }}</p>
                    <p class="text-slate-600 text-xs mt-3 line-clamp-2 leading-relaxed">
                      {{ prod.short_description }}
                    </p>
                  </div>

                  <div class="pt-4 border-t border-[#EAF2E9] flex items-center justify-between">
                    <span class="text-[11px] text-[#737D75]">{{ tr('common.moq') }}: <strong class="text-[#202923]">{{ prod.moq || tr('common.negotiable') }}</strong></span>
                    <button
                      @click="openProduct(prod)"
                      class="bg-[#153D2B] hover:bg-[#286B45] text-white px-4 py-2 rounded-full font-semibold text-xs tracking-wide transition"
                    >
                      {{ tr('common.viewDetails') }}
                    </button>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </section>

        <!-- WHY CHOOSE US -->
        <section v-if="whyChooseUsList.length" class="py-24 bg-[#153D2B] text-white">
          <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-16">

            <div class="text-center max-w-3xl mx-auto space-y-3">
              <span class="text-xs font-bold uppercase tracking-widest text-[#79A987]">{{ t.why_label }}</span>
              <h2 class="text-3xl sm:text-4xl font-extrabold text-white">{{ fill(t.why_title) }}</h2>
              <p class="text-[#EAF2E9]/80 text-sm sm:text-base">{{ t.why_subtitle }}</p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
              <div
                v-for="item in whyChooseUsList"
                :key="item.id"
                class="bg-white/5 border border-white/10 p-8 rounded-2xl space-y-4 hover:border-[#79A987]/50 transition duration-300"
              >
                <div class="w-12 h-12 rounded-xl bg-[#79A987]/20 text-[#79A987] flex items-center justify-center font-bold text-xl">
                  ✓
                </div>
                <h3 class="font-bold text-lg text-white">{{ item.title }}</h3>
                <p class="text-[#EAF2E9]/70 text-xs leading-relaxed">{{ item.description }}</p>
              </div>
            </div>

          </div>
        </section>

        <!-- TESTIMONIALS (dari database) -->
        <section v-if="testimonials.length" class="py-24 bg-[#F5F5EF]">
          <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-3">
              <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ tr('home.testimonialsLabel') }}</span>
              <h2 class="text-3xl sm:text-4xl font-extrabold text-[#153D2B]">{{ tr('home.testimonialsTitle') }}</h2>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
              <figure v-for="t in testimonials" :key="t.id" class="bg-white p-8 rounded-2xl border border-[#EAF2E9] shadow-sm space-y-4">
                <div class="text-[#79A987] tracking-widest" :aria-label="t.rating + ' dari 5 bintang'">{{ '★'.repeat(t.rating) }}</div>
                <blockquote class="text-sm text-[#202923] leading-relaxed">{{ t.content }}</blockquote>
                <figcaption class="text-xs">
                  <span class="font-bold text-[#153D2B]">{{ t.client_name }}</span>
                  <span v-if="t.company_name" class="text-[#737D75]"> · {{ t.company_name }}</span>
                </figcaption>
              </figure>
            </div>
          </div>
        </section>

        <!-- OUR PROCESS TIMELINE -->
        <section v-if="processSteps.length" class="py-24 bg-white">
          <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-16">

            <div class="text-center max-w-2xl mx-auto space-y-3">
              <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ t.process_label }}</span>
              <h2 class="text-3xl sm:text-4xl font-extrabold text-[#202923]">{{ t.process_title }}</h2>
              <p class="text-[#737D75] text-sm">{{ t.process_subtitle }}</p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
              <div v-for="(proc, i) in processSteps" :key="i" class="relative bg-[#F5F5EF] p-8 rounded-2xl border border-[#EAF2E9] space-y-3">
                <div class="text-3xl font-extrabold text-[#79A987] font-mono">{{ String(i + 1).padStart(2, '0') }}</div>
                <h3 class="font-bold text-base text-[#153D2B]">{{ proc.title }}</h3>
                <p class="text-xs text-[#737D75] leading-relaxed">{{ proc.description }}</p>
              </div>
            </div>

          </div>
        </section>

      </div>

      <!-- ========================================== -->
      <!-- VIEW: ABOUT US                             -->
      <!-- ========================================== -->
      <div v-if="currentView === 'about'" class="py-24 bg-white space-y-20">
        <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-16">

          <div class="text-center max-w-3xl mx-auto space-y-4">
            <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ tr('about.overview') }}</span>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-[#153D2B]">{{ companyProfile?.company_name }}</h1>
            <p class="text-[#737D75] text-base leading-relaxed">{{ cp('short_description') }}</p>
          </div>

          <div class="grid lg:grid-cols-12 gap-12 items-center bg-[#F5F5EF] p-8 sm:p-12 rounded-3xl border border-[#EAF2E9]">
            <div class="lg:col-span-6 space-y-4">
              <h2 class="text-2xl font-bold text-[#153D2B]">{{ tr('about.history') }}</h2>
              <p class="text-[#737D75] text-sm leading-relaxed whitespace-pre-line">{{ cp('full_history') }}</p>
            </div>
            <div class="lg:col-span-6">
              <img
                :src="companyImageUrl"
                :alt="companyProfile?.company_name || ''"
                class="rounded-2xl shadow-md w-full h-80 object-cover"
              />
            </div>
          </div>

          <!-- Vision & Mission -->
          <div class="grid md:grid-cols-2 gap-8">
            <div class="bg-[#153D2B] text-white p-10 rounded-3xl space-y-4">
              <div class="text-xs font-bold uppercase tracking-widest text-[#79A987]">{{ tr('about.vision') }}</div>
              <h3 class="text-xl font-bold">{{ tr('about.visionTitle') }}</h3>
              <p class="text-[#EAF2E9]/90 text-sm leading-relaxed">{{ cp('vision') }}</p>
            </div>
            <div class="bg-[#F5F5EF] text-[#202923] p-10 rounded-3xl border border-[#EAF2E9] space-y-4">
              <div class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ tr('about.mission') }}</div>
              <h3 class="text-xl font-bold text-[#153D2B]">{{ tr('about.missionTitle') }}</h3>
              <p class="text-[#737D75] text-sm leading-relaxed whitespace-pre-line">{{ cp('mission') }}</p>
            </div>
          </div>

          <!-- About Logo -->
          <div v-if="showAboutLogo" class="rounded-3xl border border-[#EAF2E9] bg-[#F5F5EF] p-8 sm:p-12">
            <div class="grid items-center gap-10 lg:grid-cols-12">
              <div class="flex justify-center lg:col-span-4">
                <div class="flex h-48 w-48 items-center justify-center rounded-3xl border border-[#EAF2E9] bg-white p-6 shadow-sm">
                  <img v-if="logoUrl" :src="logoUrl" :alt="companyProfile?.company_name || 'Logo'" class="max-h-full max-w-full object-contain" />
                  <span v-else class="flex h-24 w-24 items-center justify-center rounded-2xl bg-[#153D2B] text-5xl font-bold text-white">{{ t.logo_text }}</span>
                </div>
              </div>
              <div class="space-y-4 lg:col-span-8">
                <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ t.about_logo_label }}</span>
                <h2 v-if="t.about_logo_title" class="text-2xl font-bold text-[#153D2B] sm:text-3xl">{{ t.about_logo_title }}</h2>
                <p v-if="t.about_logo_text" class="whitespace-pre-line text-sm leading-relaxed text-[#737D75]">{{ t.about_logo_text }}</p>
              </div>
            </div>

            <div v-if="logoMeanings.length" class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              <div v-for="(m, i) in logoMeanings" :key="i" class="space-y-2 rounded-2xl border border-[#EAF2E9] bg-white p-6">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#EAF2E9] text-xs font-bold text-[#153D2B]">{{ i + 1 }}</span>
                <h3 class="font-bold text-[#153D2B]">{{ m.title }}</h3>
                <p v-if="m.description" class="text-xs leading-relaxed text-[#737D75]">{{ m.description }}</p>
              </div>
            </div>
          </div>

        </div>
      </div>

      <!-- ========================================== -->
      <!-- VIEW: PRODUCT CATALOG                      -->
      <!-- ========================================== -->
      <div v-if="currentView === 'catalog'" class="py-24 bg-[#F5F5EF]/60 space-y-12">
        <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-8">

          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ tr('catalog.label') }}</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#153D2B]">{{ tr('catalog.title') }}</h1>
            <p class="text-[#737D75] text-sm mt-1">{{ tr('catalog.subtitle') }}</p>
          </div>

          <!-- Filter & Search Controls Bar -->
          <div class="bg-white p-6 rounded-2xl border border-[#EAF2E9] shadow-sm grid md:grid-cols-12 gap-4 items-center">

            <div class="md:col-span-6 relative">
              <input
                type="text"
                v-model="filterSearch"
                :placeholder="tr('catalog.searchPlaceholder')"
                class="w-full pl-4 pr-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#286B45] text-xs text-[#202923]"
              />
            </div>

            <div class="md:col-span-3">
              <select
                v-model.number="filterCategory"
                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#286B45] text-xs bg-white text-[#202923]"
              >
                <option value="">{{ tr('catalog.allCategories') }}</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
              </select>
            </div>

            <div class="md:col-span-3">
              <select
                v-model="filterSort"
                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#286B45] text-xs bg-white text-[#202923]"
              >
                <option value="newest">{{ tr('catalog.sortNewest') }}</option>
                <option value="name_asc">{{ tr('catalog.sortName') }}</option>
              </select>
            </div>

          </div>

          <!-- Catalog Grid -->
          <div v-if="filteredProducts.length > 0" class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div
              v-for="prod in filteredProducts"
              :key="prod.id"
              class="bg-white rounded-2xl border border-[#EAF2E9] overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group"
            >
              <div class="relative h-60 bg-gray-100 overflow-hidden">
                <img
                  :src="prod.image || 'https://images.unsplash.com/photo-1615485290382-441e4d049cb5?auto=format&fit=crop&w=800&q=80'"
                  :alt="prod.name"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                />
                <span class="absolute top-4 left-4 bg-[#153D2B]/90 backdrop-blur-md text-white text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full">
                  {{ getCategoryName(prod.category_id) }}
                </span>
                <span v-if="prod.grade" class="absolute top-4 right-4 bg-[#79A987] text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md shadow-sm">
                  {{ prod.grade }}
                </span>
              </div>

              <div class="p-6 flex-grow flex flex-col justify-between space-y-4">
                <div>
                  <h3 class="font-bold text-[#202923] text-lg group-hover:text-[#286B45] transition">
                    {{ prod.name }}
                  </h3>
                  <p class="text-xs text-[#737D75] mt-1 font-medium">{{ tr('common.origin') }}: {{ prod.origin || tr('common.defaultOrigin') }}</p>
                  <p class="text-slate-600 text-xs mt-3 line-clamp-2 leading-relaxed">
                    {{ prod.short_description }}
                  </p>
                </div>

                <div class="pt-4 border-t border-[#EAF2E9] flex items-center justify-between">
                  <span class="text-[11px] text-[#737D75]">{{ tr('common.moq') }}: <strong class="text-[#202923]">{{ prod.moq || tr('common.negotiable') }}</strong></span>
                  <button
                    @click="openProduct(prod)"
                    class="bg-[#153D2B] hover:bg-[#286B45] text-white px-4 py-2 rounded-full font-semibold text-xs tracking-wide transition"
                  >
                    {{ tr('common.viewDetails') }}
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else class="text-center py-20 bg-white rounded-2xl border border-[#EAF2E9] space-y-3">
            <div class="text-4xl">🍃</div>
            <h3 class="font-bold text-[#202923]">{{ tr('catalog.emptyTitle') }}</h3>
            <p class="text-xs text-[#737D75]">{{ tr('catalog.emptyText') }}</p>
          </div>

        </div>
      </div>

      <!-- ========================================== -->
      <!-- VIEW: CONTACT                             -->
      <!-- ========================================== -->
      <div v-if="currentView === 'contact'" class="py-24 bg-white space-y-16">
        <div class="max-w-7xl mx-auto px-6 sm:px-8 space-y-12">

          <div class="text-center max-w-2xl mx-auto space-y-3">
            <span class="text-xs font-bold uppercase tracking-widest text-[#286B45]">{{ tr('contact.label') }}</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#153D2B]">{{ tr('contact.title') }}</h1>
            <p class="text-[#737D75] text-sm">{{ tr('contact.subtitle') }}</p>
          </div>

          <div class="grid lg:grid-cols-12 gap-12 items-start">

            <!-- Contact Info Sidebar -->
            <div class="lg:col-span-5 bg-[#153D2B] text-white p-10 rounded-3xl space-y-8">
              <h2 class="text-xl font-bold border-b border-white/10 pb-4">{{ tr('contact.officeTitle') }}</h2>

              <div class="space-y-6 text-xs">
                <div>
                  <span class="text-[10px] text-[#79A987] font-bold uppercase tracking-widest block mb-1">{{ tr('contact.address') }}</span>
                  <p class="text-[#EAF2E9] leading-relaxed">{{ contactInfo?.office_address }}</p>
                </div>
                <div>
                  <span class="text-[10px] text-[#79A987] font-bold uppercase tracking-widest block mb-1">{{ tr('contact.phone') }}</span>
                  <p class="text-[#EAF2E9]">{{ contactInfo?.phone_number }}</p>
                </div>
                <div>
                  <span class="text-[10px] text-[#79A987] font-bold uppercase tracking-widest block mb-1">{{ tr('contact.whatsapp') }}</span>
                  <p class="text-[#EAF2E9]">+{{ contactInfo?.whatsapp_number }}</p>
                </div>
                <div>
                  <span class="text-[10px] text-[#79A987] font-bold uppercase tracking-widest block mb-1">{{ tr('contact.email') }}</span>
                  <p class="text-[#EAF2E9]">{{ contactInfo?.email }}</p>
                </div>
              </div>

              <div class="pt-4">
                <a
                  :href="'https://wa.me/' + waNumber"
                  target="_blank"
                  class="w-full bg-[#79A987] hover:bg-[#286B45] text-white font-bold py-3.5 px-6 rounded-full text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 text-center"
                >
                  {{ tr('contact.whatsappButton') }}
                </a>
              </div>
            </div>

            <!-- Contact Form -->
            <div class="lg:col-span-7 bg-[#F5F5EF] p-10 rounded-3xl border border-[#EAF2E9] space-y-6">
              <h2 class="text-xl font-bold text-[#153D2B]">{{ tr('contact.formTitle') }}</h2>

              <form @submit.prevent="submitContact" class="space-y-4 text-xs">
                <div v-if="contactSuccess" class="p-4 bg-[#EAF2E9] text-[#153D2B] rounded-xl font-semibold border border-[#79A987]/30">
                  {{ tr('contact.success') }}
                </div>

                <div v-if="contactError" class="p-4 bg-red-50 text-red-700 rounded-xl font-semibold border border-red-200">
                  {{ contactError }}
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                  <div>
                    <label class="block font-semibold text-[#202923] mb-1">{{ tr('contact.name') }} *</label>
                    <input type="text" v-model="contactForm.name" required class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white" />
                  </div>
                  <div>
                    <label class="block font-semibold text-[#202923] mb-1">{{ tr('contact.companyEmail') }} *</label>
                    <input type="email" v-model="contactForm.email" required class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white" />
                  </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                  <div>
                    <label class="block font-semibold text-[#202923] mb-1">{{ tr('contact.phoneField') }} *</label>
                    <input type="text" v-model="contactForm.phone" required class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white" />
                  </div>
                  <div>
                    <label class="block font-semibold text-[#202923] mb-1">{{ tr('contact.subject') }} *</label>
                    <input type="text" v-model="contactForm.subject" required :placeholder="tr('contact.subjectPlaceholder')" class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white" />
                  </div>
                </div>

                <div>
                  <label class="block font-semibold text-[#202923] mb-1">{{ tr('contact.message') }} *</label>
                  <textarea v-model="contactForm.message" rows="4" required class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white"></textarea>
                </div>

                <button
                  type="submit"
                  :disabled="contactSubmitting"
                  class="bg-[#153D2B] hover:bg-[#286B45] disabled:opacity-60 text-white font-bold py-3.5 px-8 rounded-full text-xs uppercase tracking-wider transition shadow-md"
                >
                  {{ contactSubmitting ? tr('contact.sending') : tr('contact.submit') }}
                </button>
              </form>
            </div>

          </div>

          <!-- Peta lokasi (link embed Google Maps dari admin) -->
          <div v-if="mapsEmbedSrc" class="mt-12 overflow-hidden rounded-3xl border border-[#EAF2E9] shadow-sm">
            <iframe
              :src="mapsEmbedSrc"
              :title="tr('contact.mapTitle')"
              class="h-96 w-full border-0"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
              allowfullscreen
            ></iframe>
          </div>

        </div>
      </div>

    </main>

    <!-- PRODUCT DETAIL MODAL -->
    <transition name="fade">
      <div v-if="selectedProductModal" class="fixed inset-0 z-50 bg-[#153D2B]/80 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-3xl w-full max-h-[90vh] overflow-y-auto shadow-2xl p-6 sm:p-8 space-y-6 relative text-[#202923]">

          <button
            @click="selectedProductModal = null"
            class="absolute top-6 right-6 w-9 h-9 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center text-lg font-bold"
          >
            ✕
          </button>

          <div class="grid md:grid-cols-2 gap-8 items-start">
            <div class="rounded-2xl overflow-hidden bg-gray-100 h-64 border border-[#EAF2E9]">
              <img
                :src="selectedProductModal.image || 'https://images.unsplash.com/photo-1615485290382-441e4d049cb5?auto=format&fit=crop&w=800&q=80'"
                :alt="selectedProductModal.name"
                class="w-full h-full object-cover"
              />
            </div>
            <div class="space-y-3">
              <span class="bg-[#EAF2E9] text-[#153D2B] text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full">
                {{ getCategoryName(selectedProductModal.category_id) }}
              </span>
              <h2 class="text-2xl font-extrabold text-[#153D2B]">{{ selectedProductModal.name }}</h2>
              <div class="text-xs text-[#737D75] space-y-1">
                <p>{{ tr('modal.grade') }}: <strong class="text-[#202923]">{{ selectedProductModal.grade || '-' }}</strong></p>
                <p>{{ tr('modal.origin') }}: <strong class="text-[#202923]">{{ selectedProductModal.origin || '-' }}</strong></p>
                <p>{{ tr('modal.packaging') }}: <strong class="text-[#202923]">{{ selectedProductModal.packaging || '-' }}</strong></p>
                <p>{{ tr('modal.moq') }}: <strong class="text-[#286B45]">{{ selectedProductModal.moq || '-' }}</strong></p>
              </div>
            </div>
          </div>

          <!-- Dynamic Specification Engine Table -->
          <div v-if="selectedProductModal.specifications && selectedProductModal.specifications.length > 0" class="space-y-3 border-t border-[#EAF2E9] pt-4">
            <h4 class="font-bold text-xs uppercase tracking-wider text-[#286B45]">{{ tr('modal.specs') }}</h4>
            <div class="bg-[#F5F5EF] rounded-xl border border-[#EAF2E9] overflow-hidden">
              <table class="w-full text-xs">
                <tbody class="divide-y divide-[#EAF2E9]">
                  <tr v-for="spec in selectedProductModal.specifications" :key="spec.attribute_name">
                    <td class="py-3 px-4 font-semibold text-[#153D2B] bg-[#EAF2E9]/50 w-1/3">{{ spec.attribute_name }}</td>
                    <td class="py-3 px-4 text-[#202923] font-medium">{{ spec.attribute_value }} {{ spec.unit || '' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="space-y-2">
            <h4 class="font-bold text-xs uppercase tracking-wider text-[#286B45]">{{ tr('modal.description') }}</h4>
            <p class="text-xs text-[#737D75] leading-relaxed whitespace-pre-line">{{ selectedProductModal.full_description }}</p>
          </div>

          <!-- WhatsApp Auto-Text Action -->
          <div class="pt-4 border-t border-[#EAF2E9]">
            <a
              :href="generateWhatsAppUrl(selectedProductModal)"
              target="_blank"
              class="w-full bg-[#286B45] hover:bg-[#153D2B] text-white font-bold py-3.5 px-6 rounded-full text-xs uppercase tracking-wider flex items-center justify-center gap-2 transition shadow-lg text-center"
            >
              {{ tr('modal.whatsappCta') }}
            </a>
          </div>

        </div>
      </div>
    </transition>

    <!-- ========================================== -->
    <!-- FOOTER                                     -->
    <!-- ========================================== -->
    <footer class="bg-[#153D2B] text-white text-xs border-t border-[#286B45]/40 pt-16 pb-8">
      <div class="max-w-7xl mx-auto px-6 sm:px-8 grid md:grid-cols-12 gap-12 pb-16 border-b border-white/10">

        <div class="md:col-span-5 space-y-4">
          <div class="flex items-center gap-3">
            <div v-if="loading" class="h-9 w-9" aria-hidden="true"></div>
            <img
              v-else-if="logoUrl"
              :src="logoUrl"
              :alt="companyProfile?.company_name || 'Logo'"
              class="h-10 w-auto max-w-[180px] object-contain"
            />
            <div v-else class="w-9 h-9 rounded-lg bg-[#79A987] text-[#153D2B] font-bold flex items-center justify-center text-lg">
              {{ t.logo_text }}
            </div>
            <span class="font-bold text-base text-white tracking-tight">{{ companyProfile?.company_name }}</span>
          </div>
          <p class="text-xs text-[#EAF2E9]/70 leading-relaxed max-w-sm">
            {{ cp('short_description') }}
          </p>
        </div>

        <div class="md:col-span-3 space-y-3">
          <h4 class="font-bold text-xs uppercase tracking-widest text-[#79A987]">{{ tr('footer.quickNav') }}</h4>
          <ul class="space-y-2 text-[#EAF2E9]/80">
            <li><button @click="navigateTo('home')" class="hover:text-white transition">{{ tr('nav.home') }}</button></li>
            <li><button @click="navigateTo('about')" class="hover:text-white transition">{{ tr('nav.about') }}</button></li>
            <li><button @click="navigateTo('catalog')" class="hover:text-white transition">{{ tr('nav.productsCatalog') }}</button></li>
            <li><button @click="navigateTo('contact')" class="hover:text-white transition">{{ tr('footer.contactUs') }}</button></li>
          </ul>
        </div>

        <div class="md:col-span-4 space-y-3">
          <h4 class="font-bold text-xs uppercase tracking-widest text-[#79A987]">{{ tr('footer.headOffice') }}</h4>
          <p class="text-[#EAF2E9]/80 leading-relaxed">{{ contactInfo?.office_address }}</p>
          <p class="text-[#EAF2E9]/80">{{ tr('footer.phone') }}: {{ contactInfo?.phone_number }}</p>
          <p class="text-[#EAF2E9]/80">{{ tr('footer.whatsapp') }}: +{{ contactInfo?.whatsapp_number }}</p>
        </div>

        <div v-if="mapsEmbedSrc" class="md:col-span-12 space-y-3">
          <h4 class="font-bold text-xs uppercase tracking-widest text-[#79A987]">{{ tr('footer.location') }}</h4>
          <iframe
            :src="mapsEmbedSrc"
            :title="tr('contact.mapTitle')"
            class="h-64 w-full rounded-2xl border border-white/10 sm:h-72"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen
          ></iframe>
        </div>

      </div>

      <div class="max-w-7xl mx-auto px-6 sm:px-8 pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-[#EAF2E9]/60">
        <div>{{ tr('footer.rights', { year: new Date().getFullYear(), company: companyProfile?.company_name || '' }) }}</div>
        <div class="text-[10px] uppercase tracking-widest text-[#79A987]">{{ t.footer_tagline }}</div>
      </div>
    </footer>

  </div>
</template>

<style scoped>
.animate-fade-in-up {
  animation: fadeInUp 0.8s ease-out forwards;
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.nav-progress {
  animation: navProgress 0.7s ease-out forwards;
}

@keyframes navProgress {
  from {
    width: 0;
  }
  to {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .animate-fade-in-up,
  .nav-progress {
    animation: none;
  }
  .nav-progress {
    width: 100%;
  }
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>