<script setup lang="ts">
import JsBarcode from 'jsbarcode'
import QrcodeVue from 'qrcode.vue'
import { onMounted, ref, watch } from 'vue'
import { formatPhone } from '@/lib/contact'
import { formatDate } from '@/lib/dates'
import type { IdCard } from '../types'
import StudentAvatar from './StudentAvatar.vue'

/** Front and back of a student ID card, the size of a bank card (85.6 × 54 mm). */
const props = defineProps<{ card: IdCard }>()
const barcode = ref<SVGSVGElement | null>(null)

function drawBarcode(): void {
  if (!barcode.value || !props.card.student.gr_no) return
  try {
    JsBarcode(barcode.value, props.card.student.gr_no, { format: 'CODE128', height: 28, width: 1.4, displayValue: false, margin: 0 })
  } catch {
    // A GR number the barcode cannot hold just leaves the space empty.
  }
}
onMounted(drawBarcode)
watch(() => props.card.student.gr_no, drawBarcode)

const school = () => props.card.school.name ?? 'School'
const where = () => [props.card.student.class, props.card.student.section].filter(Boolean).join(' ')
</script>

<template>
  <div class="id-cards flex flex-wrap gap-6">
    <!-- Front -->
    <section class="id-card" aria-label="Front of the ID card">
      <header class="flex items-center gap-2 bg-navy-900 px-3 py-2 text-white">
        <img v-if="card.school.logo_url" :src="card.school.logo_url" alt="" class="size-8 rounded bg-white object-contain p-0.5" />
        <div class="min-w-0">
          <p class="truncate text-[11px] leading-tight font-semibold">{{ school() }}</p>
          <p class="text-[8px] tracking-[0.2em] text-gold-300 uppercase">Student identity card</p>
        </div>
      </header>
      <div class="flex flex-1 gap-3 px-3 py-2">
        <StudentAvatar :name="card.student.name" :photo-url="card.student.photo_url" class="h-[25mm] w-[20mm] shrink-0 rounded-md text-lg" />
        <dl class="grid min-w-0 flex-1 content-start gap-y-0.5 text-[9px] leading-snug">
          <dt class="sr-only">Name</dt>
          <dd class="truncate text-[12px] font-bold text-navy-900">{{ card.student.name }}</dd>
          <dt class="sr-only">Father</dt>
          <dd class="truncate text-neutral-600">{{ card.student.father_name ? `Father: ${card.student.father_name}` : '' }}</dd>
          <div class="mt-1 grid grid-cols-[auto_1fr] gap-x-2">
            <dt class="text-neutral-500">GR no.</dt><dd class="font-semibold">{{ card.student.gr_no || '–' }}</dd>
            <dt class="text-neutral-500">Class</dt><dd class="font-semibold">{{ where() || '–' }}</dd>
            <dt class="text-neutral-500">Session</dt><dd class="font-semibold">{{ card.student.session || '–' }}</dd>
            <dt class="text-neutral-500">Issued</dt><dd class="font-semibold">{{ formatDate(card.student.issued_on) || '–' }}</dd>
          </div>
        </dl>
        <QrcodeVue :value="`${school()} | GR ${card.student.gr_no ?? ''} | ${card.student.name}`" :size="64" level="M" render-as="svg" class="shrink-0 self-end" />
      </div>
      <footer class="truncate bg-gold-400 px-3 py-1 text-center text-[8px] text-navy-900">
        {{ [card.school.address, card.school.phone ? `Tel: ${formatPhone(card.school.phone)}` : null].filter(Boolean).join(' · ') }}
      </footer>
    </section>

    <!-- Back -->
    <section class="id-card" aria-label="Back of the ID card">
      <header class="bg-navy-900 px-3 py-1.5 text-[10px] font-semibold text-white">{{ school() }}</header>
      <dl class="grid flex-1 content-start gap-y-1 px-3 py-2 text-[9px] leading-snug">
        <div class="grid grid-cols-[auto_1fr] gap-x-2">
          <dt class="text-neutral-500">Contact</dt><dd class="font-semibold">{{ formatPhone(card.student.phone) || '–' }}</dd>
          <dt class="text-neutral-500">Address</dt><dd class="line-clamp-2 font-semibold">{{ card.student.address || '–' }}</dd>
        </div>
      </dl>
      <div class="flex items-end justify-between gap-4 px-3 pb-1 text-[8px] text-neutral-500">
        <span class="w-24 border-t border-neutral-400 pt-0.5 text-center">Student's signature</span>
        <svg ref="barcode" class="h-7 max-w-[30mm]" role="img" :aria-label="`Barcode of GR number ${card.student.gr_no}`" />
        <span class="w-24 border-t border-neutral-400 pt-0.5 text-center">Principal's signature</span>
      </div>
      <footer class="bg-navy-900 px-3 py-1 text-center text-[7px] text-white">If found, please return this card to the school.</footer>
    </section>
  </div>
</template>

<style scoped>
.id-card {
  display: flex;
  flex-direction: column;
  width: 85.6mm;
  height: 54mm;
  overflow: hidden;
  border-radius: 3mm;
  background: white;
  color: #111;
  box-shadow: 0 1px 3px rgb(0 0 0 / 0.15);
  border: 1px solid rgb(0 0 0 / 0.08);
  print-color-adjust: exact;
  -webkit-print-color-adjust: exact;
}

@media print {
  .id-cards {
    gap: 6mm;
  }
  .id-card {
    box-shadow: none;
    break-inside: avoid;
  }
}
</style>
