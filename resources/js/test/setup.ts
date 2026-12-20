import { afterEach } from 'vitest'

// jsdom has no matchMedia; @vueuse/core's useMediaQuery and the theme store need it.
if (!window.matchMedia) {
  window.matchMedia = (query: string) =>
    ({
      matches: false,
      media: query,
      onchange: null,
      addEventListener: () => {},
      removeEventListener: () => {},
      addListener: () => {},
      removeListener: () => {},
      dispatchEvent: () => false,
    }) as MediaQueryList
}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
})
