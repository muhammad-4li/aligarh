<script setup lang="ts">
import { ImageUp, Save, Trash2 } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import FormField from '@/components/app/FormField.vue'
import { Button, Card, CardContent, CardHeader, Input, Select, Switch, Textarea } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError } from '@/lib/errors'
import { checkUpload, uploadHint, uploadLimit } from '@/lib/uploads'
import { removeLogo, saveGeneralSettings, uploadLogo } from '../../api'
import type { GeneralSettings, GeneralSettingsInput, SchoolSettings } from '../../types'
import EmailInput from '@/components/app/EmailInput.vue'
import PhoneInput from '@/components/app/PhoneInput.vue'
import { isEmail, phoneProblem } from '@/lib/contact'

/** The school's name, address and bank, its logo, and what invoices and result cards show. */
const props = defineProps<{ general: GeneralSettings; canSave: boolean }>()
const emit = defineEmits<{ saved: [settings: SchoolSettings]; dirty: [dirty: boolean] }>()
const confirm = useConfirm()

const toForm = (general: GeneralSettings): GeneralSettingsInput => {
  const { logo_url: _logo, ...rest } = general
  return { ...rest }
}
const form = ref<GeneralSettingsInput>(toForm(props.general))
const snapshot = ref(JSON.stringify(form.value))
watch(() => props.general, (general) => {
  form.value = toForm(general)
  snapshot.value = JSON.stringify(form.value)
})
const dirty = computed(() => JSON.stringify(form.value) !== snapshot.value)
watch(dirty, (value) => emit('dirty', value), { immediate: true })

const errors = ref<Record<string, string>>({})
const saving = ref(false)
const decimals = [0, 1, 2, 3, 4].map((value) => ({ value, label: value === 0 ? 'None (e.g. 87%)' : `${value} (e.g. ${(87.456).toFixed(value)}%)` }))

/** Checked when the box is left, and again on saving. */
function checkContact(...fields: Array<'contact_no' | 'contact_email'>): void {
  for (const field of fields) {
    const value = form.value[field]
    const problem = field === 'contact_no' ? phoneProblem(value) : value && !isEmail(value) ? 'Enter a valid email address, e.g. office@school.edu.pk.' : ''
    if (problem) errors.value[field] = problem
    else delete errors.value[field]
  }
}

async function save(): Promise<void> {
  saving.value = true
  errors.value = {}
  checkContact('contact_no', 'contact_email')
  if (Object.keys(errors.value).length) {
    saving.value = false
    return
  }
  try {
    emit('saved', await saveGeneralSettings(form.value))
    toast.success('The school details are saved.')
  } catch (failure) {
    const error = toApiError(failure)
    errors.value = error.fields
    toast.error(error.message)
  } finally {
    saving.value = false
  }
}

const fileInput = ref<HTMLInputElement | null>(null)
const logoBusy = ref(false)
const logoError = ref<string>()
async function pickLogo(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  logoError.value = undefined
  const problem = checkUpload(file, 'logo')
  if (problem) {
    logoError.value = problem
    return
  }
  logoBusy.value = true
  try {
    emit('saved', await uploadLogo(file))
    toast.success('The new logo is saved.')
  } catch (failure) {
    const error = toApiError(failure)
    logoError.value = error.fields.logo ?? error.message
  } finally {
    logoBusy.value = false
  }
}
async function dropLogo(): Promise<void> {
  const ok = await confirm({ title: 'Remove the logo?', description: 'Invoices and result cards will print without a logo until you add one again.', confirmLabel: 'Remove', danger: true })
  if (!ok) return
  logoBusy.value = true
  try {
    emit('saved', await removeLogo())
    toast.success('The logo is removed.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    logoBusy.value = false
  }
}
</script>

<template>
  <form class="grid gap-4 lg:grid-cols-[1fr_18rem]" @submit.prevent="save">
    <div class="grid content-start gap-4">
      <Card>
        <CardHeader title="School" description="Shown at the top of invoices, result cards and the sign-in page." />
        <CardContent>
          <fieldset class="grid gap-4 sm:grid-cols-2" :disabled="!canSave">
            <FormField v-slot="f" label="Name" required :error="errors.name"><Input v-bind="f" v-model="form.name" maxlength="255" placeholder="e.g. Aligarh Grammar School" /></FormField>
            <FormField v-slot="f" label="Short title" required :error="errors.title" hint="Used where space is tight, e.g. AGS"><Input v-bind="f" v-model="form.title" maxlength="255" /></FormField>
            <div class="sm:col-span-2"><FormField v-slot="f" label="Address" required :error="errors.address"><Textarea v-bind="f" v-model="form.address" rows="2" maxlength="1000" /></FormField></div>
            <FormField v-slot="f" label="Contact person" :error="errors.contact_name"><Input v-bind="f" v-model="form.contact_name" maxlength="255" /></FormField>
            <FormField v-slot="f" label="Phone" :error="errors.contact_no"><PhoneInput v-bind="f" v-model="form.contact_no" formatted @blur="checkContact('contact_no')" placeholder="e.g. 021-34567890" /></FormField>
            <FormField v-slot="f" label="Email" :error="errors.contact_email"><EmailInput v-bind="f" v-model="form.contact_email" maxlength="255" @blur="checkContact('contact_email')" /></FormField>
          </fieldset>
        </CardContent>
      </Card>

      <Card>
        <CardHeader title="Bank" description="Printed on fee vouchers so parents know where to pay." />
        <CardContent>
          <fieldset class="grid gap-4 sm:grid-cols-2" :disabled="!canSave">
            <FormField v-slot="f" label="Bank name" required :error="errors.bank_name"><Input v-bind="f" v-model="form.bank_name" maxlength="255" placeholder="e.g. Meezan Bank" /></FormField>
            <FormField v-slot="f" label="Account number" required :error="errors.bank_account_no"><Input v-bind="f" v-model="form.bank_account_no" maxlength="64" /></FormField>
            <div class="sm:col-span-2"><FormField v-slot="f" label="Branch address" required :error="errors.bank_address"><Input v-bind="f" v-model="form.bank_address" maxlength="255" /></FormField></div>
          </fieldset>
        </CardContent>
      </Card>

      <Card>
        <CardHeader title="Print-outs" />
        <CardContent>
          <fieldset class="grid gap-4" :disabled="!canSave">
            <label class="flex items-center gap-3 text-sm"><Switch v-model="form.show_bank_copy" aria-label="Print a bank copy on fee vouchers" />Print a bank copy on each fee voucher</label>
            <label class="flex items-center gap-3 text-sm"><Switch v-model="form.show_chalan_barcode" aria-label="Print a barcode on fee vouchers" />Print a barcode on each fee voucher</label>
            <label class="flex items-center gap-3 text-sm"><Switch v-model="form.show_chalan_terms" aria-label="Print terms on fee vouchers" />Print the terms below on each fee voucher</label>
            <FormField v-if="form.show_chalan_terms" v-slot="f" label="Fee Voucher terms" :error="errors.chalan_term_and_Condition">
              <Textarea v-bind="f" v-model="form.chalan_term_and_Condition" rows="3" maxlength="1000" placeholder="e.g. A late fee applies after the 10th of the month." />
            </FormField>
            <div class="max-w-xs">
              <FormField v-slot="f" label="Decimal places in percentages" :error="errors.percentage_decimal_places" hint="Used on result cards and exam reports.">
                <Select v-bind="f" v-model="form.percentage_decimal_places" :options="decimals" />
              </FormField>
            </div>
          </fieldset>
        </CardContent>
      </Card>

      <div v-if="canSave" class="flex justify-end">
        <Button type="submit" :loading="saving" :disabled="!dirty"><Save aria-hidden="true" />Save details</Button>
      </div>
    </div>

    <Card class="self-start">
      <CardHeader title="Logo" :description="`${uploadHint('logo')}. It shows on screens, the browser tab and print-outs. A large logo is made smaller.`" />
      <CardContent class="grid justify-items-center gap-3">
        <div class="grid size-32 place-items-center overflow-hidden rounded-lg border bg-muted/40">
          <img v-if="general.logo_url" :src="general.logo_url" alt="School logo" class="max-h-full max-w-full object-contain" />
          <span v-else class="text-xs text-muted-foreground">No logo yet</span>
        </div>
        <p v-if="logoError" role="alert" class="text-center text-xs font-medium text-danger">{{ logoError }}</p>
        <div v-if="canSave" class="flex flex-wrap justify-center gap-2">
          <input ref="fileInput" type="file" :accept="uploadLimit('logo').types.join(',')" class="sr-only" aria-label="Choose a logo" @change="pickLogo" />
          <Button type="button" variant="outline" size="sm" :loading="logoBusy" @click="fileInput?.click()"><ImageUp aria-hidden="true" />{{ general.logo_url ? 'Change' : 'Add logo' }}</Button>
          <Button v-if="general.logo_url" type="button" variant="ghost" size="sm" :disabled="logoBusy" @click="dropLogo"><Trash2 aria-hidden="true" />Remove</Button>
        </div>
      </CardContent>
    </Card>
  </form>
</template>
