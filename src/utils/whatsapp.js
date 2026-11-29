import { useContent } from '../content'

export function useWhatsApp() {
  const { settings } = useContent()
  const number = settings.whatsapp
  return (text) => /^[1-9]\d{7,14}$/.test(number ?? '')
    ? "https://wa.me/" + number + "?text=" + encodeURIComponent(text)
    : '/contact'
}

export const generalMessage = () => 'Hello, I would like more information about Ahmad Developers & Builders.'
export const propertyMessage = (p) =>
  'Hello, I am interested in ' + p.name + '. Please share more details and pricing. Property Reference: ' + p.ref + '.'
