import { toast } from 'vue-sonner'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError } from '@/lib/errors'
import { deleteEnquiry } from './api'
import type { Enquiry } from './types'

/** Asks, then deletes the enquiry. Resolves true when it was deleted. */
export function useDeleteEnquiry() {
  const confirm = useConfirm()
  return async function remove(enquiry: Enquiry): Promise<boolean> {
    const yes = await confirm({
      title: `Delete the enquiry for ${enquiry.name}?`,
      description: enquiry.student
        ? `${enquiry.student.name} stays admitted; only this enquiry note is deleted.`
        : 'The family\'s details and your notes are removed. This cannot be undone.',
      confirmLabel: 'Delete enquiry',
      danger: true,
    })
    if (!yes) return false
    try {
      await deleteEnquiry(enquiry.id)
      toast.success('The enquiry is deleted.')
      return true
    } catch (failure) {
      toast.error(toApiError(failure).message)
      return false
    }
  }
}
