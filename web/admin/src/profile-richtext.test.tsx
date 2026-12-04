import { cleanup, render, screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it } from 'vitest'
import { RichText } from './components/RichText'
import { checkPasswordChange } from './lib/profile'

afterEach(cleanup)

describe('checkPasswordChange', () => {
  const ok = { current_password: 'old-password-1', password: 'a-new-long-password', password_confirmation: 'a-new-long-password' }

  it('accepts a valid change', () => {
    expect(checkPasswordChange(ok)).toEqual({})
  })

  it('reports each problem on its field', () => {
    expect(checkPasswordChange({ ...ok, current_password: '' })).toHaveProperty('current_password')
    expect(checkPasswordChange({ ...ok, password: 'short', password_confirmation: 'short' })).toHaveProperty('password')
    expect(checkPasswordChange({ ...ok, password_confirmation: 'nope' })).toHaveProperty('password_confirmation')
    expect(checkPasswordChange({ ...ok, current_password: ok.password })).toHaveProperty('password')
  })
})

describe('RichText', () => {
  it('renders the HTML value in an accessible editor with a toolbar', async () => {
    render(<RichText id="b" label="Body" value="<h2>Title</h2><p>Hello <strong>world</strong></p>" onChange={() => undefined} />)

    await waitFor(() => expect(screen.getByRole('textbox', { name: 'Body' }).textContent).toContain('Hello world'))
    expect(screen.getByRole('textbox', { name: 'Body' }).querySelector('h2')?.textContent).toBe('Title')
    expect(screen.getByRole('toolbar', { name: 'Body formatting' })).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Bold' })).toBeTruthy()
  })
})
