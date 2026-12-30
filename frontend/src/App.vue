<script setup>
import { ref, reactive } from 'vue'
import { api } from './api'
import Crud from './Crud.vue'
import Icon from './Icon.vue'

const logged = ref(!!localStorage.getItem('token'))
const me = ref({})
const page = ref('users')
const closed = ref(window.innerWidth < 900)
const settings = ref(false)
const error = ref('')
const form = reactive({ email: '', password: '' })
const menu = [['users', 'user', 'Foydalanuvchi qo‘shish'], ['companies', 'home', 'Kompaniyalar'], ['clients', 'users', 'Mijozlar']]
const loadMe = async () => {
  try { me.value = await api('me') } catch { /* 401 bo‘lsa api.js kirish oynasiga qaytaradi */ }
}
if (logged.value) loadMe()

async function login() {
  try {
    error.value = ''
    localStorage.setItem('token', (await api('login', 'POST', form)).token)
    form.password = ''
    logged.value = true
    loadMe()
  } catch (e) { error.value = e.message }
}
async function logout() {
  try { await api('logout', 'POST') } catch { /* server javob bermasa ham shu brauzerdan chiqamiz */ }
  localStorage.removeItem('token')
  location.reload()
}
</script>

<template>
  <div v-if="!logged" class="login">
    <form class="box" @submit.prevent="login">
      <h3>Kadirov Inc</h3>
      <label>Email<b>*</b><input v-model="form.email" type="email" autocomplete="username" required></label>
      <label>Parol<b>*</b><input v-model="form.password" type="password" autocomplete="current-password" required></label>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <button class="primary small">Kirish</button>
    </form>
  </div>
  <div v-else class="layout">
    <aside :class="{ closed }">
      <h1>{{ closed ? 'Inc' : 'Kadirov Inc' }}</h1>
      <div class="me">
        <i class="avatar big">{{ me.name?.[0] }}</i>
        <div v-if="!closed"><strong>{{ me.name }}</strong><small>{{ me.email }}</small></div>
      </div>
      <nav>
        <button v-for="[key, icon, title] in menu" :key="key" :class="{ on: page === key }" :title="title" @click="page = key">
          <Icon :name="icon" /><span v-if="!closed">{{ title }}</span>
        </button>
      </nav>
      <nav class="second">
        <button title="Sozlamalar" :aria-expanded="settings" @click="settings = !settings"><Icon name="dots" /><span v-if="!closed">Sozlamalar</span></button>
        <button v-if="settings" title="Chiqish" @click="logout"><Icon name="exit" /><span v-if="!closed">Chiqish</span></button>
      </nav>
      <button class="collapse" :class="{ on: closed }" :title="closed ? 'Menyuni ochish' : 'Menyuni yopish'" @click="closed = !closed">
        <Icon name="panel" /><span v-if="!closed">Menyuni yopish</span>
      </button>
    </aside>
    <Crud :key="page" :type="page" @saved="loadMe" />
  </div>
</template>
