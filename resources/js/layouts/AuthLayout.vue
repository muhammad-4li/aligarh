<script setup lang="ts">
import { CalendarCheck, GraduationCap, Wallet } from '@lucide/vue'

import { RouterView } from 'vue-router'
import BrandLogo from '@/components/app/BrandLogo.vue'
import PoweredBy from '@/components/app/PoweredBy.vue'
</script>

<template>
  <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
    <section class="relative hidden overflow-hidden bg-brand text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
      <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-gold-500/10 blur-3xl" aria-hidden="true" />
      <div class="pointer-events-none absolute -bottom-32 -left-20 size-96 rounded-full bg-navy-500/20 blur-3xl" aria-hidden="true" />

      <div class="relative">
        <BrandLogo on-dark size="lg" />
      </div>

      <div class="relative max-w-md">
        <h2 class="text-3xl leading-tight font-semibold">Run your school. Reach every family.</h2>
        <p class="mt-3 text-navy-200">Admissions, attendance, fees and results, with each school's data kept separate and safe.</p>
        <ul class="mt-8 grid gap-4 text-sm text-navy-100">
          <li class="flex items-center gap-3"><CalendarCheck class="size-5 text-gold-400" aria-hidden="true" />Mark attendance in a minute</li>
          <li class="flex items-center gap-3"><Wallet class="size-5 text-gold-400" aria-hidden="true" />Collect fees and print fee vouchers</li>
          <li class="flex items-center gap-3"><GraduationCap class="size-5 text-gold-400" aria-hidden="true" />Exams, results and report cards</li>
        </ul>
      </div>

      <div class="relative flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-navy-300">© {{ new Date().getFullYear() }} Aligarh school management</p>
        <PoweredBy on-dark />
      </div>
    </section>

    <main class="flex items-center justify-center bg-background px-4 py-10 sm:px-8">
      <div class="w-full max-w-sm">
        <!-- On a phone the side panel is hidden, so the logo goes above the form and the sign-off below it. -->
        <div class="mb-8 lg:hidden">
          <BrandLogo />
        </div>
        <RouterView />
        <PoweredBy class="mt-10 text-center lg:hidden" />
      </div>
    </main>
  </div>
</template>
