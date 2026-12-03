import { strict as assert } from 'node:assert'
import { after, before, describe, it } from 'node:test'

import { komponen, pasangDom, tutupDom } from './vueHarness.mjs'

/**
 * Kolom "Belum Dibayar" di Daftar Tagihan adalah SISA tagihan, bukan total
 * tagihan. Sebelum diperbaiki, tagihan lunas tetap menampilkan nominal
 * penuh di kolom itu sehingga laporan terlihat seperti pelanggan masih
 * berutang.
 */

let ReportCetakDaftarTagihan
let mount

before(async () => {
  await pasangDom()
  const testUtils = await import('@vue/test-utils')
  mount = testUtils.mount
  ReportCetakDaftarTagihan = await komponen(
    'presentations/views/app/admin/tagihan/partials/ReportCetakDaftarTagihan.vue',
  )
})

after(async () => {
  await tutupDom()
})

function render() {
  return mount(ReportCetakDaftarTagihan, {
    props: {
      payload: {
        config: { paper_size: 'A4', orientation: 'portrait' },
        lembaga: { nama: 'PDAM QA Uji', alamat: 'Jl. Pengujian No. 1' },
        filter: { bulan: 'Desember', tahun: 2026, cater: 'Teknisi' },
        showMeta: false,
        isLastPage: true,
        startIndex: 0,
        totalTagihan: 86_250,
        totalDibayar: 71_250,
        totalPemakaian: 20,
        items: [
          {
            id: 1,
            nama: 'Budi Santoso',
            customer_code: '999.001.100.1',
            meterAwal: 0,
            meterAkhir: 15,
            pemakaian: 15,
            tagihan: 61_250,
            paid_amount: 61_250,
            status: 'PAID',
          },
          {
            id: 2,
            nama: 'Ahmad Fauzi',
            customer_code: '999.001.100.3',
            meterAwal: 0,
            meterAkhir: 5,
            pemakaian: 5,
            tagihan: 25_000,
            paid_amount: 10_000,
            status: 'UNPAID',
          },
        ],
      },
    },
  })
}

describe('ReportCetakDaftarTagihan sisa tagihan', () => {
  it('tagihan lunas menampilkan Belum Dibayar nol', () => {
    const wrapper = render()
    const rows = wrapper.findAll('tbody tr')
    const budi = rows.find((row) => row.text().includes('Budi Santoso'))

    assert.ok(budi, 'baris Budi harus ada')
    assert.ok(
      budi.text().includes('0,00'),
      `baris lunas harus menampilkan sisa 0, tapi: ${budi.text()}`,
    )

    wrapper.unmount()
  })

  it('tagihan sebagian menampilkan sisa, bukan total', () => {
    const wrapper = render()
    const rows = wrapper.findAll('tbody tr')
    const ahmad = rows.find((row) => row.text().includes('Ahmad Fauzi'))

    assert.ok(ahmad, 'baris Ahmad harus ada')
    assert.ok(
      ahmad.text().includes('15.000,00'),
      `baris kurang bayar harus menampilkan sisa 15.000, tapi: ${ahmad.text()}`,
    )
    assert.ok(
      !ahmad.text().includes('25.000,00'),
      `baris tidak boleh menampilkan total tagihan sebagai sisa: ${ahmad.text()}`,
    )

    wrapper.unmount()
  })

  it('total Belum Dibayar memakai total tagihan dikurangi total dibayar', () => {
    const wrapper = render()
    const total = wrapper.findAll('tbody tr').find((row) => row.text().includes('Total'))

    assert.ok(total, 'baris total harus ada')
    assert.ok(total.text().includes('15.000,00'), `total sisa harus 15.000, tapi: ${total.text()}`)

    wrapper.unmount()
  })
})
