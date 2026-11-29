import { useState } from 'react'

const empty = { name: '', email: '', phone: '', type: 'General enquiry', message: '', website: '' }
const types = ['General enquiry', 'Property purchase', 'Project information', 'Construction / design services']

export default function Enquiry({ subject = '', propertyId, projectId }) {
  const [form, setForm] = useState({ ...empty, message: subject ? 'Enquiry about: ' + subject + '. ' : '' })
  const [errors, setErrors] = useState({})
  const [status, setStatus] = useState('idle')
  const set = (field) => (event) => setForm((previous) => ({ ...previous, [field]: event.target.value }))

  function validate() {
    const issues = {}
    if (form.name.trim().length < 2) issues.name = 'Please enter your name.'
    if (!/^\S+@\S+\.\S+$/.test(form.email.trim())) issues.email = 'Please enter a valid email address.'
    if (!/^\+?(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*$)[0-9 ()-]+$/.test(form.phone.trim())) issues.phone = 'Please enter a valid phone number.'
    if (form.message.trim().length < 10) issues.message = 'Please write at least 10 characters.'
    setErrors(issues)
    return Object.keys(issues).length === 0
  }

  async function submit(event) {
    event.preventDefault()
    if (status === 'sending' || !validate()) return
    setStatus('sending')
    try {
      const response = await fetch('/api/enquiries', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...form, subject, propertyId, projectId }),
      })
      if (response.status === 422) {
        const { errors: details } = await response.json()
        setErrors(Object.fromEntries(Object.entries(details).map(([key, messages]) => [key, messages[0]])))
      }
      if (!response.ok) throw new Error('Enquiry request failed')
      setStatus('ok')
      setForm(empty)
    } catch {
      setStatus('fail')
    }
  }

  const field = (name, label, props) => <label>{label}
    <input value={form[name]} onChange={set(name)} aria-invalid={!!errors[name]} {...props} />
    {errors[name] && <span className="field-error" role="alert">{errors[name]}</span>}
  </label>

  return (
    <form className="enquiry-form" onSubmit={submit} noValidate>
      <p className="muted">Send your enquiry to ADB.</p>
      <div className="form-grid">
        {field('name', 'Name', { autoComplete: 'name', maxLength: 120 })}
        {field('email', 'Email', { type: 'email', autoComplete: 'email', maxLength: 254 })}
        {field('phone', 'Phone number', { type: 'tel', autoComplete: 'tel', maxLength: 30 })}
        <label>Enquiry type<select value={form.type} onChange={set('type')}>{types.map((type) => <option key={type}>{type}</option>)}</select></label>
      </div>
      <div hidden aria-hidden="true"><label>Website<input name="website" value={form.website} onChange={set('website')} autoComplete="off" tabIndex={-1} /></label></div>
      <label>Message<textarea rows="5" value={form.message} maxLength={5000} onChange={set('message')} aria-invalid={!!errors.message} />
        {errors.message && <span className="field-error" role="alert">{errors.message}</span>}
      </label>
      <button type="submit" className="button button-primary" disabled={status === 'sending'}>
        {status === 'sending' ? 'Sending…' : 'Submit enquiry'}
      </button>
      <div aria-live="polite">
        {status === 'ok' && <p className="notice">Thank you. Your enquiry has been sent to ADB.</p>}
        {status === 'fail' && <p className="field-error" role="alert">Sending failed. Please try again or use WhatsApp or email.</p>}
      </div>
    </form>
  )
}
