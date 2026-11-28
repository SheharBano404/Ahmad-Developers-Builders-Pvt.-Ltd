const original = {
  contact: '/adb/contact-district.jpg',
  footer: '/adb/footer-neighborhood.jpg',
}

export function sectionImages(images) {
  const reset = []
  function update(rules) {
    for (const rule of rules) {
      if (rule.cssRules) update(rule.cssRules)
      const background = rule.style?.getPropertyValue('background')
      if (!background) continue

      for (const [key, path] of Object.entries(original)) {
        const replacement = images[key]
        if (!replacement || replacement === path || !background.includes(path)) continue
        // Only accept a generated upload path in a CSS declaration.
        if (!/^\/uploads\/[a-f0-9-]{36}\.(jpg|png|webp)$/.test(replacement)) continue
        rule.style.setProperty('background', background.replace(path, replacement))
        reset.push(() => rule.style.setProperty('background', background))
      }
    }
  }

  for (const sheet of document.styleSheets) {
    if (!sheet.href || new URL(sheet.href).origin === window.location.origin) update(sheet.cssRules)
  }
  return () => reset.forEach((restore) => restore())
}
