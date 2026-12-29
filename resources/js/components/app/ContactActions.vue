<script setup lang="ts">
import { Copy, Mail, MessageCircle, Phone } from '@lucide/vue'
import { computed, type Component } from 'vue'
import { toast } from 'vue-sonner'
import { buttonVariants } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { formatPhone } from '@/lib/contact'
import { reach, type Reach } from '@/lib/reach'

/**
 * One-tap ways to reach someone: call, WhatsApp, email and copy the number. All four always show, so they
 * line up from row to row: usable ones work, ones with nothing saved are faded, and a number or email that
 * cannot be right is yellow and says why when tapped.
 */
const props = defineProps<{ name: string; phone?: string | null; email?: string | null; size?: 'sm' | 'md' }>()
const base = computed(() => buttonVariants({ variant: 'ghost', size: props.size === 'md' ? 'icon' : 'icon-sm' }))
const readyClass = computed(() => cn(base.value, 'text-muted-foreground hover:text-foreground'))
const wrongClass = computed(() => cn(base.value, 'text-warning hover:bg-warning-soft'))
const missingClass = computed(() => cn(base.value, 'cursor-not-allowed text-muted-foreground opacity-35 hover:bg-transparent'))

const links = computed<Array<{ key: string; icon: Component; label: string; title: string; to: Reach; newTab?: boolean }>>(() => [
  { key: 'call', icon: Phone, label: `Call ${props.name}`, title: `Call ${formatPhone(props.phone)}`, to: reach('phone', props.phone) },
  { key: 'whatsapp', icon: MessageCircle, label: `WhatsApp ${props.name}`, title: 'WhatsApp', to: reach('whatsapp', props.phone), newTab: true },
  { key: 'email', icon: Mail, label: `Email ${props.name}`, title: `Email ${props.email}`, to: reach('email', props.email) },
])
const hasPhone = computed(() => !!props.phone?.trim())

async function copy(): Promise<void> {
  try {
    await navigator.clipboard.writeText(formatPhone(props.phone))
    toast.success(`${props.name}'s number is copied.`)
  } catch {
    toast.error('The number could not be copied. Select it and copy it instead.')
  }
}
</script>

<template>
  <div class="flex items-center gap-0.5 print:hidden">
    <template v-for="link in links" :key="link.key">
      <a
        v-if="link.to.state === 'ready'"
        :href="link.to.href" :target="link.newTab ? '_blank' : undefined" :rel="link.newTab ? 'noopener noreferrer' : undefined"
        :title="link.title" :aria-label="link.label" :class="readyClass"
      ><component :is="link.icon" aria-hidden="true" /></a>
      <button
        v-else-if="link.to.state === 'wrong'"
        type="button" :title="link.to.reason" :aria-label="`${link.label}: ${link.to.reason}`" :class="wrongClass"
        @click="toast.warning(link.to.reason)"
      ><component :is="link.icon" aria-hidden="true" /></button>
      <span v-else role="img" :title="link.to.reason" :aria-label="`${link.label}: ${link.to.reason}`" :class="missingClass"><component :is="link.icon" aria-hidden="true" /></span>
    </template>
    <button v-if="hasPhone" title="Copy the number" type="button" :class="readyClass" :aria-label="`Copy ${name}'s number`" @click="copy"><Copy aria-hidden="true" /></button>
    <span v-else role="img" title="No phone number to copy." :aria-label="`Copy ${name}'s number: no phone number saved.`" :class="missingClass"><Copy aria-hidden="true" /></span>
  </div>
</template>
