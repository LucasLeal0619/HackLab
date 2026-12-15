import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { buildUrl } from '@/js/api/client'
import { useAction, useRequest } from '@/js/composables/async'
import { useUnsavedNavigation } from '@/js/composables/navigation'
import * as authApi from '@/js/services/auth'
import { auth, updateAuthenticatedUser } from '@/js/stores/auth'
import { go } from '@/js/router'
import { flash } from '@/js/stores/ui'

export const GENDER_OPTIONS = [
  ['FEMININO', 'Feminino'],
  ['MASCULINO', 'Masculino'],
  ['NAO_BINARIO', 'Não binário'],
  ['OUTRO', 'Outro'],
  ['PREFIRO_NAO_INFORMAR', 'Prefiro não informar'],
]

function maskPhone(value) {
  const digits = String(value || '').replace(/\D/g, '').slice(0, 11)
  if (digits.length < 3) return digits
  if (digits.length < 11) return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}${digits.length > 6 ? `-${digits.slice(6)}` : ''}`
  return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`
}

function profileValues(user) {
  return {
    full_name: user?.person?.full_name || '',
    email: user?.email || '',
    phone: maskPhone(user?.person?.phone || ''),
    gender: user?.person?.gender || '',
  }
}

export function useProfile() {
  const user = computed(() => auth.user)
  const form = reactive(profileValues(user.value))
  const editing = reactive({ full_name: false, email: false, phone: false, gender: false })
  const selectedPhoto = ref(null)
  const photoPreview = ref('')
  const photoFailed = ref(false)
  const fileInput = ref(null)

  function applyUser(next) {
    updateAuthenticatedUser(next)
    Object.assign(form, profileValues(next))
    Object.keys(editing).forEach((key) => { editing[key] = false })
    selectedPhoto.value = null
    clearPhotoPreview()
    if (fileInput.value) fileInput.value.value = ''
  }

  function clearPhotoPreview() {
    if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
    photoPreview.value = ''
  }

  const photoUrl = computed(() => {
    const url = user.value?.profile_photo_url
    return url ? buildUrl(url) : ''
  })
  const currentPhoto = computed(() => selectedPhoto.value ? photoPreview.value : photoUrl.value)
  const currentPhotoFailed = computed(() => selectedPhoto.value ? false : photoFailed.value)
  watch(photoUrl, () => { photoFailed.value = false })

  const request = useRequest(async () => {
    const result = await authApi.me()
    updateAuthenticatedUser(result)
    Object.assign(form, profileValues(result))
    return result
  }, { immediate: false, initial: user.value })

  onMounted(() => request.load())
  onBeforeUnmount(clearPhotoPreview)

  const hasChanges = computed(() => {
    const saved = profileValues(user.value)
    return Object.keys(saved).some((key) => form[key] !== saved[key]) || Boolean(selectedPhoto.value)
  })
  useUnsavedNavigation(() => hasChanges.value)

  function startEditing(field) {
    editing[field] = true
  }

  function onPhoneInput(value) {
    form.phone = maskPhone(value)
  }

  function choosePhoto(event) {
    const file = event.target.files?.[0]
    if (!file) return
    if (file.size > 2 * 1024 * 1024) {
      event.target.value = ''
      flash('A imagem deve ter no máximo 2 MB.', 'err')
      return
    }
    clearPhotoPreview()
    selectedPhoto.value = file
    photoPreview.value = URL.createObjectURL(file)
  }

  function cancelChanges() {
    if (hasChanges.value && !window.confirm('Descartar as alterações não salvas?')) return
    Object.assign(form, profileValues(user.value))
    Object.keys(editing).forEach((key) => { editing[key] = false })
    selectedPhoto.value = null
    clearPhotoPreview()
    if (fileInput.value) fileInput.value.value = ''
    request.load()
  }

  const save = useAction(async () => {
    const updated = await authApi.updateProfile({
      full_name: form.full_name.trim(),
      email: form.email.trim(),
      phone: form.phone.trim() || null,
      gender: form.gender || null,
    })
    applyUser(updated)
    request.data.value = updated
    return updated
  }, { success: 'Informações pessoais atualizadas.' })

  const savePhoto = useAction(async () => {
    if (!selectedPhoto.value) return undefined
    const updated = await authApi.uploadProfilePhoto(selectedPhoto.value)
    updateAuthenticatedUser(updated)
    request.data.value = updated
    selectedPhoto.value = null
    clearPhotoPreview()
    if (fileInput.value) fileInput.value.value = ''
    photoFailed.value = false
    return updated
  }, { success: 'Foto do perfil atualizada.' })

  const removePhoto = useAction(async () => {
    const updated = await authApi.removeProfilePhoto()
    updateAuthenticatedUser(updated)
    request.data.value = updated
    selectedPhoto.value = null
    clearPhotoPreview()
    if (fileInput.value) fileInput.value.value = ''
    photoFailed.value = false
    return updated
  }, { success: 'Foto do perfil removida.' })

  function askRemovePhoto() {
    if (window.confirm('Deseja remover sua foto do perfil?')) removePhoto.run()
  }

  function markPhotoFailed() {
    photoFailed.value = true
  }

  function genderLabel(value) {
    return GENDER_OPTIONS.find(([code]) => code === value)?.[1] || 'Não informado'
  }

  function formatDate(value) {
    if (!value) return 'Informação indisponível'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? 'Informação indisponível' : new Intl.DateTimeFormat('pt-BR', { dateStyle: 'long' }).format(date)
  }

  return {
    user, form, editing, request, save, savePhoto, removePhoto, fileInput, selectedPhoto,
    currentPhoto, currentPhotoFailed, hasChanges, GENDER_OPTIONS, photoFailed,
    startEditing, onPhoneInput, choosePhoto, cancelChanges, askRemovePhoto, markPhotoFailed,
    genderLabel, formatDate, go,
  }
}

export function usePasswordChange() {
  const form = reactive({ current_password: '', password: '', password_confirmation: '' })
  const show = reactive({ current_password: false, password: false, password_confirmation: false })
  const save = useAction(async () => {
    const updated = await authApi.changePassword(form)
    updateAuthenticatedUser(updated)
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
    return true
  }, { success: 'Senha alterada com sucesso.' })

  function submit() {
    if (form.password !== form.password_confirmation) {
      save.fieldErrors.value = { password_confirmation: 'A confirmação deve ser igual à nova senha.' }
      return
    }
    save.run()
  }

  const hasChanges = computed(() => Boolean(form.current_password || form.password || form.password_confirmation))
  useUnsavedNavigation(() => hasChanges.value)

  return { form, show, save, hasChanges, submit, go }
}
