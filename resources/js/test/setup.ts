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

// jsdom has no layout, so no scrollIntoView; the lists of choices scroll to the chosen one when they open.
window.HTMLElement.prototype.scrollIntoView ??= () => {}

afterEach(() => {
  document.body.innerHTML = ''
  localStorage.clear()
})
