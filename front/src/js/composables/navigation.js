import { onBeforeUnmount, onMounted } from 'vue'
import { registerNavigationGuard, replace } from '@/js/router'

export function useUnsavedNavigation(isDirty, message = 'Há alterações não salvas. Deseja descartá-las?') {
  let lastHash = window.location.hash
  let unregister = () => {}

  function confirmNavigation(path) {
    if (`#${path}` === window.location.hash || !isDirty()) return true
    if (!window.confirm(message)) return false
    lastHash = `#${path}`
    return true
  }

  function onHashChange() {
    const currentHash = window.location.hash
    if (currentHash === lastHash) return
    if (isDirty() && !window.confirm(message)) {
      replace(lastHash.replace(/^#\/?/, ''))
      return
    }
    lastHash = currentHash
  }

  function onBeforeUnload(event) {
    if (!isDirty()) return
    event.preventDefault()
    event.returnValue = ''
  }

  onMounted(() => {
    lastHash = window.location.hash
    unregister = registerNavigationGuard(confirmNavigation)
    window.addEventListener('hashchange', onHashChange)
    window.addEventListener('beforeunload', onBeforeUnload)
  })

  onBeforeUnmount(() => {
    unregister()
    window.removeEventListener('hashchange', onHashChange)
    window.removeEventListener('beforeunload', onBeforeUnload)
  })
}
