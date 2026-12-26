import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { checkUpload, uploadHint } from '../uploads'
import { useAuthStore } from '@/stores/auth'

const file = (type: string, bytes: number) => new File([new Uint8Array(bytes)], 'x', { type })

describe('upload checks', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('uses the limits the server sends', () => {
    useAuthStore().me = {
      user: { id: 1, name: 'a', email: 'a@b.c', type: 'employee', is_developer: false },
      school: { id: 'demo', name: null, title: null, logo_url: null },
      academic_session: null, academic_sessions: [], permissions: [],
      uploads: { logo: { max_kb: 512, types: ['image/png'] } },
    }
    expect(uploadHint('logo')).toBe('PNG, up to 512 KB')
    expect(checkUpload(file('image/jpeg', 10), 'logo')).toBe('Choose a picture: PNG.')
    expect(checkUpload(file('image/png', 600 * 1024), 'logo')).toBe('The picture must be 512 KB or smaller.')
    expect(checkUpload(file('image/png', 100), 'logo')).toBeNull()
  })

  it('refuses anything that is not a picture, e.g. an SVG or a PDF', () => {
    expect(checkUpload(file('image/svg+xml', 10), 'photo')).toBe('Choose a picture: JPG, PNG or WebP.')
    expect(checkUpload(file('application/pdf', 10), 'photo')).not.toBeNull()
    expect(uploadHint('photo')).toBe('JPG, PNG or WebP, up to 8 MB')
  })
})
