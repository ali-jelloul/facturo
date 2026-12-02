// Facturo — couche d'accès à l'API Laravel (base '/api' via le proxy Vite).
// Auth : jeton Bearer stocké dans localStorage sous la clé 'facturo_token'.

const TOKEN_KEY = 'facturo_token'

export function getToken() {
  return localStorage.getItem(TOKEN_KEY)
}

export function setToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token)
  else localStorage.removeItem(TOKEN_KEY)
}

async function request(path, { method = 'GET', body, isDownload = false } = {}) {
  const headers = {}
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  const token = getToken()
  if (token) headers['Authorization'] = `Bearer ${token}`

  const res = await fetch(`/api${path}`, {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
  })

  if (isDownload) {
    if (!res.ok) {
      let message = 'Erreur lors du téléchargement.'
      try {
        const data = await res.json()
        if (data?.message) message = data.message
      } catch {
        /* corps non JSON */
      }
      const err = new Error(message)
      err.status = res.status
      throw err
    }
    return res.blob()
  }

  let data = null
  try {
    data = await res.json()
  } catch {
    data = null
  }

  if (!res.ok) {
    const err = new Error(data?.message || `Erreur ${res.status}`)
    err.status = res.status
    err.errors = data?.errors || null
    err.data = data
    throw err
  }
  return data
}

export const api = {
  auth: {
    register: (payload) => request('/auth/register', { method: 'POST', body: payload }),
    login: (payload) => request('/auth/login', { method: 'POST', body: payload }),
    me: () => request('/auth/me'),
    logout: () => request('/auth/logout', { method: 'POST' }),
    changePassword: (payload) => request('/auth/password', { method: 'PUT', body: payload }),
  },
  equipe: {
    list: () => request('/equipe'),
    create: (payload) => request('/equipe', { method: 'POST', body: payload }),
    updateRole: (id, role) => request(`/equipe/${id}`, { method: 'PUT', body: { role } }),
    remove: (id) => request(`/equipe/${id}`, { method: 'DELETE' }),
  },
  paiements: {
    list: () => request('/paiements'),
  },
  depenses: {
    list: () => request('/depenses'),
    get: (id) => request(`/depenses/${id}`),
    create: (payload) => request('/depenses', { method: 'POST', body: payload }),
    update: (id, payload) => request(`/depenses/${id}`, { method: 'PUT', body: payload }),
    remove: (id) => request(`/depenses/${id}`, { method: 'DELETE' }),
  },
  dashboard: {
    get: () => request('/dashboard'),
  },
  clients: {
    list: () => request('/clients'),
    get: (id) => request(`/clients/${id}`),
    create: (payload) => request('/clients', { method: 'POST', body: payload }),
    update: (id, payload) => request(`/clients/${id}`, { method: 'PUT', body: payload }),
    remove: (id) => request(`/clients/${id}`, { method: 'DELETE' }),
  },
  produits: {
    list: () => request('/produits'),
    get: (id) => request(`/produits/${id}`),
    create: (payload) => request('/produits', { method: 'POST', body: payload }),
    update: (id, payload) => request(`/produits/${id}`, { method: 'PUT', body: payload }),
    remove: (id) => request(`/produits/${id}`, { method: 'DELETE' }),
  },
  documents: {
    list: (params = {}) => {
      const qs = new URLSearchParams()
      if (params.type) qs.set('type', params.type)
      if (params.statut) qs.set('statut', params.statut)
      if (params.search) qs.set('search', params.search)
      const suffix = qs.toString() ? `?${qs.toString()}` : ''
      return request(`/documents${suffix}`)
    },
    get: (id) => request(`/documents/${id}`),
    create: (payload) => request('/documents', { method: 'POST', body: payload }),
    update: (id, payload) => request(`/documents/${id}`, { method: 'PUT', body: payload }),
    remove: (id) => request(`/documents/${id}`, { method: 'DELETE' }),
    pdf: (id) => request(`/documents/${id}/pdf`, { isDownload: true }),
    paiements: {
      list: (documentId) => request(`/documents/${documentId}/paiements`),
      create: (documentId, payload) =>
        request(`/documents/${documentId}/paiements`, { method: 'POST', body: payload }),
      remove: (documentId, paiementId) =>
        request(`/documents/${documentId}/paiements/${paiementId}`, { method: 'DELETE' }),
    },
  },
  settings: {
    getCompany: () => request('/settings/company'),
    updateCompany: (payload) => request('/settings/company', { method: 'PUT', body: payload }),
    getTemplates: () => request('/settings/templates'),
    updateTemplates: (payload) => request('/settings/templates', { method: 'PUT', body: payload }),
    getNumerotation: () => request('/settings/numerotation'),
    updateNumerotation: (payload) => request('/settings/numerotation', { method: 'PUT', body: payload }),
  },
}

export default api
