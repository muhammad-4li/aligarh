import { useForm, type TypedSchema, type TypedSchemaError } from 'vee-validate'
import { toast } from 'vue-sonner'
import type { z } from 'zod'
import { toApiError } from './errors'

/**
 * Lets vee-validate use a zod 4 schema. (The official @vee-validate/zod adapter supports zod 3 only.)
 * Paths are joined with dots ("guardian.phone", "items.0.amount"), as vee-validate expects.
 */
export function zodSchema<S extends z.ZodType>(schema: S): TypedSchema<z.input<S>, z.output<S>> {
  return {
    __type: 'VVTypedSchema',
    async parse(values) {
      const result = await schema.safeParseAsync(values)
      if (result.success) {
        return { value: result.data, errors: [] }
      }

      const byPath = new Map<string, string[]>()
      for (const issue of result.error.issues) {
        const path = issue.path.map(String).join('.')
        byPath.set(path, [...(byPath.get(path) ?? []), issue.message])
      }
      const errors: TypedSchemaError[] = [...byPath].map(([path, messages]) => ({ path, errors: messages }))
      return { errors }
    },
  }
}

/**
 * A form that checks fields in the browser with zod, then sends them; the server's 422 messages are
 * shown under the same fields. `onSubmit` gets the parsed values.
 *
 *   const { form, submit, submitting } = useServerForm(schema, { initialValues }, async (values) => api.save(values))
 */
/** Forms always describe an object of fields. */
type FormSchema = z.ZodType<Record<string, any>, Record<string, any>>

export function useServerForm<S extends FormSchema>(
  schema: S,
  options: { initialValues?: Partial<z.input<S>>; successMessage?: string },
  onSubmit: (values: z.output<S>) => Promise<unknown>,
) {
  const form = useForm<z.input<S>, z.output<S>>({
    validationSchema: zodSchema(schema),
    initialValues: options.initialValues as never,
  })

  const submit = form.handleSubmit(async (values) => {
    try {
      await onSubmit(values)
      if (options.successMessage) toast.success(options.successMessage)
    } catch (failure) {
      const error = toApiError(failure)
      if (error.isValidation && Object.keys(error.fields).length > 0) {
        form.setErrors(error.fields as never)
      } else {
        toast.error(error.message)
      }
    }
  })

  return { form, submit, submitting: form.isSubmitting }
}
