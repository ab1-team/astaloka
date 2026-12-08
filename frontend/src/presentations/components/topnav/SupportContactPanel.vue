<template>
  <div class="topnav-panel" role="dialog" aria-label="Bantuan teknikal support">
    <header class="topnav-panel-header">
      <div class="topnav-panel-title">
        <font-awesome-icon icon="headset" class="topnav-panel-title-icon" />
        <div>
          <h3>Teknikal Support</h3>
          <p class="topnav-panel-subtitle">Ada kendala? Hubungi tim kami di bawah ini.</p>
        </div>
      </div>
      <button type="button" class="topnav-panel-close" aria-label="Tutup" @click="$emit('close')">
        <font-awesome-icon icon="times" />
      </button>
    </header>

    <div class="topnav-panel-body">
      <!-- Kartu kontak utama -->
      <div class="support-contact-card">
        <div class="support-contact-avatar">
          <font-awesome-icon icon="headset" />
        </div>
        <div class="support-contact-info">
          <p class="support-contact-label">Nomor Teknikal Support</p>
          <p class="support-contact-number">{{ nomorTampil }}</p>
        </div>
      </div>

      <!-- Daftar jenis kendala yang perlu menghubungi support -->
      <p class="support-section-title">Kendala yang perlu menghubungi support</p>
      <ul class="support-issue-list">
        <li v-for="issue in SUPPORT_ISSUES" :key="issue.title" class="support-issue">
          <font-awesome-icon :icon="issue.icon" class="support-issue-icon" />
          <div>
            <p class="support-issue-title">{{ issue.title }}</p>
            <p class="support-issue-desc">{{ issue.desc }}</p>
          </div>
        </li>
      </ul>

      <div v-if="pesanGalat" class="support-note is-warning">
        <font-awesome-icon icon="circle-info" />
        <span>{{ pesanGalat }}</span>
      </div>
      <div v-else class="support-note">
        <font-awesome-icon icon="circle-info" />
        <span>Layanan tersedia setiap hari, 08.00–17.00 WIB.</span>
      </div>
    </div>

    <!--
      Tombol disembunyikan sampai backend memastikan user terdaftar.
      Bukan sekadar `disabled`: tombol yang tetap terlihat mengundang klik,
      dan tiap klik yang ditolak hanya menambah kebingungan. Kalau tidak
      berhak, tombolnya tidak ada sama sekali.
    -->
    <footer v-if="siap" class="topnav-panel-footer">
      <button
        type="button"
        class="support-action-btn is-primary"
        title="Chat WhatsApp Teknikal Support"
        @click="openWhatsApp"
      >
        <font-awesome-icon :icon="['fab', 'whatsapp']" />
        <span>WhatsApp</span>
      </button>
      <button
        type="button"
        class="support-action-btn"
        title="Telepon Teknikal Support"
        @click="makeCall"
      >
        <font-awesome-icon icon="phone" />
        <span>Telepon</span>
      </button>
    </footer>
  </div>
</template>

<script setup>
/**
 * Panel bantuan untuk icon tanda tanya (?) di navbar.
 *
 * Nomor Teknikal Support SENGAJA tidak ditulis di file ini. Nomornya
 * datang dari `GET /api/support/contact` yang berada di balik
 * `auth:sanctum`, dan endpoint itu memeriksa ulang bahwa user yang meminta
 * benar-benar masih terdaftar di tabel `users`.
 *
 * Alasannya: nomor support adalah pintu masuk ke tim internal, dan tidak
 * boleh bisa dipakai orang tanpa akun. Kalau nomor ditulis di sini, ia ikut
 * ter-bundle ke JavaScript publik -- siapa pun yang membuka DevTools bisa
 * membacanya dan langsung chat lewat wa.me, tanpa pernah login. Dengan
 * nomor hanya dikirim ke user terdaftar, tombol WA/Telepon di panel ini
 * tidak menghasilkan tautan apa pun untuk orang luar.
 *
 * Nomor untuk mengubah kontak support ada di `config/services.php`
 * (`services.support.phone`), bisa dioverride lewat env `SUPPORT_PHONE`
 * dan `SUPPORT_PHONE_DISPLAY`.
 */
import { computed, onMounted, ref } from 'vue'
import supportService from '@/services/support.service'

defineEmits(['close'])

const kontak = ref(null)
const memuat = ref(true)
const pesanGalat = ref('')

/**
 * Nomor hanya ditampilkan setelah backend memastikan user terdaftar.
 * Sebelum itu yang tampil titik-titik, bukan nomor asli -- supaya panel
 * yang dibuka dengan sesi palsu/kedaluwarsa tidak membocorkan nomornya.
 */
const nomorTampil = computed(() => {
  if (memuat.value) return 'Memuat…'
  return kontak.value?.phone_display || '•••• •••• ••••'
})

const siap = computed(() => !memuat.value && !!kontak.value)

const SUPPORT_ISSUES = [
  {
    icon: 'triangle-exclamation',
    title: 'Kendala saat transaksi',
    desc: 'Transaksi gagal, error saat menyimpan, atau nominal tidak sesuai.',
  },
  {
    icon: 'file-invoice-dollar',
    title: 'Kendala tagihan & pembayaran',
    desc: 'Tagihan tidak sesuai, pembayaran tidak tercatat, atau bukti bayar bermasalah.',
  },
  {
    icon: 'sliders',
    title: 'Kendala setting & data',
    desc: 'Data pelanggan, meter, atau pengaturan yang tidak bisa diubah.',
  },
  {
    icon: 'bolt',
    title: 'Gangguan sistem',
    desc: 'Aplikasi lambat, tidak bisa masuk, atau halaman tidak terbuka.',
  },
]

const muatKontak = async () => {
  memuat.value = true
  pesanGalat.value = ''

  try {
    kontak.value = await supportService.getContact()

    if (!kontak.value) {
      pesanGalat.value = 'Kontak Teknikal Support sedang tidak tersedia.'
    }
  } catch (error) {
    kontak.value = null

    /*
     * 401 sudah ditangani interceptor axios (token dibersihkan dan user
     * diarahkan ke login), jadi yang perlu dijelaskan di sini hanya 403:
     * akun tidak ditemukan di database lokasi ini.
     */
    pesanGalat.value =
      error?.response?.data?.code === 'NOT_REGISTERED'
        ? 'Hanya pengguna yang terdaftar yang dapat menghubungi Teknikal Support.'
        : 'Kontak Teknikal Support hanya tersedia untuk pengguna yang sudah masuk.'
  } finally {
    memuat.value = false
  }
}

onMounted(muatKontak)

const openWhatsApp = () => {
  if (!siap.value) return

  const text = encodeURIComponent(String(kontak.value.message || ''))
  const separator = kontak.value.whatsapp_url.includes('?') ? '&' : '?'

  window.open(`${kontak.value.whatsapp_url}${separator}text=${text}`, '_blank', 'noopener')
}

const makeCall = () => {
  if (!siap.value) return

  window.location.href = kontak.value.tel_url
}
</script>
