import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const welcome = readFileSync(
  fileURLToPath(
    new URL('../src/presentations/views/app/admin/sop/partials/WelcomeSop.vue', import.meta.url),
  ),
  'utf8',
)

describe('halaman selamat datang SOP', () => {
  it('memakai identitas lembaga tenant, bukan nama lembaga lama', () => {
    assert.doesNotMatch(welcome, /Tirto Mulo/)
    assert.match(welcome, /useIdentitasLembaga/)
    assert.match(welcome, /namaLembagaTampil/)
  })
})
