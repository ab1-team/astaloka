import { strict as assert } from 'node:assert'
import { before, describe, it } from 'node:test'

import { pasangDom } from './vueHarness.mjs'

/*
 * KONTRAK WAJIB GANTI PASSWORD DI ROUTER
 * ======================================
 *
 * Backend memblokir endpoint ter-auth dengan 403 saat
 * `must_change_password = true` (lihat EnforcePasswordChange). Frontend
 * harus mengunci navigasi SEBELUM request lain dikirim, bukan menunggu
 * user menabrak 403 berulang kali.
 *
 * Yang diuji di sini hanya perilaku guard: flag di localStorage harus
 * memaksa semua halaman lain ke profil, tetapi profil sendiri tidak boleh
 * ikut dialihkan (kalau ikut, redirect-nya menjadi loop).
 */

let router
let uiStore

before(async () => {
  await pasangDom()

  localStorage.setItem('auth_token', 'token-uji')
  localStorage.setItem('auth_expires_at', String(Date.now() + 3_600_000))
  localStorage.setItem('user_role', 'admin')
  // Tandai pengecekan /me untuk token ini sudah dilakukan supaya test
  // tidak menembak jaringan; flag localStorage adalah sumber yang diuji.
  localStorage.setItem('must_change_password_checked', 'token-uji')

  const { createPinia, setActivePinia } = await import('pinia')

  setActivePinia(createPinia())

  const modul = await import('../src/router/index.js')
  const { useUiStore } = await import('../src/stores/uiStore.js')

  router = modul.default
  uiStore = useUiStore()
})

async function navigasi(path) {
  await router.push(path).catch(() => {})

  return router.currentRoute.value
}

describe('wajib ganti password', () => {
  it('mengalihkan halaman lain ke profil saat flag aktif', async () => {
    localStorage.setItem('must_change_password', 'true')

    const hasil = await navigasi('/app/pelanggan')

    assert.equal(hasil.path, '/app/profil')
    assert.equal(hasil.name, 'profil')
  })

  it('profil tetap bisa dibuka saat flag aktif (tidak ada loop)', async () => {
    localStorage.setItem('must_change_password', 'true')

    const hasil = await navigasi('/app/profil')

    assert.equal(hasil.path, '/app/profil')
  })

  it('navigasi lain terbuka lagi setelah flag dibersihkan', async () => {
    localStorage.removeItem('must_change_password')
    uiStore.setMustChangePassword(false)

    const hasil = await navigasi('/app/arsip/piutang')

    assert.equal(hasil.path, '/app/arsip/piutang')
  })
})
