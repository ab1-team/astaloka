import { strict as assert } from 'node:assert'
import { after, before, describe, it } from 'node:test'

import { komponen, pasangDom, tutupDom } from './vueHarness.mjs'

/**
 * Surat pengantar sebelumnya selalu mencetak "Tirto Mulo" dan kop bawaan
 * mencetak placeholder "ALAMAT LEMBAGA" ketika tenant belum punya
 * `alamat_kab`. Keduanya membuat dokumen tenant baru membawa identitas
 * lembaga lain.
 *
 * Test ini mengunci dua hal:
 *   1. tenant baru hanya mencetak identitasnya sendiri;
 *   2. dokumen lama yang memang bernama Mulo masih memakai fallback lama.
 */

let SuratPengantar
let mount

before(async () => {
  await pasangDom()
  const testUtils = await import('@vue/test-utils')
  mount = testUtils.mount
  SuratPengantar = await komponen(
    'presentations/views/app/admin/pelaporan/views/ReportSuratPengantar.vue',
  )
})

after(async () => {
  await tutupDom()
})

function payload(lembaga) {
  return {
    config: { paper_size: 'A4', orientation: 'portrait' },
    lembaga,
    periode: { tanggal_surat: '2026-12-31' },
    sub_judul: '31 Desember 2026',
    signature: { html: '' },
  }
}

function render(props) {
  return mount(SuratPengantar, { props: { payload: props } })
}

describe('ReportSuratPengantar identitas tenant', () => {
  it('tenant baru tidak mencetak Tirto Mulo atau placeholder alamat', () => {
    const wrapper = render(
      payload({
        nama: 'PDAM QA Uji',
        alamat: 'Jl. Pengujian No. 1, Kecamatan QA',
        telepon: '081234567890',
      }),
    )

    const body = wrapper.text()

    assert.ok(body.includes('PDAM QA Uji'), 'nama tenant harus tercetak')
    assert.ok(body.includes('Jl. Pengujian No. 1'), 'alamat tenant harus tercetak')
    assert.ok(!body.includes('Tirto Mulo'), 'tenant baru tidak boleh mencetak Tirto Mulo')
    assert.ok(!body.includes('ALAMAT LEMBAGA'), 'placeholder alamat tidak boleh tercetak')

    wrapper.unmount()
  })

  it('dokumen lama Mulo tetap mendapat fallback lokasi', () => {
    const wrapper = render(
      payload({
        nama_lembaga: 'BUMDes Bangun Kencana Mulo',
        alamat: 'Kalurahan Mulo',
      }),
    )

    assert.ok(
      wrapper.text().includes('Tirto Mulo'),
      'identitas lama Mulo masih memakai lokasi Tirto Mulo',
    )

    wrapper.unmount()
  })
})
