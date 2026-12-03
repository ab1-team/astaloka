<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition! duration-300! ease-out!"
      enter-from-class="opacity-0!"
      enter-to-class="opacity-100!"
      leave-active-class="transition! duration-200! ease-in!"
      leave-from-class="opacity-100!"
      leave-to-class="opacity-0!"
    >
      <div v-if="show" class="fixed! inset-0! z-[9999]! flex! items-center! justify-center!">
        <div
          class="absolute! inset-0! bg-slate-900/40! backdrop-blur-xl!"
          @click="handleClose"
        ></div>

        <Transition
          enter-active-class="transition! duration-500! [transition-timing-function:cubic-bezier(0.34,1.56,0.64,1)]!"
          enter-from-class="opacity-0! scale-95! translate-y-8!"
          enter-to-class="opacity-100! scale-100! translate-y-0!"
          leave-active-class="transition! duration-300! ease-in!"
          leave-from-class="opacity-100! scale-100! translate-y-0!"
          leave-to-class="opacity-0! scale-95! translate-y-8!"
        >
          <div
            v-if="show"
            class="relative! w-full! h-full! md:w-[95%]! md:h-[92%]! md:max-w-5xl! bg-white! rounded-t-3xl! md:rounded-[2.5rem]! shadow-2xl! flex! flex-col! overflow-hidden!"
          >
            <div class="h-1.5! w-full! bg-linear-brand!"></div>

            <!--
              Kepala modal.

              Di HP judulnya dipendekkan jadi "Edit Pemakaian" dan
              subjudul "Billing - Revision Mode" disembunyikan. Alasannya
              sederhana: baris itu harus muat dalam 320px bersama tombol
              tutup, dan kalimat "Billing - Revision Mode" tidak
              membawa informasi apa pun yang belum diketahui
              oleh user -- dia cuma hiasan.
            -->
            <div
              class="px-4! md:px-6! py-3! md:py-4! border-b! border-slate-100! flex! items-center! justify-between! bg-white/80! backdrop-blur-md! sticky! top-0! z-10!"
            >
              <div class="flex! items-center! gap-3! md:gap-4! min-w-0!">
                <div
                  class="w-10! h-10! md:w-12! md:h-12! rounded-xl! bg-cyan-50! flex! items-center! justify-center! border! border-cyan-100! shrink-0!"
                >
                  <font-awesome-icon icon="edit" class="text-lg! md:text-xl! text-cyan-600!" />
                </div>
                <div class="min-w-0!">
                  <h1
                    class="text-base! md:text-2xl! font-black! text-slate-800! leading-tight! mb-0.5! md:mb-1! truncate!"
                  >
                    Edit Pemakaian
                  </h1>
                  <p
                    class="hidden! md:block! text-[10px]! font-bold! uppercase! tracking-widest! text-slate-400!"
                  >
                    Billing • Revision Mode
                  </p>
                  <p class="md:hidden! text-[10px]! text-slate-400! truncate!">
                    {{ localData.nama || 'Pelanggan' }}
                  </p>
                </div>
              </div>
              <BaseButton
                variant="ghost"
                class="w-10! h-10! md:w-10! md:h-10! shrink-0! rounded-full! bg-slate-100! text-slate-500! hover:bg-red-50! hover:text-red-600! transition-all!"
                @click="handleClose"
              >
                <font-awesome-icon icon="times" />
              </BaseButton>
            </div>

            <div class="flex-1! overflow-y-auto! p-4! md:p-8! custom-scrollbar!">
              <div class="max-w-4xl! mx-auto! space-y-5! md:space-y-6!">
                <section>
                  <div
                    class="flex! items-center! gap-2! mb-3! md:mb-4! text-slate-800! font-black! uppercase! text-[10px]! md:text-xs! tracking-wider!"
                  >
                    <font-awesome-icon
                      icon="user"
                      class="p-1.5! md:p-2! bg-slate-900! text-white! rounded-lg!"
                    />
                    Informasi Pelanggan
                  </div>
                  <div
                    class="flex! flex-col! md:flex-row! items-center! gap-0! bg-linear-brand! border-0! rounded-2xl! overflow-hidden! shadow-lg! shadow-blue-500/20!"
                  >
                    <div
                      class="flex-1! w-full! flex! items-center! justify-between! gap-4! px-5! md:px-6! py-3! md:py-4! border-b! md:border-b-0! md:border-r! border-white/10!"
                    >
                      <span
                        class="text-[9px]! md:text-[10px]! font-black! text-blue-100/60! uppercase! tracking-[0.2em]!"
                        >PELANGGAN</span
                      >
                      <span
                        class="text-xs! md:text-sm! font-bold! text-white! tracking-tight! text-right! truncate!"
                        >{{ localData.nama }}</span
                      >
                    </div>
                    <div
                      class="flex-1! w-full! flex! items-center! justify-between! gap-4! px-5! md:px-6! py-3! md:py-4!"
                    >
                      <span
                        class="text-[9px]! md:text-[10px]! font-black! text-blue-100/60! uppercase! tracking-[0.2em]!"
                        >KODE INST.</span
                      >
                      <span class="text-xs! md:text-sm! font-mono! font-bold! text-blue-50!"
                        >#{{ localData.id }}</span
                      >
                    </div>
                  </div>
                </section>

                <section
                  v-if="isPaid"
                  class="flex! items-start! gap-3! p-4! bg-amber-50! border! border-amber-200! rounded-2xl!"
                >
                  <font-awesome-icon icon="lock" class="text-amber-600! mt-0.5! shrink-0!" />
                  <div>
                    <p class="text-xs! md:text-sm! font-black! text-amber-800!">
                      Tagihan sudah lunas — tidak bisa diedit
                    </p>
                    <p class="text-[11px]! md:text-xs! text-amber-700! mt-1!">
                      Pemakaian periode ini sudah dibayar. Bukti fisiknya sudah menjadi bagian
                      audit, jadi angka pemakaian dan tagihannya dikunci.
                    </p>
                  </div>
                </section>

                <section>
                  <div
                    class="flex! items-center! gap-2! mb-3! md:mb-4! text-slate-800! font-black! uppercase! text-[10px]! md:text-xs! tracking-wider!"
                  >
                    <font-awesome-icon
                      icon="tint"
                      class="p-1.5! md:p-2! bg-cyan-600! text-white! rounded-lg!"
                    />
                    Detail Pemakaian
                  </div>
                  <div
                    class="grid! md:grid-cols-2! gap-3! md:gap-4! p-4! md:p-6! bg-slate-50/50! border! border-slate-100! rounded-2xl! md:rounded-3xl!"
                  >
                    <!--
                      TANGGAL AKHIR = hari `batas_tagihan` di bulan
                      pemakaian. Nilainya DITURUNKAN dari SOP periode itu,
                      bukan dipilih manual: `MeterReadingController::store`
                      dan `updateUsage` sama-sama memakai
                      `BillingDueDate::inUsageMonth()`.

                      Dulu date picker ini aktif, tapi nilainya tidak pernah
                      dikirim oleh `handleSaveEdit()` -- user bisa memilih
                      tanggal dan menekan Simpan, lalu tanggalnya tetap yang
                      lama. Sekarang dikunci supaya tidak menjanjikan sesuatu
                      yang tidak disimpan.
                    -->
                    <AppDatePicker
                      v-model="localData.tanggalAkhir"
                      label="TANGGAL AKHIR (OTOMATIS)"
                      class="usage-input"
                      no-margin
                      disabled
                    />
                    <BaseInput
                      v-model="localData.meterAwal"
                      label="AWAL PEMAKAIAN"
                      type="number"
                      class="usage-input"
                      no-margin
                      disabled
                    />
                    <BaseInput
                      v-model="localData.meterAkhir"
                      label="AKHIR PEMAKAIAN"
                      type="number"
                      class="usage-input"
                      no-margin
                      :disabled="isPaid"
                    />
                    <BaseInput
                      :model-value="calculatedJumlah"
                      label="TOTAL PEMAKAIAN"
                      disabled
                      class="usage-input"
                      no-margin
                    />
                  </div>
                </section>

                <section>
                  <div
                    class="flex! items-center! gap-2! mb-3! md:mb-4! text-slate-800! font-black! uppercase! text-[10px]! md:text-xs! tracking-wider!"
                  >
                    <font-awesome-icon
                      icon="file-invoice-dollar"
                      class="p-1.5! md:p-2! bg-emerald-600! text-white! rounded-lg!"
                    />
                    Tagihan Periode Ini
                  </div>
                  <div
                    class="flex! flex-col! md:flex-row! md:items-center! justify-between! gap-3! md:gap-4! p-4! md:p-5! bg-emerald-50/60! border! border-emerald-100! rounded-2xl! md:rounded-3xl!"
                  >
                    <div>
                      <p
                        class="text-[10px]! md:text-xs! font-black! text-emerald-700/70! uppercase! tracking-wider!"
                      >
                        Tagihan saat ini
                      </p>
                      <p class="text-xl! md:text-2xl! font-black! text-emerald-700! mt-1!">
                        Rp.
                        {{
                          Number(localData.tagihan || 0).toLocaleString('id-ID', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                          })
                        }}
                      </p>
                    </div>
                    <div
                      class="text-left! md:text-right! text-[10px]! md:text-xs! text-emerald-700/70! md:max-w-[45%]!"
                    >
                      <p class="font-semibold! leading-relaxed!">
                        Dihitung ulang otomatis dari tarif paket
                        {{ localData.package_name || 'pelanggan' }} saat disimpan.
                      </p>
                    </div>
                  </div>
                </section>
              </div>
            </div>

            <!--
              Kaki modal.

              Di HP tombolnya jadi selebar layar (full width) dengan
              tinggi 48px: ini satu-satunya aksi di modal ini, jadi
              tidak perlu berbagi baris dengan apa pun -- dan target
              48px adalah yang nyaman diketuk dengan satu ibu jari.

              Kaki modal ini menempel di bawah, bukan ikut menggulir
              bersama isinya -- jadi tombolnya selalu terlihat.
            -->
            <div
              class="p-4! md:p-6! border-t! border-slate-100! flex! flex-col! md:flex-row! items-center! justify-between! gap-3! md:gap-4! shrink-0!"
            >
              <p
                class="text-[9px]! md:text-[10px]! text-slate-400! font-medium! order-2! md:order-1!"
              >
                Validasi: Meter akhir ≥ Meter awal
              </p>
              <div class="flex! gap-3! w-full! md:w-auto! order-1! md:order-2!">
                <BaseButton
                  v-if="!isPaid && !alreadyReset"
                  variant="danger"
                  icon="sync-alt"
                  class="flex-1! md:flex-none! px-6! md:px-8! py-3.5! md:py-3! rounded-xl! font-black! text-white! shadow-lg! shadow-red-200/60! text-sm! md:text-base! min-h-[48px]!"
                  :disabled="isSaving"
                  @click="handleReset"
                >
                  Reset Meter
                </BaseButton>
                <BaseButton
                  variant="secondary"
                  class="flex-1! md:flex-none! px-8! md:px-10! py-3.5! md:py-3! rounded-xl! font-black! shadow-lg! shadow-slate-200/50! text-sm! md:text-base! min-h-[48px]!"
                  :disabled="isPaid || isSaving"
                  @click="handleSave"
                >
                  {{ isPaid ? 'Sudah Lunas' : isSaving ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </BaseButton>
              </div>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import BaseButton from '@/presentations/components/ui/BaseButton.vue'
import BaseInput from '@/presentations/components/ui/BaseInput.vue'
import AppDatePicker from '@/presentations/components/AppDatePicker.vue'
import { MySwal } from '@/utils/swal'

const props = defineProps({
  show: Boolean,
  data: { type: Object, default: () => ({}) },
  /**
   * Callback async yang menyimpan perubahan ke server.
   *
   * Dipakai sebagai prop (bukan event) supaya modal bisa MENUNGGU proses
   * simpan selesai — tombolnya tetap non-aktif selama request berjalan
   * dan modal baru tertutup kalau server berhasil menyimpan.
   *
   * Kalau tidak diisi, modal emit event 'save' seperti biasa.
   */
  onSave: { type: Function, default: null },
  /**
   * Callback async reset meter (admin). Menerima payload:
   * { old_meter_final, new_meter_start, reason }.
   */
  onReset: { type: Function, default: null },
})
const emit = defineEmits(['close', 'save', 'reset'])
const localData = ref({
  nama: '',
  id: '',
  initials: '',
  tanggalAkhir: new Date(),
  meterAwal: 0,
  meterAkhir: 0,
  tagihan: 0,
  package_name: '-',
  status: '',
})
const isSaving = ref(false)

watch(
  () => props.data,
  (v) => {
    if (v)
      localData.value = {
        ...v,
        tanggalAkhir: v.tanggalAkhir || new Date(),
        meterAkhir: v.meterAkhir || 0,
      }
  },
  { immediate: true },
)
const calculatedJumlah = computed(() =>
  Math.max(0, (localData.value.meterAkhir || 0) - (localData.value.meterAwal || 0)),
)

// Tagihan yang sudah lunas tidak boleh diubah. `status` di sini sudah
// dinormalisasi jadi PAID / UNPAID / PENDING oleh usePemakaianAir.
const isPaid = computed(() => localData.value.status === 'PAID')

// Periode ini sudah pernah direset (baris aktif bisa `lama` atau `baru`).
// Reset kedua tidak mungkin; backend akan menolaknya. Sembunyikan tombolnya
// supaya admin tidak menempuh alur yang pasti gagal.
const alreadyReset = computed(() => !!localData.value.isReset)

const handleClose = () => {
  if (isSaving.value) return
  emit('close')
}
const handleSave = async () => {
  if (isSaving.value) return

  if (isPaid.value) {
    return MySwal.fire({
      icon: 'warning',
      title: 'Tidak Bisa Diubah',
      text: 'Tagihan periode ini sudah lunas sehingga pemakaiannya tidak bisa diubah.',
      confirmButtonColor: '#f59e0b',
    })
  }

  if (localData.value.meterAkhir < localData.value.meterAwal) {
    return MySwal.fire({
      icon: 'error',
      title: 'Gagal',
      text: 'Meter akhir tidak valid!',
      confirmButtonColor: '#ef4444',
    })
  }

  isSaving.value = true

  try {
    const payload = { ...localData.value, pemakaian: calculatedJumlah.value }

    if (props.onSave) {
      // onSave yang shutting down: kalau gagal, biarkan modal terbuka
      // supaya user bisa memperbaiki inputnya.
      await props.onSave(payload)
    } else {
      emit('save', payload)
    }
  } finally {
    isSaving.value = false
  }
}

/**
 * Alur Reset Meter (ganti meteran).
 *
 *  1. Popup info: jelaskan konsekuensinya (bukan sekadar peringatan).
 *  2. Popup detail: alasan wajib + meter awal meter baru (default 0).
 *  3. Popup konfirmasi terakhir: ringkasan meter lama ditutup & meter baru.
 *  4. Panggil onReset / emit('reset') — backend yang menyimpan.
 *
 * Meter akhir meter lama memakai angka pada kolom "Akhir Pemakaian".
 */
const handleReset = async () => {
  if (isSaving.value) return

  if (isPaid.value) {
    return MySwal.fire({
      icon: 'info',
      title: 'Tidak Bisa Reset',
      text: 'Tagihan periode ini sudah lunas. Reset dapat dilakukan pada periode berikutnya.',
      confirmButtonColor: '#0ea5e9',
    })
  }

  const info = await MySwal.fire({
    icon: 'warning',
    title: 'Konfirmasi Reset Meter',
    html: `<div style="font-size:15px;line-height:1.45;text-align:left;padding:0 14px">
      <p style="margin:0 0 4px">Reset meter akan menghentikan meter lama dan memakai meter baru.</p>
      <div style="display:flex;justify-content:center">
        <ul style="text-align:left;margin:0 0 6px 0;padding-left:0;list-style:disc;list-style-position:inside">
          <li style="margin-bottom:2px">Angka terakhir meter lama ditutup sekarang</li>
          <li style="margin-bottom:2px">Meter baru mulai dari angka yang Anda isi</li>
          <li style="margin-bottom:0">Riwayat meter lama tetap tersimpan</li>
        </ul>
      </div>
      <p style="margin:0">Lanjutkan jika Anda ingin merubah meteran pelanggan ini.</p>
    </div>`,
    showCancelButton: true,
    confirmButtonText: 'Ya, Reset Meter',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#94a3b8',
  })
  if (!info.isConfirmed) return

  const detail = await MySwal.fire({
    title: 'Konfirmasi Reset Meter',
    html: `<div class="pam-reset-body">
      <label class="pam-reset-field-label">KETERANGAN</label>
      <textarea id="swal-reset-reason" class="swal2-textarea pam-reset-textarea" placeholder="Contoh Meter : Rusak / Hilang / Baru"></textarea>

      <label class="pam-reset-field-label">METER AWAL METER BARU (m³)</label>
      <input id="swal-new-start" type="number" min="0" value="0" class="swal2-input pam-reset-start-input" />

      <p class="pam-reset-hint">
        Meter lama tercatat sampai ${Number(localData.value.meterAkhir || 0)} m³.
      </p>
    </div>`,
    focusConfirm: false,
    showCancelButton: true,
    confirmButtonText: 'Lanjut',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#94a3b8',
    preConfirm: () => {
      const reason = document.getElementById('swal-reset-reason')?.value?.trim() || ''
      const newStartRaw = document.getElementById('swal-new-start')?.value
      const newStart = Number(newStartRaw)

      if (!reason) {
        MySwal.showValidationMessage('Keterangan tidak boleh kosong!')
        return false
      }
      if (!Number.isFinite(newStart) || newStart < 0) {
        MySwal.showValidationMessage('Meter awal meter baru harus angka ≥ 0.')
        return false
      }
      return { reason, newStart }
    },
  })
  if (!detail.isConfirmed) return

  const final = await MySwal.fire({
    icon: 'warning',
    title: 'Simpan Reset Meter?',
    html: `<div class="pam-reset-summary-body">
      <div class="pam-reset-summary">
        <div class="pam-reset-row">
          <span class="pam-reset-row-label">Meter Lama</span>
          <span class="pam-reset-row-arrow">→</span>
          <span class="pam-reset-row-value">${Number(localData.value.meterAkhir || 0)} m³</span>
        </div>
        <div class="pam-reset-row">
          <span class="pam-reset-row-label">Meter Baru</span>
          <span class="pam-reset-row-arrow">→</span>
          <span class="pam-reset-row-value">${detail.value.newStart} m³</span>
        </div>
      </div>
      <p class="pam-reset-note">
        Tagihan akan tampil sebagai Meter Lama dan Meter Baru.
      </p>
    </div>`,
    showCancelButton: true,
    confirmButtonText: 'Simpan',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#94a3b8',
  })
  if (!final.isConfirmed) return

  const payload = {
    old_meter_final: Number(localData.value.meterAkhir || 0),
    new_meter_start: detail.value.newStart,
    reason: detail.value.reason,
  }

  isSaving.value = true
  try {
    if (props.onReset) {
      await props.onReset(payload)
    } else {
      emit('reset', payload)
    }
  } finally {
    isSaving.value = false
  }
}
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #e2e8f0;
  border-radius: 10px;
}

/* Global Override Detail Pemakaian */
:deep(.usage-input .label),
:deep(.usage-input .base-input__label) {
  font-size: 11px! !important;
  font-weight: 800! !important;
  color: #64748b! !important;
  margin-bottom: 2px! !important;
}
:deep(.usage-input input),
:deep(.usage-input .p-inputtext) {
  height: 3rem! !important;
  width: 100%! !important;
  border-radius: 0.75rem! !important;
  background: #fff! !important;
  border: 1px solid #e2e8f0! !important;
  font-weight: 700! !important;
  font-size: 0.95rem! !important;
}
:deep(.usage-input input:disabled) {
  background: #f1f5f9! !important;
  color: #94a3b8! !important;
}
</style>
