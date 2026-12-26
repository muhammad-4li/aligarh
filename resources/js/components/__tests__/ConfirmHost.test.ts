import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import ConfirmHost from '@/components/app/ConfirmHost.vue'
import { confirmState, settleConfirm, useConfirm } from '@/composables/useConfirm'

function buttonByText(text: string): HTMLButtonElement {
  const button = [...document.body.querySelectorAll('button')].find((b) => b.textContent?.trim() === text)
  if (!button) throw new Error(`No button "${text}"`)
  return button as HTMLButtonElement
}

describe('ConfirmHost', () => {
  afterEach(() => {
    settleConfirm(false)
  })

  it('answers yes when the confirm button is clicked (Leave on an unsaved form)', async () => {
    const wrapper = mount(ConfirmHost, { attachTo: document.body })
    const answer = useConfirm()({ title: 'Leave without saving?', confirmLabel: 'Leave', cancelLabel: 'Keep editing', danger: true })
    await flushPromises()
    buttonByText('Leave').click()
    await flushPromises()
    await expect(answer).resolves.toBe(true)
    expect(confirmState.open).toBe(false)
    wrapper.unmount()
  })

  it('answers no for the cancel button', async () => {
    const wrapper = mount(ConfirmHost, { attachTo: document.body })
    const answer = useConfirm()({ title: 'Delete this voucher?', confirmLabel: 'Delete', cancelLabel: 'Keep' })
    await flushPromises()
    buttonByText('Keep').click()
    await expect(answer).resolves.toBe(false)
    wrapper.unmount()
  })
})
