<script setup>
import Field from '../components/Field.vue'
import Icon from '../components/Icon.vue'
import LoadState from '../components/LoadState.vue'
import Page from '../components/Page.vue'
import { useProfile } from '@/js/pages/profile'

const {
  user, form, editing, request, save, savePhoto, removePhoto, fileInput, selectedPhoto,
  currentPhoto, currentPhotoFailed, hasChanges, GENDER_OPTIONS, startEditing, onPhoneInput,
  choosePhoto, cancelChanges, askRemovePhoto, markPhotoFailed, genderLabel, formatDate, go,
} = useProfile()
</script>

<template>
  <Page title="Informações pessoais" subtitle="Consulte e atualize as informações da sua conta no HackLab.">
    <LoadState :loading="request.loading.value && !request.loaded.value" :loaded="request.loaded.value" :error="request.error.value" @retry="request.load()">
      <section class="profile-card" aria-label="Dados pessoais">
        <div class="profile-photo-row">
          <div class="profile-photo-preview" aria-label="Foto do perfil">
            <img v-if="currentPhoto && !currentPhotoFailed" :src="currentPhoto" alt="Foto do perfil" crossorigin="use-credentials" @error="markPhotoFailed" />
            <Icon v-else name="user" :size="36" />
          </div>
          <div class="profile-photo-copy">
            <strong>Foto do perfil</strong>
            <span>JPG, PNG ou WebP · até 2 MB</span>
            <div class="profile-photo-actions">
              <input ref="fileInput" class="profile-file-input" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Selecionar foto do perfil" @change="choosePhoto" />
              <button class="btn ghost small" type="button" @click="fileInput?.click()"><Icon name="camera" :size="15" /> {{ selectedPhoto ? 'Escolher outra' : 'Selecionar foto' }}</button>
              <button v-if="selectedPhoto" class="btn small" type="button" :disabled="savePhoto.pending.value" @click="savePhoto.run()">{{ savePhoto.pending.value ? 'Atualizando…' : 'Atualizar foto' }}</button>
              <button v-else-if="user?.profile_photo_url" class="btn ghost small" type="button" :disabled="removePhoto.pending.value" @click="askRemovePhoto">Remover</button>
            </div>
            <p v-if="selectedPhoto" class="profile-photo-selected">{{ selectedPhoto.name }}</p>
          </div>
        </div>

        <div class="profile-rows">
          <div class="profile-row">
            <div class="profile-row-icon"><Icon name="user" /></div>
            <div class="profile-row-content">
              <label for="profile-name">Nome</label>
              <button v-if="!editing.full_name" class="profile-value" type="button" @click="startEditing('full_name')">
                <span>{{ form.full_name || 'Adicionar nome' }}</span><Icon name="edit" :size="16" />
              </button>
              <Field v-else label="Editar nome" :error="save.fieldErrors.value.full_name">
                <input id="profile-name" v-model="form.full_name" class="input" maxlength="255" autocomplete="name" />
              </Field>
            </div>
          </div>

          <div class="profile-row">
            <div class="profile-row-icon"><Icon name="users" /></div>
            <div class="profile-row-content">
              <label for="profile-gender">Gênero</label>
              <button v-if="!editing.gender" class="profile-value" type="button" @click="startEditing('gender')">
                <span>{{ genderLabel(form.gender) }}</span><Icon name="edit" :size="16" />
              </button>
              <Field v-else label="Editar gênero" :error="save.fieldErrors.value.gender">
                <select id="profile-gender" v-model="form.gender" class="input">
                  <option value="">Não informado</option>
                  <option v-for="[code, label] in GENDER_OPTIONS" :key="code" :value="code">{{ label }}</option>
                </select>
              </Field>
            </div>
          </div>

          <div class="profile-row">
            <div class="profile-row-icon"><Icon name="mail" /></div>
            <div class="profile-row-content">
              <label for="profile-email">E-mail</label>
              <button v-if="!editing.email" class="profile-value" type="button" @click="startEditing('email')">
                <span>{{ form.email }}</span><Icon name="edit" :size="16" />
              </button>
              <Field v-else label="Editar e-mail" hint="Este endereço também será usado para entrar no HackLab." :error="save.fieldErrors.value.email">
                <input id="profile-email" v-model="form.email" class="input" type="email" maxlength="255" autocomplete="email" />
              </Field>
            </div>
          </div>

          <div class="profile-row">
            <div class="profile-row-icon"><Icon name="phone" /></div>
            <div class="profile-row-content">
              <label for="profile-phone">Telefone</label>
              <button v-if="!editing.phone" class="profile-value" type="button" @click="startEditing('phone')">
                <span>{{ form.phone || 'Adicionar telefone' }}</span><Icon name="edit" :size="16" />
              </button>
              <Field v-else label="Editar telefone" :error="save.fieldErrors.value.phone">
                <input id="profile-phone" :value="form.phone" class="input" type="tel" maxlength="16" autocomplete="tel-national" placeholder="(11) 99999-9999" @input="onPhoneInput($event.target.value)" />
              </Field>
            </div>
          </div>

          <button class="profile-row profile-password-row" type="button" @click="go('senha')">
            <span class="profile-row-icon"><Icon name="lock" /></span>
            <span class="profile-row-content">
              <span class="profile-row-label">Senha</span>
              <span class="profile-password-hint">Última alteração: {{ formatDate(user?.password_changed_at) }}</span>
            </span>
            <Icon name="chevron" :size="18" />
          </button>
        </div>

        <div v-if="hasChanges" class="profile-actions">
          <button class="btn ghost" type="button" @click="cancelChanges">Cancelar</button>
          <button class="btn" type="button" :disabled="save.pending.value" @click="save.run()">{{ save.pending.value ? 'Salvando…' : 'Salvar alterações' }}</button>
        </div>
      </section>
    </LoadState>
  </Page>
</template>
