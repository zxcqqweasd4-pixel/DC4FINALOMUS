import api from './api.js'

const authService = {
  async login(credentials) {
    const response = await api.post('/login', credentials)
    return response.data
  },

  async register(details) {
    const response = await api.post('/register', details)
    return response.data
  },

  async currentUser() {
    const response = await api.get('/user')
    return response.data.data ?? response.data
  },

  async logout() {
    await api.post('/logout')
  },
}

export default authService
