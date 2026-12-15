<script setup>
import Field from '../components/Field.vue'
import Icon from '../components/Icon.vue'
import Page from '../components/Page.vue'
import { usePasswordChange } from '@/js/pages/profile'

const { form, show, save, hasChanges, submit, go } = usePasswordChange()
</script>

<template>
  <Page title="Senha" subtitle="Escolha uma senha segura para proteger sua conta.">
    <section class="profile-card password-card">
      <button class="profile-back-link" type="button" @click="go('meu-perfil')"><Icon name="chevron" :size="16" /> Voltar às informações pessoais</button>
      <form class="password-form" novalidate @submit.prevent="submit()">
        <Field label="Senha atual" required :error="save.fieldErrors.value.current_password">
          <div class="input-icon">
            <Icon name="lock" :size="16" />
            <input v-model="form.current_password" class="input" :type="show.current_password ? 'text' : 'password'" autocomplete="current-password" required />
            <button type="button" class="eye" :aria-label="show.current_password ? 'Ocultar senha atual' : 'Mostrar senha atual'" @click="show.current_password = !show.current_password"><Icon name="eye" :size="16" /></button>
          </div>
        </Field>
        <Field label="Nova senha" required hint="Mínimo de 8 caracteres, com letras e números." :error="save.fieldErrors.value.password">
          <div class="input-icon">
            <Icon name="lock" :size="16" />
            <input v-model="form.password" class="input" :type="show.password ? 'text' : 'password'" autocomplete="new-password" required />
            <button type="button" class="eye" :aria-label="show.password ? 'Ocultar nova senha' : 'Mostrar nova senha'" @click="show.password = !show.password"><Icon name="eye" :size="16" /></button>
          </div>
        </Field>
        <Field label="Confirmar nova senha" required :error="save.fieldErrors.value.password_confirmation">
          <div class="input-icon">
            <Icon name="lock" :size="16" />
            <input v-model="form.password_confirmation" class="input" :type="show.password_confirmation ? 'text' : 'password'" autocomplete="new-password" required />
            <button type="button" class="eye" :aria-label="show.password_confirmation ? 'Ocultar confirmação' : 'Mostrar confirmação'" @click="show.password_confirmation = !show.password_confirmation"><Icon name="eye" :size="16" /></button>
          </div>
        </Field>
        <div class="password-actions">
          <button class="btn" type="submit" :disabled="save.pending.value || !hasChanges">{{ save.pending.value ? 'Alterando…' : 'Alterar senha' }}</button>
        </div>
      </form>
    </section>
  </Page>
</template>
