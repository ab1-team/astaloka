import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const path = fileURLToPath(
  new URL(
    '../src/presentations/views/app/admin/instalasi/partials/pasangBaru.vue',
    import.meta.url,
  ),
)

const source = readFileSync(path, 'utf8')

/**
 * Angka meter awal 0 adalah bacaan yang sah. Pemeriksaan truthiness
 * (`!nilai`) membuat tombol aktivasi tetap terkunci walau meter dan foto
 * sudah terisi -- kasus yang mudah terjadi pada meter baru.
 */
describe('pasangBaru meter awal nol', () => {
  it('membedakan nilai kosong dari angka nol', () => {
    assert.match(source, /const isMeterReadingFilled = computed/)
    assert.match(source, /value !== '' && value !== null && value !== undefined/)
  })

  it('tombol dan submit memakai pemeriksaan eksplisit', () => {
    assert.match(source, /!isMeterReadingFilled\s*\|\|/)
    assert.match(source, /if \(!isMeterReadingFilled\.value\)/)
    assert.doesNotMatch(source, /!installForm\.initial_meter_reading/)
  })
})
