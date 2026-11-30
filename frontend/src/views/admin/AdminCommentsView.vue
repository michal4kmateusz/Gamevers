<script setup>
import { ref, onMounted } from 'vue'
import api from '../../services/api'
const items = ref([]), search = ref(''), activeSearch = ref(''), page = ref(1), last = ref(1), total = ref(0)
const loading = ref(false), deleting = ref(false), error = ref(''), success = ref('')
async function load(target = 1) {
  if (loading.value) return
  loading.value = true
  error.value = ''
  try {
    let { data } = await api.get('/admin/comments', { params: { page: target, search: activeSearch.value } })
    if (target > data.last_page) {
      ;({ data } = await api.get('/admin/comments', { params: { page: data.last_page, search: activeSearch.value } }))
    }
    items.value = data.data; page.value = data.current_page; last.value = data.last_page; total.value = data.total
  } catch { error.value = 'Nie udało się pobrać komentarzy.' }
  finally { loading.value = false }
}
function find() { activeSearch.value = search.value.trim(); load(1) }
async function remove(item) {
  if (loading.value || deleting.value || !window.confirm(item.parent_id == null ? 'Usunąć komentarz wraz z odpowiedziami i polubieniami?' : 'Usunąć odpowiedź i jej polubienia?')) return
  deleting.value = true; error.value = ''; success.value = ''
  try { await api.delete(`/admin/comments/${item.id}`); success.value = 'Usunięto komentarz.'; await load(page.value) }
  catch { error.value = 'Nie udało się usunąć komentarza.' }
  finally { deleting.value = false }
}
onMounted(() => load())
</script>
<template>
  <main class="moderation">
    <RouterLink to="/admin">← Panel administratora</RouterLink>
    <h1>Moderacja komentarzy</h1>
    <p>Wyniki: {{ total }}</p>
    <form @submit.prevent="find">
      <input v-model="search" maxlength="100" placeholder="Treść, autor lub gra" aria-label="Szukaj komentarzy" />
      <button :disabled="loading || deleting">Szukaj</button>
    </form>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="success" role="status">{{ success }}</p>
    <p v-if="loading">Ładowanie...</p>
    <p v-else-if="!items.length">Brak komentarzy.</p>
    <article v-for="item in items" :key="item.id">
      <strong>{{ item.user?.name }} · {{ item.game?.title }}</strong>
      <small>{{ item.parent_id == null ? 'Komentarz' : 'Odpowiedź #' + item.parent_id }} · #{{ item.id }}</small>
      <p class="content">{{ item.content }}</p>
      <small>Polubienia: {{ item.likes_count }} · Odpowiedzi: {{ item.replies_count }}</small>
      <button class="remove" :disabled="loading || deleting" @click="remove(item)">Usuń</button>
    </article>
    <nav><button :disabled="loading || deleting || page <= 1" @click="load(page - 1)">Poprzednia</button><span>{{ page }} / {{ last }}</span><button :disabled="loading || deleting || page >= last" @click="load(page + 1)">Następna</button></nav>
  </main>
</template>
<style scoped>
.moderation{max-width:1000px;margin:24px auto;padding:20px;color:#f8fafc;display:grid;gap:16px}.moderation a{color:#c4b5fd}.moderation article{background:#151b2b;border:1px solid #374151;border-radius:12px;padding:16px;display:grid;gap:10px;min-width:0}.moderation small{color:#94a3b8}.content{white-space:pre-wrap;overflow-wrap:anywhere}.moderation form,.moderation nav{display:flex;gap:10px;flex-wrap:wrap;align-items:center}.moderation input{flex:1;min-width:120px;background:#111827;color:white;border:1px solid #475569;border-radius:8px;padding:12px}.moderation button{background:#7c3aed;color:white;border:0;border-radius:8px;padding:10px 16px;cursor:pointer}.moderation button:disabled{opacity:.5;cursor:not-allowed}.moderation .remove{background:#991b1b;justify-self:end}
</style>
