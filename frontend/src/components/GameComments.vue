<script setup>
import { ref, computed, watch } from 'vue'
import commentService from '../services/commentService'

const props = defineProps({
  gameId: {
    type: [Number, String],
    required: true
  },

  user: {
    type: Object,
    default: null
  }
})

const comments = ref([])
const content = ref('')

const loading = ref(false)
const submitting = ref(false)

const error = ref('')
const formError = ref('')
const success = ref('')

const currentPage = ref(1)
const lastPage = ref(1)
const total = ref(0)

let requestVersion = 0
const editingId = ref(null)
const editContent = ref('')
const actionBusy = ref(false)
const actionError = ref('')
const actionSuccess = ref('')
let contextVersion = 0
const threads = ref({})
const replyingTo = ref(null)
const replyContent = ref('')
const replySubmitting = ref(false)
const replyError = ref('')
const likeBusy = ref(false)
const busy = computed(() => actionBusy.value || submitting.value || replySubmitting.value || likeBusy.value)
async function toggleLike(comment) {
  if (!props.user || busy.value || loading.value) return
  const version = contextVersion
  likeBusy.value = true
  actionError.value = ''
  try {
    const data = await (comment.liked_by_me
      ? commentService.unlikeComment(comment.id)
      : commentService.likeComment(comment.id))
    if (version !== contextVersion) return
    comment.liked_by_me = data.liked_by_me
    comment.likes_count = data.likes_count
  } catch (err) {
    if (version === contextVersion) actionError.value = 'Nie udało się zmienić polubienia. Odśwież stronę i spróbuj ponownie.'
  } finally { likeBusy.value = false }
}
const canReply = computed(() => !!props.user && replyingTo.value !== null &&
  replyContent.value.trim().length > 0 && Array.from(replyContent.value).length <= 1000 && !busy.value)

function thread(id) {
  if (!threads.value[id]) threads.value[id] = { open: false, items: [], page: 1, last: 1, loading: false, error: '', version: 0 }
  return threads.value[id]
}
function cancelReply() {
  replyingTo.value = null
  replyContent.value = ''
  replyError.value = ''
}
function startReply(comment) {
  if (!props.user || busy.value || editingId.value !== null) return
  cancelReply()
  replyingTo.value = comment.id
}
async function loadReplies(comment, page = 1, newest = false) {
  const state = thread(comment.id)
  const version = ++state.version
  const context = contextVersion
  state.loading = true
  state.error = ''
  try {
    let data = await commentService.getReplies(comment.id, page)
    const target = newest ? data.last_page : Math.min(page, data.last_page || 1)
    if (target && target !== page) data = await commentService.getReplies(comment.id, target)
    if (context !== contextVersion || version !== state.version) return
    state.items = data.data || []
    state.page = data.current_page || 1
    state.last = data.last_page || 1
    comment.replies_count = data.total || 0
  } catch (err) {
    if (context === contextVersion && version === state.version) state.error = 'Nie udało się pobrać odpowiedzi.'
  } finally {
    if (version === state.version) state.loading = false
  }
}
function toggleReplies(comment) {
  const state = thread(comment.id)
  state.open = !state.open
  if (state.open) loadReplies(comment, state.page)
}
async function submitReply(comment) {
  if (!canReply.value || replyingTo.value !== comment.id) return
  const version = contextVersion
  replySubmitting.value = true
  replyError.value = ''
  try {
    await commentService.createReply(comment.id, replyContent.value.trim())
    if (version !== contextVersion) return
    cancelReply()
    comment.replies_count = Number(comment.replies_count || 0) + 1
    thread(comment.id).open = true
    await loadReplies(comment, 1, true)
  } catch (err) {
    if (version !== contextVersion) return
    const status = err.response?.status
    replyError.value = status === 429 ? 'Za dużo żądań. Spróbuj później.' : status === 401 || status === 419 ? 'Zaloguj się ponownie.' : status === 422 ? 'Nieprawidłowa treść.' : 'Nie udało się dodać odpowiedzi.'
  } finally { replySubmitting.value = false }
}

function isOwner(comment) {
  return props.user?.id != null &&
    String(props.user.id) === String(comment.user_id ?? comment.user?.id)
}

function cancelEdit() {
  editingId.value = null
  editContent.value = ''
}

function startEdit(comment) {
  if (!isOwner(comment) || busy.value) return
  cancelReply()
  editingId.value = comment.id
  editContent.value = comment.content
  actionError.value = ''
  actionSuccess.value = ''
}

const canSaveEdit = computed(() =>
  editContent.value.trim().length > 0 &&
  Array.from(editContent.value).length <= 1000 &&
  !busy.value
)

async function changeComment(comment, remove = false) {
  if (!isOwner(comment) || busy.value) return
  if (!remove && (!canSaveEdit.value || editingId.value !== comment.id)) return
  if (remove && !window.confirm(comment.parent_id == null ? 'Usunąć komentarz wraz ze wszystkimi odpowiedziami?' : 'Usunąć odpowiedź?')) return
  const version = contextVersion
  actionBusy.value = true
  actionError.value = ''
  actionSuccess.value = ''
  try {
    if (remove) {
      await commentService.deleteComment(comment.id)
    } else {
      await commentService.updateComment(comment.id, editContent.value.trim())
    }
    if (version !== contextVersion) return
    cancelEdit()
    actionSuccess.value = remove ? 'Komentarz usunięty.' : 'Komentarz zaktualizowany.'
    if (comment.parent_id != null) {
      const parent = comments.value.find(c => String(c.id) === String(comment.parent_id))
      if (parent) await loadReplies(parent, thread(parent.id).page)
      return
    }
    if (remove) delete threads.value[comment.id]
    const page = remove && comments.value.length === 1
      ? Math.max(1, currentPage.value - 1) : currentPage.value
    await loadComments(page)
  } catch (err) {
    if (version !== contextVersion) return
    const status = err.response?.status
    actionError.value = status === 401 || status === 419
      ? 'Zaloguj się ponownie.'
      : status === 404 || status === 403
        ? 'Komentarz nie istnieje lub nie masz uprawnień.'
        : status === 422 ? 'Nieprawidłowa treść komentarza.'
          : 'Nie udało się wykonać operacji.'
  } finally {
    actionBusy.value = false
  }
}


const isLoggedIn = computed(() => !!props.user)

const characterCount = computed(() => {
  return Array.from(content.value).length
})

const canSubmit = computed(() => {
  return (
    isLoggedIn.value &&
    content.value.trim().length > 0 &&
    characterCount.value <= 1000 &&
    !busy.value && editingId.value === null && replyingTo.value === null
  )
})

async function loadComments(page = 1) {
  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const data = await commentService.getComments(
      props.gameId,
      page
    )

    if (version !== requestVersion) return

    comments.value = data.data || []
    currentPage.value = data.current_page || 1
    lastPage.value = data.last_page || 1
    total.value = data.total || 0

  } catch (err) {
    if (version !== requestVersion) return

    error.value = 'Nie udalo sie pobrac komentarzy.'

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

async function addComment() {
  if (!canSubmit.value) return

  const gameId = props.gameId
  const userId = props.user?.id

  submitting.value = true
  formError.value = ''
  success.value = ''

  try {
    await commentService.createComment(
      gameId,
      content.value.trim()
    )

    if (
      props.gameId !== gameId ||
      props.user?.id !== userId
    ) return

    content.value = ''
    success.value = 'Komentarz zostal dodany.'

    await loadComments(1)

  } catch (err) {
    if (
      props.gameId !== gameId ||
      props.user?.id !== userId
    ) return

    const status = err.response?.status

    if (status === 401 || status === 419) {
      formError.value =
        'Zaloguj sie ponownie, aby dodac komentarz.'

    } else if (status === 422) {
      formError.value =
        'Komentarz musi zawierac od 1 do 1000 znakow.'

    } else if (status === 429) {
      formError.value =
        'Dodajesz komentarze zbyt szybko. Sprobuj pozniej.'

    } else {
      formError.value =
        'Nie udalo sie dodac komentarza.'
    }

  } finally {
    submitting.value = false
  }
}

function formatDate(date) {
  if (!date) return ''

  const parsed = new Date(date)

  if (Number.isNaN(parsed.getTime())) return ''

  return parsed.toLocaleString('pl-PL', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit'
  })
}

function getInitial(name) {
  return name?.charAt(0).toUpperCase() || '?'
}

function previousPage() {
  if (currentPage.value > 1 && !loading.value) {
    loadComments(currentPage.value - 1)
  }
}

function nextPage() {
  if (
    currentPage.value < lastPage.value &&
    !loading.value
  ) {
    loadComments(currentPage.value + 1)
  }
}

watch(
  () => props.gameId,
  () => {
    contextVersion++
    threads.value = {}
    cancelReply()
    cancelEdit()
    actionError.value = ''
    actionSuccess.value = ''
    comments.value = []
    content.value = ''
    success.value = ''
    formError.value = ''
    currentPage.value = 1
    lastPage.value = 1
    total.value = 0

    loadComments(1)
  },
  { immediate: true }
)

watch(
  () => props.user?.id,
  () => {
    contextVersion++
    threads.value = {}
    cancelReply()
    cancelEdit()
    actionError.value = ''
    actionSuccess.value = ''
    content.value = ''
    formError.value = ''
    success.value = ''
    loadComments(currentPage.value)
  }
)
</script>

<template>
  <section class="game-comments">

    <div class="comments-header">
      <h2>Komentarze</h2>

      <span class="comments-count">
        {{ total }} komentarzy
      </span>
    </div>

    <!-- FORMULARZ KOMENTARZA -->

    <form
      v-if="isLoggedIn"
      class="comment-form"
      @submit.prevent="addComment"
    >

      <div class="form-user">
        <div class="comment-avatar">
          {{ getInitial(user?.name) }}
        </div>

        <div>
          <strong>{{ user?.name }}</strong>
          <p>Dolacz do dyskusji</p>
        </div>
      </div>

      <textarea
        v-model="content"
        placeholder="Napisz, co sadzisz o tej grze..."
        maxlength="1000"
        rows="4"
        aria-label="Tresc komentarza"
        :disabled="submitting"
      ></textarea>

      <div class="form-footer">

        <span class="character-count">
          {{ characterCount }} / 1000
        </span>

        <button
          type="submit"
          class="primary-button"
          :disabled="!canSubmit"
        >
          {{
            submitting
              ? 'Dodawanie...'
              : 'Dodaj komentarz'
          }}
        </button>

      </div>

      <p
        v-if="formError"
        class="message error-message"
        role="alert"
      >
        {{ formError }}
      </p>

      <p
        v-if="success"
        class="message success-message"
        role="status"
      >
        {{ success }}
      </p>

    </form>

    <!-- INFORMACJA DLA GOSCIA -->

    <div v-else class="login-notice">

      <h3>Dolacz do dyskusji</h3>

      <p>
        Zaloguj sie, aby dodac komentarz.
      </p>

      <RouterLink
        to="/login"
        class="primary-button login-button"
      >
        Zaloguj sie
      </RouterLink>

    </div>

    <p v-if="actionError" class="message error-message" role="alert">{{ actionError }}</p>
    <p v-if="actionSuccess" class="message success-message" role="status">{{ actionSuccess }}</p>

    <!-- LADOWANIE -->

    <div v-if="loading" class="comments-state">
      Ladowanie komentarzy...
    </div>

    <!-- BLAD -->

    <div
      v-else-if="error"
      class="comments-state"
      role="alert"
    >

      <p>{{ error }}</p>

      <button
        class="secondary-button"
        @click="loadComments(currentPage)"
      >
        Sprobuj ponownie
      </button>

    </div>

    <!-- BRAK KOMENTARZY -->

    <div
      v-else-if="comments.length === 0"
      class="comments-state"
    >

      <h3>Nie ma jeszcze komentarzy</h3>

      <p>Rozpocznij dyskusje o tej grze.</p>

    </div>

    <!-- LISTA KOMENTARZY -->

    <div v-else class="comments-list">

      <article
        v-for="comment in comments"
        :key="comment.id"
        class="comment-card"
      >

        <div class="comment-header">

          <div class="comment-avatar">
            {{ getInitial(comment.user?.name) }}
          </div>

          <div class="comment-author">

            <strong>
              {{ comment.user?.name || 'Uzytkownik' }}
            </strong>

            <span class="comment-date">
              {{ formatDate(comment.created_at) }}
            </span>

          </div>

        </div>

        <form v-if="editingId === comment.id && isOwner(comment)"
          class="edit-form" @submit.prevent="changeComment(comment)">
          <textarea v-model="editContent" maxlength="1000" rows="4"
            aria-label="Edytuj komentarz" :disabled="actionBusy" />
          <span class="character-count">{{ Array.from(editContent).length }} / 1000</span>
          <div class="comment-actions">
            <button type="button" class="secondary-button" :disabled="actionBusy" @click="cancelEdit">Anuluj</button>
            <button type="submit" class="primary-button" :disabled="!canSaveEdit">Zapisz zmiany</button>
          </div>
        </form>
        <template v-else>
          <p class="comment-content">{{ comment.content }}</p>
          <button type="button" class="like-button" :class="{ liked: comment.liked_by_me }"
            :disabled="!isLoggedIn || busy || loading" :aria-pressed="!!comment.liked_by_me"
            :title="isLoggedIn ? 'Zmień polubienie' : 'Zaloguj się, aby polubić'" @click="toggleLike(comment)">
            {{ comment.liked_by_me ? '♥' : '♡' }} {{ comment.likes_count || 0 }}
          </button>
          <div v-if="isOwner(comment)" class="comment-actions">
            <button type="button" class="secondary-button" :disabled="busy || editingId !== null || replyingTo !== null" @click="startEdit(comment)">Edytuj</button>
            <button type="button" class="delete-button" :disabled="busy || editingId !== null || replyingTo !== null" @click="changeComment(comment, true)">Usuń</button>
          </div>
        </template>

        <div class="comment-actions">
          <button v-if="isLoggedIn" type="button" class="secondary-button" :disabled="busy || editingId !== null" @click="startReply(comment)">Odpowiedz</button>
          <button type="button" class="secondary-button" :disabled="busy || editingId !== null" @click="toggleReplies(comment)">{{ threads[comment.id]?.open ? 'Ukryj odpowiedzi' : 'Zobacz odpowiedzi' }} ({{ comment.replies_count || 0 }})</button>
        </div>
        <form v-if="replyingTo === comment.id && isLoggedIn" class="edit-form" @submit.prevent="submitReply(comment)">
          <textarea v-model="replyContent" maxlength="1000" rows="3" aria-label="Treść odpowiedzi" :disabled="busy" />
          <span class="character-count">{{ Array.from(replyContent).length }} / 1000</span>
          <p v-if="replyError" class="message error-message" role="alert">{{ replyError }}</p>
          <div class="comment-actions">
            <button type="button" class="secondary-button" :disabled="busy" @click="cancelReply">Anuluj</button>
            <button type="submit" class="primary-button" :disabled="!canReply">{{ replySubmitting ? 'Wysyłanie...' : 'Wyślij odpowiedź' }}</button>
          </div>
        </form>
        <div v-if="threads[comment.id]?.open" class="reply-thread">
          <p v-if="threads[comment.id].loading">Ładowanie odpowiedzi...</p>
          <div v-else-if="threads[comment.id].error" role="alert">
            {{ threads[comment.id].error }}
            <button class="secondary-button" @click="loadReplies(comment, threads[comment.id].page)">Ponów</button>
          </div>
          <template v-else>
            <p v-if="!threads[comment.id].items.length">Brak odpowiedzi.</p>
            <article v-for="reply in threads[comment.id].items" :key="reply.id" class="reply-card">
              <div class="comment-header">
                <div class="comment-avatar">{{ getInitial(reply.user?.name) }}</div>
                <div class="comment-author"><strong>{{ reply.user?.name || 'Użytkownik' }}</strong><span class="comment-date">{{ formatDate(reply.created_at) }}</span></div>
              </div>
              <form v-if="editingId === reply.id && isOwner(reply)" class="edit-form" @submit.prevent="changeComment(reply)">
                <textarea v-model="editContent" maxlength="1000" rows="3" aria-label="Edytuj odpowiedź" :disabled="busy" />
                <span class="character-count">{{ Array.from(editContent).length }} / 1000</span>
                <div class="comment-actions"><button type="button" class="secondary-button" :disabled="busy" @click="cancelEdit">Anuluj</button><button type="submit" class="primary-button" :disabled="!canSaveEdit">Zapisz zmiany</button></div>
              </form>
              <template v-else>
                <p class="comment-content">{{ reply.content }}</p>
          <button type="button" class="like-button" :class="{ liked: reply.liked_by_me }"
            :disabled="!isLoggedIn || busy || loading" :aria-pressed="!!reply.liked_by_me"
            :title="isLoggedIn ? 'Zmień polubienie' : 'Zaloguj się, aby polubić'" @click="toggleLike(reply)">
            {{ reply.liked_by_me ? '♥' : '♡' }} {{ reply.likes_count || 0 }}
          </button>
                <div v-if="isOwner(reply)" class="comment-actions">
                  <button class="secondary-button" :disabled="busy || editingId !== null || replyingTo !== null" @click="startEdit(reply)">Edytuj</button>
                  <button class="delete-button" :disabled="busy || editingId !== null || replyingTo !== null" @click="changeComment(reply, true)">Usuń</button>
                </div>
              </template>
            </article>
            <div v-if="threads[comment.id].last > 1" class="comments-pagination">
              <button class="secondary-button" :disabled="busy || editingId !== null || threads[comment.id].page <= 1" @click="loadReplies(comment, threads[comment.id].page - 1)">Poprzednia</button>
              <span>{{ threads[comment.id].page }} / {{ threads[comment.id].last }}</span>
              <button class="secondary-button" :disabled="busy || editingId !== null || threads[comment.id].page >= threads[comment.id].last" @click="loadReplies(comment, threads[comment.id].page + 1)">Następna</button>
            </div>
          </template>
        </div>
      </article>

    </div>

    <!-- PAGINACJA -->

    <div
      v-if="lastPage > 1"
      class="comments-pagination"
    >

      <button
        class="secondary-button"
        :disabled="currentPage === 1 || loading || busy || editingId !== null || replyingTo !== null"
        @click="previousPage"
      >
        Poprzednia
      </button>

      <span>
        {{ currentPage }} / {{ lastPage }}
      </span>

      <button
        class="secondary-button"
        :disabled="currentPage === lastPage || loading || busy || editingId !== null || replyingTo !== null"
        @click="nextPage"
      >
        Nastepna
      </button>

    </div>

  </section>
</template>

<style scoped>
.game-comments {
  display: flex;
  flex-direction: column;
  gap: 20px;
  color: #f8fafc;
  width: 100%;
  min-width: 0;
}

.comments-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.comments-header h2 {
  margin: 0;
  font-size: 24px;
  font-weight: 700;
}

.comments-count {
  color: #94a3b8;
  font-size: 14px;
}

.comment-form,
.comment-card,
.login-notice,
.comments-state {
  background: #151b2b;
  border: 1px solid #263044;
  border-radius: 14px;
  padding: 20px;
}

.comment-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-user,
.comment-header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.comment-avatar {
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #8b5cf6;
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  font-weight: 700;
}

.form-user p {
  margin: 4px 0 0;
  color: #94a3b8;
  font-size: 13px;
}

.comment-form textarea,
.edit-form textarea {
  width: 100%;
  box-sizing: border-box;
  resize: vertical;
  min-height: 110px;
  padding: 14px;
  border-radius: 10px;
  border: 1px solid #374151;
  background: #111827;
  color: #f8fafc;
  font: inherit;
  line-height: 1.6;
}

.comment-form textarea:focus,
.edit-form textarea:focus {
  outline: none;
  border-color: #8b5cf6;
}

.comment-form textarea::placeholder {
  color: #94a3b8;
}

.form-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.character-count {
  color: #94a3b8;
  font-size: 13px;
}

.primary-button,
.secondary-button {
  border: none;
  border-radius: 9px;
  padding: 11px 18px;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
}

.primary-button {
  background: #8b5cf6;
  color: white;
}

.primary-button:hover:not(:disabled) {
  background: #7c3aed;
}

.secondary-button {
  background: #263044;
  color: #f8fafc;
}

.secondary-button:hover:not(:disabled) {
  background: #374151;
}

button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.login-notice,
.comments-state {
  text-align: center;
}

.login-notice h3,
.comments-state h3 {
  margin: 0 0 10px;
}

.login-notice p,
.comments-state p {
  color: #94a3b8;
  line-height: 1.6;
}

.login-button {
  display: inline-block;
  text-decoration: none;
  margin-top: 8px;
}

.comments-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.comment-author {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  overflow-wrap: anywhere;
}

.comment-date {
  color: #94a3b8;
  font-size: 12px;
}

.comment-content {
  margin: 16px 0 0;
  color: #e2e8f0;
  font-size: 15px;
  line-height: 1.7;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.comments-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
}

.comments-pagination span {
  color: #94a3b8;
  font-size: 14px;
}

.message {
  padding: 12px;
  border-radius: 8px;
  margin: 0;
  font-size: 14px;
}

.error-message {
  background: rgba(239, 68, 68, 0.1);
  color: #fca5a5;
}

.success-message {
  background: rgba(34, 197, 94, 0.1);
  color: #86efac;
}

@media (max-width: 600px) {
  .game-comments {
    gap: 14px;
  }

  .comments-header h2 {
    font-size: 20px;
  }

  .comments-count {
    font-size: 12px;
  }

  .comment-form,
  .comment-card,
  .login-notice,
  .comments-state {
    padding: 14px;
  }

  .form-footer {
    flex-direction: column;
    align-items: stretch;
  }

  .character-count {
    text-align: right;
  }

  .primary-button {
    width: 100%;
    box-sizing: border-box;
  }

  .comments-pagination {
    gap: 8px;
  }

  .secondary-button {
    padding: 9px 12px;
    font-size: 12px;
  }
}

.edit-form { display: flex; flex-direction: column; gap: 12px; margin-top: 16px; }
.comment-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; margin-top: 12px; }
.delete-button { background: #3d222b; color: #fca5a5; border: 1px solid #7f1d1d; border-radius: 9px; padding: 11px 18px; font: inherit; cursor: pointer; }
.reply-thread { margin-top: 16px; padding-left: 14px; border-left: 2px solid #8b5cf6; display: flex; flex-direction: column; gap: 12px; min-width: 0; }
.reply-card { background: #111827; border: 1px solid #263044; border-radius: 10px; padding: 14px; min-width: 0; }
.reply-card .comment-avatar { width: 32px; height: 32px; font-size: 14px; }
@media (max-width: 600px) { .reply-thread { padding-left: 8px; } .reply-card { padding: 10px; } .comments-pagination { flex-wrap: wrap; } }
.like-button { margin-top: 12px; background: #263044; color: #e2e8f0; border: 1px solid #475569; border-radius: 9px; padding: 8px 14px; font: inherit; cursor: pointer; }
.like-button.liked { color: #fb7185; border-color: #fb7185; }
</style>
