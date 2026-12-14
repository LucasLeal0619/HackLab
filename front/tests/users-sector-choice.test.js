import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { ADMIN, clearCookies, response } from './helpers'

const SECTORS = [
  { id: 3, name: 'Tecnologia', active: true },
  { id: 4, name: 'Logística', active: true },
  { id: 5, name: 'Antigo', active: false },
]

// Tela de Usuários (Administrador): escolha do setor para Gestor/Editor e aviso quando não há evento ou setor ativo.
async function setup({ activeEventId = 1, sectors = SECTORS } = {}) {
  vi.resetModules()
  clearCookies()
  document.cookie = 'XSRF-TOKEN=teste; path=/'
  const calls = []
  const fetch = vi.fn(async (url, init = {}) => {
    const path = new URL(url).pathname
    const method = init.method || 'GET'
    calls.push({ method, path, body: init.body ? JSON.parse(init.body) : null })
    if (path === '/api/v1/events/1/sectors') return response(200, { data: sectors })
    if (path === '/api/v1/users' && method === 'GET') return response(200, { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 20 } })
    if (path === '/api/v1/users' && method === 'POST') return response(201, { data: { id: 50 } })
    if (path === '/api/v1/roles') return response(200, { data: [] })
    return response(404, {})
  })
  const client = await import('@/js/api/client')
  client.configureClient({ baseUrl: 'http://api.test', fetch })
  const { auth, AUTH } = await import('@/js/stores/auth')
  Object.assign(auth, { status: AUTH.AUTHENTICATED, user: ADMIN, permissions: ADMIN.permissions })
  const { eventContext } = await import('@/js/stores/event-context')
  Object.assign(eventContext, { status: 'ready', events: activeEventId ? [{ id: 1, name: 'Evento', days: [] }] : [], activeEventId })
  const { useUsers } = await import('@/js/pages/users')
  let page
  mount(defineComponent({ setup() { page = useUsers(); return () => h('div') } }))
  await flushPromises()
  return { page, calls }
}

function fill(page, role, sectorId = '') {
  page.openCreate()
  Object.assign(page.form.value, { full_name: 'Pessoa Teste', email: 'pessoa@hacklab.test', password: 'senha1234', role, sector_id: sectorId })
}

describe('setor no cadastro de usuário', () => {
  it('lista só os setores ativos do evento ativo para escolher', async () => {
    const { page, calls } = await setup()
    expect(calls.some((c) => c.path === '/api/v1/events/1/sectors')).toBe(true)
    expect(page.activeSectors.value.map((item) => item.name)).toEqual(['Tecnologia', 'Logística'])
  })

  it.each(['MANAGER', 'EDITOR'])('%s pede setor e envia exatamente o setor escolhido', async (role) => {
    const { page, calls } = await setup()
    fill(page, role, 4)
    expect(page.needsSector.value).toBe(true)
    expect(page.sectorGap.value).toBe(null)

    await page.save.run()

    const post = calls.find((c) => c.method === 'POST' && c.path === '/api/v1/users')
    expect(post.body).toMatchObject({ role, sector_id: 4 })
  })

  it('perfis sem setor não mostram o campo nem enviam sector_id', async () => {
    const { page, calls } = await setup()
    fill(page, 'CONSULTANT', 3)
    expect(page.needsSector.value).toBe(false)

    await page.save.run()

    const post = calls.find((c) => c.method === 'POST' && c.path === '/api/v1/users')
    expect(post.body).not.toHaveProperty('sector_id')
  })

  it('sem evento cadastrado avisa que é preciso criar o evento e os setores', async () => {
    const { page, calls } = await setup({ activeEventId: null })
    fill(page, 'MANAGER')
    expect(calls.some((c) => c.path.endsWith('/sectors'))).toBe(false)
    expect(page.activeSectors.value).toEqual([])
    expect(page.sectorGap.value).toBe('no-event')
  })

  it('evento sem setor ativo avisa que é preciso cadastrar ou reativar um setor', async () => {
    const { page } = await setup({ sectors: [{ id: 5, name: 'Antigo', active: false }] })
    fill(page, 'EDITOR')
    // Abrir o modal recarrega os setores; enquanto carrega, o aviso não aparece.
    expect(page.sectorGap.value).toBe(null)
    await flushPromises()
    expect(page.sectorGap.value).toBe('no-sectors')
  })
})
