import { strict as assert } from 'node:assert'
import { describe, it } from 'node:test'

import {
  applyUsageSegment,
  capitalizeReason,
  reasonSegmentValue,
} from '../src/utils/usageSegment.js'

/**
 * Pilihan segmen "Meter Lama / Meter Baru / Meter Rusak" dipakai bersama oleh
 * tabel Hasil Input dan halaman cetak. Kalau filter ini salah, tagihan meter
 * lama dan meter baru bisa tercetak sebagai satu baris yang sama.
 */
const bill = (overrides = {}) => ({
  meterAwal: 0,
  meterAkhir: 0,
  pemakaian: 0,
  tagihan: 0,
  pemakaianCharge: 0,
  abodemen: 0,
  denda: 0,
  status: 'UNPAID',
  paidAmount: 0,
  dueDate: null,
  segment: 'normal',
  ...overrides,
})

const rows = [
  {
    id: 1,
    nama: 'Normal',
    isReset: false,
    meterAwal: 10,
    meterAkhir: 20,
  },
  {
    id: 2,
    nama: 'Reset',
    isReset: true,
    resetReason: 'Meter Rusak',
    meterAwal: 0,
    meterAkhir: 0,
    lamaBill: bill({
      segment: 'lama',
      meterAwal: 100,
      meterAkhir: 121,
      pemakaian: 21,
      tagihan: 84_000,
    }),
    baruBill: bill({
      segment: 'baru',
      meterAwal: 0,
      meterAkhir: 7,
      pemakaian: 7,
      tagihan: 34_500,
    }),
  },
  {
    id: 3,
    nama: 'Reset tanpa tagihan baru',
    isReset: true,
    resetReason: 'Meter Hilang',
    lamaBill: bill({ segment: 'lama', meterAwal: 50, meterAkhir: 55, pemakaian: 5 }),
    baruBill: null,
  },
]

describe('applyUsageSegment', () => {
  it('mengembalikan semua baris saat tanpa segmen / normal', () => {
    assert.equal(applyUsageSegment(rows, '').length, 3)
    assert.equal(applyUsageSegment(rows, 'normal').length, 3)
  })

  it('meter baru hanya berisi pelanggan reset yang tagihannya sudah ada', () => {
    const result = applyUsageSegment(rows, 'baru')

    assert.deepEqual(
      result.map((row) => row.id),
      [2],
    )
    assert.equal(result[0].meterAwal, 0)
    assert.equal(result[0].meterAkhir, 7)
    assert.equal(result[0].meter_segment, 'baru')
  })

  it('meter lama memakai tagihan lama untuk pelanggan reset', () => {
    const result = applyUsageSegment(rows, 'lama')

    assert.equal(result.length, 3)
    assert.equal(result[0].meterAwal, 10)
    assert.equal(result[1].meterAwal, 100)
    assert.equal(result[1].meterAkhir, 121)
    assert.equal(result[1].pemakaian, 21)
    assert.equal(result[1].meter_segment, 'lama')
  })

  it('meter rusak hanya berisi pelanggan reset, apa pun alasannya', () => {
    const result = applyUsageSegment(rows, 'rusak')

    assert.deepEqual(
      result.map((row) => row.id),
      [2, 3],
    )
  })

  it('segmen alasan memfilter pelanggan reset dengan alasan yang sama', () => {
    const result = applyUsageSegment(rows, reasonSegmentValue('Meter Rusak'))

    assert.deepEqual(
      result.map((row) => row.id),
      [2],
    )
  })

  it('input bukan array tidak melempar', () => {
    assert.deepEqual(applyUsageSegment(null, 'baru'), [])
    assert.deepEqual(applyUsageSegment(undefined, 'lama'), [])
  })
})

describe('capitalizeReason', () => {
  it('membesarkan huruf pertama dan merapikan spasi', () => {
    assert.equal(capitalizeReason('  meter rusak '), 'Meter rusak')
    assert.equal(capitalizeReason(null), '')
  })
})
