import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

const editor = readFileSync(
  fileURLToPath(new URL('../src/presentations/components/AppRichEditor.vue', import.meta.url)),
  'utf8',
)

/**
 * StarterKit v3 sudah mendaftarkan Underline. Menambahkan extension Underline
 * terpisah membuat TipTap mencatat peringatan duplikasi di console saat editor
 * SOP dibuka.
 */
describe('konfigurasi AppRichEditor', () => {
  it('tidak menambahkan Underline dua kali', () => {
    assert.doesNotMatch(editor, /@tiptap\/extension-underline/)
    assert.doesNotMatch(editor, /^\s*Underline,\s*$/m)
    assert.match(editor, /StarterKit\.configure/)
  })
})
