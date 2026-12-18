export async function downloadWithAuth(path, filename = 'archivo', openInTab = false) {
  const token = localStorage.getItem('token')
  const baseUrl = import.meta.env.VITE_API_BASE_URL || '/api'
  const cleanBase = baseUrl.endsWith('/') ? baseUrl : `${baseUrl}/`
  const cleanPath = path.startsWith('/') ? path.slice(1) : path

  const response = await fetch(`${cleanBase}${cleanPath}`, {
    method: 'GET',
    headers: token ? { Authorization: `Bearer ${token}` } : {},
  })

  if (!response.ok) {
    alert('No se pudo descargar el archivo. Verifica tu sesión e intenta nuevamente.')

    return
  }

  const blob = await response.blob()
  const url = URL.createObjectURL(blob)

  if (openInTab) {
    window.open(url, '_blank')
    setTimeout(() => URL.revokeObjectURL(url), 60000)

    return
  }

  const link = document.createElement('a')

  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  setTimeout(() => URL.revokeObjectURL(url), 10000)
}
