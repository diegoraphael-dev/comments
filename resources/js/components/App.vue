
<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from 'vue';
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap/dist/js/bootstrap.bundle.min.js' // Opcional, para outros componentes
import axios from 'axios';

const user = ref(null);
const comments = ref([]);
const loading = ref(false);
const error = ref('');
const success = ref('');
const commentTextarea = ref(null);
let commentsRefreshInterval = null;

const view = ref('login');

async function focusCommentTextarea() {

    if (commentTextarea.value) {
        commentTextarea.value.focus();
    }
}

const loginForm = ref({
    email: '',
    password: '',
    remember: true
});

const registerForm = ref({
    name: '',
    email: '',
    password: '',
    password_confirmation: ''
});

const commentBody = ref('');

const isAuthenticated = computed(() => !!user.value);

function messageFrom(errorResponse) {
    const data = errorResponse?.response?.data;

    if (data?.errors) {
        return Object.values(data.errors).flat().join(' ');
    }

    return data?.message || 'Ocorreu um erro. Tente novamente.';
}

async function loadComments(silent = false) {
    try {
        if (!silent) {
            loading.value = true;
            error.value = '';
        }

        const response = await axios.get('/comments');

        comments.value = Array.isArray(response.data)
            ? response.data
            : response.data.comments ?? response.data.data ?? [];

    } catch (err) {
        console.error('Erro ao carregar comentários:', err.response?.data || err);

        if (!silent) {
            error.value = 'Erro ao carregar comentários.';
        }
    } finally {
        if (!silent) {
            loading.value = false;
        }
    }
}

async function checkSession() {
    try {
        const { data } = await axios.get('/me');

        user.value = data.user;
        view.value = 'comments';

        await loadComments();

    } catch (e) {
        user.value = null;
        comments.value = [];
        view.value = 'login';
    }
}

async function login() {
    error.value = '';

    try {
        const { data } = await axios.post('/login', loginForm.value);

        user.value = data.user;
        view.value = 'comments';

        await loadComments();

    } catch (e) {
        error.value = messageFrom(e);
    }
}

async function register() {
    error.value = '';

    try {
        const { data } = await axios.post('/register', registerForm.value);

        user.value = data.user;
        view.value = 'comments';

        await loadComments();

    } catch (e) {
        error.value = messageFrom(e);
    }
}

async function logout() {
    try {
        await axios.post('/logout');
    } finally {
        user.value = null;
        comments.value = [];
        commentBody.value = '';
        view.value = 'login';
    }
}

async function addComment() {
    const body = commentBody.value.trim();

    if (!body) {
        error.value = 'Digite um comentário.';
        return;
    }

    try {
        error.value = '';
        success.value = '';

        const response = await axios.post('/comments', {
            body: body
        });

        commentBody.value = '';

        await loadComments(true);
        success.value = 'Comentário adicionado com sucesso!';

        setTimeout(() => {
            success.value = '';
        }, 3000);

        await focusCommentTextarea();

    } catch (err) {
        console.error('Erro ao adicionar comentário:', err.response?.data || err);

        error.value =
            err.response?.data?.message ||
            'Não foi possível adicionar o comentário.';
    }
}

function formatDate(date) {
    if (!date) return '';

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(new Date(date));
}

// Inicialização
onMounted(async () => {
    await checkSession();

    if (user.value) {
        await focusCommentTextarea();
    }

    commentsRefreshInterval = setInterval(async () => {
        if (user.value) {
            console.log('Atualizando comentários...');
            await loadComments(true);
        }
    }, 10000);
});

// Limpa o intervalo quando o componente for desmontado
onBeforeUnmount(() => {
    if (commentsRefreshInterval) {
        clearInterval(commentsRefreshInterval);
    }
});
</script>


<template>
    <div class="app-background min-vh-100">

        <!-- CABEÇALHO -->

<nav class="navbar app-navbar">
    <div class="container app-navbar-inner">

        <a href="/" class="navbar-brand app-brand">
            <i class="bi bi-chat-square-text-fill"></i>
            <span>Comentários</span>

            <span class="comments-counter">
                {{ comments.length }}
            </span>
        </a>

        <div class="app-user-area" v-if="user">
            <div class="user-avatar">
                {{ user.name?.charAt(0).toUpperCase() }}
            </div>

            <div class="user-info">
                <span class="user-name">{{ user.name }}</span>
                <small>Conectado</small>
            </div>

            <button
                class="btn btn-outline-danger btn-sm btn-logout"
                @click="logout"
                title="Sair"
            >
                <i class="bi bi-box-arrow-right"></i>
                <span>Sair</span>
            </button>
        </div>

    </div>
</nav>

        <main class="container pt-2 pb-4">

            <!-- MENSAGENS -->
            <div v-if="error" class="alert alert-danger alert-dismissible fade show">
                {{ error }}
                <button type="button" class="btn-close" @click="error = ''"></button>
            </div>

            <div v-if="success" class="alert alert-success alert-dismissible fade show">
                {{ success }}
                <button type="button" class="btn-close" @click="success = ''"></button>
            </div>

            <!-- LOGIN -->
            <div v-if="!isAuthenticated && view === 'login'" class="auth-wrapper">
                <div class="card auth-card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">
                            <div class="auth-icon">
                                <i class="bi bi-chat-dots"></i>
                            </div>

                            <h3 class="fw-bold mt-3">Bem-vindo!</h3>
                            <p class="text-muted">
                                Entre para participar da conversa.
                            </p>
                        </div>

                        <form @submit.prevent="login">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">E-mail</label>
                                <input
                                    v-model="loginForm.email"
                                    type="email"
                                    class="form-control form-control-lg"
                                    placeholder="seu@email.com"
                                    required
                                >
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Senha</label>
                                <input
                                    v-model="loginForm.password"
                                    type="password"
                                    class="form-control form-control-lg"
                                    placeholder="Sua senha"
                                    required
                                >
                            </div>

                            <button class="btn btn-primary btn-lg w-100">
                                Entrar
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <span class="text-muted">Ainda não tem conta?</span>
                            <button
                                class="btn btn-link fw-semibold text-decoration-none"
                                @click="view = 'register'"
                            >
                                Cadastre-se
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CADASTRO -->
            <div v-if="!isAuthenticated && view === 'register'" class="auth-wrapper">
                <div class="card auth-card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">
                            <div class="auth-icon">
                                <i class="bi bi-person-plus"></i>
                            </div>

                            <h3 class="fw-bold mt-3">Criar conta</h3>
                            <p class="text-muted">
                                Cadastre-se para participar.
                            </p>
                        </div>

                        <form @submit.prevent="register">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nome</label>
                                <input
                                    v-model="registerForm.name"
                                    class="form-control form-control-lg"
                                    placeholder="Seu nome"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">E-mail</label>
                                <input
                                    v-model="registerForm.email"
                                    type="email"
                                    class="form-control form-control-lg"
                                    placeholder="seu@email.com"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Senha</label>
                                <input
                                    v-model="registerForm.password"
                                    type="password"
                                    class="form-control form-control-lg"
                                    placeholder="Sua senha"
                                    required
                                >
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">
                                    Confirmar senha
                                </label>
                                <input
                                    v-model="registerForm.password_confirmation"
                                    type="password"
                                    class="form-control form-control-lg"
                                    placeholder="Repita sua senha"
                                    required
                                >
                            </div>

                            <button class="btn btn-primary btn-lg w-100">
                                Criar minha conta
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <button
                                class="btn btn-link text-decoration-none"
                                @click="view = 'login'"
                            >
                                Voltar para login
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ÁREA DE COMENTÁRIOS -->
            <div v-if="isAuthenticated" class="comments-wrapper">
              <div class="comments-section">

                  <div class="comments-header">
                      <div>
                          <h5>Compartilhe suas ideias</h5>
                      </div>
                  </div>

                  <div class="comment-form">
                      <textarea
                          ref="commentTextarea"
                          v-model="commentBody"
                          class="form-control"
                          placeholder="Escreva seu comentário..."
                          rows="2"
                          @keydown.enter.exact.prevent="addComment"
                      ></textarea>

                      <div class="comment-form-footer">
                          <small>Pressione Enter para enviar</small>

                          <button
                              class="btn btn-primary btn-sm"
                              @click="addComment"
                              :disabled="!commentBody.trim()"
                          >
                              Enviar
                          </button>
                      </div>
                  </div>

                  <div class="comments-list">

                      <div
                          v-for="comment in comments"
                          :key="comment.id"
                          class="comment-item"
                      >
                          <div class="comment-avatar">
                              {{ comment.user?.name?.charAt(0).toUpperCase() || 'U' }}
                          </div>

                          <div class="comment-content">

                              <strong>
                                  {{ comment.user?.name || 'Usuário' }}
                              </strong>

                              <small class="comment-date">
                                  {{ formatDate(comment.created_at) }}
                              </small>

                              <div class="comment-text">
                                  {{ comment.body }}
                              </div>

                          </div>
                      </div>

                      <div v-if="comments.length === 0" class="empty-comments">
                          Nenhum comentário publicado ainda.
                      </div>

                  </div>

              </div>

            </div>

        </main>

        <footer class="text-center py-4 text-muted small">
            Sistema de Comentários
        </footer>

    </div>
</template>


<style>

/* =========================================
   ESTILO GERAL
========================================= */

.app-background {
    background: #f4f6fb;
    color: #263247;
    min-height: 100vh;
}


/* =========================================
   CABEÇALHO / NAVBAR
========================================= */

.app-navbar {
    background: #ffffff;
    border-bottom: 1px solid #e9ecef;
    padding: 8px 0;
    min-height: 56px;
}

.app-navbar-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.app-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #212529;
}

.app-brand i {
    color: #0d6efd;
    font-size: 20px;
}

.app-user-area {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e7f1ff;
    color: #0d6efd;
    font-size: 14px;
    font-weight: 700;
}

.user-info {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}

.user-name {
    font-size: 13px;
    font-weight: 600;
    color: #343a40;
}

.user-info small {
    font-size: 11px;
    color: #6c757d;
}

.btn-logout {
    font-size: 12px;
    padding: 5px 10px;
    border-radius: 6px;
}

@media (max-width: 576px) {
    .app-brand {
        font-size: 15px;
    }

    .user-info {
        display: none;
    }

    .app-user-area {
        gap: 7px;
    }
}

/* =========================================
   LOGIN E CADASTRO
========================================= */

.auth-wrapper {
    max-width: 460px;
    margin: 30px auto;
}

.auth-card {
    border-radius: 18px;
}

.auth-icon {
    width: 70px;
    height: 70px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: #e8efff;
    color: #3568b8;
    font-size: 30px;
}


/* =========================================
   CAMPOS DE FORMULÁRIO
========================================= */

.form-control {
    border-color: #e0e5ef;
    border-radius: 9px;
}

.form-control:focus {
    border-color: #5687d8;
    box-shadow: 0 0 0 3px rgba(53, 104, 184, .12);
}


/* ÁREA DE COMENTÁRIOS */

.comments-section {
    max-width: 850px;
    margin: 20px auto;
    padding: 20px;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
}

.comments-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.comments-header h5 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
}

.comments-counter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 26px;
    height: 26px;
    padding: 0 8px;
    border-radius: 20px;
    background: #0d6efd;
    color: white;
    font-size: 12px;
    font-weight: 700;
}

.comment-form {
    padding: 12px;
    background: #f8f9fa;
    border-radius: 9px;
    margin-bottom: 16px;
}

.comment-form textarea {
    resize: vertical;
    min-height: 55px;
    font-size: 13px;
}

.comment-form-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 8px;
}

.comments-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.comment-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    width: 100%;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.comment-avatar {
    flex-shrink: 0;
    width: 34px;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e7f1ff;
    color: #0d6efd;
    font-size: 13px;
    font-weight: 700;
}

.comment-content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.comment-content strong {
    font-size: 13px;
    color: #343a40;
}

.comment-date {
    margin-top: 2px;
    font-size: 11px;
    color: #8a929a;
}

.comment-text {
    display: block;
    width: 100%;
    margin-top: 8px;
    color: #495057;
    font-size: 13px;
    line-height: 1.5;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.empty-comments {
    padding: 20px;
    text-align: center;
    color: #8a929a;
    font-size: 13px;
}

@media (max-width: 576px) {
    .comments-section {
        margin: 12px auto;
        padding: 14px;
    }
}

/* =========================================
   CARDS DE COMENTÁRIOS
========================================= */

.comment-card {
    transition: transform .2s ease, box-shadow .2s ease;
}

.comment-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(30, 50, 90, .08) !important;
}

.comment-avatar {
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e8efff;
    color: #3568b8;
    font-size: 18px;
    font-weight: 700;
    flex-shrink: 0;
}

.comment-content {
    color: #4a5568;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}


/* =========================================
   ESTADO SEM COMENTÁRIOS
========================================= */

.empty-state {
    text-align: center;
    padding: 55px 20px;
    background: #fff;
    border-radius: 14px;
}

.empty-state > i {
    font-size: 42px;
    color: #9aafd2;
}


/* =========================================
   BOTÕES
========================================= */

.btn-primary {
    background: #3568b8;
    border-color: #3568b8;
    border-radius: 9px;
}

.btn-primary:hover {
    background: #284f91;
    border-color: #284f91;
}


/* =========================================
   RODAPÉ
========================================= */

footer {
    color: #8490a5 !important;
}


/* =========================================
   RESPONSIVIDADE
========================================= */

@media (max-width: 576px) {

    .app-navbar {
        padding: 14px 0;
    }

    .app-navbar-inner {
        gap: 10px;
    }

    .app-navbar .navbar-brand {
        font-size: 17px;
    }

    .app-user-area {
        gap: 8px;
    }

    .user-info {
        display: none;
    }

    .user-avatar {
        width: 36px;
        height: 36px;
    }

    main.container {
        padding-top: 25px !important;
    }

    .comment-form-card .card-body,
    .comment-card .card-body {
        padding: 18px !important;
    }
}

.comments-counter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 24px;
    padding: 0 8px;
    border-radius: 50px;
    background-color: #0d6efd;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    line-height: 1;
}

.comments-section {
    max-width: 850px;
    margin: 20px auto;
    padding: 20px;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
}

.comments-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.comments-header h5 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
}

.comments-header small {
    color: #6c757d;
    font-size: 12px;
}

.comments-counter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 26px;
    height: 26px;
    padding: 0 8px;
    border-radius: 20px;
    background: #0d6efd;
    color: white;
    font-size: 12px;
    font-weight: 700;
}

.comment-form {
    padding: 12px;
    background: #f8f9fa;
    border-radius: 9px;
    margin-bottom: 16px;
}

.comment-form textarea {
    resize: vertical;
    min-height: 55px;
    font-size: 13px;
    border-color: #dee2e6;
}

.comment-form-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 8px;
}

.comment-form-footer small {
    color: #6c757d;
    font-size: 11px;
}

.comments-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.comment-avatar {
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e7f1ff;
    color: #0d6efd;
    font-size: 13px;
    font-weight: 700;
}

.comment-content strong {
    font-size: 13px;
}

.comment-content p {
    margin: 3px 0 0;
    color: #495057;
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

@media (max-width: 576px) {
    .comments-section {
        margin: 12px auto;
        padding: 14px;
    }
}

.comment-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 5px;
}

.comment-meta strong {
    font-size: 13px;
    color: #343a40;
}

.comment-meta small {
    font-size: 11px;
    color: #8a929a;
}

.comment-content p {
    margin-top: 5px;
}

.comment-author {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.comment-author strong {
    font-size: 13px;
    color: #343a40;
}

.comment-author small {
    font-size: 11px;
    color: #8a929a;
}

.comment-content {
    flex: 1;
    min-width: 0;
}

.comment-author {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 2px;
}

.comment-author strong {
    font-size: 13px;
    color: #343a40;
}

.comment-author small {
    font-size: 11px;
    color: #8a929a;
}

.comment-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    width: 100%;
}

.comment-content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.comment-date {
    font-size: 11px;
    color: #8a929a;
    margin-top: 2px;
}

.comment-text {
    display: block;
    width: 100%;
    margin-top: 8px;
    font-size: 13px;
    line-height: 1.5;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    word-break: normal;
}

.comments-wrapper {
    max-width: 850px;
    margin: -50px auto 0;
}
</style>
