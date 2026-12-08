import { strict as assert } from 'node:assert'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, it } from 'node:test'

function source(path) {
  return readFileSync(fileURLToPath(new URL(`../src/${path}`, import.meta.url)), 'utf8')
}

const main = source('main.js')

/**
 * FontAwesome 7 hanya merender ikon yang sudah didaftarkan lewat
 * `library.add`. Nama yang tidak terdaftar tidak membuat halaman gagal,
 * tetapi console menulis "Could not find one or more icon(s)" dan ikonnya
 * tampil kosong. Tiga ikon ini sempat terlewat: Komisi SPS, dashboard
 * pelanggan, dan tombol aktifkan kembali di dashboard teknisi.
 */
describe('ikon FontAwesome yang dipakai halaman', () => {
  for (const [file, icon, importName] of [
    ['presentations/views/app/admin/transaksi/komisiSPS.vue', 'user-check', 'faUserCheck'],
    ['presentations/views/app/pelanggan/DashboardMain.vue', 'equals', 'faEquals'],
    ['presentations/views/app/teknisi/DashboardMain.vue', 'undo', 'faUndo'],
  ]) {
    it(`mendaftarkan ikon ${icon} dari ${file}`, () => {
      assert.match(
        source(file),
        new RegExp(`icon="${icon}"|:icon="[^"]*'${icon}'|icon:\\s*'${icon}'`),
      )
      assert.match(main, new RegExp(`\\b${importName}\\b`))
      assert.match(main, new RegExp(`library\\.add\\([\\s\\S]*\\b${importName}\\b`))
    })
  }
})
