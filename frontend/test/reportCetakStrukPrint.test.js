import { strict as assert } from 'node:assert'
import { existsSync, readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const reportPath = fileURLToPath(
  new URL(
    '../src/presentations/views/app/admin/tagihan/partials/ReportCetakStruk.vue',
    import.meta.url,
  ),
)
const signaturePath = fileURLToPath(new URL('../public/ttdbendahara.png', import.meta.url))

const source = readFileSync(reportPath, 'utf8')
const script = source.slice(source.indexOf('<script setup>'))
const template = source.slice(0, source.indexOf('<script setup>'))

/**
 * Chrome/Edge TIDAK mencetak `background-image` kecuali user mencentang
 * "Background graphics" di dialog print. Logo/tanda tangan struk karena itu
 * harus memakai elemen <img>, bukan CSS background.
 *
 * Sumber gambar juga tidak boleh ditanam di template: tenant baru harus
 * memakai logo miliknya sendiri, sedangkan aset Mulo hanya fallback untuk
 * identitas lama.
 */
describe('ReportCetakStruk siap dicetak', () => {
  it('logo dan tanda tangan memakai elemen img dengan sumber dinamis', () => {
    assert.match(template, /<img[^>]+v-if="logoLeft"[^>]+:src="logoLeft"/)
    assert.match(template, /<img[^>]+v-if="logoRight"[^>]+:src="logoRight"/)
    assert.match(template, /<img[^>]+v-if="ttdImage"[^>]+:src="ttdImage"/)
  })

  it('tidak lagi memakai background-image untuk logo', () => {
    assert.doesNotMatch(source, /background-image:\s*url\(['"]?\/logo[12]\.png/)
  })

  it('aset Mulo hanya dipakai sebagai fallback identitas lama', () => {
    assert.match(script, /isLegacyMulo/)
    assert.match(script, /isLegacyMulo\.value \? '\/logo2\.png'/)
    assert.match(script, /isLegacyMulo\.value \? '\/logo1\.png'/)
    assert.match(script, /isLegacyMulo\.value && props\.payload\?\.bendahara/)
  })

  it('header struk memakai nama dan alamat tenant, bukan teks BUMDes', () => {
    assert.match(template, /\{\{ namaLembaga \}\}/)
    assert.match(template, /v-if="alamat"/)
    assert.doesNotMatch(template, /BADAN USAHA MILIK DESA/)
    assert.doesNotMatch(template, /BUMDES BANGUN KENCANA MULO/)
    assert.match(template, /NO INDUK/)
    assert.doesNotMatch(template, /NO URUT/)
  })

  it('file tanda tangan tersedia di public', () => {
    assert.equal(
      existsSync(signaturePath),
      true,
      'public/ttdbendahara.png hilang, sehingga <img> struk akan pecah saat dicetak.',
    )
  })
})
