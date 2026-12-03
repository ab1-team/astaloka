import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const path = fileURLToPath(
  new URL(
    '../src/presentations/views/app/admin/transaksi/Tagihan/partials/BillingDetail.vue',
    import.meta.url,
  ),
)

const source = readFileSync(path, 'utf8')
const template = source.slice(0, source.indexOf('<script setup>'))
const script = source.slice(source.indexOf('<script setup>'))

/**
 * Kuitansi pembayaran adalah dokumen tenant. Jangan sampai kop, logo, atau
 * label pelanggan kembali ke identitas lama saat tenant baru mencetaknya.
 */
describe('BillingDetail kuitansi', () => {
  it('memakai identitas lembaga dinamis, bukan teks ASTALOKA hardcoded', () => {
    assert.match(script, /useIdentitasLembaga/)
    assert.match(template, /namaLembaga/)
    assert.match(template, /v-if="logoUrl"/)
    assert.match(template, /v-if="alamat"/)
  })

  it('memakai label No. Pelanggan', () => {
    assert.match(template, /No\. Pelanggan/)
    assert.doesNotMatch(template, /ID Pelanggan/)
  })

  it('tidak mencetak gambar tanda tangan legacy', () => {
    assert.doesNotMatch(template, /ttdbendahara\.png/)
    assert.doesNotMatch(template, /logo1\.png/)
    assert.doesNotMatch(template, /logo2\.png/)
  })
})
