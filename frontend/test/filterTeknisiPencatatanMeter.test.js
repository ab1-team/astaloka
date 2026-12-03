import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

/*
 * FILTER TEKNISI DI PENCATATAN METER
 * ==================================
 *
 * Data Pemakaian Air milik admin mengharuskan teknisi dipilih dulu, lalu
 * membawa `?teknisi=<id>` ke halaman input. Halaman input WAJIB meneruskan
 * nilai itu sebagai `user_id` ke `/meter-readings/pending`.
 *
 * Kalau tidak diteruskan, backend tetap mengembalikan SEMUA pelanggan yang
 * belum dicatat -- termasuk milik teknisi lain. Test ini mengunci wiring
 * frontend-nya; perilaku filter di backend diuji di
 * PendingCustomerVisibilityTest.
 */

const source = readFileSync(
  fileURLToPath(
    new URL(
      '../src/presentations/views/app/admin/tagihan/partials/detailPemakaianAir.vue',
      import.meta.url,
    ),
  ),
  'utf8',
)

describe('filter teknisi di pencatatan meter', () => {
  it('membaca query teknisi dari halaman Data Pemakaian', () => {
    assert.match(source, /\bteknisi\b.*=\s*router\.currentRoute\.value\.query/)
  })

  it('mengirim teknisi sebagai user_id ke daftar pending', () => {
    assert.match(source, /params\.user_id\s*=\s*teknisi/)
    assert.match(source, /getPendingReadings\(params\)/)
  })
})
