import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const baseCss = readFileSync(
  fileURLToPath(new URL('../src/assets/css/base.css', import.meta.url)),
  'utf8',
)

describe('aturan cetak global', () => {
  it('menyembunyikan overlay pengembang dan toast saat mencetak', () => {
    assert.match(baseCss, /@media print\s*\{/)
    assert.match(baseCss, /#__vue-devtools-container__/)
    assert.match(baseCss, /\.vue-devtools__anchor/)
    assert.match(baseCss, /\.p-toast/)
  })
})
