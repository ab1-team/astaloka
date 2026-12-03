import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

function source(path) {
  return readFileSync(fileURLToPath(new URL(`../src/${path}`, import.meta.url)), 'utf8')
}

const form = source('presentations/components/billing/BillingForm.vue')
const main = source('main.js')

/**
 * `exchange-alt` adalah alias FontAwesome 5. Paket FA7 tidak mengenalnya,
 * jadi FontAwesome merender `<svg>` kosong dan console menulis peringatan
 * setiap kali kartu "Advance" muncul.
 */
describe('ikon kartu Advance BillingForm', () => {
  it('memakai nama ikon FA7', () => {
    assert.match(form, /icon="arrow-right-arrow-left"/)
    assert.doesNotMatch(form, /icon="exchange-alt"/)
  })

  it('mendaftarkan ikon di library', () => {
    assert.match(main, /faArrowRightArrowLeft/)
    assert.match(main, /library\.add\([\s\S]*faArrowRightArrowLeft/)
  })
})
