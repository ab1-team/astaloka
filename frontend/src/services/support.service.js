import api from '@/utils/axios'

/**
 * Kontak Teknikal Support.
 *
 * Nomor support TIDAK disimpan di frontend. Endpoint ini berada di balik
 * autentikasi dan hanya membalas kalau user yang meminta benar-benar
 * terdaftar di database lokasi. Dengan begitu orang tanpa akun tidak bisa
 * mendapatkan nomor/tautan WhatsApp dari bundle JavaScript publik.
 */
export const supportService = {
  /**
   * @returns {Promise<{phone:string, phone_display:string, whatsapp_url:string, tel_url:string, message:string}>}
   */
  async getContact() {
    const response = await api.get('/support/contact', { silentLoading: true })
    return response.data?.data ?? null
  },
}

export default supportService
