// Recibe los formularios de la web y los manda por email a info@ con Resend.
// La clave está en la variable de entorno RESEND_API_KEY (panel de Netlify o .env.local).
const subjects = {
  contacto: () => 'Contacto desde la web',
  inscripcion: (data) => `Inscripción: ${data.get('curso') || 'taller'}`,
}

const hidden = ['form-name', 'bot-field']

export default async (req) => {
  if (req.method !== 'POST') return new Response('Method Not Allowed', { status: 405 })

  const data = await req.formData()
  // Honeypot relleno: es un bot. Se responde bien para no darle pistas.
  if (data.get('bot-field')) return new Response('OK')

  const subject = subjects[data.get('form-name')]
  const email = data.get('email')
  if (!subject || !email) return new Response('Bad Request', { status: 400 })

  const text = [...data]
    .filter(([key, value]) => !hidden.includes(key) && value)
    .map(([key, value]) => `${key}: ${value}`)
    .join('\n\n')

  const response = await fetch('https://api.resend.com/emails', {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${process.env.RESEND_API_KEY}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      from: 'Web Selecta Escritura <web@selectaescritura.com>',
      to: 'info@selectaescritura.com',
      reply_to: email,
      subject: subject(data),
      text,
    }),
  })

  if (!response.ok) {
    console.error('Resend', response.status, await response.text())
    return new Response('Bad Gateway', { status: 502 })
  }
  return new Response('OK')
}
