import { ref, watch } from 'vue'

type Theme = 'light' | 'dark'

const STORAGE_KEY = 'taskisely.theme'

const initial: Theme = document.documentElement.classList.contains('dark') ? 'dark' : 'light'
const theme = ref<Theme>(initial)

watch(theme, (value) => {
  document.documentElement.classList.toggle('dark', value === 'dark')
  localStorage.setItem(STORAGE_KEY, value)
})

export function useTheme() {
  return {
    theme,
    toggle: () => (theme.value = theme.value === 'dark' ? 'light' : 'dark'),
  }
}
