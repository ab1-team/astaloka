import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

function source(path) {
  return readFileSync(fileURLToPath(new URL(`../src/${path}`, import.meta.url)), 'utf8')
}

const dashboard = source('presentations/views/app/pelanggan/DashboardMain.vue')

/**
 * `topMonths` berisi objek dari `distributionSeries`, jadi nilainya ada di
 * `usage_m3`. Sebelumnya template membaca `top.value` yang tidak pernah ada
 * sehingga kartu "3 Bulan Pemakaian Tertinggi" selalu menampilkan 0 m³.
 */
describe('kartu pemakaian tertinggi dashboard pelanggan', () => {
  it('membaca usage_m3 dari data distribusi', () => {
    assert.match(dashboard, /formatDecimal\(top\.usage_m3\)/)
    assert.doesNotMatch(dashboard, /formatDecimal\(top\.value\)/)
  })
})
