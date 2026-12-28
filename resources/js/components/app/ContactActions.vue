<script setup lang="ts">
import { Copy, Mail, MessageCircle, Phone } from '@lucide/vue'
import { computed } from 'vue'
import { toast } from 'vue-sonner'
import { buttonVariants } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { cleanPhone, formatPhone, whatsappLink } from '@/lib/contact'

/** One-tap ways to reach someone: call, WhatsApp, email and copy the number. Only what they have shows. */
const props = defineProps<{ name: string; phone?: string | null; email?: string | null; size?: 'sm' | 'md' }>()
const whatsapp = computed(() => whatsappLink(props.phone))
const iconClass = computed(() => cn(buttonVariants({ variant: 'ghost', size: props.size === 'md' ? 'icon' : 'icon-sm' }), 'text-muted-foreground hover:text-foreground'))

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
  <div v-if="phone || email" class="flex items-center gap-0.5 print:hidden">
    <a v-if="phone" :title="`Call ${formatPhone(phone)}`" :href="`tel:${cleanPhone(phone)}`" :class="iconClass" :aria-label="`Call ${name}`"><Phone aria-hidden="true" /></a>
    <a v-if="whatsapp" title="WhatsApp" :href="whatsapp" target="_blank" rel="noopener noreferrer" :class="iconClass" :aria-label="`WhatsApp ${name}`"><MessageCircle aria-hidden="true" /></a>
    <a v-if="email" :title="`Email ${email}`" :href="`mailto:${email}`" :class="iconClass" :aria-label="`Email ${name}`"><Mail aria-hidden="true" /></a>
    <button v-if="phone" title="Copy the number" type="button" :class="iconClass" :aria-label="`Copy ${name}'s number`" @click="copy"><Copy aria-hidden="true" /></button>
  </div>
</template>
