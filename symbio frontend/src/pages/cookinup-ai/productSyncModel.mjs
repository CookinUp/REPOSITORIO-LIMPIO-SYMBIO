export const searchKey = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim()

function decimal(raw, kind = '') {
  let value = String(raw ?? '').trim().replace(/[\u00a0\u202f]/g, ' ')
  if (kind === 'eur') value = value.replace(/^(?:€|EUR)\s*|\s*(?:€|EUR)$/gi, '')
  if (kind === 'pct') value = value.replace(/\s*%$/, '')
  if (!value) return null
  if (/^\d{1,3}(?:\.\d{3})+,\d{1,4}$/.test(value)) value = value.replace(/\./g, '')
  else if (/^\d{1,3}(?:,\d{3})+\.\d{1,4}$/.test(value)) value = value.replace(/,/g, '')
  else if (/^\d{1,3}(?: \d{3})+(?:[,.]\d{1,4})?$/.test(value)) value = value.replace(/ /g, '')
  value = value.replace(',', '.')
  return /^\d{1,7}(?:\.\d{1,4})?$/.test(value) ? Number(value) : NaN
}

export function purchasePreview(row, product) {
  const price = decimal(row.price, 'eur')
  const scannedVat = decimal(row.vat, 'pct')
  const vat = scannedVat ?? decimal(product?.vat_rate)
  const discount = decimal(row.discount, 'pct') ?? 0
  const size = decimal(row.format_quantity) ?? decimal(product?.format_quantity)
  const unit = String(row.format_unit ?? '').trim() || (product ? product.format_unit || product.unit : row.unit)
  if (price === null || !Number.isFinite(price) || price > 999999.9999 || !['net_format', 'gross_format'].includes(row.price_basis)) return null
  if (vat === null || !Number.isFinite(vat) || vat > 100 || (row.price_basis === 'gross_format' && scannedVat === null)) return null
  if (!Number.isFinite(discount) || discount > 100 || (discount > 0 && !['before_discount', 'after_discount'].includes(row.discount_basis))) return null
  if (!size || !Number.isFinite(size) || !String(unit ?? '').trim()) return null
  const before = row.price_basis === 'gross_format' ? price / (1 + vat / 100) : price
  return { net: Math.round((before * (row.discount_basis === 'before_discount' ? 1 - discount / 100 : 1) + Number.EPSILON) * 10000) / 10000, unit, size }
}

export function confirmation(rows, supplier, catalog, { serverValidation = false } = {}) {
  const selected = rows.filter(row => row.action !== 'skip')
  const products = selected.map(({ rowNumber, target, ...row }) => {
    const product = catalog.find(p => String(p.id) === target)
    if (!serverValidation) {
      if (!String(row.name ?? '').trim()) throw new Error(`Fila ${rowNumber}: indica el nombre del producto.`)
      if (row.action === 'update' && !product) throw new Error(`Fila ${rowNumber}: selecciona el producto existente.`)
      if (row.apply_master_price && !purchasePreview(row, row.action === 'update' ? product : null)) throw new Error(`Fila ${rowNumber} · ${row.name}: revisa el precio por formato, el IVA, el descuento y el formato de compra.`)
    }
    return row.action === 'update' ? { ...row, id: product?.id ?? null, version: product?.version ?? null } : row
  })
  if (!products.length) throw new Error('Selecciona al menos un producto para guardar.')
  if (supplier.mode === 'new' && !supplier.name.trim()) throw new Error('Escribe el nombre del nuevo proveedor.')
  if (supplier.mode === 'existing' && !supplier.id) throw new Error('Selecciona el proveedor de la lista.')
  return {
    payload: { supplier_id: supplier.mode === 'existing' ? Number(supplier.id) : 0, ...(supplier.mode === 'new' ? { new_supplier: { name: supplier.name.trim() } } : {}), products },
    rowNumbers: selected.map(row => row.rowNumber),
  }
}
