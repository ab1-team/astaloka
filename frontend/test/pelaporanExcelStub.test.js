import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const view = readFileSync(
  fileURLToPath(
    new URL('../src/presentations/views/app/admin/pelaporan/PelaporanIndex.vue', import.meta.url),
  ),
  'utf8',
)

describe('ekspor Excel laporan', () => {
  it('tidak mengunduh JSON stub sebagai berkas xlsx', () => {
    assert.doesNotMatch(view, /pelaporanService\.exportExcel/)
    assert.doesNotMatch(view, /createObjectURL/)
    assert.doesNotMatch(view, /link\.setAttribute/)
    assert.match(view, /Ekspor Excel belum tersedia/)
  })
})
