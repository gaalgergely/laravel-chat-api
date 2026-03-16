import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FieldError from '../FieldError.vue'

describe('FieldError', () => {
  it('renders nothing when field has no errors', () => {
    const wrapper = mount(FieldError, {
      props: { errors: {}, field: 'email' },
    })
    expect(wrapper.text()).toBe('')
  })

  it('renders first error message when field has errors', () => {
    const wrapper = mount(FieldError, {
      props: {
        errors: { email: ['Invalid email format.', 'Email is required.'] },
        field: 'email',
      },
    })
    expect(wrapper.text()).toBe('Invalid email format.')
  })
})
