import { useState } from 'react'
import type { SubmitEvent } from 'react'
import type { User } from '../../shared/types'
import { useAuth } from '../../shared/lib/auth'
import {
  ApiError,
  formatParameterErrors,
  formatRequestError,
} from '../../shared/lib/api'

type LoginFormValues = {
  email: string
  password: string
}

const emptyValues: LoginFormValues = {
  email: '',
  password: '',
}

export function useLoginForm(
  onSuccess: (user: User) => void,
) {
  const { login } = useAuth()

  const [values, setValues] =
    useState<LoginFormValues>(emptyValues)

  const [errors, setErrors] =
    useState<Record<string, string>>({})

  const [formError, setFormError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const setValue = (name: string, value: string) => {
    setValues((previous) => ({
      ...previous,
      [name]: value,
    }))

    setErrors((previous) => {
      const next = { ...previous }
      delete next[name]
      return next
    })
  }

  const submit = async (
    event: SubmitEvent<HTMLFormElement>,
  ) => {
    event.preventDefault()

    setErrors({})
    setFormError('')
    setIsSubmitting(true)

    try {
      const user = await login(
        values.email,
        values.password,
      )

      onSuccess(user)
    } catch (error) {
      if (error instanceof ApiError) {
        const fieldErrors = formatParameterErrors(
          error.parameterErrors,
        )

        setErrors(fieldErrors)

        if (
          Object.keys(fieldErrors).length === 0 ||
          !Object.keys(fieldErrors).some(
            (key) => key === 'email' || key === 'password',
          )
        ) {
          setFormError(formatRequestError(error))
        }
      } else {
        setFormError(
          'Не удалось выполнить запрос. Попробуйте ещё раз',
        )
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  return {
    values,
    errors,
    formError,
    isSubmitting,
    setValue,
    submit,
  }
}
