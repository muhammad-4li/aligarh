<script setup lang="ts">
import { computed } from 'vue'

/** Results from exam to exam, 0 to 100, beside the class average. */
const props = defineProps<{ points: Array<{ label: string; value: number | null; average?: number | null }>; name: string }>()
const WIDTH = 360
const HEIGHT = 130
const LEFT = 30
const RIGHT = 34
const TOP = 14
const BOTTOM = 8
const x = (index: number) => (props.points.length < 2 ? (LEFT + WIDTH - RIGHT) / 2 : LEFT + ((WIDTH - LEFT - RIGHT) * index) / (props.points.length - 1))
const y = (value: number) => TOP + (HEIGHT - TOP - BOTTOM) * (1 - value / 100)
type Key = 'value' | 'average'
const dots = (key: Key) => props.points.map((point, index) => ({ index, value: point[key] ?? null })).filter((dot): dot is { index: number; value: number } => dot.value !== null)
const path = (key: Key) => dots(key).map((dot, i) => `${i ? 'L' : 'M'}${x(dot.index).toFixed(1)} ${y(dot.value).toFixed(1)}`).join(' ')
const student = computed(() => dots('value'))
const average = computed(() => dots('average'))
const summary = computed(() => `${props.name}: ${props.points.map((point) => `${point.label} ${point.value === null ? 'absent' : `${Math.round(point.value)}%`}`).join(', ')}`)
</script>

<template>
  <figure>
    <svg :viewBox="`0 0 ${WIDTH} ${HEIGHT}`" class="w-full overflow-visible" role="img" :aria-label="summary">
      <g v-for="tick in [0, 50, 100]" :key="tick">
        <line :x1="LEFT" :x2="WIDTH - RIGHT" :y1="y(tick)" :y2="y(tick)" class="stroke-border" stroke-width="1" />
        <text :x="LEFT - 6" :y="y(tick) + 3.5" text-anchor="end" class="fill-muted-foreground text-[10px]">{{ tick }}</text>
      </g>
      <path v-if="average.length > 1" :d="path('average')" fill="none" class="stroke-muted-foreground" stroke-width="1.5" stroke-dasharray="6 4" />
      <circle v-for="dot in average.length === 1 ? average : []" :key="`a${dot.index}`" :cx="x(dot.index)" :cy="y(dot.value)" r="3" class="fill-muted-foreground" />
      <path :d="path('value')" fill="none" class="stroke-primary" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
      <g v-for="dot in student" :key="dot.index">
        <circle :cx="x(dot.index)" :cy="y(dot.value)" r="4.5" class="fill-primary stroke-card" stroke-width="2"><title>{{ points[dot.index]!.label }}: {{ Math.round(dot.value) }}%</title></circle>
        <text :x="x(dot.index)" :y="y(dot.value) + (dot.value > (points[dot.index]!.average ?? 0) || dot.value < 12 ? -9 : 17)" text-anchor="middle" class="fill-foreground text-[11px] font-semibold">{{ Math.round(dot.value) }}%</text>
      </g>
    </svg>
    <ol class="flex text-center text-xs text-muted-foreground" :class="points.length > 1 ? 'justify-between' : 'justify-center'" aria-hidden="true">
      <li v-for="(point, index) in points" :key="index" class="min-w-0 flex-1 px-1 leading-tight" :class="points.length > 1 && (index === 0 ? 'text-left' : index === points.length - 1 ? 'text-right' : '')">{{ point.label }}</li>
    </ol>
    <figcaption v-if="average.length" class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
      <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-4 bg-primary" aria-hidden="true" />{{ name }}</span>
      <span class="inline-flex items-center gap-1.5"><span class="w-4 border-t-2 border-dashed border-muted-foreground" aria-hidden="true" />Class average</span>
    </figcaption>
  </figure>
</template>
