<script setup>
import { ref, reactive, computed, watch, onUnmounted } from 'vue'
import { api } from './api'
import Icon from './Icon.vue'

const props = defineProps({ type: String })
const emit = defineEmits(['saved'])
const isClient = props.type === 'clients'
const isUser = props.type === 'users'
const title = { users: 'Foydalanuvchi', companies: 'Kompaniya', clients: 'Mijoz' }[props.type]
const columns = [
  ['name', props.type === 'companies' ? 'Kompaniya nomi' : 'Ism', { clients: 'Mijozlar' }[props.type] || title],
  ['email', 'Email', 'Email'],
  // Parollar xeshlangan holda saqlanadi: ko‘rsatib ham, qidirib ham bo‘lmaydi
  ...(isClient ? [['company', 'Ishlash joyi', 'Ishlash joyini']] : [['password', 'Parol']]),
  ['active', 'So‘ngi faollik', 'So‘ngi faollikni', 'activeAt'],
]
const searches = columns.filter(c => c[2])
const rows = ref([]), companies = ref([]), loaded = ref(false)
const filters = reactive({ companyId: '' })
const form = ref(null), removing = ref(null), busy = ref(false)
const toast = ref(null), error = ref('')
let last = 0, timer, toastTimer

function notify(text, bad = false) {
  toast.value = { text, bad }
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = null), 3000)
}
async function load() {
  const n = ++last
  const query = new URLSearchParams(Object.entries(filters).filter(([, v]) => v))
  try {
    const data = await api(`${props.type}?${query}`)
    if (n === last) { rows.value = data; loaded.value = true }
  } catch (e) { if (n === last) notify(e.message, true) }
}
async function loadCompanies() {
  if (isUser) return
  try { companies.value = await api('companies') } catch (e) { notify(e.message, true) }
}
watch(filters, () => { clearTimeout(timer); timer = setTimeout(load, 300) })
load()
loadCompanies()

const heading = computed(() => `${title} ${form.value?.id ? 'o‘zgartirish' : 'qo‘shish'}`)
const open = row => {
  error.value = ''
  removing.value = null
  form.value = { id: row?.id, name: row?.name || '', email: row?.email || '', password: '', companyId: row?.companyId || '' }
}
const onKey = e => { if (e.key === 'Escape') form.value = removing.value = null }
window.addEventListener('keydown', onKey)
onUnmounted(() => { window.removeEventListener('keydown', onKey); clearTimeout(timer); clearTimeout(toastTimer) })

async function save() {
  const { id } = form.value
  busy.value = true
  try {
    await api(id ? `${props.type}/${id}` : props.type, id ? 'PUT' : 'POST', form.value)
    form.value = null
    notify('Ma’lumotlar muvaffaqiyatli saqlandi')
    load()
    loadCompanies()
    emit('saved')
  } catch (e) { error.value = e.message }
  busy.value = false
}
async function remove() {
  const { id } = removing.value
  removing.value = null
  try {
    await api(`${props.type}/${id}`, 'DELETE')
    notify('Muvaffaqiyatli o‘chirildi')
    if (filters.companyId === id && !isClient) filters.companyId = ''
    load()
    loadCompanies()
  } catch (e) { notify(e.message, true) }
}
</script>

<template>
  <main>
    <header><button class="primary" @click="open()">{{ title }} qo‘shish</button></header>
    <div class="content">
      <label v-if="!isUser" class="company">Kompaniya:
        <select v-model="filters.companyId">
          <option value="">Hammasi</option>
          <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
      </label>
      <div class="search">
        <label v-for="[key, , label, param] in searches" :key="key">
          <Icon name="search" />
          <input v-model="filters[param || key]" type="search" :placeholder="`${label} qidirish`" :aria-label="`${label} qidirish`">
        </label>
      </div>
      <div class="table">
        <table>
          <thead><tr><th v-for="[key, label] in columns" :key="key">{{ label }}</th><th class="actions"></th></tr></thead>
          <tbody>
            <tr v-for="row in rows" :key="row.id">
              <td v-for="[key] in columns" :key="key" :title="row[key]">
                <template v-if="key === 'name'"><i class="avatar">{{ row.name[0] }}</i><strong>{{ row.name }}</strong></template>
                <template v-else>{{ key === 'password' ? '••••••••' : row[key] }}</template>
              </td>
              <td class="actions">
                <button title="O‘zgartirish" class="edit" @click="open(row)"><Icon name="edit" /></button>
                <button title="O‘chirish" class="del" @click="removing = row; toast = null"><Icon name="trash" /></button>
              </td>
            </tr>
            <tr v-if="loaded && !rows.length"><td class="empty" :colspan="columns.length + 1">Ma’lumot topilmadi</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="form" class="overlay" @mousedown.self="form = null">
      <form class="box" role="dialog" aria-modal="true" :aria-label="heading" @submit.prevent="save">
        <h3>{{ heading }}</h3>
        <label>{{ type === 'companies' ? 'Nomi' : 'Ismi' }}<b>*</b><input v-model="form.name" placeholder="Alexander" maxlength="255" required autofocus></label>
        <label>Email<b>*</b><input v-model="form.email" type="email" placeholder="lorem.inc@gmail.com" maxlength="255" required></label>
        <label v-if="isClient">Ishlash joyi<b>*</b>
          <select v-model="form.companyId" required>
            <option value="" disabled>Kompaniyani tanlang</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </label>
        <label v-else>Parol<b v-if="!form.id">*</b>
          <input v-model="form.password" type="password" minlength="8" :placeholder="form.id ? 'O‘zgarmasa, bo‘sh qoldiring' : 'Kamida 8 belgi'" :required="!form.id" autocomplete="new-password">
        </label>
        <p v-if="error" class="error" role="alert">{{ error }}</p>
        <button class="primary small" :disabled="busy">{{ form.id ? 'Saqlash' : 'Qo‘shish' }}</button>
      </form>
    </div>
    <div v-if="removing" class="top confirm" role="alertdialog" aria-label="O‘chirishni tasdiqlash">
      <span>Rostan ham o‘chirilsinmi ?</span>
      <button class="yes" @click="remove">Ha</button>
      <button class="no" @click="removing = null">Yo‘q</button>
    </div>
    <div v-if="toast" class="top toast" :class="{ bad: toast.bad }" role="status"><Icon v-if="!toast.bad" name="check" />{{ toast.text }}</div>
  </main>
</template>
