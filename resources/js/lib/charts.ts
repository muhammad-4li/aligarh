import {
  BarController, BarElement, CategoryScale, Chart, Filler, Legend, LinearScale, LineController, LineElement,
  PointElement, Tooltip,
} from 'chart.js'
import { useMutationObserver } from '@vueuse/core'
import { computed, ref } from 'vue'
import { dayjs } from './dates'

Chart.register(BarController, BarElement, CategoryScale, Filler, Legend, LinearScale, LineController, LineElement, PointElement, Tooltip)
Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif'

/** "2025-04" → "Apr". The first month of a new year shows the year too: "Jan 26". */
export function monthLabels(months: string[]): string[] {
  return months.map((month, index) => {
    const date = dayjs(`${month}-01`)
    return index > 0 && date.month() === 0 ? date.format("MMM 'YY") : date.format('MMM')
  })
}

function cssVar(name: string): string {
  return getComputedStyle(document.documentElement).getPropertyValue(name).trim()
}

/** Chart colours from the design tokens; recomputed when the theme changes. */
export function useChartTheme() {
  // The theme is a class on <html>; re-read the colours whenever it changes.
  const version = ref(0)
  useMutationObserver(document.documentElement, () => version.value++, { attributes: true, attributeFilter: ['class'] })

  return computed(() => {
    void version.value
    return {
      text: cssVar('--muted-foreground') || '#64748b',
      grid: cssVar('--border') || '#e2e8f0',
      series: [
        cssVar('--primary') || '#13497a',
        cssVar('--color-gold-500') || '#c9a13b',
        cssVar('--info') || '#0369a1',
        cssVar('--success') || '#047857',
        cssVar('--danger') || '#e11d48',
        cssVar('--warning') || '#b45309',
      ],
    }
  })
}
