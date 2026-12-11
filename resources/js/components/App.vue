<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';

const user = ref(null);
const comments = ref([]);
const loading = ref(false);
const error = ref('');
const success = ref('');
const view = ref('login');
const loginForm = ref({ email: '', password: '', remember: true });
const registerForm = ref({ name: '', email: '', password: '', password_confirmation: '' });
const commentBody = ref('');

const isAuthenticated = computed(() => !!user.value);

function messageFrom(errorResponse) {
    const data = errorResponse?.response?.data;
    if (data?.errors) return Object.values(data.errors).flat().join(' ');
    return data?.message || 'Ocorreu um erro. Tente novamente.';
}

async function loadComments() {
    loading.value = true;
    try {
        const { data } = await axios.get('/comments');
        comments.value = data.comments;
    } catch (e) {
        error.value = messageFrom(e);
    } finally {
        loading.value = false;
    }
}

async function checkSession() {
    try {
        const { data } = await axios.get('/me');
        user.value = data.user;
        await loadComments();
    } catch {
        user.value = null;
    }
}

async function login() {
    error.value = '';
    try {
        const { data } = await axios.post('/login', loginForm.value);
        user.value = data.user;
        await loadComments();
    } catch (e) { error.value = messageFrom(e); }
}

async function register() {
    error.value = '';
    try {
        const { data } = await axios.post('/register', registerForm.value);
        user.value = data.user;
        await loadComments();
    } catch (e) { error.value = messageFrom(e); }
}

async function logout() {
    await axios.post('/logout');
    user.value = null;
    comments.value = [];
    commentBody.value = '';
    view.value = 'login';
}

async function addComment() {
    error.value = '';
    success.value = '';
    try {
        const { data } = await axios.post('/comments', { body: commentBody.value });
        comments.value.unshift(data.comment);
        commentBody.value = '';
        success.value = 'Comentário publicado com sucesso.';
    } catch (e) { error.value = messageFrom(e); }
}

function formatDate(date) {
    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short', timeStyle: 'short'
    }).format(new Date(date));
}

onMounted(checkSession);
</script>

<template>
  <div class="page">
    <header class="topbar">
      <a class="brand" href="/">💬 Comentários</a>
      <nav v-if="isAuthenticated" class="nav">
        <a href="#comentarios">Todos os comentários</a>
        <a href="#novo-comentario">Adicionar comentário</a>
        <span class="welcome">Olá, {{ user.name }}</span>
        <button class="btn btn-outline btn-small" @click="logout">Sair</button>
      </nav>
    </header>

    <main class="container">
      <section v-if="!isAuthenticated" class="auth-card">
        <h1>{{ view === 'login' ? 'Entrar' : 'Criar conta' }}</h1>
        <p class="muted">Acesse para visualizar e publicar comentários.</p>
        <form v-if="view === 'login'" @submit.prevent="login">
          <label>E-mail</label>
          <input v-model.trim="loginForm.email" type="email" required autocomplete="email">
          <label>Senha</label>
          <input v-model="loginForm.password" type="password" required autocomplete="current-password">
          <label class="check"><input v-model="loginForm.remember" type="checkbox"> Manter conectado</label>
          <button class="btn" type="submit">Entrar</button>
          <p class="switch">Ainda não tem conta? <a href="#" @click.prevent="view='register'">Cadastre-se</a></p>
        </form>
        <form v-else @submit.prevent="register">
          <label>Nome</label>
          <input v-model.trim="registerForm.name" required maxlength="120" autocomplete="name">
          <label>E-mail</label>
          <input v-model.trim="registerForm.email" type="email" required autocomplete="email">
          <label>Senha (mínimo 8 caracteres)</label>
          <input v-model="registerForm.password" type="password" minlength="8" required autocomplete="new-password">
          <label>Confirme a senha</label>
          <input v-model="registerForm.password_confirmation" type="password" minlength="8" required autocomplete="new-password">
          <button class="btn" type="submit">Criar conta</button>
          <p class="switch">Já tem conta? <a href="#" @click.prevent="view='login'">Entrar</a></p>
        </form>
        <p v-if="error" class="alert error">{{ error }}</p>
      </section>

      <template v-else>
        <section class="hero">
          <div>
            <p class="eyebrow">COMUNIDADE</p>
            <h1>Comentários</h1>
            <p class="muted">Veja o que todos estão compartilhando.</p>
          </div>
          <span class="count">{{ comments.length }} comentário(s)</span>
        </section>

        <section id="novo-comentario" class="panel">
          <h2>Adicionar comentário</h2>
          <form @submit.prevent="addComment">
            <textarea v-model="commentBody" rows="4" maxlength="2000"
              placeholder="Escreva seu comentário..." required minlength="2"></textarea>
            <div class="form-footer">
              <small class="muted">{{ commentBody.length }}/2000 caracteres</small>
              <button class="btn" type="submit" :disabled="commentBody.trim().length < 2">Publicar comentário</button>
            </div>
          </form>
          <p v-if="success" class="alert success">{{ success }}</p>
          <p v-if="error" class="alert error">{{ error }}</p>
        </section>

        <section id="comentarios" class="comments-section">
          <div class="section-heading">
            <h2>Todos os comentários</h2>
            <button class="btn btn-outline btn-small" @click="loadComments">Atualizar</button>
          </div>
          <p v-if="loading" class="muted">Carregando comentários...</p>
          <div v-else-if="comments.length === 0" class="empty">
            <span>💭</span>
            <h3>Nenhum comentário ainda</h3>
            <p class="muted">Seja a primeira pessoa a compartilhar uma ideia.</p>
          </div>
          <article v-for="comment in comments" :key="comment.id" class="comment">
            <div class="avatar">{{ comment.user.name.charAt(0).toUpperCase() }}</div>
            <div class="comment-content">
              <div class="comment-meta">
                <strong>{{ comment.user.name }}</strong>
                <time>{{ formatDate(comment.created_at) }}</time>
              </div>
              <p>{{ comment.body }}</p>
            </div>
          </article>
        </section>
      </template>
    </main>
    <footer>Aplicação de comentários · Laravel 13 + Vue 3</footer>
  </div>
</template>
