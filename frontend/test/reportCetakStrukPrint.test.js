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

/**
 * Chrome/Edge TIDAK mencetak `background-image` kecuali user mencentang
 * "Background graphics" di dialog print. Logo/tanda tangan struk karena itu
 * harus memakai elemen <img>, bukan CSS background.
 */
describe('ReportCetakStruk siap dicetak', () => {
  it('logo dan tanda tangan memakai elemen img', () => {
    assert.match(source, /<img[^>]+src="\/logo1\.png"/)
    assert.match(source, /<img[^>]+src="\/logo2\.png"/)
    assert.match(source, /<img[^>]+src="\/ttdbendahara\.png"/)
  })

  it('tidak lagi memakai background-image untuk logo', () => {
    assert.doesNotMatch(source, /background-image:\s*url\(['"]?\/logo[12]\.png/)
  })

  it('file tanda tangan tersedia di public', () => {
    assert.equal(
      existsSync(signaturePath),
      true,
      'public/ttdbendahara.png hilang, sehingga <img> struk akan pecah saat dicetak.',
    )
  })
})
